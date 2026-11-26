<?php

declare(strict_types=1);

require_once 'vendor/autoload.php';

use Jinx\HyLaw\Client;
use Jinx\HyLaw\Environment;

// Client initialisieren
$client = Client::create(
  clientId: 'YOUR_CLIENT_ID',
  clientSecret: 'YOUR_CLIENT_SECRET',
  baseUrl: Environment::staging('YOUR_TENANT')
);

// Klassifizierungs-Dimensionen abrufen
$response = $client->classification->getDimensions();
$dimensions = $response->getData()['dimensions'];

echo "Gefundene Dimensionen: " . count($dimensions) . PHP_EOL;