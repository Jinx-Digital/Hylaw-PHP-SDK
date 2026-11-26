<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Tests;

use Jinx\HyLaw\Exceptions\ApiException;
use Jinx\HyLaw\Exceptions\ConflictException;
use Jinx\HyLaw\Exceptions\NotFoundException;
use Jinx\HyLaw\Exceptions\ServiceUnavailableException;
use Jinx\HyLaw\Exceptions\ValidationException;

final class ExceptionsTest extends TestCase
{
  public function testValidationExceptionOn400(): void
  {
    $response = $this->createJsonResponse(400, null, [
      'code' => 'validation_failed',
      'message' => 'Validation error',
      'details' => [
        'issues' => [['field' => 'channel', 'code' => 'required']],
      ],
    ]);

    $client = $this->createClientWithMockResponses([$response]);

    try {
      $client->cases->create([]);
      $this->fail('Expected ValidationException was not thrown');
    } catch (ValidationException $e) {
      $this->assertSame(400, $e->getStatusCode());
      $this->assertSame('11111111-2222-3333-4444-555555555555', $e->getRequestId());
      $this->assertCount(1, $e->getErrors());
      $this->assertSame('Validation error', $e->getErrors()[0]->getMessage());
      $this->assertSame('validation_failed', $e->getFirstError()?->getCode());
      $this->assertSame([['field' => 'channel', 'code' => 'required']], $e->getFirstError()?->getIssues());
    }
  }

  public function testNotFoundExceptionOn404(): void
  {
    $response = $this->createJsonResponse(404, null, [
      'code' => 'case_not_found',
      'message' => 'Case not found',
    ]);

    $client = $this->createClientWithMockResponses([$response]);

    $this->expectException(NotFoundException::class);
    $client->cases->get('non-existent-id');
  }

  public function testConflictExceptionOn409(): void
  {
    $response = $this->createJsonResponse(409, null, [
      'code' => 'matter_not_steerable',
      'message' => 'Matter is no longer steerable',
    ]);

    $client = $this->createClientWithMockResponses([$response]);

    $this->expectException(ConflictException::class);
    $client->matters->update('matter-1', ['classification' => []]);
  }

  public function testServiceUnavailableExceptionOn503(): void
  {
    $response = $this->createJsonResponse(503, null, [
      'code' => 'service_unavailable',
      'message' => 'Case intake is not configured',
    ]);

    $client = $this->createClientWithMockResponses([$response]);

    $this->expectException(ServiceUnavailableException::class);
    $client->cases->create([]);
  }
}
