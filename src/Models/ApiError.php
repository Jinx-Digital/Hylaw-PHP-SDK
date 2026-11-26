<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Models;

final class ApiError
{
  private string $code;
  private string $message;
  /** @var array<string, mixed>|null */
  private ?array $details;

  /**
   * @param array<string, mixed>|null $details
   */
  public function __construct(string $code, string $message, ?array $details = null)
  {
    $this->code = $code;
    $this->message = $message;
    $this->details = $details;
  }

  /**
   * @param array<string, mixed> $payload
   */
  public static function fromArray(array $payload): self
  {
    return new self(
      (string) ($payload['code'] ?? ''),
      (string) ($payload['message'] ?? ''),
      true === is_array($payload['details'] ?? null) ? $payload['details'] : null
    );
  }

  /**
   * Fixed error code such as matter_not_found; fall back to the HTTP status when unknown.
   */
  public function getCode(): string
  {
    return $this->code;
  }

  public function getMessage(): string
  {
    return $this->message;
  }

  /**
   * @return array<string, mixed>|null
   */
  public function getDetails(): ?array
  {
    return $this->details;
  }

  /**
   * Request validation issues (400 validation_failed), each with field and code.
   *
   * @return array<array{location: string, field: string, code: string, message: string, details?: array<string, mixed>}>
   */
  public function getIssues(): array
  {
    return $this->details['issues'] ?? [];
  }

  /**
   * @return array<string, mixed>
   */
  public function toArray(): array
  {
    return [
      'code' => $this->code,
      'message' => $this->message,
      'details' => $this->details,
    ];
  }
}
