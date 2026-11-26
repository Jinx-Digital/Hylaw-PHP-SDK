<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Tests\Resources;

use Jinx\HyLaw\Tests\TestCase;

final class StatusRecordsResourceTest extends TestCase
{
  public function testListStatusRecordsWithFilter(): void
  {
    $responseData = [
      'statusRecords' => [
        ['id' => 'sr-1', 'externalReference' => 'EXT-100'],
      ],
    ];
    $response = $this->createJsonResponse(200, $responseData);
    $client = $this->createClientWithMockResponses([$response]);

    $result = $client->statusRecords->list(['EXT-100']);

    $this->assertTrue($result->isSuccess());
    $this->assertSame($responseData, $result->getData());
    $this->assertCount(1, $result->getData('statusRecords'));
  }
}
