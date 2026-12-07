# xloid/sdk (PHP)

Official PHP 8.1+ SDK for **Login with Xloid (OAuth 2.0 / OIDC + PKCE)** and **Xloid Public APIs (`apis.xloid.com`)**.

## Installation

```bash
composer require xloid/sdk
```

## 1. Login with Xloid (OAuth 2.0 + PKCE)

```php
<?php
use Xloid\Sdk\Pkce;
use Xloid\Sdk\XloidAuth;

$auth = new XloidAuth(
    clientId: $_ENV['XLOID_OIDC_CLIENT_ID'],
    redirectUri: 'https://yourapp.com/auth/xloid/callback',
);

// Step 1: Redirect user to Xloid Accounts
$pkce = Pkce::generate();
$_SESSION['xloid_verifier'] = $pkce['code_verifier'];
$_SESSION['xloid_state'] = $pkce['state'];
$url = $auth->getAuthorizationUrl($pkce['code_challenge'], $pkce['state']);

// Step 2: Callback
$tokens = $auth->exchangeCode($_GET['code'], $_SESSION['xloid_verifier']);
$profile = $auth->getUserInfo($tokens['access_token']);
```

## 2. Xloid Public APIs Client

```php
<?php
use Xloid\Sdk\XloidClient;

$xloid = new XloidClient(
    clientId: $_ENV['XLOID_CLIENT_ID'],
    clientSecret: $_ENV['XLOID_CLIENT_SECRET'],
);

$ping = $xloid->ping();
$status = $xloid->getSampleStatus();
```

## 3. Webhook Verification

```php
<?php
use Xloid\Sdk\WebhookVerifier;

$valid = WebhookVerifier::verify(
    secret: $_ENV['XLOID_WEBHOOK_SECRET'],
    timestamp: $_SERVER['HTTP_X_TIMESTAMP'] ?? '',
    rawBody: file_get_contents('php://input') ?: '',
    signatureHex: $_SERVER['HTTP_X_SIGNATURE'] ?? '',
);
```

## License
MIT
