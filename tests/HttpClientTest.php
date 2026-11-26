<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Tests;

use DateTimeImmutable;
use GuzzleHttp\Psr7\Response;
use InvalidArgumentException;
use Jinx\HyLaw\Auth\AccessToken;
use Jinx\HyLaw\Auth\AuthenticatorInterface;
use Jinx\HyLaw\Client;
use Jinx\HyLaw\Config;
use Jinx\HyLaw\Exceptions\ForbiddenException;
use Jinx\HyLaw\Exceptions\GoneException;
use Jinx\HyLaw\Exceptions\NotFoundException;
use Jinx\HyLaw\Http\HttpClient;

final class HttpClientTest extends TestCase
{
  public function testListQueryValuesAreSentAsRepeatedParameters(): void
  {
    $client = $this->createClientWithMockResponses([$this->createJsonResponse(200, ['items' => []])], $history);

    $client->statusRecords->list(['EXT-1', 'EXT-2']);

    $this->assertSame('externalReferences=EXT-1&externalReferences=EXT-2', $history[0]['request']->getUri()->getQuery());
  }

  public function testBaseUrlPathPrefixIsKept(): void
  {
    $guzzle = $this->createMockGuzzleClient([$this->createJsonResponse(200, ['id' => 'case-1'])], $history);
    $config = new Config('id', 'secret', 'https://stage.example.com/hylaw-proxy/', null, 10.0, null, $guzzle);
    $authenticator = $this->createMock(AuthenticatorInterface::class);
    $authenticator->method('getAccessToken')->willReturn(new AccessToken('token'));

    (new Client($config, $authenticator, $guzzle))->cases->get('case-1');

    $this->assertSame('https://stage.example.com/hylaw-proxy/v1/cases/case-1', (string) $history[0]['request']->getUri());
  }

  public function testBuildQueryNormalizesValues(): void
  {
    $query = HttpClient::buildQuery([
      'scope' => ['case', 'matter'],
      'since' => new DateTimeImmutable('2026-01-01T00:00:00+00:00'),
      'flag' => true,
      'skip' => null,
    ]);

    $this->assertSame('scope=case&scope=matter&since=2026-01-01T00%3A00%3A00%2B00%3A00&flag=true', $query);
  }

  public function testIdempotencyKeyIsSentAsHeader(): void
  {
    $client = $this->createClientWithMockResponses([
      $this->createJsonResponse(201, ['id' => 'sc-1'], null, [], ['Idempotent-Replayed' => 'true']),
    ], $history);

    $result = $client->serviceCalls->create(['inquiryType' => 'contract'], ['idempotencyKey' => 'sc-4711']);

    $request = $history[0]['request'];
    $this->assertSame('sc-4711', $request->getHeaderLine('Idempotency-Key'));
    $this->assertTrue($result->isIdempotentReplay());
  }

  public function testInvalidIdempotencyKeyIsRejectedClientSide(): void
  {
    $client = $this->createClientWithMockResponses([], $history);

    $this->expectException(InvalidArgumentException::class);
    $client->cases->create([], ['idempotencyKey' => 'has space']);
  }

  public function testRequestIdFallsBackToHeader(): void
  {
    $client = $this->createClientWithMockResponses([
      new Response(404, ['X-Request-Id' => 'aaaaaaaa-bbbb-4ccc-8ddd-eeeeeeeeeeee']),
    ], $history);

    try {
      $client->cases->get('missing');
      $this->fail('Expected NotFoundException was not thrown');
    } catch (NotFoundException $e) {
      $this->assertSame('aaaaaaaa-bbbb-4ccc-8ddd-eeeeeeeeeeee', $e->getRequestId());
    }
  }

  /**
   * @return array<string, array{int, class-string}>
   */
  public static function statusCodeProvider(): array
  {
    return [
      '403 insufficient scope' => [403, ForbiddenException::class],
      '410 resource deleted' => [410, GoneException::class],
    ];
  }

  /**
   * @dataProvider statusCodeProvider
   * @param class-string $exceptionClass
   */
  #[\PHPUnit\Framework\Attributes\DataProvider('statusCodeProvider')]
  public function testStatusCodesMapToExceptions(int $statusCode, string $exceptionClass): void
  {
    $client = $this->createClientWithMockResponses([
      $this->createJsonResponse($statusCode, null, ['code' => 'error', 'message' => 'Error']),
    ], $history);

    $this->expectException($exceptionClass);
    $client->cases->create(['case' => []], ['idempotencyKey' => 'case-1']);
  }

  public function testUnauthorizedResponseRefreshesTokenAndRetriesOnce(): void
  {
    $authenticator = $this->createMock(AuthenticatorInterface::class);
    $authenticator->method('getAccessToken')->willReturn(new AccessToken('stale-token'));
    $authenticator->expects($this->once())->method('refreshAccessToken')->willReturn(new AccessToken('fresh-token'));

    $client = $this->createClientWithMockResponses([
      $this->createJsonResponse(401, null, ['code' => 'unauthorized', 'message' => 'Unauthorized']),
      $this->createJsonResponse(200, ['id' => 'case-1']),
    ], $history, $authenticator);

    $result = $client->cases->get('case-1');

    $this->assertSame('case-1', $result->id);
    $this->assertCount(2, $history);
    $this->assertSame('Bearer stale-token', $history[0]['request']->getHeaderLine('Authorization'));
    $this->assertSame('Bearer fresh-token', $history[1]['request']->getHeaderLine('Authorization'));
  }
}
