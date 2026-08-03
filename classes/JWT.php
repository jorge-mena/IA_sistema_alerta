<?php
/**
 * Clase JWT - Implementación ligera de JSON Web Tokens
 * Utiliza HMAC-SHA256 para firmar tokens sin dependencias externas
 */

class JWT {
    /**
     * Generar un JWT
     *
     * @param array $payload Datos a incluir en el token
     * @param string $secret Clave secreta para firmar
     * @param int $expSeconds Tiempo de expiración en segundos
     * @return string Token JWT
     */
    public static function encode(array $payload, string $secret, int $expSeconds = 3600): string {
        $header = [
            'typ' => 'JWT',
            'alg' => 'HS256'
        ];

        // Agregar campos estándar
        $payload['iat'] = time();
        $payload['exp'] = time() + $expSeconds;
        
        if (!isset($payload['jti'])) {
            $payload['jti'] = bin2hex(random_bytes(16));
        }

        $headerEncoded = self::base64UrlEncode(json_encode($header));
        $payloadEncoded = self::base64UrlEncode(json_encode($payload));

        $signature = hash_hmac('sha256', "{$headerEncoded}.{$payloadEncoded}", $secret, true);
        $signatureEncoded = self::base64UrlEncode($signature);

        return "{$headerEncoded}.{$payloadEncoded}.{$signatureEncoded}";
    }

    /**
     * Decodificar y validar un JWT
     *
     * @param string $token Token JWT
     * @param string $secret Clave secreta
     * @return array|null Payload decodificado o null si es inválido
     */
    public static function decode(string $token, string $secret): ?array {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$headerEncoded, $payloadEncoded, $signatureEncoded] = $parts;

        // Verificar firma
        $expectedSignature = hash_hmac('sha256', "{$headerEncoded}.{$payloadEncoded}", $secret, true);
        $actualSignature = self::base64UrlDecode($signatureEncoded);

        if (!hash_equals($expectedSignature, $actualSignature)) {
            return null;
        }

        // Decodificar payload
        $payload = json_decode(self::base64UrlDecode($payloadEncoded), true);
        if (!$payload) {
            return null;
        }

        // Verificar expiración
        if (isset($payload['exp']) && $payload['exp'] < time()) {
            return null;
        }

        return $payload;
    }

    /**
     * Obtener el JTI (ID único) de un token sin validar la firma
     * Útil para blacklist
     */
    public static function getJti(string $token): ?string {
        $parts = explode('.', $token);
        if (count($parts) !== 3) return null;

        $payload = json_decode(self::base64UrlDecode($parts[1]), true);
        return $payload['jti'] ?? null;
    }

    /**
     * Codificar en base64 URL-safe
     */
    private static function base64UrlEncode(string $data): string {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Decodificar base64 URL-safe
     */
    private static function base64UrlDecode(string $data): string {
        return base64_decode(strtr($data, '-_', '+/'));
    }
}
