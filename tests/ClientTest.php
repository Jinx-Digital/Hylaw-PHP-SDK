<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Tests;

use BadMethodCallException;
use Jinx\HyLaw\Client;
use Jinx\HyLaw\Config;
use Jinx\HyLaw\Environment;
use Jinx\HyLaw\Resources\CasesResource;
use Jinx\HyLaw\Resources\ClaimsResource;
use Jinx\HyLaw\Resources\ClassificationResource;
use Jinx\HyLaw\Resources\MattersResource;
use Jinx\HyLaw\Resources\ServiceCallsResource;
use Jinx\HyLaw\Resources\StatusRecordsResource;

final class ClientTest extends TestCase
{
  public function testClientInstantiationWithConfig(): void
  {
    $config = new Config('my-id', 'my-secret', Environment::STAGING);
    $client = new Client($config);

    $this->assertSame('my-id', $client->getConfig()->getClientId());
    $this->assertSame('my-secret', $client->getConfig()->getClientSecret());
    $this->assertSame(Environment::STAGING, $client->getConfig()->getBaseUrl());
  }

  public function testClientInstantiationWithArray(): void
  {
    $client = new Client([
      'clientId' => 'array-id',
      'clientSecret' => 'array-secret',
      'baseUrl' => Environment::PRODUCTION,
      'scope' => 'cases:read',
    ]);

    $this->assertSame('array-id', $client->getConfig()->getClientId());
    $this->assertSame('array-secret', $client->getConfig()->getClientSecret());
    $this->assertSame(Environment::PRODUCTION, $client->getConfig()->getBaseUrl());
    $this->assertSame('cases:read', $client->getConfig()->getScope());
  }

  public function testClientStaticCreate(): void
  {
    $client = Client::create('static-id', 'static-secret', Environment::LOCAL);

    $this->assertSame('static-id', $client->getConfig()->getClientId());
    $this->assertSame('static-secret', $client->getConfig()->getClientSecret());
    $this->assertSame(Environment::LOCAL, $client->getConfig()->getBaseUrl());
  }

  public function testResourceAccessorsViaProperty(): void
  {
    $client = new Client(['clientId' => 'id', 'clientSecret' => 'sec']);

    $this->assertInstanceOf(ClassificationResource::class, $client->classification);
    $this->assertInstanceOf(CasesResource::class, $client->cases);
    $this->assertInstanceOf(ClaimsResource::class, $client->claims);
    $this->assertInstanceOf(MattersResource::class, $client->matters);
    $this->assertInstanceOf(ServiceCallsResource::class, $client->serviceCalls);
    $this->assertInstanceOf(StatusRecordsResource::class, $client->statusRecords);

    // Verify same instance is returned on subsequent calls (caching)
    $this->assertSame($client->cases, $client->cases);
  }

  public function testResourceMethod(): void
  {
    $client = new Client(['clientId' => 'id', 'clientSecret' => 'sec']);

    $this->assertInstanceOf(CasesResource::class, $client->resource('cases'));
    $this->assertSame($client->cases, $client->resource('cases'));
  }

  public function testUnknownResourceThrowsBadMethodCallException(): void
  {
    $client = new Client(['clientId' => 'id', 'clientSecret' => 'sec']);

    $this->expectException(BadMethodCallException::class);
    $client->resource('unknownResource');
  }

  public function testUnknownPropertyReturnsNull(): void
  {
    $client = new Client(['clientId' => 'id', 'clientSecret' => 'sec']);

    $this->assertNull($client->unknownProperty);
  }
}
