<?php

declare(strict_types=1);

namespace Modules\Seo\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * An access token for a Google service account (the JSON key file from Google Cloud), made with
 * a signed JWT (no Google SDK needed). Kept for 50 minutes; Google's tokens last an hour.
 */
final class GoogleServiceAccount
{
    public const SEARCH_CONSOLE_SCOPE = 'https://www.googleapis.com/auth/webmasters.readonly';

    /**
     * @return array{client_email: string, private_key: string, token_uri: string}
     *
     * @throws RuntimeException when the JSON is not a service account key
     */
    public static function parse(string $json): array
    {
        $key = json_decode($json, true);

        if (! is_array($key) || ($key['type'] ?? null) !== 'service_account' || blank($key['client_email'] ?? null) || blank($key['private_key'] ?? null)) {
            throw new RuntimeException('This is not a Google service account key (the JSON file from Google Cloud › IAM › Service accounts › Keys).');
        }

        return [
            'client_email' => (string) $key['client_email'],
            'private_key' => (string) $key['private_key'],
            'token_uri' => (string) ($key['token_uri'] ?? 'https://oauth2.googleapis.com/token'),
        ];
    }

    /** @throws RuntimeException */
    public static function token(string $json, string $scope): string
    {
        $key = self::parse($json);

        return Cache::remember('google-token:'.sha1($key['client_email'].'|'.$scope), now()->addMinutes(50), static function () use ($key, $scope): string {
            $now = time();
            $segments = [
                self::base64(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])),
                self::base64(json_encode(['iss' => $key['client_email'], 'scope' => $scope, 'aud' => $key['token_uri'], 'iat' => $now, 'exp' => $now + 3600])),
            ];

            if (! openssl_sign(implode('.', $segments), $signature, $key['private_key'], OPENSSL_ALGO_SHA256)) {
                throw new RuntimeException('The private key of the service account could not be read.');
            }

            $response = Http::asForm()->timeout(20)->post($key['token_uri'], [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => implode('.', [...$segments, self::base64($signature)]),
            ]);

            $token = $response->json('access_token');

            if (! $response->successful() || ! is_string($token)) {
                throw new RuntimeException('Google refused the service account: '.($response->json('error_description') ?? $response->json('error') ?? $response->status()));
            }

            return $token;
        });
    }

    private static function base64(string|false $data): string
    {
        return rtrim(strtr(base64_encode((string) $data), '+/', '-_'), '=');
    }
}
