<?php
declare(strict_types=1);

use CoolApp\Otp\Client;
use CoolApp\Otp\ApiException;

require dirname(__DIR__) . '/vendor/autoload.php';

function check(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

$key = (string) getenv('COOLAPP_KEY_ID');
check(str_starts_with($key, 'VK_test_'), 'Use a test key.');
$client = new Client($key, (string) getenv('COOLAPP_SECRET'), (string) getenv('COOLAPP_URL'));
$nonce = bin2hex(random_bytes(16));
$start = $client->sendOtp('+855000000001', $nonce);
$id = $start['id'];
check($start['status'] === 'pending', 'Expected pending');
check($client->sendOtp('+855000000001', $nonce)['id'] === $id, 'Retry changed ID');
$wrong = $client->verifyOtp($id, '123456');
check($wrong['status'] === 'pending' && $wrong['attempts_left'] === 4, 'Wrong code handling');
check($client->verifyOtp($id, '000000')['status'] === 'approved', 'Approval failed');
check($client->verifyOtp($id, '123456')['status'] === 'approved', 'Terminal status behavior changed');
try {
    $client->sendOtp('invalid');
    throw new RuntimeException('Expected HTTP 400');
} catch (ApiException $e) {
    check($e->getCode() === 400, 'Unexpected HTTP error');
}
echo "OTP integration passed\n";
