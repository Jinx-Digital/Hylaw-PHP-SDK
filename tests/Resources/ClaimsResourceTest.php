<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Tests\Resources;

use Jinx\HyLaw\Tests\TestCase;

final class ClaimsResourceTest extends TestCase
{
  public function testGetClaim(): void
  {
    $responseData = ['id' => 'claim-123', 'date' => '2026-08-27'];
    $response = $this->createJsonResponse(200, $responseData);
    $client = $this->createClientWithMockResponses([$response]);

    $result = $client->claims->get('claim-123');

    $this->assertTrue($result->isSuccess());
    $this->assertSame($responseData, $result->getData());
    $this->assertSame('claim-123', $result->getData('id'));
  }

  public function testUpdateClaim(): void
  {
    $updateData = ['valueOfDispute' => 500000];
    $responseData = ['id' => 'claim-123', 'valueOfDispute' => 500000];
    $response = $this->createJsonResponse(200, $responseData);
    $client = $this->createClientWithMockResponses([$response]);

    $result = $client->claims->update('claim-123', $updateData);

    $this->assertTrue($result->isSuccess());
    $this->assertSame($responseData, $result->getData());
  }

  public function testCreateMatter(): void
  {
    $matterData = [
      'classification' => ['topic' => 'termination'],
      'attributes' => [],
    ];
    $responseData = ['matterId' => 'matter-456'];
    $response = $this->createJsonResponse(201, $responseData);
    $client = $this->createClientWithMockResponses([$response]);

    $result = $client->claims->createMatter('claim-123', $matterData);

    $this->assertTrue($result->isSuccess());
    $this->assertSame(201, $result->getStatusCode());
    $this->assertSame($responseData, $result->getData());
    $this->assertSame('matter-456', $result->matterId);
  }
}
