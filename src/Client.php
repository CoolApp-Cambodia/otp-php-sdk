<?php
declare(strict_types=1);

namespace CoolApp\Otp;

final class Client
{
    public function __construct(
        private readonly string $keyId,
        #[\SensitiveParameter] private readonly string $secret,
        private readonly string $baseUrl = 'https://otp.coolapp.com.kh',
    ) {
        if (trim($keyId) === '' || str_contains($keyId, ':') || trim($secret) === '') {
            throw new \InvalidArgumentException('A Verify key ID and secret are required.');
        }
        if (!preg_match('~\A(?:https://[a-zA-Z0-9.-]+|http://(?:localhost|127\.0\.0\.1))(?::[0-9]{1,5})?/?\z~D', $baseUrl)) {
            throw new \InvalidArgumentException('Supply an HTTPS origin or a local development origin.');
        }
    }

    public function sendOtp(string $to, ?string $idempotencyKey = null, string $channel = 'auto'): array
    {
        $body = ['to' => $to, 'channel' => $channel];
        if ($idempotencyKey !== null) {
            $body['idempotency_key'] = $idempotencyKey;
        }
        return $this->post('verifications', $body, 'id');
    }

    /** Bind the ID to a server-side challenge and consume approval only once. */
    public function verifyOtp(string $verificationId, string $code): array
    {
        if (!preg_match('/\A[0-9]{6}\z/', $code)) {
            throw new \InvalidArgumentException('Expected six digits.');
        }
        $result = $this->post('verification-checks', [
            'verification_id' => $verificationId,
            'code' => $code,
        ], 'verification_id');
        if ($result['verification_id'] !== $verificationId) {
            throw new \UnexpectedValueException('Verification ID mismatch.');
        }
        return $result;
    }

    private function post(string $path, array $body, string $idField): array
    {
        $curl = curl_init(rtrim($this->baseUrl, '/') . '/verify/v1/' . $path);
        curl_setopt_array($curl, [
            CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
            CURLOPT_USERPWD => $this->keyId . ':' . $this->secret,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_POSTFIELDS => json_encode($body, JSON_THROW_ON_ERROR),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
        ]);
        $raw = curl_exec($curl);
        if ($raw === false) {
            throw new \RuntimeException('Verify request failed, cURL error ' . curl_errno($curl));
        }
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $data = json_decode($raw, true);
        if ($status < 200 || $status >= 300) {
            throw new ApiException($status, is_array($data) ? $data : []);
        }
        if (!is_string($data[$idField] ?? null) || !is_string($data['status'] ?? null)) {
            throw new \UnexpectedValueException('Invalid Verify response.');
        }
        return $data;
    }
}
