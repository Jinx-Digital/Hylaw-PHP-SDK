<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Http;

use DateTimeInterface;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\ClientInterface as GuzzleClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Psr7\Query;
use InvalidArgumentException;
use Jinx\HyLaw\Auth\AuthenticatorInterface;
use Jinx\HyLaw\Auth\OAuth2Authenticator;
use Jinx\HyLaw\Config;
use Jinx\HyLaw\Exceptions\ApiException;
use Jinx\HyLaw\Exceptions\AuthenticationException;
use Jinx\HyLaw\Exceptions\ConflictException;
use Jinx\HyLaw\Exceptions\ForbiddenException;
use Jinx\HyLaw\Exceptions\GoneException;
use Jinx\HyLaw\Exceptions\HylawException;
use Jinx\HyLaw\Exceptions\NotFoundException;
use Jinx\HyLaw\Exceptions\ServiceUnavailableException;
use Jinx\HyLaw\Exceptions\ValidationException;
use Psr\Http\Message\ResponseInterface;
use Throwable;

class HttpClient
{
  private Config $config;
  private AuthenticatorInterface $authenticator;
  private GuzzleClientInterface $guzzleClient;

  public function __construct(
    Config $config,
    ?AuthenticatorInterface $authenticator = null,
    ?GuzzleClientInterface $guzzleClient = null
  ) {
    $this->config = $config;
    $this->guzzleClient = (null !== $guzzleClient)
      ? $guzzleClient
      : ((null !== $config->getGuzzleClient())
        ? $config->getGuzzleClient()
        : new GuzzleClient([
          'base_uri' => $config->getBaseUrl(),
          'timeout' => $config->getTimeout(),
        ]));
    $this->authenticator = (null !== $authenticator)
      ? $authenticator
      : new OAuth2Authenticator($this->config, $this->guzzleClient);
  }

  /**
   * Supported SDK options (besides plain Guzzle request options):
   * - `idempotencyKey` (string): sent as `Idempotency-Key` header on create endpoints.
   *
   * @param array<string, mixed> $options
   * @throws ApiException
   * @throws HylawException
   */
  public function request(string $method, string $uri, array $options = []): ApiResponse
  {
    $extraHeaders = (array) ($options['headers'] ?? []);

    if (true === array_key_exists('idempotencyKey', $options)) {
      if (null !== $options['idempotencyKey']) {
        $extraHeaders['Idempotency-Key'] = $this->validateIdempotencyKey((string) $options['idempotencyKey']);
      }
      unset($options['idempotencyKey']);
    }

    $response = $this->send($method, $uri, $options, $extraHeaders, $this->authenticator->getAccessToken()->getAuthorizationHeaderValue());

    // Token may have been revoked or expired server-side: refresh once and retry.
    if (401 === $response->getStatusCode()) {
      $token = $this->authenticator->refreshAccessToken();
      $response = $this->send($method, $uri, $options, $extraHeaders, $token->getAuthorizationHeaderValue());
    }

    $statusCode = $response->getStatusCode();
    $rawBody = (string) $response->getBody();
    $headers = $response->getHeaders();
    $decoded = json_decode($rawBody, true);

    if (false === is_array($decoded)) {
      $apiResponse = new ApiResponse(null, [], new ResponseMeta(), $statusCode, $rawBody, $headers);
      if ($statusCode >= 400) {
        $snippet = trim((string) preg_replace('/\s+/', ' ', strip_tags($rawBody)));
        $this->handleErrorResponse($apiResponse, "HTTP {$statusCode} error with invalid JSON response".('' !== $snippet ? ': '.mb_substr($snippet, 0, 200) : ''));
      }

      return $apiResponse;
    }

    $apiResponse = ApiResponse::fromArray($decoded, $statusCode, $rawBody, $headers);

    if ($statusCode >= 400 || false === $apiResponse->isSuccess()) {
      $this->handleErrorResponse($apiResponse);
    }

    return $apiResponse;
  }

  /**
   * @param array<string, mixed> $query
   * @param array<string, mixed> $options
   */
  public function get(string $uri, array $query = [], array $options = []): ApiResponse
  {
    if (false === empty($query)) {
      $options['query'] = self::buildQuery($query);
    }

    return $this->request('GET', $uri, $options);
  }

