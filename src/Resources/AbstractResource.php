<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Resources;

use Jinx\HyLaw\Http\HttpClient;

abstract class AbstractResource
{
  protected HttpClient $httpClient;

  public function __construct(HttpClient $httpClient)
  {
    $this->httpClient = $httpClient;
  }
}
