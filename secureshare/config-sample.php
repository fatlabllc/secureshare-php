<?php
/**
 * SecureShare Configuration File
 *
 * IMPORTANT: Copy this file to config.php and update the values below.
 * Never commit config.php to version control - it contains your encryption key!
 */

// ============================================================================
// APPLICATION VERSION
// ============================================================================

define('APP_VERSION', '1.1.0');

// ============================================================================
// ENCRYPTION SETTINGS
// ============================================================================

/**
 * Encryption Key
 *
 * CRITICAL: Generate a strong, unique encryption key for your installation.
 *
 * To generate a secure key, run this command in your terminal:
 *   php -r "echo bin2hex(random_bytes(32)) . PHP_EOL;"
 *
 * Or use this online (if you trust it):
 *   openssl rand -hex 32
 *
 * The key should be at least 32 characters long.
 *
 * WARNING: Changing this key will invalidate all existing secrets!
 */
define('ENCRYPTION_KEY', 'your-secure-encryption-key-here-change-this');

// ============================================================================
// STORAGE SETTINGS
// ============================================================================

/**
 * Storage Directory
 * The directory where encrypted secrets and rate limit data are stored.
 * Must be writable by the web server and protected from direct web access.
 */
define('STORAGE_DIR', __DIR__ . '/storage');

/**
 * Secrets Storage File
 * JSON file containing encrypted secrets.
 */
define('STORAGE_FILE', STORAGE_DIR . '/secrets.json');

/**
 * Rate Limit Storage File
 * JSON file containing IP-based rate limiting data.
 */
define('RATE_LIMIT_FILE', STORAGE_DIR . '/rate_limits.json');

// ============================================================================
// SECURITY SETTINGS
// ============================================================================

/**
 * Secret Expiration Time (in seconds)
 * How long secrets remain accessible before automatic deletion.
 *
 * Examples:
 *   3600    = 1 hour
 *   86400   = 24 hours (default)
 *   604800  = 7 days
 */
define('EXPIRATION_TIME', 86400);

/**
 * Maximum Secret Size (in characters)
 * Prevents excessively large secrets from being stored.
 */
define('MAX_SECRET_SIZE', 2000);

/**
 * Rate Limiting - Maximum Secrets Per Window
 * How many secrets can be created from a single IP within the time window.
 */
define('RATE_LIMIT_MAX', 5);

/**
 * Rate Limiting - Time Window (in seconds)
 * The time period for rate limiting.
 *
 * Examples:
 *   3600 = 1 hour (default)
 *   86400 = 24 hours
 */
define('RATE_LIMIT_WINDOW', 3600);

// ============================================================================
// API SETTINGS
// ============================================================================

/**
 * API Token (optional)
 * Enables the authenticated create endpoint: POST {APP_URL}/api/create
 * Requests must send the header "Authorization: Bearer <token>".
 * Requests with a valid token are not subject to the per-IP rate limit.
 *
 * Leave empty ('') to disable the API. The endpoint then returns 404.
 *
 * To generate a secure token (must be at least 32 characters), run:
 *   php -r "echo bin2hex(random_bytes(32)) . PHP_EOL;"
 *
 * Keep this token private. Anyone who has it can create secrets without limits.
 */
define('API_TOKEN', '');

// ============================================================================
// APPLICATION SETTINGS
// ============================================================================

/**
 * Application Name
 * Displayed in the header and page titles.
 */
define('APP_NAME', 'SecureShare');

/**
 * Application URL
 * The base URL where SecureShare is installed (no trailing slash).
 * Used for generating shareable links.
 *
 * Examples:
 *   'https://example.com/secureshare'
 *   'https://example.com/secret'
 *   'https://secrets.example.com'
 */
define('APP_URL', 'https://example.com/secureshare');

/**
 * Timezone
 * Set your preferred timezone for displaying expiration times.
 * See: https://www.php.net/manual/en/timezones.php
 */
define('TIMEZONE', 'America/New_York');

// ============================================================================
// OPTIONAL: ADVANCED SETTINGS
// ============================================================================

/**
 * Enable Debug Mode
 * When true, displays detailed error messages.
 *
 * WARNING: Never enable this in production! It may expose sensitive information.
 */
define('DEBUG_MODE', false);

/**
 * Error Log File (optional)
 * If set, errors will be logged to this file.
 * Leave empty to disable file logging.
 */
define('ERROR_LOG_FILE', '');

// ============================================================================
// DO NOT EDIT BELOW THIS LINE
// ============================================================================

// Set timezone
date_default_timezone_set(TIMEZONE);

// Validate critical settings
if (ENCRYPTION_KEY === 'your-secure-encryption-key-here-change-this') {
    die('ERROR: Please update ENCRYPTION_KEY in config.php before using SecureShare!');
}

if (strlen(ENCRYPTION_KEY) < 32) {
    die('ERROR: ENCRYPTION_KEY must be at least 32 characters long for security.');
}

if (API_TOKEN !== '' && strlen(API_TOKEN) < 32) {
    die('ERROR: API_TOKEN must be at least 32 characters long, or empty to disable the API.');
}

if (!is_dir(STORAGE_DIR)) {
    die('ERROR: Storage directory does not exist: ' . STORAGE_DIR);
}

if (!is_writable(STORAGE_DIR)) {
    die('ERROR: Storage directory is not writable: ' . STORAGE_DIR);
}
