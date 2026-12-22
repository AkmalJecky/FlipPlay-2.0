<?php

namespace App\Services;

use App\Models\JwtBlacklist;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Str;
use RuntimeException;

class JwtService
{
    private string $secret;
    private int $ttlMinutes;
    private string $issuer;

    public function __construct()
    {
        $this->secret = (string) config('jwt.secret');
        $this->ttlMinutes = (int) config('jwt.ttl', 60);
        $this->issuer = (string) config('jwt.issuer', 'http://localhost:8000');
    }

    /**
     * Generate a signed HS256 JWT token for the given user.
     *
     * @return array{access_token: string, token_type: string, expires_in: int}
     */
    public function generateToken(User $user): array
    {
        $issuedAt = time();
        $ttlSeconds = $this->ttlMinutes * 60;
        $expiresAt = $issuedAt + $ttlSeconds;

        $header = [
            'alg' => 'HS256',
            'typ' => 'JWT',
        ];

        $payload = [
            'iss'   => $this->issuer,
            'sub'   => $user->id,
            'name'  => $user->name,
            'email' => $user->email,
            'role'  => $user->role ?? User::ROLE_USER,
            'jti'   => (string) Str::uuid(),
            'iat'   => $issuedAt,
            'exp'   => $expiresAt,
        ];

        $encodedHeader = $this->base64UrlEncode(json_encode($header, JSON_THROW_ON_ERROR));
        $encodedPayload = $this->base64UrlEncode(json_encode($payload, JSON_THROW_ON_ERROR));

        $signingInput = "{$encodedHeader}.{$encodedPayload}";
        $signature = hash_hmac('sha256', $signingInput, $this->secret, true);
        $encodedSignature = $this->base64UrlEncode($signature);

        return [
            'access_token' => "{$signingInput}.{$encodedSignature}",
            'token_type'   => 'Bearer',
            'expires_in'   => $ttlSeconds,
        ];
    }

    /**
     * Decode, verify signature, check expiration, and check revocation blacklist.
     *
     * @return array<string, mixed>
     * @throws RuntimeException
     */
    public function decodeAndVerify(string $token): array
    {
        $parts = explode('.', trim($token));
        if (count($parts) !== 3) {
            throw new RuntimeException('Malformed JWT token.');
        }

        [$encodedHeader, $encodedPayload, $encodedSignature] = $parts;

        $header = json_decode($this->base64UrlDecode($encodedHeader), true);
        $payload = json_decode($this->base64UrlDecode($encodedPayload), true);

        if (!is_array($header) || !is_array($payload)) {
            throw new RuntimeException('Invalid JWT encoding.');
        }

        if (($header['alg'] ?? null) !== 'HS256' || ($header['typ'] ?? null) !== 'JWT') {
            throw new RuntimeException('Unsupported JWT algorithm or type.');
        }

        $expectedSignature = $this->base64UrlEncode(
            hash_hmac('sha256', "{$encodedHeader}.{$encodedPayload}", $this->secret, true)
        );

        if (!hash_equals($expectedSignature, $encodedSignature)) {
            throw new RuntimeException('Invalid token signature.');
        }

        if (!isset($payload['exp']) || !is_numeric($payload['exp']) || (int) $payload['exp'] <= time()) {
            throw new RuntimeException('Token has expired.');
        }

        if (empty($payload['sub']) || empty($payload['jti'])) {
            throw new RuntimeException('Token payload is missing required claims.');
        }

        if (JwtBlacklist::where('jti', $payload['jti'])->exists()) {
            throw new RuntimeException('Token has been revoked (logged out).');
        }

        return $payload;
    }

    /**
     * Revoke a token by adding its JTI to the blacklist until expiration.
     */
    public function revokeToken(string $token): void
    {
        $payload = $this->decodeAndVerify($token);

        JwtBlacklist::updateOrCreate(
            ['jti' => $payload['jti']],
            [
                'user_id'    => $payload['sub'] ?? null,
                'expires_at' => Carbon::createFromTimestamp((int) $payload['exp']),
            ]
        );
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($data, '-_', '+/'), true);
        if ($decoded === false) {
            throw new RuntimeException('Invalid base64url segment in JWT.');
        }

        return $decoded;
    }
}
