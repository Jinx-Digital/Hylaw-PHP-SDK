<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Resources;

use Jinx\HyLaw\Http\ApiResponse;

class ClassificationResource extends AbstractResource
{
  /**
   * Get the classification registry (dimensions + values).
   * Optional filters: `scope` (case|claim|matter, list), `key` (list), `parentValueId`.
   *
   * @param array<string, mixed> $query
   * @param array<string, mixed> $options
   */
  public function getDimensions(array $query = [], array $options = []): ApiResponse
  {
    return $this->httpClient->get('/v1/classification/dimensions', $query, $options);
  }

  /**
   * Alias for getDimensions().
   *
   * @param array<string, mixed> $query
   * @param array<string, mixed> $options
   */
  public function all(array $query = [], array $options = []): ApiResponse
  {
    return $this->getDimensions($query, $options);
  }
}
