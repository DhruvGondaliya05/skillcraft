<?php
/**
 * Configuration File
 * SkillCraft - Personal Skill Development Platform
 *
 * Loads configuration from server environment variables or a local .env file
 * (falling back safely to XAMPP defaults without exposing credentials in source control).
 */

/**
 * Lightweight zero-dependency .env loader for PHP
 */
(function () {
    $envPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
    if (!is_readable($envPath)) {
        return;
    }

    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!is_array($lines)) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        $eqPos = strpos($trimmed, '=');
        if ($eqPos === false) {
            continue;
        }

        $key = trim(substr($trimmed, 0, $eqPos));
        $val = trim(substr($trimmed, $eqPos + 1));

        // Strip matching surrounding quotes if present
        if (strlen($val) >= 2 && (
            ($val[0] === '"' && $val[strlen($val) - 1] === '"') ||
            ($val[0] === "'" && $val[strlen($val) - 1] === "'")
        )) {
            $val = substr($val, 1, -1);
        }

        if ($key !== '' && getenv($key) === false && !array_key_exists($key, $_ENV)) {
            $_ENV[$key] = $val;
            $_SERVER[$key] = $val;
        }
    }
})();

if (!function_exists('envValue')) {
    function envValue(string $key, string $default = ''): string {
        $val = getenv($key);
        if ($val !== false) {
            return (string)$val;
        }
        if (array_key_exists($key, $_ENV)) {
            return (string)$_ENV[$key];
        }
        return $default;
    }
}

// Application Branding
define('APP_NAME', 'SkillCraft');
define('APP_TAGLINE', 'Personal Skill Development Platform');
define('APP_SHORT_NAME', 'SkillCraft');

// Database Configuration
define('DB_HOST', envValue('DB_HOST', 'localhost'));
define('DB_PORT', envValue('DB_PORT', '3306'));
define('DB_NAME', envValue('DB_NAME', 'psdp_db'));
define('DB_USER', envValue('DB_USER', 'root'));
define('DB_PASS', envValue('DB_PASS', ''));
define('DB_SSL_CA', envValue('DB_SSL_CA', ''));

// Gemini API Configuration
define('GEMINI_API_KEY', envValue('GEMINI_API_KEY', 'YOUR_GEMINI_API_KEY_HERE'));
define('GEMINI_MODEL', envValue('GEMINI_MODEL', 'gemini-3.1-flash-lite'));

// Passing Rules
define('MILESTONE_PASS_PERCENT', 70);
define('FINAL_PASS_PERCENT', 70);

// Start Session safely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
