<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * HMAC-SHA256 API Key authentication middleware.
 *
 * Required headers:
 *   X-API-Key-ID    : the public key identifier (e.g. "ek_abc123")
 *   X-Timestamp     : Unix timestamp (seconds) — must be within ±300s of server time
 *   X-Signature     : HMAC-SHA256 signature
 *
 * Signature payload (newline-delimited):
 *   {HTTP_METHOD}\n{PATH}\n{TIMESTAMP}\n{SHA256(RAW_BODY)}
 *
 * Signature = base64(HMAC-SHA256(payload, raw_secret))
 */
class ValidateApiKeySignature
{
    private const TIMESTAMP_TOLERANCE_SECONDS = 300;

    public function handle(Request $request, Closure $next, string $permission = '*'): Response
    {
        $keyId     = $request->header('X-API-Key-ID');
        $timestamp = $request->header('X-Timestamp');
        $signature = $request->header('X-Signature');

        if (!$keyId || !$timestamp || !$signature) {
            return $this->unauthorized('Missing required API key headers: X-API-Key-ID, X-Timestamp, X-Signature.');
        }

        // Replay attack protection — reject stale timestamps
        $serverTime = time();
        $reqTime    = (int) $timestamp;

        if (abs($serverTime - $reqTime) > self::TIMESTAMP_TOLERANCE_SECONDS) {
            return $this->unauthorized('Request timestamp is outside the acceptable window. Check clock sync.');
        }

        $apiKey = ApiKey::where('key_id', $keyId)->first();

        if (!$apiKey || !$apiKey->isUsable()) {
            Log::warning('API key authentication failed — key not found or inactive', [
                'key_id' => $keyId,
                'ip'     => $request->ip(),
            ]);
            return $this->unauthorized('Invalid or inactive API key.');
        }

        if (!$apiKey->hasPermission($permission)) {
            return $this->unauthorized("API key does not have the [{$permission}] permission.");
        }

        // Reconstruct expected signature
        $bodyHash         = hash('sha256', $request->getContent());
        $signaturePayload = implode("\n", [
            strtoupper($request->method()),
            $request->path(),
            $timestamp,
            $bodyHash,
        ]);

        // Retrieve raw secret: for HMAC we need to store it in a retrievable way.
        // Since Hash::make is one-way, we store the secret using a reversible
        // approach for HMAC. Here we verify by re-computing the signature using
        // the stored hash — but for HMAC we must store a retrievable secret.
        //
        // Implementation: we store the secret encrypted (using Laravel encrypt),
        // not bcrypt. The secret_hash column stores encrypt($raw_secret).
        // On verification: decrypt → compute HMAC → compare signatures in constant time.
        try {
            $rawSecret         = Crypt::decryptString($apiKey->secret_hash);
            $expectedSignature = base64_encode(hash_hmac('sha256', $signaturePayload, $rawSecret, true));

            if (!hash_equals($expectedSignature, $signature)) {
                Log::warning('API key signature mismatch', [
                    'key_id' => $keyId,
                    'ip'     => $request->ip(),
                    'path'   => $request->path(),
                ]);
                return $this->unauthorized('Signature verification failed.');
            }
        } catch (\Throwable $e) {
            Log::error('API key decryption error', ['key_id' => $keyId, 'error' => $e->getMessage()]);
            return $this->unauthorized('Invalid API key configuration.');
        }

        $apiKey->update(['last_used_at' => now()]);

        $request->attributes->set('api_key', $apiKey);

        return $next($request);
    }

    private function unauthorized(string $message): Response
    {
        return response()->json([
            'message' => $message,
            'error'   => 'API_KEY_UNAUTHORIZED',
        ], 401);
    }
}
