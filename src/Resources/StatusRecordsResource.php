<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Resources;

use Jinx\HyLaw\Http\ApiResponse;

class StatusRecordsResource extends AbstractResource
{
  /**
   * List status records, optionally filtered by external references.
   *
   * @param array<string>|array<string, mixed> $filterOrExternalReferences
   * @param array<string, mixed> $options
   */
  public function list(array $filterOrExternalReferences = [], array $options = []): ApiResponse
  {
    $query = [];
    if (false === empty($filterOrExternalReferences)) {
      if (isset($filterOrExternalReferences['externalReferences'])) {
        $query = $filterOrExternalReferences;
      } elseif (true === array_is_list($filterOrExternalReferences)) {
        $query['externalReferences'] = $filterOrExternalReferences;
      } else {
        $query = $filterOrExternalReferences;
      }
    }

    return $this->httpClient->get('/v1/status-records', $query, $options);
  }
}
