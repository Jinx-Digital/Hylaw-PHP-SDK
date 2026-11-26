<?php

declare(strict_types=1);

namespace Jinx\HyLaw;

use BadMethodCallException;
use GuzzleHttp\ClientInterface as GuzzleClientInterface;
use Jinx\HyLaw\Auth\AuthenticatorInterface;
use Jinx\HyLaw\Http\HttpClient;
use Jinx\HyLaw\Resources\AbstractResource;
use Jinx\HyLaw\Resources\CallbackSlotsResource;
use Jinx\HyLaw\Resources\CasesResource;
use Jinx\HyLaw\Resources\ClaimsResource;
use Jinx\HyLaw\Resources\ClassificationResource;
use Jinx\HyLaw\Resources\MattersResource;
use Jinx\HyLaw\Resources\MeResource;
use Jinx\HyLaw\Resources\ServiceCallsResource;
use Jinx\HyLaw\Resources\StatusRecordsResource;

/**
 * @property-read ClassificationResource $classification
 * @property-read CasesResource $cases
 * @property-read ClaimsResource $claims
 * @property-read MattersResource $matters
 * @property-read ServiceCallsResource $serviceCalls
 * @property-read StatusRecordsResource $statusRecords
 * @property-read MeResource $me
 * @property-read CallbackSlotsResource $callbackSlots
 */
class Client
{
  /** @var array<string, class-string<AbstractResource>> */
  private const RESOURCE_MAP = [
    'classification' => ClassificationResource::class,
    'cases' => CasesResource::class,
    'claims' => ClaimsResource::class,
    'matters' => MattersResource::class,
    'serviceCalls' => ServiceCallsResource::class,
    'statusRecords' => StatusRecordsResource::class,
    'me' => MeResource::class,
    'callbackSlots' => CallbackSlotsResource::class,
  ];

  private Config $config;
  private HttpClient $httpClient;
  /** @var array<string, AbstractResource> */
  private array $resources = [];

  /**
   * @param Config|array<string, mixed> $configOrOptions
   */
  public function __construct(
    Config|array $configOrOptions = [],
    ?AuthenticatorInterface $authenticator = null,
    ?GuzzleClientInterface $guzzleClient = null
  ) {
    $this->config = $configOrOptions instanceof Config
      ? $configOrOptions
      : Config::fromArray($configOrOptions);

    $this->httpClient = new HttpClient($this->config, $authenticator, $guzzleClient);
  }

  public static function create(string $clientId, string $clientSecret, string $baseUrl = Environment::PRODUCTION): self
  {
    return new self(new Config($clientId, $clientSecret, $baseUrl));
  }

  public function resource(string $name): AbstractResource
  {
    if (false === isset(self::RESOURCE_MAP[$name])) {
      throw new BadMethodCallException("Unknown resource [{$name}]");
    }

    if (false === isset($this->resources[$name])) {
      $resourceClass = self::RESOURCE_MAP[$name];
      $this->resources[$name] = new $resourceClass($this->httpClient);
    }

    return $this->resources[$name];
  }

  /**
   * Magic property access to dynamically resolve resources and services as properties.
   */
  public function __get(string $name): mixed
  {
    if (true === isset(self::RESOURCE_MAP[$name])) {
      return $this->resource($name);
    }

    return null;
  }

  /**
   * Revoke the current access token (POST /oauth2/revoke) and drop it from the token cache.
   */
  public function revokeToken(): void
  {
    $this->httpClient->getAuthenticator()->revokeAccessToken();
  }

  public function getHttpClient(): HttpClient
  {
    return $this->httpClient;
  }

  public function getConfig(): Config
  {
    return $this->config;
  }
}
