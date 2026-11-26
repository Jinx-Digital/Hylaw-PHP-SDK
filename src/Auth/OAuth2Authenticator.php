<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Auth;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\ClientInterface as GuzzleClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Jinx\HyLaw\Config;
use Jinx\HyLaw\Exceptions\AuthenticationException;
use Throwable;

final class OAuth2Authenticator implements AuthenticatorInterface
{
  private Config $config;
  private GuzzleClientInterface $guzzleClient;

  public function __construct(Config $config, ?GuzzleClientInterface $guzzleClient = null)
  {
    $this->config = $config;
    $this->guzzleClient = (null !== $guzzleClient)
      ? $guzzleClient
      : ((null !== $config->getGuzzleClient())
        ? $config->getGuzzleClient()
        : new GuzzleClient([
          'base_uri' => $config->getBaseUrl(),
          'timeout' => $config->getTimeout(),
        ]));
  }

  public function getAccessToken(): AccessToken
  {
    $cacheKey = $this->getCacheKey();
    $cachedToken = $this->config->getTokenCache()->get($cacheKey);

    if (null !== $cachedToken && false === $cachedToken->isExpired()) {
      return $cachedToken;
    }

    return $this->refreshAccessToken();
  }

  public function refreshAccessToken(): AccessToken
  {
    // The token endpoint only accepts client_secret_basic; credentials in the form body are rejected (400 invalid_client).
    $formParams = [
      'grant_type' => 'client_credentials',
    ];

    if (null !== $this->config->getScope() && '' !== trim($this->config->getScope())) {
      $formParams['scope'] = $this->config->getScope();
    }

    try {
      $response = $this->guzzleClient->request('POST', $this->config->buildUrl('/oauth2/token'), [
        'auth' => $this->getBasicAuth(),
        'form_params' => $formParams,
        'headers' => array_merge([
          'Accept' => 'application/json',
        ], $this->config->getCustomHeaders()),
        'http_errors' => false,
      ]);

      $statusCode = $response->getStatusCode();
      $bodyContent = (string) $response->getBody();
      $payload = json_decode($bodyContent, true);

      if ($statusCode < 200 || $statusCode >= 300 || false === is_array($payload)) {
        $errorMessage = "OAuth2 authentication failed (HTTP {$statusCode})";
        if (false === is_array($payload)) {
          $snippet = trim(mb_substr(strip_tags($bodyContent), 0, 200));
          if ('' !== $snippet) {
            $errorMessage .= ": {$snippet}";
          }
        } elseif (true === is_array($payload['error'] ?? null)) {
          // API envelope error (e.g. from a proxy in front of the API) instead of the OAuth error format
          $details = $payload['error']['details'] ?? null;
          $errorMessage .= ': '.((string) ($payload['error']['message'] ?? 'Unknown error')).(is_array($details) ? ' ('.json_encode($details).')' : '');
        } else {
          $errorType = (string) ($payload['error'] ?? 'unknown_error');
          $description = (string) ($payload['error_description'] ?? '');
          $errorMessage = '' !== $description
            ? "OAuth2 authentication failed: [{$errorType}] {$description}"
            : "OAuth2 authentication failed: [{$errorType}]";
        }

        throw new AuthenticationException($errorMessage, $statusCode, null, [], $bodyContent);
      }

      $token = AccessToken::fromArray($payload);
      $this->config->getTokenCache()->set($this->getCacheKey(), $token);

      return $token;
    } catch (AuthenticationException $e) {
      throw $e;
    } catch (GuzzleException|Throwable $e) {
      throw new AuthenticationException(
        "Failed to request OAuth2 access token: {$e->getMessage()}",
        0,
        null,
        [],
        null,
        $e
      );
    }
  }

  public function revokeAccessToken(): void
  {
    $cacheKey = $this->getCacheKey();
    $cachedToken = $this->config->getTokenCache()->get($cacheKey);
    $this->config->getTokenCache()->delete($cacheKey);

    if (null === $cachedToken) {
      return;
    }

    try {
      $response = $this->guzzleClient->request('POST', $this->config->buildUrl('/oauth2/revoke'), [
        'auth' => $this->getBasicAuth(),
        'form_params' => [
          'token' => $cachedToken->getToken(),
        ],
        'headers' => array_merge([
          'Accept' => 'application/json',
        ], $this->config->getCustomHeaders()),
        'http_errors' => false,
      ]);
    } catch (GuzzleException|Throwable $e) {
      throw new AuthenticationException(
        "Failed to revoke OAuth2 access token: {$e->getMessage()}",
        0,
        null,
        [],
        null,
        $e
      );
    }

    $statusCode = $response->getStatusCode();
    if ($statusCode < 200 || $statusCode >= 300) {
      throw new AuthenticationException(
        "OAuth2 token revocation failed (HTTP {$statusCode})",
        $statusCode,
        null,
        [],
        (string) $response->getBody()
      );
    }
  }

  /**
   * @return array{0: string, 1: string}
   */
  private function getBasicAuth(): array
  {
    return [$this->config->getClientId(), $this->config->getClientSecret()];
  }

  private function getCacheKey(): string
  {
    $clientId = $this->config->getClientId();
    $scope = (string) ($this->config->getScope() ?? '');
    return 'hylaw_token_'.md5("{$clientId}_{$scope}");
  }
}
