# CoolApp OTP PHP SDK

CoolApp Co,.LTD. · [www.coolapp.com.kh](https://www.coolapp.com.kh) · [contact@coolapp.com.kh](mailto:contact@coolapp.com.kh)

## Install

Requires PHP 8.2 or later, the PHP cURL extension, and Composer.
Run this in your application's root directory:

```sh
composer require coolapp/otp-php-sdk
```

The package is published on [Packagist](https://packagist.org/packages/coolapp/otp-php-sdk)
from tagged [releases](https://github.com/CoolApp-Cambodia/otp-php-sdk/releases).
To try unreleased changes, use `composer require coolapp/otp-php-sdk:dev-main`.

## Release

Push a tag such as `v0.1.0`. GitHub Actions validates the package and creates a
GitHub release, and Packagist publishes the tag as version 0.1.0. Installed packages
leave out `tests/` and `public/`, so clone the repository to use the local tester.

## Usage

Create a Verify key with SEND_CHECK permissions in the portal. Set COOLAPP_KEY_ID,
COOLAPP_SECRET on the backend. The client defaults to https://otp.coolapp.com.kh.
To override it, pass a third argument with the HTTPS origin without
/verify/v1, or http://127.0.0.1:9095 locally. Keep credentials out of client code and logs.

```php
<?php
declare(strict_types=1);
require __DIR__ . '/vendor/autoload.php';

$client = new CoolApp\Otp\Client(
    getenv('COOLAPP_KEY_ID'),
    getenv('COOLAPP_SECRET')
);

// Send step. Persist the request key before sending and reuse only for retries.
$requestKey = bin2hex(random_bytes(16));
$start = $client->sendOtp('+855000000001', $requestKey);
if ($start['status'] !== 'pending') {
    throw new RuntimeException('Cannot start a new challenge');
}

// Check step. Retrieve the ID from the user's server-side challenge.
$result = $client->verifyOtp($start['id'], '000000');
echo $result['status'];
```

The example uses a reserved test number and fixed string code. With a fresh test
key and the environment configured, set COOLAPP_URL explicitly and run `composer test`. No phone receives a message.
Live delivery uses CoolApp. The optional third send argument accepts auto or coolapp.

## Login safety

An approved ID keeps returning approved even for a different code. A resend
can reuse a pending ID. Bind each ID uniquely to one account, purpose and
session. Never accept an ID supplied by a browser. Serialize checks for that ID
and atomically consume a pending challenge once before granting access.
Reject reused IDs across sessions. After an ambiguous check timeout, invalidate
the challenge and require a fresh ID.

Responses are associative arrays. Pending checks include attempts_left.
The server allows five attempts in five minutes. Only approved can succeed.
Treat expired, failed, canceled and max_attempts_reached as terminal failures.
A pending send does not confirm delivery.

HTTP failures throw CoolApp\Otp\ApiException with HTTP status in getCode()
and decoded response in response. Transport failures throw RuntimeException.
Malformed codes throw InvalidArgumentException. Keep six-digit codes as strings.

## Local OTP tester

From a local clone of the SDK, run `composer install` and then `php -S 127.0.0.1:8088 -t public`.
Open http://127.0.0.1:8088. The default API origin is https://otp.coolapp.com.kh.
Set COOLAPP_URL before startup to override it. Only use trusted endpoints.

Enter a Verify key ID and secret locally and click **Use API credentials**.
PHP stores these in the server-side session. Disconnect after testing to clear them.
Alternatively, configure COOLAPP_KEY_ID and COOLAPP_SECRET before starting PHP.
Credentials are checked by the API on the first request.

- Live keys send real codes and may incur charges. Enter an international number
  such as +85512345678 and check the six-digit code received in CoolApp.
- Test keys support your own registered number or +855000000001 with code 000000.
- Without credentials the demo runs locally. Try 123456 then 000000.

Start over clears local state without canceling a pending API request.
Keep this tool on loopback.

## Help and issues

Questions and bug reports: [open an issue in OTP-Guide](https://github.com/CoolApp-Cambodia/OTP-Guide/issues/new/choose),
which collects issues for both SDKs, the REST API and the developer guide
([coolapp-cambodia.github.io/OTP-Guide](https://coolapp-cambodia.github.io/OTP-Guide/)).
Never post a key secret, a real code or a customer's phone number. Report security
problems by email to contact@coolapp.com.kh, not in an issue.

CoolApp Support, 24 hours: [chat in CoolApp](https://me.coolapp.chat/#acc/iGmA9VKRRhqQKs4CML2_Sw) or call
078 818 080 (+855 78 818 080).
