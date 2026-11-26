<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Auth;

final class AccessToken
{
  private string $token;
  private string $tokenType;
  private int $expiresAt;
  private ?string $scope;

  public function __construct(
    string $token,
    string $tokenType = 'Bearer',
    int $expiresIn = 3600,
    ?string $scope = null
  ) {
    $this->token = $token;
    $this->tokenType = $tokenType;
    $this->expiresAt = time() + $expiresIn;
    $this->scope = $scope;
  }

  public static function fromArray(array $payload): self
  {
    $token = (string) ($payload['access_token'] ?? '');
    $tokenType = (string) ($payload['token_type'] ?? 'Bearer');
    $expiresIn = (int) ($payload['expires_in'] ?? 3600);
    $scope = isset($payload['scope']) ? (string) $payload['scope'] : null;

    return new self($token, $tokenType, $expiresIn, $scope);
  }

  public function getToken(): string
  {
    return $this->token;
  }

  public function getTokenType(): string
  {
    return $this->tokenType;
  }

  public function getExpiresAt(): int
  {
    return $this->expiresAt;
  }

  public function getScope(): ?string
  {
    return $this->scope;
  }

  public function isExpired(int $bufferSeconds = 30): bool
  {
    return time() >= ($this->expiresAt - $bufferSeconds);
  }

  public function getAuthorizationHeaderValue(): string
  {
    return "{$this->tokenType} {$this->token}";
  }
}
