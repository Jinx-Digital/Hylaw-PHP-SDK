<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Resources;

use Jinx\HyLaw\Http\ApiResponse;

class ServiceCallsResource extends AbstractResource
{
  /**
   * Record a service call.
   * Supports `idempotencyKey` in $options (sent as Idempotency-Key header).
   *
   * @param array<string, mixed> $data
   * @param array<string, mixed> $options
   */
  public function create(array $data, array $options = []): ApiResponse
  {
    return $this->httpClient->post('/v1/service-calls', $data, $options);
  }

  /**
   * List service calls with optional pagination.
   *
   * @param array<string, mixed> $query
   * @param array<string, mixed> $options
   */
  public function list(array $query = [], array $options = []): ApiResponse
  {
    return $this->httpClient->get('/v1/service-calls', $query, $options);
  }

  /**
   * Get a service call by its ID.
   *
   * @param array<string, mixed> $options
   */
  public function get(string $serviceCallId, array $options = []): ApiResponse
  {
    return $this->httpClient->get("/v1/service-calls/{$serviceCallId}", [], $options);
  }

  /**
   * Retrofit the cost of a service call (EUR cents). null clears a wrongly recorded value.
   *
   * @param array<string, mixed> $options
   */
  public function updateCost(string $serviceCallId, ?int $cost, array $options = []): ApiResponse
  {
    return $this->httpClient->patch("/v1/service-calls/{$serviceCallId}", [
      'cost' => $cost,
    ], $options);
  }
}
