<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Models;

final class Pagination
{
  private int $page;
  private int $perPage;
  private ?int $total;
  private ?int $totalPages;

  public function __construct(int $page = 1, int $perPage = 20, ?int $total = null, ?int $totalPages = null)
  {
    $this->page = $page;
    $this->perPage = $perPage;
    $this->total = $total;
    $this->totalPages = $totalPages;
  }

  /**
   * @param array<string, mixed> $payload
   */
  public static function fromArray(array $payload): self
  {
    return new self(
      (int) ($payload['page'] ?? 1),
      (int) ($payload['perPage'] ?? $payload['per_page'] ?? 20),
      isset($payload['total']) ? (int) $payload['total'] : null,
      isset($payload['totalPages']) || isset($payload['total_pages']) ? (int) ($payload['totalPages'] ?? $payload['total_pages']) : null
    );
  }

  public function getPage(): int
  {
    return $this->page;
  }

  public function getPerPage(): int
  {
    return $this->perPage;
  }

  public function getTotal(): ?int
  {
    return $this->total;
  }

  public function getTotalPages(): ?int
  {
    return $this->totalPages;
  }
}
