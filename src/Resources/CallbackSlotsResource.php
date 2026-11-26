<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Resources;

use Jinx\HyLaw\Http\ApiResponse;

class CallbackSlotsResource extends AbstractResource
{
  /**
   * Bookable callback blocks for the next 30 days (Europe/Berlin), for POST /v1/matters/{matterId}/callback-requests.
   *
   * @param array<string, mixed> $options
   */
  public function list(array $options = []): ApiResponse
  {
    return $this->httpClient->get('/v1/callback-slots', [], $options);
  }
}
