<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Resources;

use Jinx\HyLaw\Http\ApiResponse;

class ClaimsResource extends AbstractResource
{
  /**
   * Get a claim by its ID.
   *
   * @param array<string, mixed> $options
   */
  public function get(string $claimId, array $options = []): ApiResponse
  {
    return $this->httpClient->get("/v1/claims/{$claimId}", [], $options);
  }

  /**
   * Update an existing claim.
   *
   * @param array<string, mixed> $data
   * @param array<string, mixed> $options
   */
  public function update(string $claimId, array $data, array $options = []): ApiResponse
  {
    return $this->httpClient->patch("/v1/claims/{$claimId}", $data, $options);
  }

  /**
   * Add a matter to a claim.
   * Supports `idempotencyKey` in $options (sent as Idempotency-Key header).
   *
   * @param array<string, mixed> $data
   * @param array<string, mixed> $options
   */
  public function createMatter(string $claimId, array $data, array $options = []): ApiResponse
  {
    return $this->httpClient->post("/v1/claims/{$claimId}/matters", $data, $options);
  }
}
