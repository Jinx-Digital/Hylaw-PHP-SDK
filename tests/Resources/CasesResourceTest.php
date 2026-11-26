<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Tests\Resources;

use Jinx\HyLaw\Tests\TestCase;

final class CasesResourceTest extends TestCase
{
  public function testCreateCase(): void
  {
    $caseData = [
      'case' => [
        'channel' => 'portal',
        'reporter' => 'policyholder',
        'classification' => ['domain' => 'employment'],
        'attributes' => [],
        'claims' => [],
      ],
      'policyHolder' => [
        'policyNo' => 'POL-999',
      ],
    ];

    $responseData = ['caseId' => 'case-1234'];
    $response = $this->createJsonResponse(201, $responseData);
    $client = $this->createClientWithMockResponses([$response]);

    $result = $client->cases->create($caseData);

    $this->assertTrue($result->isSuccess());
    $this->assertSame(201, $result->getStatusCode());
    $this->assertSame($responseData, $result->getData());
    $this->assertSame('case-1234', $result->getData('caseId'));
    $this->assertSame('case-1234', $result->caseId);
  }

  public function testListCases(): void
  {
    $responseData = [
      'cases' => [
        ['id' => 'case-1', 'caseReference' => 'REF-1'],
        ['id' => 'case-2', 'caseReference' => 'REF-2'],
      ],
    ];

    $response = $this->createJsonResponse(200, $responseData);
    $client = $this->createClientWithMockResponses([$response]);

    $result = $client->cases->list(['page' => 1, 'perPage' => 10]);

    $this->assertTrue($result->isSuccess());
    $this->assertSame($responseData, $result->getData());
  }

  public function testGetCase(): void
  {
    $responseData = ['id' => 'case-1234', 'channel' => 'portal'];
    $response = $this->createJsonResponse(200, $responseData);
    $client = $this->createClientWithMockResponses([$response]);

    $result = $client->cases->get('case-1234');

    $this->assertTrue($result->isSuccess());
    $this->assertSame($responseData, $result->getData());
    $this->assertSame('portal', $result->getData('channel'));
  }

  public function testGetCaseWithSteeringInclude(): void
  {
    $client = $this->createClientWithMockResponses([$this->createJsonResponse(200, ['case' => ['id' => 'case-1234']])], $history);

    $client->cases->get('case-1234', ['include' => 'steering']);

    $this->assertSame('/v1/cases/case-1234', $history[0]['request']->getUri()->getPath());
    $this->assertSame('include=steering', $history[0]['request']->getUri()->getQuery());
  }

  public function testUpdateCase(): void
  {
    $updateData = ['case' => ['reporter' => 'broker']];
    $responseData = ['id' => 'case-1234', 'reporter' => 'broker'];
    $response = $this->createJsonResponse(200, $responseData);
    $client = $this->createClientWithMockResponses([$response]);

    $result = $client->cases->update('case-1234', $updateData);

    $this->assertTrue($result->isSuccess());
    $this->assertSame($responseData, $result->getData());
  }

  public function testCreateClaim(): void
  {
    $claimData = [
      'date' => '2026-08-27',
      'referenceNumber' => 'CLAIM-1',
    ];
    $responseData = ['claimId' => 'claim-999'];
    $response = $this->createJsonResponse(201, $responseData);
    $client = $this->createClientWithMockResponses([$response]);

    $result = $client->cases->createClaim('case-1234', $claimData);

    $this->assertTrue($result->isSuccess());
    $this->assertSame(201, $result->getStatusCode());
    $this->assertSame($responseData, $result->getData());
    $this->assertSame('claim-999', $result->claimId);
  }
}
