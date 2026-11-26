<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Tests;

use Jinx\HyLaw\Http\ApiResponse;
use Jinx\HyLaw\Http\ResponseMeta;
use Jinx\HyLaw\Models\ApiError;

final class ApiResponseTest extends TestCase
{
  public function testGetDataWithFullData(): void
  {
    $data = [
      'caseId' => 'case-12345',
      'status' => 'pending',
    ];

    $response = new ApiResponse($data, [], new ResponseMeta(), 200);

    $this->assertSame($data, $response->getData());
    $this->assertTrue($response->isSuccess());
  }

  public function testGetDataSingleKey(): void
  {
    $data = [
      'caseId' => 'case-12345',
      'status' => 'pending',
    ];

    $response = new ApiResponse($data, [], new ResponseMeta(), 200);

    $this->assertSame('case-12345', $response->getData('caseId'));
    $this->assertSame('pending', $response->getData('status'));
  }

  public function testGetDataDotNotationNested(): void
  {
    $data = [
      'user' => [
        'profile' => [
          'name' => 'Max Mustermann',
          'city' => 'Berlin',
        ],
      ],
    ];

    $response = new ApiResponse($data, [], new ResponseMeta(), 200);

    $this->assertSame('Max Mustermann', $response->getData('user.profile.name'));
    $this->assertSame('Berlin', $response->getData('user.profile.city'));
    $this->assertNull($response->getData('user.profile.zip'));
    $this->assertSame('10115', $response->getData('user.profile.zip', '10115'));
  }

  public function testGetDataMultipleKeysArray(): void
  {
    $data = [
      'caseId' => 'case-12345',
      'status' => 'pending',
      'channel' => 'portal',
      'extra' => 'ignored',
    ];

    $response = new ApiResponse($data, [], new ResponseMeta(), 200);

    $subset = $response->getData(['caseId', 'channel', 'missingField']);

    $this->assertSame([
      'caseId' => 'case-12345',
      'channel' => 'portal',
      'missingField' => null,
    ], $subset);

    $subsetWithDefault = $response->getData(['caseId', 'missingField'], 'fallback');
    $this->assertSame([
      'caseId' => 'case-12345',
      'missingField' => 'fallback',
    ], $subsetWithDefault);
  }

  public function testGetDataWithNonArrayPayload(): void
  {
    $response = new ApiResponse('scalar-string', [], new ResponseMeta(), 200);

    $this->assertSame('scalar-string', $response->getData());
    $this->assertNull($response->getData('key'));
    $this->assertSame('fallback', $response->getData('key', 'fallback'));
    $this->assertSame('fallback', $response->getData(['key1', 'key2'], 'fallback'));
  }

  public function testArrayAccessAndMagicProperties(): void
  {
    $data = [
      'caseId' => 'case-12345',
      'status' => 'active',
    ];

    $response = new ApiResponse($data, [], new ResponseMeta(), 200);

    // ArrayAccess
    $this->assertTrue(isset($response['caseId']));
    $this->assertFalse(isset($response['nonExistent']));
    $this->assertSame('case-12345', $response['caseId']);
    $this->assertNull($response['nonExistent']);

    // Modification via ArrayAccess
    $response['newKey'] = 'newValue';
    $this->assertSame('newValue', $response->getData('newKey'));

    unset($response['newKey']);
    $this->assertNull($response->getData('newKey'));

    // Magic Property
    $this->assertSame('case-12345', $response->caseId);
    $this->assertSame('active', $response->status);
    $this->assertNull($response->unknownProperty);
  }

  public function testApiResponseErrorHandling(): void
  {
    $error = new ApiError('validation_failed', 'Bad Request', ['issues' => [['field' => 'name', 'code' => 'required']]]);
    $response = new ApiResponse(null, [$error], new ResponseMeta('2026-08-27T00:00:00Z', 'req-1'), 400, '{"error":"bad"}');

    $this->assertFalse($response->isSuccess());
    $this->assertSame(400, $response->getStatusCode());
    $this->assertSame('req-1', $response->getRequestId());
    $this->assertSame('{"error":"bad"}', $response->getRawBody());
    $this->assertCount(1, $response->getErrors());
    $this->assertSame('Bad Request', $response->getErrors()[0]->getMessage());
    $this->assertSame([['field' => 'name', 'code' => 'required']], $response->getErrors()[0]->getIssues());
  }
}
