<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Auth;

interface AuthenticatorInterface
{
  public function getAccessToken(): AccessToken;

  public function refreshAccessToken(): AccessToken;

  /**
   * Revoke the currently cached access token (if any) and remove it from the cache.
   */
  public function revokeAccessToken(): void;
}
