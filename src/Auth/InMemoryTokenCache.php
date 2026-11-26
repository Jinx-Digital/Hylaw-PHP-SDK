<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Auth;

final class InMemoryTokenCache implements TokenCacheInterface
{
  /** @var array<string, AccessToken> */
  private array $cache = [];

  public function get(string $key): ?AccessToken
  {
    if (false === isset($this->cache[$key])) {
      return null;
    }

    $token = $this->cache[$key];
    if (true === $token->isExpired()) {
      unset($this->cache[$key]);
      return null;
    }

    return $token;
  }

  public function set(string $key, AccessToken $token): void
  {
    $this->cache[$key] = $token;
  }

  public function delete(string $key): void
  {
    unset($this->cache[$key]);
  }

  public function clear(): void
  {
    $this->cache = [];
  }
}
