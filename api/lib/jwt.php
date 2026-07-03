<?php
/**
 * Minimal JWT implementation (HMAC-SHA256 / HS256 only).
 * No external dependencies needed — keeps deployment simple on shared
 * hosting or a bare EC2 box where you may not want composer.
 */

function base64url_encode(string $data): string {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64url_decode(string $data): string {
    $remainder = strlen($data) % 4;
    if ($remainder) {
        $data .= str_repeat('=', 4 - $remainder);
    }
    return base64_decode(strtr($data, '-_', '+/'));
}

function jwt_encode(array $payload, string $secret, int $ttlSeconds): string {
    $header = ['alg' => 'HS256', 'typ' => 'JWT'];
    $payload['iat'] = time();
    $payload['exp'] = time() + $ttlSeconds;

    $segments = [
        base64url_encode(json_encode($header)),
        base64url_encode(json_encode($payload)),
    ];
    $signingInput = implode('.', $segments);
    $signature = hash_hmac('sha256', $signingInput, $secret, true);
    $segments[] = base64url_encode($signature);

    return implode('.', $segments);
}

/**
 * Returns the decoded payload array, or null if the token is invalid,
 * tampered with, or expired.
 */
function jwt_decode(string $token, string $secret): ?array {
    $parts = explode('.', $token);
    if (count($parts) !== 3) {
        return null;
    }
    [$headerB64, $payloadB64, $sigB64] = $parts;

    $signingInput = "$headerB64.$payloadB64";
    $expectedSig = hash_hmac('sha256', $signingInput, $secret, true);
    $actualSig = base64url_decode($sigB64);

    if (!hash_equals($expectedSig, $actualSig)) {
        return null;
    }

    $payload = json_decode(base64url_decode($payloadB64), true);
    if (!$payload || !isset($payload['exp']) || time() > $payload['exp']) {
        return null;
    }

    return $payload;
}
