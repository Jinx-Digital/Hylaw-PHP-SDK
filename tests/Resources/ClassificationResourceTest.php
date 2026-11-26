<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Tests\Resources;

use Jinx\HyLaw\Tests\TestCase;

final class ClassificationResourceTest extends TestCase
{
  public function testGetDimensions(): void
  {
    $mockDimensions = [
      'dimensions' => [
        [
          'id' => '00000000-0000-0000-0000-000000000001',
          'key' => 'conflictDomain',
          'label' => 'Konfliktdomäne',
          'ordinal' => 1,
          'scope' => 'case',
          'isRequired' => true,
          'parentDimensionKey' => null,
          'values' => [
            ['id' => '00000000-0000-0000-0000-000000000002', 'key' => 'labor', 'label' => 'Arbeitsrecht'],
          ],
        ],
      ],
    ];

    $response = $this->createJsonResponse(200, $mockDimensions);
    $client = $this->createClientWithMockResponses([$response]);

    $result = $client->classification->getDimensions();

    $this->assertTrue($result->isSuccess());
    $this->assertSame(200, $result->getStatusCode());
    $this->assertSame($mockDimensions, $result->getData());
    $this->assertCount(1, $result->getData('dimensions'));
    $this->assertSame('11111111-2222-3333-4444-555555555555', $result->getRequestId());
  }
}
