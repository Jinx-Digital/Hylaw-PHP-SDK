<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Tests\Resources;

use Jinx\HyLaw\Resources\CallbackSlotsResource;
use Jinx\HyLaw\Resources\MeResource;
use Jinx\HyLaw\Tests\TestCase;

final class CallbacksAndMeTest extends TestCase
{
  public function testMe(): void
  {
    $client = $this->createClientWithMockResponses([$this->createJsonResponse(200, ['kind' => 'client', 'partner' => ['id' => 'p-1']])], $history);

    $this->assertInstanceOf(MeResource::class, $client->me);
    $result = $client->me->get();

    $this->assertSame('/v1/me', $history[0]['request']->getUri()->getPath());
    $this->assertSame('p-1', $result->getData('partner.id'));
  }

  public function testCallbackSlots(): void
  {
    $client = $this->createClientWithMockResponses([$this->createJsonResponse(200, ['timeZone' => 'Europe/Berlin', 'days' => []])], $history);

    $this->assertInstanceOf(CallbackSlotsResource::class, $client->callbackSlots);
    $result = $client->callbackSlots->list();

    $this->assertSame('/v1/callback-slots', $history[0]['request']->getUri()->getPath());
    $this->assertSame('Europe/Berlin', $result->timeZone);
  }

  public function testStatusRecordOptionsWithSolution(): void
  {
    $client = $this->createClientWithMockResponses([
      $this->createJsonResponse(200, ['matterId' => 'm-1', 'resolutionMethods' => ['settlement'], 'substantiveResults' => []]),
      $this->createJsonResponse(200, ['matterId' => 'm-1', 'resolutionMethods' => [], 'substantiveResults' => []]),
    ], $history);

    $client->matters->getStatusRecordOptions('m-1');
    $client->matters->getStatusRecordOptions('m-1', 'Arbeits-KLU');

    $this->assertSame('/v1/matters/m-1/status-record-options', $history[0]['request']->getUri()->getPath());
    $this->assertSame('', $history[0]['request']->getUri()->getQuery());
    $this->assertSame('solution=Arbeits-KLU', $history[1]['request']->getUri()->getQuery());
  }

  public function testCreateAndListCallbackRequests(): void
  {
    $client = $this->createClientWithMockResponses([
      $this->createJsonResponse(201, ['id' => 'cb-1', 'delivery' => 'pending']),
      $this->createJsonResponse(200, [['id' => 'cb-1']]),
    ], $history);

    $data = ['slot' => ['date' => '2026-10-12', 'from' => '10:00'], 'concern' => 'follow_up_steering'];
    $result = $client->matters->createCallbackRequest('m-1', $data, ['idempotencyKey' => 'cb-m-1']);
    $client->matters->listCallbackRequests('m-1');

    $this->assertSame('cb-1', $result->id);
    $this->assertSame('POST', $history[0]['request']->getMethod());
    $this->assertSame('/v1/matters/m-1/callback-requests', $history[0]['request']->getUri()->getPath());
    $this->assertSame('cb-m-1', $history[0]['request']->getHeaderLine('Idempotency-Key'));
    $this->assertSame($data, json_decode((string) $history[0]['request']->getBody(), true));
    $this->assertSame('GET', $history[1]['request']->getMethod());
  }
}
