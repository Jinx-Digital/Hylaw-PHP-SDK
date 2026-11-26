<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Exceptions;

use Jinx\HyLaw\Models\ApiError;
use Throwable;

class ApiException extends HylawException
{
  private int $statusCode;
  private ?string $requestId;
  /** @var array<ApiError> */
  private array $errors;
  private ?string $rawResponse;

  /**
   * @param array<ApiError> $errors
   */
  public function __construct(
    string $message,
    int $statusCode = 0,
    ?string $requestId = null,
    array $errors = [],
    ?string $rawResponse = null,
    ?Throwable $previous = null
  ) {
    parent::__construct($message, $statusCode, $previous);
    $this->statusCode = $statusCode;
    $this->requestId = $requestId;
    $this->errors = $errors;
    $this->rawResponse = $rawResponse;
  }

  public function getStatusCode(): int
  {
    return $this->statusCode;
  }

  public function getRequestId(): ?string
  {
    return $this->requestId;
  }

  /**
   * @return array<ApiError>
   */
  public function getErrors(): array
  {
    return $this->errors;
  }

  public function getFirstError(): ?ApiError
  {
    if (true === empty($this->errors)) {
      return null;
    }

    return $this->errors[0];
  }

  public function getRawResponse(): ?string
  {
    return $this->rawResponse;
  }
}
