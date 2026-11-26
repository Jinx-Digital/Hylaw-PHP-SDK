<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Http;

final class ResponseMeta
{
  private ?string $timestamp;
  private ?string $requestId;
  /** @var array<string, mixed> */
  private array $rawMeta;

  /**
   * @param array<string, mixed> $rawMeta
   */
  public function __construct(?string $timestamp = null, ?string $requestId = null, array $rawMeta = [])
  {
    $this->timestamp = $timestamp;
    $this->requestId = $requestId;
    $this->rawMeta = $rawMeta;
  }

  /**
   * @param array<string, mixed> $payload
   */
  public static function fromArray(array $payload): self
  {
    $timestamp = isset($payload['timestamp']) ? (string) $payload['timestamp'] : null;
    $requestId = isset($payload['requestId']) ? (string) $payload['requestId'] : null;

    return new self($timestamp, $requestId, $payload);
  }

  public function getTimestamp(): ?string
  {
    return $this->timestamp;
  }

  public function getRequestId(): ?string
  {
    return $this->requestId;
  }

  /**
   * @return array<string, mixed>
   */
  public function toArray(): array
  {
    return $this->rawMeta;
  }
}
