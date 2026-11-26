<?php

declare(strict_types=1);

namespace Jinx\HyLaw;

final class Environment
{
  public const LOCAL = 'http://localhost:8000';

  /**
   * @deprecated Legacy hosts without tenant subdomain. Staging answers only until 2026-11-01 (Sunset header).
   *             Use Environment::staging($tenant) / Environment::production($tenant).
   */
  public const STAGING = 'https://api.staging.hylaw.de';

  /**
   * @deprecated Use Environment::production($tenant).
   */
  public const PRODUCTION = 'https://api.hylaw.de';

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
