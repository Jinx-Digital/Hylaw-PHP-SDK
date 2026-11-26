<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Models;

final class DimensionModel
{
  private string $id;
  private string $key;
  private string $label;
  private int $ordinal;
  private string $scope;
  private bool $isRequired;
  private ?string $parentDimensionKey;
  /** @var array<array<string, mixed>> */
  private array $values;

  /**
   * @param array<array<string, mixed>> $values
   */
  public function __construct(
    string $id,
    string $key,
    string $label,
    int $ordinal,
    string $scope,
    bool $isRequired = false,
    ?string $parentDimensionKey = null,
    array $values = []
  ) {
    $this->id = $id;
    $this->key = $key;
    $this->label = $label;
    $this->ordinal = $ordinal;
    $this->scope = $scope;
    $this->isRequired = $isRequired;
    $this->parentDimensionKey = $parentDimensionKey;
    $this->values = $values;
  }

  /**
   * @param array<string, mixed> $payload
   */
  public static function fromArray(array $payload): self
  {
    return new self(
      (string) ($payload['id'] ?? ''),
      (string) ($payload['key'] ?? ''),
      (string) ($payload['label'] ?? ''),
      (int) ($payload['ordinal'] ?? 0),
      (string) ($payload['scope'] ?? 'case'),
      (bool) ($payload['isRequired'] ?? false),
      isset($payload['parentDimensionKey']) ? (string) $payload['parentDimensionKey'] : null,
      (array) ($payload['values'] ?? [])
    );
  }

  public function getId(): string
  {
    return $this->id;
  }

  public function getKey(): string
  {
    return $this->key;
  }

  public function getLabel(): string
  {
    return $this->label;
  }

  public function getOrdinal(): int
  {
    return $this->ordinal;
  }

  public function getScope(): string
  {
    return $this->scope;
  }

  public function isRequired(): bool
  {
    return $this->isRequired;
  }

  public function getParentDimensionKey(): ?string
  {
    return $this->parentDimensionKey;
  }

  /**
   * @return array<array<string, mixed>>
   */
  public function getValues(): array
  {
    return $this->values;
  }
}
