<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Tests\Resources;

use Jinx\HyLaw\Tests\TestCase;

final class ServiceCallsResourceTest extends TestCase
{
  public function testCreateServiceCall(): void
  {
    $serviceCallData = [
      'inquiryType' => 'initial_advice',
      'policyNo' => 'POL-12345',
      'fullName' => 'Max Mustermann',
      'emails' => ['max@example.com'],
      'phoneNumbers' => ['+49123456789'],
      'cost' => 15000,
    ];
    $responseData = ['id' => 'sc-123', 'inquiryType' => 'initial_advice'];
    $response = $this->createJsonResponse(201, $responseData);
    $client = $this->createClientWithMockResponses([$response]);

    $result = $client->serviceCalls->create($serviceCallData);

    $this->assertTrue($result->isSuccess());
    $this->assertSame(201, $result->getStatusCode());
    $this->assertSame($responseData, $result->getData());
    $this->assertSame('sc-123', $result->id);
    $this->assertSame('initial_advice', $result->getData('inquiryType'));
  }

  public function testListServiceCalls(): void
  {
    $responseData = [
      'serviceCalls' => [
        ['id' => 'sc-1', 'inquiryType' => 'initial_advice'],
        ['id' => 'sc-2', 'inquiryType' => 'document_check'],
      ],
    ];
    $response = $this->createJsonResponse(200, $responseData);
    $client = $this->createClientWithMockResponses([$response]);

    $result = $client->serviceCalls->list(['page' => 1, 'perPage' => 10]);

    $this->assertTrue($result->isSuccess());
    $this->assertSame($responseData, $result->getData());
  }

  public function testGetServiceCall(): void
  {
    $responseData = ['id' => 'sc-123', 'cost' => 15000];
    $response = $this->createJsonResponse(200, $responseData);
    $client = $this->createClientWithMockResponses([$response]);

    $result = $client->serviceCalls->get('sc-123');

    $this->assertTrue($result->isSuccess());
    $this->assertSame($responseData, $result->getData());
    $this->assertSame(15000, $result->cost);
  }

  public function testUpdateCost(): void
  {
    $responseData = ['id' => 'sc-123', 'cost' => 20000];
    $response = $this->createJsonResponse(200, $responseData);
    $client = $this->createClientWithMockResponses([$response]);

    $result = $client->serviceCalls->updateCost('sc-123', 20000);

    $this->assertTrue($result->isSuccess());
    $this->assertSame($responseData, $result->getData());
    $this->assertSame(20000, $result->getData('cost'));
  }
}
