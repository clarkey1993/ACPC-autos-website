<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class Turnstile
{
    public const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function accepts(mixed $token, string $action): bool
    {
        if (! config('turnstile.enabled')) {
            return true;
        }

        $secret = (string) config('turnstile.secret_key');
        $host = strtolower(trim((string) config('turnstile.hostname')));
        if (! is_string($token) || $token === '' || strlen($token) > 2048
            || $secret === '' || $host === '' || ! config('turnstile.site_key')) {
            return false;
        }

        try {
            $result = Http::asForm()->connectTimeout(2)->timeout(5)->post(self::VERIFY_URL, [
                'secret' => $secret,
                'response' => $token,
            ]);
        } catch (ConnectionException) {
            return false;
        }

        if (! $result->successful() || $result->json('success') !== true
            || $result->json('hostname') !== $host || $result->json('action') !== $action) {
            return false;
        }

        // Cloudflare redemption can be eventually consistent. Claim the token
        // locally before saving or sending anything, using the shared app cache.
        return Cache::add('turnstile:'.hash('sha256', $token), true, 600);
    }
}
