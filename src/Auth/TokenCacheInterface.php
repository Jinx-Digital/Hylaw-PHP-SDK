<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Auth;

interface TokenCacheInterface
{
  public function get(string $key): ?AccessToken;

  public function set(string $key, AccessToken $token): void;

  public function delete(string $key): void;
}
