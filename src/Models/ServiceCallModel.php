<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Models;

final class ServiceCallModel
{
  private ?string $id;
  private string $inquiryType;
  private ?string $policyNo;
  private ?string $externalReference;
  private ?string $fullName;
  /** @var array<string> */
  private array $emails;
  /** @var array<string> */
  private array $phoneNumbers;
  private ?int $cost;
  private ?string $createdAt;
  private ?string $recordedByPartnerId;

  /**
   * @param array<string> $emails
   * @param array<string> $phoneNumbers
   */
  public function __construct(
    string $inquiryType,
    ?string $policyNo = null,
    ?string $externalReference = null,
    ?string $fullName = null,
    array $emails = [],
    array $phoneNumbers = [],
    ?int $cost = null,
    ?string $id = null,
    ?string $createdAt = null,
    ?string $recordedByPartnerId = null
  ) {
    $this->inquiryType = $inquiryType;
    $this->policyNo = $policyNo;
    $this->externalReference = $externalReference;
    $this->fullName = $fullName;
    $this->emails = $emails;
    $this->phoneNumbers = $phoneNumbers;
    $this->cost = $cost;
    $this->id = $id;
    $this->createdAt = $createdAt;
    $this->recordedByPartnerId = $recordedByPartnerId;
  }

  /**
   * @param array<string, mixed> $payload
   */
  public static function fromArray(array $payload): self
  {
    return new self(
      (string) ($payload['inquiryType'] ?? ''),
      isset($payload['policyNo']) ? (string) $payload['policyNo'] : null,
      isset($payload['externalReference']) ? (string) $payload['externalReference'] : null,
      isset($payload['fullName']) ? (string) $payload['fullName'] : null,
      (array) ($payload['emails'] ?? []),
      (array) ($payload['phoneNumbers'] ?? []),
      isset($payload['cost']) ? (int) $payload['cost'] : null,
      isset($payload['id']) ? (string) $payload['id'] : null,
      isset($payload['createdAt']) ? (string) $payload['createdAt'] : null,
      isset($payload['recordedByPartnerId']) ? (string) $payload['recordedByPartnerId'] : null
    );
  }

  /**
   * @return array<string, mixed>
   */
  public function toArray(): array
  {
    $data = [
      'inquiryType' => $this->inquiryType,
    ];

    if (null !== $this->policyNo) {
      $data['policyNo'] = $this->policyNo;
    }
    if (null !== $this->externalReference) {
      $data['externalReference'] = $this->externalReference;
    }
    if (null !== $this->fullName) {
      $data['fullName'] = $this->fullName;
    }
    if (false === empty($this->emails)) {
      $data['emails'] = $this->emails;
    }
    if (false === empty($this->phoneNumbers)) {
      $data['phoneNumbers'] = $this->phoneNumbers;
    }
    if (null !== $this->cost) {
      $data['cost'] = $this->cost;
    }
    if (null !== $this->id) {
      $data['id'] = $this->id;
    }

    return $data;
  }

  public function getRecordedByPartnerId(): ?string
  {
    return $this->recordedByPartnerId;
  }

  public function getId(): ?string
  {
    return $this->id;
  }

  public function getInquiryType(): string
  {
    return $this->inquiryType;
  }

  public function getPolicyNo(): ?string
  {
    return $this->policyNo;
  }

  public function getExternalReference(): ?string
  {
    return $this->externalReference;
  }

  public function getFullName(): ?string
  {
    return $this->fullName;
  }

  /**
   * @return array<string>
   */
  public function getEmails(): array
  {
    return $this->emails;
  }

  /**
   * @return array<string>
   */
  public function getPhoneNumbers(): array
  {
    return $this->phoneNumbers;
  }

  public function getCost(): ?int
  {
    return $this->cost;
  }

  public function getCreatedAt(): ?string
  {
    return $this->createdAt;
  }
}
