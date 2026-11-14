<?php
/**
 * JWT Token Helper
 * Handles JWT encoding and decoding
 */

namespace App\Helpers;

use Exception;

class JwtHelper
{
    private static string $secret;
    private static int $expiry = 86400; // 24 hours
    
    /**
     * Initialize with secret from config
     */
    public static function init(string $secret): void
    {
        self::$secret = $secret;
    }
    
    /**
     * Encode payload to JWT token
     */
    public static function encode(array $payload): string
    {
        if (empty(self::$secret)) {
            self::$secret = $_ENV['JWT_SECRET'] ?? 'default-secret-change-me';
        }
        
        $header = json_encode([
            'typ' => 'JWT',
            'alg' => 'HS256'
        ]);
        
        $time = time();
        $payload['iat'] = $time;
        $payload['exp'] = $time + self::$expiry;
        
        $payloadJson = json_encode($payload);
        
        $base64Header = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
        $base64Payload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payloadJson));
        
        $signature = hash_hmac('sha256', $base64Header . "." . $base64Payload, self::$secret, true);
        $base64Signature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));
        
        return $base64Header . "." . $base64Payload . "." . $base64Signature;
    }
    
    /**
     * Decode JWT token
     */
    public static function decode(string $token): array
    {
        if (empty(self::$secret)) {
            self::$secret = $_ENV['JWT_SECRET'] ?? 'default-secret-change-me';
        }
        
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new Exception('Invalid token format');
        }
        
        list($base64Header, $base64Payload, $base64Signature) = $parts;
        
        $header = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $base64Header)), true);
        $payload = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $base64Payload)), true);
        $signature = base64_decode(str_replace(['-', '_'], ['+', '/'], $base64Signature));
        
        if (!$header || !$payload) {
            throw new Exception('Invalid token encoding');
        }
        
        // Verify signature
        $expectedSignature = hash_hmac('sha256', $base64Header . "." . $base64Payload, self::$secret, true);
        if (!hash_equals($expectedSignature, $signature)) {
            throw new Exception('Invalid token signature');
        }
        
        // Check expiration
        if (isset($payload['exp']) && $payload['exp'] < time()) {
            throw new Exception('Token has expired');
        }
        
        return $payload;
    }
    
    /**
     * Set token expiry time
     */
    public static function setExpiry(int $seconds): void
    {
        self::$expiry = $seconds;
    }
}