<?php
namespace NoteVault\Core;

class JWTHandler
{
    private static $algo = 'HS256';
    private static $secret;

    private static function getSecret()
    {
        if (self::$secret) return self::$secret;
        // Use env var if set, otherwise use a file-based secret
        $env = getenv('NOTEVAULT_JWT_SECRET');
        if ($env) {
            self::$secret = $env;
            return self::$secret;
        }
        $sfile = __DIR__ . '/../../data/.jwt_secret';
        if (file_exists($sfile)) {
            self::$secret = trim(file_get_contents($sfile));
            return self::$secret;
        }
        // create a random secret and persist
        $secret = bin2hex(random_bytes(32));
        @file_put_contents($sfile, $secret);
        self::$secret = $secret;
        return self::$secret;
    }

    private static function base64url_encode($data)
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64url_decode($data)
    {
        $remainder = strlen($data) % 4;
        if ($remainder) $data .= str_repeat('=', 4 - $remainder);
        return base64_decode(strtr($data, '-_', '+/'));
    }

    public static function generate(array $payload, int $ttl = 3600): string
    {
        $header = ['typ' => 'JWT', 'alg' => self::$algo];
        $now = time();
        $payload = array_merge(['iat' => $now, 'exp' => $now + $ttl], $payload);

        $segments = [];
        $segments[] = self::base64url_encode(json_encode($header));
        $segments[] = self::base64url_encode(json_encode($payload));

        $signingInput = implode('.', $segments);
        $signature = hash_hmac('sha256', $signingInput, self::getSecret(), true);
        $segments[] = self::base64url_encode($signature);

        return implode('.', $segments);
    }

    public static function verify(string $jwt): ?array
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) return null;
        [$h, $p, $s] = $parts;

        $signingInput = $h . '.' . $p;
        $signature = self::base64url_decode($s);
        $expected = hash_hmac('sha256', $signingInput, self::getSecret(), true);
        if (!hash_equals($expected, $signature)) return null;

        $payload = json_decode(self::base64url_decode($p), true);
        if (!$payload) return null;

        if (isset($payload['exp']) && time() > $payload['exp']) return null;

        return $payload;
    }
}
