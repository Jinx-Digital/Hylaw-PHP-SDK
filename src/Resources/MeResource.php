<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Resources;

use Jinx\HyLaw\Http\ApiResponse;

class MeResource extends AbstractResource
{
  /**
   * Who the caller is, which partner it acts for and which permissions are effective (GET /v1/me).
   *
   * @param array<string, mixed> $options
   */
  public function get(array $options = []): ApiResponse
  {
    return $this->httpClient->get('/v1/me', [], $options);
  }
}