  /**
   * @param array<string, mixed> $data
   * @param array<string, mixed> $options
   */
  public function post(string $uri, array $data = [], array $options = []): ApiResponse
  {
    $options['json'] = $data;
    return $this->request('POST', $uri, $options);
  }

  /**
   * @param array<string, mixed> $data
   * @param array<string, mixed> $options
   */
  public function patch(string $uri, array $data = [], array $options = []): ApiResponse
  {
    $options['json'] = $data;
    return $this->request('PATCH', $uri, $options);
  }

  /**
   * @param array<string, mixed> $data
   * @param array<string, mixed> $options
   */
  public function put(string $uri, array $data = [], array $options = []): ApiResponse
  {
    $options['json'] = $data;
    return $this->request('PUT', $uri, $options);
  }

  /**
   * @param array<string, mixed> $options
   */
  public function delete(string $uri, array $options = []): ApiResponse
  {
    return $this->request('DELETE', $uri, $options);
  }

  public function getConfig(): Config
  {
    return $this->config;
  }

  public function getAuthenticator(): AuthenticatorInterface
  {
    return $this->authenticator;
  }

  /**
   * Builds a query string where list values are sent as repeated parameters
   * (`?key=a&key=b`), as required by the HyLaw API, instead of PHP's `key[0]=a` style.
   *
   * @param array<string, mixed> $query
   */
  public static function buildQuery(array $query): string
  {
    $normalized = [];
    foreach ($query as $key => $value) {
      if (null === $value) {
        continue;
      }

      $normalized[$key] = true === is_array($value)
        ? array_map([self::class, 'normalizeQueryValue'], array_values($value))
        : self::normalizeQueryValue($value);
    }

    return Query::build($normalized);
  }

  private static function normalizeQueryValue(mixed $value): string
  {
    if ($value instanceof DateTimeInterface) {
      return $value->format(DateTimeInterface::RFC3339);
    }

    if (true === is_bool($value)) {
      return true === $value ? 'true' : 'false';
    }

    return (string) $value;
  }

  private function validateIdempotencyKey(string $key): string
  {
    if (1 !== preg_match('/^[\x21-\x7E]{1,255}$/', $key)) {
      throw new InvalidArgumentException('Idempotency-Key must be 1-255 printable ASCII characters without spaces.');
    }

    return $key;
  }

  /**
   * @param array<string, mixed> $options
   * @param array<string, mixed> $extraHeaders
   * @throws HylawException
   */
  private function send(string $method, string $uri, array $options, array $extraHeaders, string $authorization): ResponseInterface
  {
    $headers = array_merge([
      'Authorization' => $authorization,
      'Accept' => 'application/json',
    ], true === isset($options['json']) ? ['Content-Type' => 'application/json'] : [], $this->config->getCustomHeaders(), $extraHeaders);

    $requestOptions = array_merge($options, [
      'headers' => $headers,
      'http_errors' => false,
    ]);

    try {
      return $this->guzzleClient->request($method, $this->config->buildUrl($uri), $requestOptions);
    } catch (GuzzleException|Throwable $e) {
      throw new HylawException("HTTP request failed: {$e->getMessage()}", 0, $e);
    }
  }

  /**
   * @throws ApiException
   */
  private function handleErrorResponse(ApiResponse $response, ?string $fallbackMessage = null): void
  {
    $statusCode = $response->getStatusCode();
    $errors = $response->getErrors();
    $requestId = $response->getRequestId();
    $rawBody = $response->getRawBody();

    $messages = [];
    foreach ($errors as $error) {
      $details = $error->getDetails();
      $detailStr = null !== $details ? ' ('.json_encode($details).')' : '';
      $messages[] = "[{$error->getCode()}] {$error->getMessage()}{$detailStr}";
    }

    $message = false === empty($messages)
      ? implode('; ', $messages)
      : ($fallbackMessage ?? "API request failed with status code {$statusCode}");

    if (null !== $requestId) {
      $message = "[Request ID: {$requestId}] {$message}";
    }

    $exceptionClass = match ($statusCode) {
      400 => ValidationException::class,
      401 => AuthenticationException::class,
      403 => ForbiddenException::class,
      404 => NotFoundException::class,
      409 => ConflictException::class,
      410 => GoneException::class,
      503 => ServiceUnavailableException::class,
      default => ApiException::class,
    };

    throw new $exceptionClass($message, $statusCode, $requestId, $errors, $rawBody);
  }
}
