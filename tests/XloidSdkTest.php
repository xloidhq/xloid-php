<?php

declare(strict_types=1);

namespace Xloid\Sdk\Tests;

use PHPUnit\Framework\TestCase;
use Xloid\Sdk\Pkce;
use Xloid\Sdk\WebhookVerifier;
use Xloid\Sdk\XloidAuth;

final class XloidSdkTest extends TestCase
{
    public function testPkceGenerationAndAuthorizeUrl(): void
    {
        $pkce = Pkce::generate();
        $this->assertSame('S256', $pkce['code_challenge_method']);
        $this->assertGreaterThanOrEqual(43, strlen($pkce['code_verifier']));

        $auth = new XloidAuth('xld_sso_demo', 'https://partner.example.com/callback');
        $url = $auth->getAuthorizationUrl($pkce['code_challenge'], $pkce['state']);

        $this->assertStringStartsWith('https://accounts.xloid.com/oauth/authorize?', $url);
        $this->assertStringContainsString('client_id=xld_sso_demo', $url);
        $this->assertStringContainsString('code_challenge_method=S256', $url);
    }

    public function testWebhookSignatureVerification(): void
    {
        $secret = 'whsec_php_test';
        $ts = (string) time();
        $body = '{"event":"ping"}';
        $sig = hash_hmac('sha256', $ts . '.' . $body, $secret);

        $this->assertTrue(WebhookVerifier::verify($secret, $ts, $body, $sig));
        $this->assertFalse(WebhookVerifier::verify($secret, $ts, $body, str_repeat('0', 64)));
    }
}
