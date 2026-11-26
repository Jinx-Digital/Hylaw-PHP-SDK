<?php

declare(strict_types=1);

namespace Jinx\HyLaw;

final class Environment
{
  public const LOCAL = 'http://localhost:8000';

  /**
   * Tenant-specific production base URL, e.g. https://{tenant}.api.hylaw.de.
   */
  public static function production(string $tenant): string
  {
    return "https://{$tenant}.api.hylaw.de";
  }

  /**
   * Tenant-specific staging base URL, e.g. https://{tenant}.api.staging.hylaw.de.
   */
  public static function staging(string $tenant): string
  {
    return "https://{$tenant}.api.staging.hylaw.de";
  }
}
