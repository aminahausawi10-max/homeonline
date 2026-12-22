<?php
declare(strict_types=1);

/**
 * GidaOnline Central Configuration
 * Kano State Housing & Tenancy Regulatory Authority (KSHRA)
 */

define('APP_NAME', 'Kano Homes Online');
define('APP_FULL_TITLE', 'Kano Homes Online — State Tenancy & Housing Regulatory Portal');
define('AUTHORITY_NAME', 'Kano State Housing & Tenancy Regulatory Authority (KSHRA)');
define('AUTHORITY_SHORT', 'KSHRA');
define('AUTHORITY_HELPLINE', '0800-GIDA-GOV');
define('AUTHORITY_EMAIL', 'registry@gidaonline.kano.gov.ng');
define('AUTHORITY_ADDRESS', 'No. 54 Guda Abdullahi Street, Farm Center, Kano State, Nigeria');

define('BASE_PATH', dirname(__DIR__));
define('DB_PATH', BASE_PATH . '/database/gidaonline.sqlite');
define('UPLOAD_PATH', BASE_PATH . '/uploads');
define('BACKUP_PATH', BASE_PATH . '/backups');

define('STATE_REGISTRATION_FEE', 10000); // Flat ₦10,000 statutory filing fee

// Payment Gateway Configuration (Set environment variables for live Paystack)
define('PAYSTACK_SECRET_KEY', getenv('PAYSTACK_SECRET_KEY') ?: '');
define('PAYSTACK_PUBLIC_KEY', getenv('PAYSTACK_PUBLIC_KEY') ?: '');
define('PAYMENT_MODE', (PAYSTACK_SECRET_KEY !== '' && PAYSTACK_PUBLIC_KEY !== '') ? 'paystack_live' : 'sandbox_treasury');

// AI Assistant API Configuration (Set GEMINI_API_KEY or OPENAI_API_KEY to activate)
define('GEMINI_API_KEY', getenv('GEMINI_API_KEY') ?: '');
define('OPENAI_API_KEY', getenv('OPENAI_API_KEY') ?: '');

// Cloudinary Media Storage (Set CLOUDINARY_CLOUD_NAME, CLOUDINARY_API_KEY, CLOUDINARY_API_SECRET)
define('CLOUDINARY_CLOUD_NAME', getenv('CLOUDINARY_CLOUD_NAME') ?: '');
define('CLOUDINARY_API_KEY', getenv('CLOUDINARY_API_KEY') ?: '');
define('CLOUDINARY_API_SECRET', getenv('CLOUDINARY_API_SECRET') ?: '');

// Neon PostgreSQL Connection String (Optional: set DATABASE_URL for Neon)
define('NEON_DATABASE_URL', getenv('DATABASE_URL') ?: '');

// Session hardening
if (session_status() === PHP_SESSION_NONE && php_sapi_name() !== 'cli') {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_name('gidaonline_sid');
    session_start();
}

date_default_timezone_set('Africa/Lagos');

// Compute base URL dynamically when served over HTTP/HTTPS or reverse proxy tunnel
function app_base_url(): string
{
    if (php_sapi_name() === 'cli') {
        return 'http://127.0.0.1:8080';
    }
    $forwardedProto = strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    $isHttps = ($forwardedProto === 'https') || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? ($_SERVER['HTTP_HOST'] ?? '127.0.0.1:8080');
    return $scheme . '://' . $host;
}
