<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Tests\Resources;

use Jinx\HyLaw\Tests\TestCase;

final class MattersResourceTest extends TestCase
{
  public function testGetMatter(): void
  {
    $responseData = ['id' => 'matter-123', 'status' => 'pending'];
    $response = $this->createJsonResponse(200, $responseData);
    $client = $this->createClientWithMockResponses([$response]);

    $result = $client->matters->get('matter-123');

    $this->assertTrue($result->isSuccess());
    $this->assertSame($responseData, $result->getData());
    $this->assertSame('pending', $result->status);
  }

  public function testUpdateMatter(): void
  {
    $updateData = ['classification' => ['topic' => 'severance']];
    $responseData = ['id' => 'matter-123', 'classification' => ['topic' => 'severance']];
    $response = $this->createJsonResponse(200, $responseData);
    $client = $this->createClientWithMockResponses([$response]);

    $result = $client->matters->update('matter-123', $updateData);

    $this->assertTrue($result->isSuccess());
    $this->assertSame($responseData, $result->getData());
  }

  public function testDecideSteering(): void
  {
    $decisionData = [
      'selection' => ['solution' => 'Arbeits-KLU', 'doi' => true],
      'reasons' => [],
    ];
    $responseData = ['status' => 'decided', 'selectedPartner' => 'partner_abc'];
    $response = $this->createJsonResponse(200, $responseData);
    $client = $this->createClientWithMockResponses([$response]);

    $result = $client->matters->decideSteering('matter-123', 'steering-789', $decisionData);

    $this->assertTrue($result->isSuccess());
    $this->assertSame($responseData, $result->getData());
    $this->assertSame('partner_abc', $result->selectedPartner);
  }

  public function testRecordStatusRecordSendsFreeTextAsPlainText(): void
  {
    $recordResponse = $this->createJsonResponse(201, ['id' => 'status-111', 'outcome' => 'resolved']);
    $client = $this->createClientWithMockResponses([$recordResponse], $history);

    $statusData = [
      'steeringId' => 'b1c2d3e4-f5a6-4b7c-8d9e-0f1a2b3c4d5e',
      'outcome' => 'resolved',
      'reportedBy' => 'Dr. Julia Vogt',
      'resolutionMethod' => 'settlement',
      'caseSummary' => 'Kündigung nach 12 Jahren Betriebszugehörigkeit.',
    ];

    $result = $client->matters->recordStatusRecord('matter-123', $statusData, ['idempotencyKey' => 'status-record-1']);

    $this->assertTrue($result->isSuccess());
    $this->assertSame(201, $result->getStatusCode());
    $this->assertCount(1, $history);

    $request = $history[0]['request'];
    $this->assertSame('/v1/matters/matter-123/status-records', $request->getUri()->getPath());
    $this->assertSame('status-record-1', $request->getHeaderLine('Idempotency-Key'));
    $this->assertSame($statusData, json_decode((string) $request->getBody(), true));
  }

  public function testRecordStatusRecordRejectsTooLongFreeText(): void
  {
    $client = $this->createClientWithMockResponses([], $history);

    $this->expectException(\InvalidArgumentException::class);
    $client->matters->recordStatusRecord('matter-123', [
      'steeringId' => 'b1c2d3e4-f5a6-4b7c-8d9e-0f1a2b3c4d5e',
      'outcome' => 'in_progress',
      'reportedBy' => 'Dr. Julia Vogt',
      'caseOutcomeDescription' => str_repeat('ä', 4001),
    ]);
  }

  public function testRecordStatusRecordAcceptsMaxLengthFreeText(): void
  {
    $client = $this->createClientWithMockResponses([$this->createJsonResponse(201, ['id' => 'status-1'])], $history);

    $result = $client->matters->recordStatusRecord('matter-123', [
      'steeringId' => 'b1c2d3e4-f5a6-4b7c-8d9e-0f1a2b3c4d5e',
      'outcome' => 'in_progress',
      'reportedBy' => 'Dr. Julia Vogt',
      'caseSummary' => str_repeat('ä', 4000),
    ]);

    $this->assertTrue($result->isSuccess());
  }

  public function testListSteerings(): void
  {
    $steerings = [
      ['id' => 'steering-2', 'status' => 'proposed', 'proposedSteerings' => [['solution' => 'Arbeits-ZMB', 'kind' => 'routing_followup']]],
      ['id' => 'steering-1', 'status' => 'selected', 'selectedSolution' => 'Arbeits-KLU'],
    ];
    $client = $this->createClientWithMockResponses([$this->createJsonResponse(200, $steerings)], $history);

    $result = $client->matters->listSteerings('matter-123');

    $this->assertSame('/v1/matters/matter-123/steerings', $history[0]['request']->getUri()->getPath());
    $this->assertSame('selected', $result->getData()[1]['status']);
  }

  public function testListStatusRecordsForMatter(): void
  {
    $responseData = [
      'statusRecords' => [
        ['id' => 'status-1'],
        ['id' => 'status-2'],
      ],
    ];
    $response = $this->createJsonResponse(200, $responseData);
    $client = $this->createClientWithMockResponses([$response]);

    $result = $client->matters->listStatusRecords('matter-123');

    $this->assertTrue($result->isSuccess());
    $this->assertSame($responseData, $result->getData());
    $this->assertCount(2, $result->getData('statusRecords'));
  }
}
