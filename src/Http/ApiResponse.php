<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Http;

use ArrayAccess;
use Jinx\HyLaw\Models\ApiError;

/**
 * @implements ArrayAccess<string, mixed>
 */
final class ApiResponse implements ArrayAccess
{
  /** @var mixed */
  private mixed $data;
  /** @var array<ApiError> */
  private array $errors;
  private ResponseMeta $meta;
  private int $statusCode;
  private string $rawBody;
  /** @var array<string, array<string>> */
  private array $headers;

  /**
   * @param mixed $data
   * @param array<ApiError> $errors
   * @param array<string, array<string>> $headers
   */
  public function __construct(
    mixed $data,
    array $errors,
    ResponseMeta $meta,
    int $statusCode,
    string $rawBody = '',
    array $headers = []
  ) {
    $this->data = $data;
    $this->errors = $errors;
    $this->meta = $meta;
    $this->statusCode = $statusCode;
    $this->rawBody = $rawBody;
    $this->headers = array_change_key_case($headers, CASE_LOWER);
  }

  /**
   * @param array<string, mixed> $payload
   * @param array<string, array<string>> $headers
   */
  public static function fromArray(array $payload, int $statusCode, string $rawBody = '', array $headers = []): self
  {
    $data = $payload['data'] ?? null;
    $errors = [];
    $error = $payload['error'] ?? null;
    // shortcut: also reads the old list format (error[0]), drop once HyLaw has switched everywhere
    if (true === is_array($error) && true === array_is_list($error)) {
      $error = $error[0] ?? null;
    }
    if (true === is_array($error)) {
      $errors[] = ApiError::fromArray($error);
    }

    $metaPayload = isset($payload['meta']) && is_array($payload['meta']) ? $payload['meta'] : [];
    $meta = ResponseMeta::fromArray($metaPayload);

    return new self($data, $errors, $meta, $statusCode, $rawBody, $headers);
  }

  public function isSuccess(): bool
  {
    return $this->statusCode >= 200 && $this->statusCode < 300 && 0 === count($this->errors);
  }

  /**
   * Get response data, a specific key, or multiple keys.
   *
   * @param string|array<string>|null $key
   * @param mixed $default
   * @return mixed
   */
  public function getData(string|array|null $key = null, mixed $default = null): mixed
  {
    if (null === $key) {
      return $this->data;
    }

    if (false === is_array($this->data)) {
      return $default;
    }

    if (true === is_string($key)) {
      if (true === str_contains($key, '.')) {
        $segments = explode('.', $key);
        $current = $this->data;
        foreach ($segments as $segment) {
          if (false === is_array($current) || false === array_key_exists($segment, $current)) {
            return $default;
          }
          $current = $current[$segment];
        }
        return $current;
      }

      return true === array_key_exists($key, $this->data) ? $this->data[$key] : $default;
    }

    if (true === is_array($key)) {
      $result = [];
      foreach ($key as $k) {
        if (true === is_string($k)) {
          $result[$k] = $this->getData($k, $default);
        }
      }
      return $result;
    }

    return $default;
  }

  /**
   * @return array<ApiError>
   */
  public function getErrors(): array
  {
    return $this->errors;
  }

  public function getMeta(): ResponseMeta
  {
    return $this->meta;
  }

  /**
   * Request ID from the response meta, falling back to the X-Request-Id header.
   */
  public function getRequestId(): ?string
  {
    return $this->meta->getRequestId() ?? $this->getHeader('X-Request-Id');
  }

  /**
   * First value of a response header (case-insensitive), or null if absent.
   */
  public function getHeader(string $name): ?string
  {
    return $this->headers[strtolower($name)][0] ?? null;
  }

  /**
   * @return array<string, array<string>>
   */
  public function getHeaders(): array
  {
    return $this->headers;
  }

  /**
   * True if the API answered an Idempotency-Key replay with the already created resource.
   */
  public function isIdempotentReplay(): bool
  {
    return 'true' === strtolower((string) $this->getHeader('Idempotent-Replayed'));
  }

  public function getStatusCode(): int
  {
    return $this->statusCode;
  }

  public function getRawBody(): string
  {
    return $this->rawBody;
  }

  public function offsetExists(mixed $offset): bool
  {
    if (false === is_array($this->data) || false === is_string($offset)) {
      return false;
    }

    return true === array_key_exists($offset, $this->data);
  }

  public function offsetGet(mixed $offset): mixed
  {
    if (false === is_string($offset)) {
      return null;
    }

    return $this->getData($offset);
  }

  public function offsetSet(mixed $offset, mixed $value): void
  {
    if (true === is_array($this->data) && null !== $offset) {
      $this->data[$offset] = $value;
    }
  }

  public function offsetUnset(mixed $offset): void
  {
    if (true === is_array($this->data) && null !== $offset) {
      unset($this->data[$offset]);
    }
  }

  public function __get(string $name): mixed
  {
    return $this->getData($name);
  }
}
