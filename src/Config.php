<?php

declare(strict_types=1);

namespace Jinx\HyLaw;

use GuzzleHttp\ClientInterface as GuzzleClientInterface;
use Jinx\HyLaw\Auth\InMemoryTokenCache;
use Jinx\HyLaw\Auth\TokenCacheInterface;

final class Config
{
  private string $clientId;
  private string $clientSecret;
  private string $baseUrl;
  private ?string $scope;
  private float $timeout;
  private TokenCacheInterface $tokenCache;
  private ?GuzzleClientInterface $guzzleClient;
  /** @var array<string, string> */
  private array $customHeaders;

  /**
   * @param array<string, mixed> $options
   */
  public function __construct(
    string $clientId,
    string $clientSecret,
    string $baseUrl,
    ?string $scope = null,
    float $timeout = 30.0,
    ?TokenCacheInterface $tokenCache = null,
    ?GuzzleClientInterface $guzzleClient = null,
    array $customHeaders = []
  ) {
    $this->clientId = $clientId;
    $this->clientSecret = $clientSecret;
    $this->baseUrl = rtrim($baseUrl, '/');
    $this->scope = $scope;
    $this->timeout = $timeout;
    $this->tokenCache = (null !== $tokenCache) ? $tokenCache : new InMemoryTokenCache();
    $this->guzzleClient = $guzzleClient;
    $this->customHeaders = $customHeaders;
  }

  /**
   * @param array<string, mixed> $options
   */
  public static function fromArray(array $options): self
  {
    return new self(
      (string) ($options['clientId'] ?? $options['client_id'] ?? ''),
      (string) ($options['clientSecret'] ?? $options['client_secret'] ?? ''),
      (string) ($options['baseUrl'] ?? $options['base_url'] ?? throw new \InvalidArgumentException('HyLaw baseUrl is required, e.g. Environment::production($tenant)')),
      isset($options['scope']) ? (string) $options['scope'] : null,
      (float) ($options['timeout'] ?? 30.0),
      isset($options['tokenCache']) && $options['tokenCache'] instanceof TokenCacheInterface ? $options['tokenCache'] : null,
      isset($options['guzzleClient']) && $options['guzzleClient'] instanceof GuzzleClientInterface ? $options['guzzleClient'] : null,
      (array) ($options['customHeaders'] ?? $options['headers'] ?? [])
    );
  }

  public function getClientId(): string
  {
    return $this->clientId;
  }

  public function getClientSecret(): string
  {
    return $this->clientSecret;
  }

  public function getBaseUrl(): string
  {
    return $this->baseUrl;
  }

  /**
   * Absolute URL for an API path. Keeps a path prefix of the base URL (e.g. a proxy at https://host/hylaw-proxy).
   */
  public function buildUrl(string $path): string
  {
    return $this->baseUrl.'/'.ltrim($path, '/');
  }

  public function getScope(): ?string
  {
    return $this->scope;
  }

  public function getTimeout(): float
  {
    return $this->timeout;
  }

  public function getTokenCache(): TokenCacheInterface
  {
    return $this->tokenCache;
  }

  public function getGuzzleClient(): ?GuzzleClientInterface
  {
    return $this->guzzleClient;
  }

  /**
   * @return array<string, string>
   */
  public function getCustomHeaders(): array
  {
    return $this->customHeaders;
  }

  public function withBaseUrl(string $baseUrl): self
  {
    $clone = clone $this;
    $clone->baseUrl = rtrim($baseUrl, '/');
    return $clone;
  }

  public function withScope(?string $scope): self
  {
    $clone = clone $this;
    $clone->scope = $scope;
    return $clone;
  }
}
