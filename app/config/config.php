<?php
/**
 * Uganda Agricultural Enhancement Platform
 * Main Configuration File
 */

// Load environment variables from .env file if exists
if (file_exists(__DIR__ . '/../../.env')) {
    $lines = file(__DIR__ . '/../../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            list($key, $value) = explode('=', $line, 2);
            putenv(trim($key) . '=' . trim($value));
            $_ENV[trim($key)] = trim($value);
        }
    }
}

// Application Configuration
return [
    // Application Settings
    'app' => [
        'name' => 'Uganda Agricultural Enhancement Platform',
        'short_name' => 'UAEP',
        'version' => '1.0.0',
        'environment' => getenv('APP_ENV') ?: 'development',
        'debug' => getenv('APP_DEBUG') === 'true' || getenv('APP_ENV') === 'development',
        'timezone' => 'Africa/Kampala',
        'url' => getenv('APP_URL') ?: 'http://localhost',
        'locale' => 'en',
        'currency' => 'UGX',
    ],
    
    // Database Configuration
    'database' => [
        'host' => getenv('DB_HOST') ?: 'localhost',
        'port' => (int) (getenv('DB_PORT') ?: 3306),
        'name' => getenv('DB_NAME') ?: 'uganda_agriculture',
        'username' => getenv('DB_USER') ?: 'root',
        'password' => getenv('DB_PASS') ?: '',
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
    ],
    
    // Security Settings
    'security' => [
        'session_lifetime' => 7200, // 2 hours
        'session_refresh' => 1800,  // 30 minutes
        'max_login_attempts' => 5,
        'lockout_duration' => 900, // 15 minutes
        'password_min_length' => 8,
        'password_require_uppercase' => true,
        'password_require_lowercase' => true,
        'password_require_number' => true,
        'password_require_special' => true,
        'jwt_secret' => getenv('JWT_SECRET') ?: 'your-256-bit-secret-change-in-production',
        'jwt_expiry' => 86400, // 24 hours
        'csrf_token_lifetime' => 3600, // 1 hour
        'allowed_origins' => explode(',', getenv('CORS_ORIGINS') ?: 'http://localhost'),
    ],
    
    // SMS Configuration (Africa's Talking / Twilio)
    'sms' => [
        'provider' => getenv('SMS_PROVIDER') ?: 'africas_talking',
        'username' => getenv('SMS_USERNAME') ?: '',
        'api_key' => getenv('SMS_API_KEY') ?: '',
        'sender_id' => getenv('SMS_SENDER_ID') ?: 'UAEP',
        'mock_mode' => getenv('SMS_MOCK') === 'true' || getenv('APP_ENV') === 'development',
    ],
    
    // WhatsApp Configuration (WhatsApp Business API / Twilio)
    'whatsapp' => [
        'provider' => getenv('WHATSAPP_PROVIDER') ?: 'twilio',
        'account_sid' => getenv('WHATSAPP_SID') ?: '',
        'auth_token' => getenv('WHATSAPP_TOKEN') ?: '',
        'from_number' => getenv('WHATSAPP_FROM') ?: '',
        'mock_mode' => getenv('WHATSAPP_MOCK') === 'true' || getenv('APP_ENV') === 'development',
    ],
    
    // Payment Configuration (Mobile Money)
    'payments' => [
        'provider' => getenv('PAYMENT_PROVIDER') ?: 'mock',
        'mtn_api_key' => getenv('MTN_API_KEY') ?: '',
        'airtel_api_key' => getenv('AIRTEL_API_KEY') ?: '',
        'mock_mode' => getenv('PAYMENT_MOCK') === 'true' || getenv('APP_ENV') === 'development',
    ],
    
    // Weather API Configuration
    'weather' => [
        'provider' => getenv('WEATHER_PROVIDER') ?: 'openweather',
        'api_key' => getenv('WEATHER_API_KEY') ?: '',
        'cache_duration' => 3600, // 1 hour
        'mock_mode' => getenv('WEATHER_MOCK') === 'true' || empty(getenv('WEATHER_API_KEY')),
    ],
    
    // Email Configuration (SMTP)
    'mail' => [
        'driver' => getenv('MAIL_DRIVER') ?: 'smtp',
        'host' => getenv('MAIL_HOST') ?: 'smtp.gmail.com',
        'port' => (int) (getenv('MAIL_PORT') ?: 587),
        'username' => getenv('MAIL_USERNAME') ?: '',
        'password' => getenv('MAIL_PASSWORD') ?: '',
        'encryption' => getenv('MAIL_ENCRYPTION') ?: 'tls',
        'from_address' => getenv('MAIL_FROM') ?: 'noreply@agriculture.go.ug',
        'from_name' => 'Uganda Agricultural Platform',
    ],
    
    // File Upload Settings
    'uploads' => [
        'max_size' => 10 * 1024 * 1024, // 10MB
        'allowed_types' => [
            'image' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
            'document' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'txt'],
            'video' => ['mp4', 'avi', 'mov', 'wmv'],
        ],
        'image_max_width' => 2048,
        'image_max_height' => 2048,
        'path' => __DIR__ . '/../../public/uploads/',
        'url_path' => '/uploads/',
    ],
    
    // Pagination Settings
    'pagination' => [
        'default_per_page' => 20,
        'max_per_page' => 100,
    ],
    
    // Cache Settings
    'cache' => [
        'enabled' => true,
        'driver' => 'file', // file, redis, memcached
        'path' => __DIR__ . '/../../storage/cache/',
        'ttl' => 3600, // 1 hour
    ],
    
    // Logging
    'logging' => [
        'level' => getenv('LOG_LEVEL') ?: 'debug',
        'path' => __DIR__ . '/../../storage/logs/',
        'max_files' => 30,
    ],
    
    // Feature Flags
    'features' => [
        'sms_enabled' => true,
        'whatsapp_enabled' => true,
        'weather_alerts' => true,
        'marketplace' => true,
        'expert_consultation' => true,
        'subscription_plans' => true,
        'dark_mode' => true,
        'multi_language' => false,
        'offline_mode' => true,
    ],
];
