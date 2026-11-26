<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Resources;

use InvalidArgumentException;
use Jinx\HyLaw\Http\ApiResponse;

class MattersResource extends AbstractResource
{
  public const MAX_FREE_TEXT_LENGTH = 4000;

  private const FREE_TEXT_FIELDS = ['caseSummary', 'caseOutcomeDescription'];

  /**
   * Get a matter by its ID.
   *
   * @param array<string, mixed> $options
   */
  public function get(string $matterId, array $options = []): ApiResponse
  {
    return $this->httpClient->get("/v1/matters/{$matterId}", [], $options);
  }

  /**
   * Update an existing matter.
   *
   * @param array<string, mixed> $data
   * @param array<string, mixed> $options
   */
  public function update(string $matterId, array $data, array $options = []): ApiResponse
  {
    return $this->httpClient->patch("/v1/matters/{$matterId}", $data, $options);
  }

  /**
   * List all steering decisions of a matter (newest first): proposals, selections, follow-up steerings.
   *
   * @param array<string, mixed> $options
   */
  public function listSteerings(string $matterId, array $options = []): ApiResponse
  {
    return $this->httpClient->get("/v1/matters/{$matterId}/steerings", [], $options);
  }

  /**
   * Record the decision on a steering proposal.
   * Body: `selection` (required, null = denial, otherwise {solution, doi, partnerId?}) and `reasons`.
   *
   * @param array<string, mixed> $data
   * @param array<string, mixed> $options
   */
  public function decideSteering(string $matterId, string $steeringId, array $data, array $options = []): ApiResponse
  {
    return $this->httpClient->post(
      "/v1/matters/{$matterId}/steerings/{$steeringId}/selection",
      $data,
      $options
    );
  }

  /**
   * Record a status record for a matter.
   * caseSummary and caseOutcomeDescription are sent as plain text (max. 4,000 characters each).
   * Supports `idempotencyKey` in $options.
   *
   * @param array<string, mixed> $data
   * @param array<string, mixed> $options
   */
  public function recordStatusRecord(string $matterId, array $data, array $options = []): ApiResponse
  {
    foreach (self::FREE_TEXT_FIELDS as $field) {
      if (true === isset($data[$field]) && true === is_string($data[$field])) {
        $length = mb_strlen($data[$field], 'UTF-8');
        if ($length > self::MAX_FREE_TEXT_LENGTH) {
          throw new InvalidArgumentException("{$field} exceeds the maximum of ".self::MAX_FREE_TEXT_LENGTH." characters ({$length} given).");
        }
      }
    }

    return $this->httpClient->post(
      "/v1/matters/{$matterId}/status-records",
      $data,
      $options
    );
  }

  /**
   * Allowed values for a status record of this matter: resolutionMethods and substantiveResults.
   * Without $solution the solution selected by the current steering decision is used.
   *
   * @param array<string, mixed> $options
   */
  public function getStatusRecordOptions(string $matterId, ?string $solution = null, array $options = []): ApiResponse
  {
    return $this->httpClient->get(
      "/v1/matters/{$matterId}/status-record-options",
      null !== $solution ? ['solution' => $solution] : [],
      $options
    );
  }

  /**
   * Ask the platform to call the affected person back in a booked slot.
   * Body: slot {date, from}, concern (coverage_check|follow_up_steering|pal|handed_back), phoneNumber?, note?.
   * Supports `idempotencyKey` in $options.
   *
   * @param array<string, mixed> $data
   * @param array<string, mixed> $options
   */
  public function createCallbackRequest(string $matterId, array $data, array $options = []): ApiResponse
  {
    return $this->httpClient->post("/v1/matters/{$matterId}/callback-requests", $data, $options);
  }

  /**
   * Callback requests of this matter created by the caller, newest first.
   *
   * @param array<string, mixed> $options
   */
  public function listCallbackRequests(string $matterId, array $options = []): ApiResponse
  {
    return $this->httpClient->get("/v1/matters/{$matterId}/callback-requests", [], $options);
  }

  /**
   * List status records for a matter.
   *
   * @param array<string, mixed> $options
   */
  public function listStatusRecords(string $matterId, array $options = []): ApiResponse
  {
    return $this->httpClient->get("/v1/matters/{$matterId}/status-records", [], $options);
  }
}
