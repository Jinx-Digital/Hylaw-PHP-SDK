<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Resources;

use Jinx\HyLaw\Http\ApiResponse;

class CasesResource extends AbstractResource
{
  /**
   * Create a new case.
   * Supports `idempotencyKey` in $options (sent as Idempotency-Key header).
   *
   * @param array<string, mixed> $data
   * @param array<string, mixed> $options
   */
  public function create(array $data, array $options = []): ApiResponse
  {
    return $this->httpClient->post('/v1/cases', $data, $options);
  }

  /**
   * List cases with optional filters and pagination.
   * Filters: page, perPage, sort, order, q (search), caseReference, referenceNumber, policyNos (list), since (DateTimeInterface|string).
   * Use `include` => 'steering' to get the current steering decision on each matter.
   *
   * @param array<string, mixed> $query
   * @param array<string, mixed> $options
   */
  public function list(array $query = [], array $options = []): ApiResponse
  {
    return $this->httpClient->get('/v1/cases', $query, $options);
  }

  /**
   * Get a case by its ID.
   * Use `include` => 'steering' to get the current steering decision on each matter.
   *
   * @param array<string, mixed> $query
   * @param array<string, mixed> $options
   */
  public function get(string $caseId, array $query = [], array $options = []): ApiResponse
  {
    return $this->httpClient->get("/v1/cases/{$caseId}", $query, $options);
  }

  /**
   * Update an existing case.
   *
   * @param array<string, mixed> $data
   * @param array<string, mixed> $options
   */
  public function update(string $caseId, array $data, array $options = []): ApiResponse
  {
    return $this->httpClient->patch("/v1/cases/{$caseId}", $data, $options);
  }

  /**
   * Add a claim to a case.
   * Supports `idempotencyKey` in $options (sent as Idempotency-Key header).
   *
   * @param array<string, mixed> $data
   * @param array<string, mixed> $options
   */
  public function createClaim(string $caseId, array $data, array $options = []): ApiResponse
  {
    return $this->httpClient->post("/v1/cases/{$caseId}/claims", $data, $options);
  }
}
