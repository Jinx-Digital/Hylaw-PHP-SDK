<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Tests;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Jinx\HyLaw\Auth\AccessToken;
use Jinx\HyLaw\Auth\AuthenticatorInterface;
use Jinx\HyLaw\Client;
use Jinx\HyLaw\Config;
use PHPUnit\Framework\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
  /**
   * @param array<Response> $responses
   * @param array<int, array<string, mixed>> $history Filled with the sent requests.
   */
  protected function createMockGuzzleClient(array $responses = [], ?array &$history = null): GuzzleClient
  {
    $mock = new MockHandler($responses);
    $handlerStack = HandlerStack::create($mock);
    $history = [];
    $handlerStack->push(Middleware::history($history));
    return new GuzzleClient(['handler' => $handlerStack]);
  }

  /**
   * @param array<Response> $responses
   * @param array<int, array<string, mixed>> $history Filled with the sent requests.
   */
  protected function createClientWithMockResponses(array $responses = [], ?array &$history = null, ?AuthenticatorInterface $authenticator = null): Client
  {
    $guzzle = $this->createMockGuzzleClient($responses, $history);
    $config = new Config(
      'test-client-id',
      'test-client-secret',
      'https://tenant.api.staging.hylaw.de',
      'cases:read cases:write',
      10.0,
      null,
      $guzzle
    );

    if (null === $authenticator) {
      $authenticator = $this->createMock(AuthenticatorInterface::class);
      $authenticator->method('getAccessToken')
        ->willReturn(new AccessToken('mocked-test-token', 'Bearer', 3600));
    }

    return new Client($config, $authenticator, $guzzle);
  }

  /**
   * @param mixed $data
   * @param array<mixed>|null $error
   * @param array<string, mixed> $meta
   */
  protected function createJsonResponse(
    int $status = 200,
    mixed $data = null,
    ?array $error = null,
    array $meta = [],
    array $headers = []
  ): Response {
    $metaPayload = array_merge([
      'timestamp' => '2026-08-27T10:00:00.000Z',
      'requestId' => '11111111-2222-3333-4444-555555555555',
    ], $meta);

    $body = [
      'data' => $data,
      'error' => $error,
      'meta' => $metaPayload,
    ];

    return new Response(
      $status,
      array_merge(['Content-Type' => 'application/json'], $headers),
      (string) json_encode($body)
    );
  }
}
