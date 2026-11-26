# HyLaw PHP SDK

Ein modernes, vollständig typisiertes PHP SDK für die **HyLaw API** unter Verwendung von Guzzle HTTP und OAuth 2.1 (Client Credentials).

Namespace: `Jinx\HyLaw`

---

## Inhaltsverzeichnis

- [Voraussetzungen](#voraussetzungen)
- [Installation](#installation)
- [Schnellstart](#schnellstart)
- [Konfiguration & Umgebungen](#konfiguration--umgebungen)
- [Authentifizierung](#authentifizierung)
- [Ressourcen & Endpunkte](#ressourcen--endpunkte)
  - [Klassifizierung (`$client->classification`)](#1-klassifizierung)
  - [Fälle (`$client->cases`)](#2-fälle-cases)
  - [Ansprüche (`$client->claims`)](#3-ansprüche-claims)
  - [Matters & Steuerungen (`$client->matters`)](#4-matters--steuerungsentscheidungen)
  - [Service Calls (`$client->serviceCalls`)](#5-service-calls)
  - [Status Records (`$client->statusRecords`)](#6-status-records)
- [Fehlerbehandlung](#fehlerbehandlung)
- [Tests](#tests)

---

## Voraussetzungen

- **PHP**: 8.1, 8.2, 8.3 oder 8.4
- **Composer**
- `ext-json`

---

## Installation

```bash
composer require jinx/hylaw-php-sdk
```

---

## Schnellstart

```php
<?php

declare(strict_types=1);

require_once 'vendor/autoload.php';

use Jinx\HyLaw\Client;
use Jinx\HyLaw\Environment;

// Client initialisieren
$client = Client::create(
  clientId: 'YOUR_CLIENT_ID',
  clientSecret: 'YOUR_CLIENT_SECRET',
  baseUrl: Environment::production('YOUR_TENANT') // oder Environment::staging('YOUR_TENANT'), Environment::LOCAL
);

// Klassifizierungs-Dimensionen abrufen
$response = $client->classification->getDimensions();
$dimensions = $response->getData()['dimensions'];

echo "Gefundene Dimensionen: " . count($dimensions) . PHP_EOL;
```

---

## Konfiguration & Umgebungen

Der Client kann flexibel über ein `Config`-Objekt oder ein Array konfiguriert werden:

```php
use Jinx\HyLaw\Client;
use Jinx\HyLaw\Config;
use Jinx\HyLaw\Environment;

$config = new Config(
  clientId: 'YOUR_CLIENT_ID',
  clientSecret: 'YOUR_CLIENT_SECRET',
  baseUrl: Environment::staging('YOUR_TENANT'),
  scope: 'cases:read cases:write partners:read audit:read',
  timeout: 45.0,
  customHeaders: [
    'X-Custom-Header' => 'Value',
  ]
);

$client = new Client($config);
```

### Verfügbare Umgebungen

Jeder Mandant hat eigene Hosts (`{tenant}.api.hylaw.de`):

- `Environment::production('tenant')` -> `https://tenant.api.hylaw.de`
- `Environment::staging('tenant')` -> `https://tenant.api.staging.hylaw.de`
- `Environment::LOCAL` -> `http://localhost:8000`

`Environment::STAGING` (`https://api.staging.hylaw.de`) und `Environment::PRODUCTION` sind veraltet. Die alte Staging-Adresse antwortet nur noch bis zum 1. November 2026.

---

## Authentifizierung

Die Authentifizierung erfolgt automatisch über den **OAuth 2.1 Client Credentials Flow** (`POST /oauth2/token`).

- `client_id` und `client_secret` werden ausschließlich als HTTP-Basic-Header gesendet (`client_secret_basic`); Formularfelder lehnt der Endpoint mit `400 invalid_client` ab.
- Access Tokens (Laufzeit 900 s) werden automatisch im Arbeitsspeicher (`InMemoryTokenCache`) zwischengespeichert und kurz vor Ablauf automatisch erneuert. Antwortet die API mit `401`, holt das SDK einmalig ein neues Token und wiederholt den Request.
- `$client->revokeToken()` widerruft das aktuelle Token (`POST /oauth2/revoke`).
- Sie können ein eigenes Caching implementieren (z. B. Redis / PSR-16 / PSR-6), indem Sie `TokenCacheInterface` implementieren.

```php
use Jinx\HyLaw\Auth\TokenCacheInterface;
use Jinx\HyLaw\Auth\AccessToken;

class RedisTokenCache implements TokenCacheInterface
{
  public function get(string $key): ?AccessToken { /* ... */ }
  public function set(string $key, AccessToken $token): void { /* ... */ }
  public function delete(string $key): void { /* ... */ }
}
```

---

## Ressourcen & Endpunkte

Ressourcen können direkt und schlank per Property-Zugriff (z. B. `$client->cases->...`) oder Methoden-Aufruf (`$client->cases()->...`) aufgerufen werden.

Alle API-Antworten werden als `ApiResponse` zurückgegeben:
- `$response->getData()`: Die gesamten Nutzdaten (`data`)
- `$response->getData('caseId')`: Einzelner Key (inkl. Dot-Notation wie `$response->getData('details.sub.title')`)
- `$response->getData(['caseId', 'status'])`: Mehrere Keys als assoziatives Array
- `$response['caseId']`: ArrayAccess-Zugriff
- `$response->caseId`: Magic Property-Zugriff
- `$response->getMeta()`: Metadaten (`timestamp`, `requestId`)
- `$response->getRequestId()`: Eindeutige UUID des Requests (aus `meta`, sonst aus dem Header `X-Request-Id`)
- `$response->getHeader('Name')` / `$response->isIdempotentReplay()`: Response-Header
- `$response->getStatusCode()`: HTTP-Statuscode

---

### 1. Klassifizierung

```php
// Klassifizierungs-Dimensionen und Werte abrufen
$response = $client->classification->getDimensions();
$dimensions = $response->getData('dimensions');

// Gefiltert: nur Dimensionen bestimmter Ebenen oder Keys (Listen werden als ?scope=case&scope=matter gesendet)
$matterDimensions = $client->classification->getDimensions(['scope' => ['matter']]);
```

---

### 2. Fälle (`$client->cases`)

```php
// Neuen Fall anlegen
$caseResponse = $client->cases->create([
  'case' => [
    'channel' => 'portal',
    'reporter' => 'policyholder',
    'classification' => [
      'conflictDomain' => 'labor',
    ],
    'attributes' => [
      'coverage' => 'full',
    ],
    'claims' => [],
  ],
  'policyHolder' => [
    'policyNo' => 'POL-123456',
    'firstName' => 'Max',
    'lastName' => 'Mustermann',
    'emails' => ['max@example.com'],
  ],
]);

// Flexible Möglichkeiten zum Auslesen der Daten:
$caseId = $caseResponse->getData('caseId') ?? $caseResponse->getData('id');
// oder mehrere Felder auf einmal:
$info = $caseResponse->getData(['caseId', 'status']);
// oder direkt:
$caseId = $caseResponse->caseId;

// Fälle auflisten (inkl. Filter & Paginierung)
$listResponse = $client->cases->list([
  'page' => 1,
  'perPage' => 20,
  'caseReference' => 'REF-001',
]);

// Einzelnen Fall abrufen (mit aktueller Steuerung je Anliegen)
$case = $client->cases->get($caseId, ['include' => 'steering']);

// Fall aktualisieren
$client->cases->update($caseId, [
  'case' => [
    'reporter' => 'broker',
  ],
]);

// Claim zu einem Fall hinzufügen
$claimResponse = $client->cases->createClaim($caseId, [
  'date' => '2026-08-27',
  'referenceNumber' => 'CLAIM-2026-01',
  'valueOfDispute' => 100000,
  'attributes' => [],
]);
```

---

### 3. Ansprüche (`$client->claims`)

```php
// Claim per ID abrufen
$claim = $client->claims->get('CLAIM_ID');

// Claim aktualisieren
$client->claims->update('CLAIM_ID', [
  'valueOfDispute' => 150000,
]);

// Matter zu einem Claim hinzufügen
$matterResponse = $client->claims->createMatter('CLAIM_ID', [
  'classification' => [
    'topic' => 'termination',
  ],
  'attributes' => [],
]);
```

---

### 4. Matters & Steuerungsentscheidungen

```php
// Matter abrufen
$matter = $client->matters->get('MATTER_ID');

// Matter aktualisieren
$client->matters->update('MATTER_ID', [
  'classification' => [
    'topic' => 'severance_payment',
  ],
]);

// Steuerungsentscheidung erfassen (POST /v1/matters/{matterId}/steerings/{steeringId}/selection)
$decisionResponse = $client->matters->decideSteering('MATTER_ID', 'STEERING_ID', [
  // Lösung benennen; doi (Double-Opt-in) ist Pflicht. null statt Objekt = Ablehnung.
  'selection' => [
    'solution' => 'Arbeits-KLU',
    'doi' => true,
  ],
  'reasons' => [],
]);

// Status Record erfassen (Freitexte im Klartext, max. 4.000 Zeichen je Feld)
$statusResponse = $client->matters->recordStatusRecord('MATTER_ID', [
  'steeringId' => 'STEERING_ID',
  'outcome' => 'resolved',
  'reportedBy' => 'Dr. Julia Vogt',
  'dateOfConsultation' => '2026-08-27T14:30:00.000Z',
  'resolutionMethod' => 'settlement',
  'cost' => 12000,
  'caseSummary' => 'Zusammenfassung des Streitfalls...',
  'caseOutcomeDescription' => 'Erfolgreich abgeschlossen mit Vergleich.',
], ['idempotencyKey' => 'STATUS-RECORD-UUID']);

// Alle Steuerungen eines Matters (neueste zuerst, inkl. Folgesteuerungen)
$steerings = $client->matters->listSteerings('MATTER_ID');

// Erlaubte Werte für eine Meldung (resolutionMethods, substantiveResults)
$options = $client->matters->getStatusRecordOptions('MATTER_ID');

// Rückruf buchen (Slots vorher abfragen)
$slots = $client->callbackSlots->list();
$client->matters->createCallbackRequest('MATTER_ID', [
  'slot' => ['date' => '2026-10-12', 'from' => '10:00'],
  'concern' => 'follow_up_steering', // coverage_check | follow_up_steering | pal | handed_back
], ['idempotencyKey' => 'CALLBACK-UUID']);

// Status Records für ein Matter abrufen
$records = $client->matters->listStatusRecords('MATTER_ID');
```

---

### Anfragen sicher wiederholen (Idempotency-Key)

Die anlegenden Endpunkte (`cases->create`, `cases->createClaim`, `claims->createMatter`, `matters->recordStatusRecord`, `serviceCalls->create`) werten den Header `Idempotency-Key` aus. Das SDK setzt ihn über die Option `idempotencyKey`:

```php
$response = $client->cases->create($caseData, ['idempotencyKey' => 'c8f6b0d2-...']);

if ($response->isIdempotentReplay()) {
  // Fall existierte bereits (Header Idempotent-Replayed: true), nichts wurde neu angelegt
}
```

Ein Schlüssel gilt 24 Stunden. Gleicher Schlüssel mit anderem Body: `ConflictException` (409). Ressource inzwischen gelöscht: `GoneException` (410).

---

### Eigener Zugang (`$client->me`)

```php
// Wer bin ich, für welchen Partner handle ich, welche Berechtigungen gelten?
$me = $client->me->get();
```

---

### 5. Service Calls

```php
// Service Call anlegen
$scResponse = $client->serviceCalls->create([
  'inquiryType' => 'initial_consultation',
  'policyNo' => 'POL-998877',
  'fullName' => 'Erika Musterfrau',
  'emails' => ['erika@example.com'],
  'phoneNumbers' => ['+491701234567'],
  'cost' => 15000,
]);

$serviceCallId = $scResponse->getData()['id'];

// Service Calls auflisten
$serviceCalls = $client->serviceCalls->list([
  'page' => 1,
  'perPage' => 50,
]);

// Service Call abrufen
$sc = $client->serviceCalls->get($serviceCallId);

// Kosten eines Service Calls nacherfassen (null löscht einen falsch erfassten Wert)
$client->serviceCalls->updateCost($serviceCallId, 18000);
```

---

### 6. Status Records

```php
// Status Records global oder nach externen Referenzen abrufen
$allRecords = $client->statusRecords->list(['EXT-100', 'EXT-200']);
```

---

## Fehlerbehandlung

Das SDK wirft bei Fehlern strukturierte Exceptions:

| Exception | HTTP Status | Beschreibung |
|-----------|-------------|--------------|
| `ValidationException` | `400` | Ungültige Anfrage, Code `validation_failed`, Einzelfehler in `getIssues()` |
| `AuthenticationException` | `401` | Ungültige Zugangsdaten / OAuth2-Fehler |
| `ForbiddenException` | `403` | Kein Zugriff / `insufficient_scope` |
| `NotFoundException` | `404` | Ressource nicht gefunden |
| `ConflictException` | `409` | Zustand des Datensatzes erlaubt die Anfrage nicht (z. B. Matter nicht mehr steuerbar, Idempotency-Key mit anderem Body) |
| `GoneException` | `410` | Per Idempotency-Key angelegte Ressource wurde gelöscht |
| `ServiceUnavailableException` | `503` | Case Intake oder Engine nicht konfiguriert |
| `ApiException` | beliebig | Generischer API-Fehler |
| `HylawException` | - | Basis-Exception aller SDK-Fehler |

### Beispiel mit Exception Handling

```php
use Jinx\HyLaw\Exceptions\ValidationException;
use Jinx\HyLaw\Exceptions\NotFoundException;
use Jinx\HyLaw\Exceptions\ApiException;

try {
  $response = $client->cases->create($caseData);
} catch (ValidationException $e) {
  echo "Validierungsfehler (Status {$e->getStatusCode()}): " . $e->getMessage() . PHP_EOL;
  echo "Request ID: " . $e->getRequestId() . PHP_EOL;
  $error = $e->getFirstError(); // die API liefert genau ein Fehlerobjekt
  echo "Code {$error?->getCode()}: {$error?->getMessage()}" . PHP_EOL; // fester Text, z. B. matter_not_found
  foreach ($error?->getIssues() ?? [] as $issue) {
    echo "- {$issue['field']}: {$issue['code']}" . PHP_EOL;
  }
} catch (NotFoundException $e) {
  echo "Nicht gefunden: " . $e->getMessage() . PHP_EOL;
} catch (ApiException $e) {
  echo "API-Fehler [{$e->getStatusCode()}]: " . $e->getMessage() . PHP_EOL;
  echo "Request ID: " . $e->getRequestId() . PHP_EOL;
}
```

---

## Tests

Die gesamte Test-Suite kann mit PHPUnit ausgeführt werden:

```bash
./vendor/bin/phpunit
```

---

## Lizenz

MIT License.
