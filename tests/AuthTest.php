<?php

declare(strict_types=1);

namespace Jinx\HyLaw\Tests;

use GuzzleHttp\Psr7\Response;
use Jinx\HyLaw\Auth\AccessToken;
use Jinx\HyLaw\Auth\InMemoryTokenCache;
use Jinx\HyLaw\Auth\OAuth2Authenticator;
use Jinx\HyLaw\Config;
use Jinx\HyLaw\Exceptions\AuthenticationException;

final class AuthTest extends TestCase
{
  public function testAccessTokenProperties(): void
  {
    $token = new AccessToken('xyz123', 'Bearer', 3600, 'cases:read');

    $this->assertSame('xyz123', $token->getToken());
    $this->assertSame('Bearer', $token->getTokenType());
    $this->assertSame('cases:read', $token->getScope());
    $this->assertSame('Bearer xyz123', $token->getAuthorizationHeaderValue());
    $this->assertFalse($token->isExpired());
  }

  public function testAccessTokenExpiry(): void
  {
    $expiredToken = new AccessToken('xyz123', 'Bearer', -10);
    $this->assertTrue($expiredToken->isExpired());
  }

  public function testInMemoryTokenCache(): void
  {
    $cache = new InMemoryTokenCache();
    $token = new AccessToken('valid-token', 'Bearer', 3600);

    $this->assertNull($cache->get('key1'));
    $cache->set('key1', $token);
    $this->assertSame($token, $cache->get('key1'));

    $cache->delete('key1');
    $this->assertNull($cache->get('key1'));

    $expiredToken = new AccessToken('expired-token', 'Bearer', -10);
    $cache->set('key2', $expiredToken);
    $this->assertNull($cache->get('key2'));
  }

  public function testOAuth2AuthenticatorSuccess(): void
  {
    $tokenResponse = new Response(200, ['Content-Type' => 'application/json'], (string) json_encode([
      'access_token' => 'oauth-token-123',
      'token_type' => 'Bearer',
      'expires_in' => 3600,
      'scope' => 'cases:read cases:write',
    ]));

    $guzzle = $this->createMockGuzzleClient([$tokenResponse]);
    $config = new Config('client-id', 'client-secret', 'https://tenant.api.hylaw.de', 'cases:read cases:write', 30.0, null, $guzzle);
    $authenticator = new OAuth2Authenticator($config, $guzzle);

    $token = $authenticator->getAccessToken();
    $this->assertSame('oauth-token-123', $token->getToken());
    $this->assertSame('Bearer', $token->getTokenType());
    $this->assertSame('cases:read cases:write', $token->getScope());

    // Second call should return cached token without requesting guzzle again
    $cachedToken = $authenticator->getAccessToken();
    $this->assertSame('oauth-token-123', $cachedToken->getToken());
  }

  public function testTokenRequestUsesBasicAuthWithoutCredentialsInBody(): void
  {
    $tokenResponse = new Response(200, ['Content-Type' => 'application/json'], (string) json_encode([
      'access_token' => 'oauth-token-123',
      'token_type' => 'Bearer',
      'expires_in' => 900,
    ]));

    $guzzle = $this->createMockGuzzleClient([$tokenResponse], $history);
    $config = new Config('client-id', 'client-secret', 'https://tenant.api.staging.hylaw.de', null, 30.0, null, $guzzle);
    (new OAuth2Authenticator($config, $guzzle))->getAccessToken();

    $request = $history[0]['request'];
    $this->assertSame('/oauth2/token', $request->getUri()->getPath());
    $this->assertSame('Basic '.base64_encode('client-id:client-secret'), $request->getHeaderLine('Authorization'));
    $this->assertSame('grant_type=client_credentials', (string) $request->getBody());
  }

  public function testRevokeAccessTokenPostsTokenAndClearsCache(): void
  {
    $tokenResponse = new Response(200, ['Content-Type' => 'application/json'], (string) json_encode([
      'access_token' => 'oauth-token-123',
      'expires_in' => 900,
    ]));

    $guzzle = $this->createMockGuzzleClient([$tokenResponse, new Response(200)], $history);
    $config = new Config('client-id', 'client-secret', 'https://tenant.api.staging.hylaw.de', null, 30.0, null, $guzzle);
    $authenticator = new OAuth2Authenticator($config, $guzzle);
    $authenticator->getAccessToken();

    $authenticator->revokeAccessToken();

    $request = $history[1]['request'];
    $this->assertSame('/oauth2/revoke', $request->getUri()->getPath());
    $this->assertSame('Basic '.base64_encode('client-id:client-secret'), $request->getHeaderLine('Authorization'));
    $this->assertSame('token=oauth-token-123', (string) $request->getBody());
    $this->assertCount(0, array_filter([$config->getTokenCache()->get('hylaw_token_'.md5('client-id_'))]));
  }

  public function testNonJsonTokenResponseIncludesBodySnippet(): void
  {
    $guzzle = $this->createMockGuzzleClient([new Response(403, ['Content-Type' => 'text/html'], '<html><body>Access denied by firewall</body></html>')]);
    $config = new Config('client-id', 'client-secret', 'https://tenant.api.staging.hylaw.de', null, 30.0, null, $guzzle);

    $this->expectException(AuthenticationException::class);
    $this->expectExceptionMessage('HTTP 403): Access denied by firewall');
    (new OAuth2Authenticator($config, $guzzle))->refreshAccessToken();
  }

  public function testEnvelopeErrorFromProxyIsReadable(): void
  {
    $body = (string) json_encode([
      'data' => null,
      'error' => ['code' => 'proxy_upstream_failed', 'message' => 'HyLaw proxy: upstream request failed', 'details' => ['reason' => 'Connection reset by peer']],
      'meta' => null,
    ]);
    $guzzle = $this->createMockGuzzleClient([new Response(502, ['Content-Type' => 'application/json'], $body)]);
    $config = new Config('client-id', 'client-secret', 'https://stage.example.com/hylaw-proxy', null, 30.0, null, $guzzle);

    $this->expectException(AuthenticationException::class);
    $this->expectExceptionMessage('OAuth2 authentication failed (HTTP 502): HyLaw proxy: upstream request failed ({"reason":"Connection reset by peer"})');
    (new OAuth2Authenticator($config, $guzzle))->refreshAccessToken();
  }

  public function testOAuth2AuthenticatorFailureThrowsAuthenticationException(): void
  {
    $errorResponse = new Response(401, ['Content-Type' => 'application/json'], (string) json_encode([
      'error' => 'invalid_client',
      'error_description' => 'Client authentication failed',
    ]));

    $guzzle = $this->createMockGuzzleClient([$errorResponse]);
    $config = new Config('bad-id', 'bad-secret', 'https://tenant.api.hylaw.de', null, 30.0, null, $guzzle);
    $authenticator = new OAuth2Authenticator($config, $guzzle);

    $this->expectException(AuthenticationException::class);
    $this->expectExceptionMessage('invalid_client');
    $authenticator->refreshAccessToken();
  }
}
