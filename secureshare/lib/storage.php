<?php
/**
 * SecureShare - Storage Library
 *
 * Handles JSON file-based storage of encrypted secrets with automatic cleanup.
 * Implements rate limiting to prevent abuse.
 *
 * @package SecureShare
 * @author  FatLab
 * @license MIT
 */

// Load configuration
require_once __DIR__ . '/../config.php';

class Storage {
    /**
     * Initialize storage files if they don't exist
     *
     * Creates empty JSON files for secrets and rate limiting data.
     * Uses file locking to prevent race conditions.
     *
     * @return void
     */
    private static function initStorage() {
        if (!file_exists(STORAGE_FILE)) {
            file_put_contents(STORAGE_FILE, '{}', LOCK_EX);
        }
        if (!file_exists(RATE_LIMIT_FILE)) {
            file_put_contents(RATE_LIMIT_FILE, '{}', LOCK_EX);
        }
    }

    /**
     * Check rate limit for an IP address
     *
     * Prevents abuse by limiting the number of secrets that can be created
     * from a single IP address within a time window. Automatically cleans
     * up old rate limit entries.
     *
     * @param string $ip The IP address to check
     * @return bool True if within limit, false if limit exceeded
     */
    public static function checkRateLimit($ip) {
        self::initStorage();

        // Read existing rate limit data
        $limits = json_decode(file_get_contents(RATE_LIMIT_FILE), true) ?: [];
        $now = time();

        // Clean up old entries from all IPs
        foreach ($limits as $checkIp => $timestamps) {
            // Filter out timestamps outside the rate limit window
            $limits[$checkIp] = array_filter($timestamps, function($timestamp) use ($now) {
                return ($now - $timestamp) < RATE_LIMIT_WINDOW;
            });

            // Remove IP entirely if no recent activity
            if (empty($limits[$checkIp])) {
                unset($limits[$checkIp]);
            }
        }

        // Initialize array for current IP if not exists
        if (!isset($limits[$ip])) {
            $limits[$ip] = [];
        }

        // Check if current IP has exceeded the rate limit
        if (count($limits[$ip]) >= RATE_LIMIT_MAX) {
            // Save cleaned data even when denying
            file_put_contents(RATE_LIMIT_FILE, json_encode($limits), LOCK_EX);
            return false;
        }

        // Add new timestamp for this IP
        $limits[$ip][] = $now;
        file_put_contents(RATE_LIMIT_FILE, json_encode($limits), LOCK_EX);

        return true;
    }

    /**
     * Store an encrypted secret
     *
     * Saves the encrypted secret along with its IV and creation timestamp.
     * Automatically runs cleanup before storing to remove expired secrets.
     *
     * @param string $token Unique token for this secret
     * @param string $encrypted The encrypted secret data
     * @param string $iv The initialization vector (base64 encoded)
     * @return bool True on success, false on failure
     */
    public static function store($token, $encrypted, $iv) {
        self::initStorage();
        self::cleanup(); // Remove expired secrets first

        // Read existing secrets
        $data = json_decode(file_get_contents(STORAGE_FILE), true) ?: [];

        // Add new secret with metadata
        $data[$token] = [
            'encrypted' => $encrypted,
            'iv' => $iv,
            'created_at' => time()
        ];

        // Write back to file with exclusive lock
        return file_put_contents(STORAGE_FILE, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX) !== false;
    }

    /**
     * Retrieve an encrypted secret
     *
     * Fetches a secret by its token and verifies it hasn't expired.
     * Automatically runs cleanup before retrieving.
     *
     * Note: This does NOT delete the secret after retrieval (not burn-after-reading).
     * Secrets can be viewed multiple times until they expire.
     *
     * @param string $token The unique token for the secret
     * @return array|null Array with 'encrypted', 'iv', and 'created_at' keys, or null if not found/expired
     */
    public static function retrieve($token) {
        self::initStorage();
        self::cleanup(); // Remove expired secrets first

        // Read all secrets
        $data = json_decode(file_get_contents(STORAGE_FILE), true) ?: [];

        // Check if token exists
        if (!isset($data[$token])) {
            return null;
        }

        $secret = $data[$token];

        // Check if expired
        $age = time() - $secret['created_at'];
        if ($age > EXPIRATION_TIME) {
            // Remove expired secret
            unset($data[$token]);
            file_put_contents(STORAGE_FILE, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
            return null;
        }

        return $secret;
    }

    /**
     * Clean up all expired secrets
     *
     * Iterates through all stored secrets and removes any that have exceeded
     * the expiration time. Called automatically on store/retrieve operations.
     *
     * @return int Number of secrets removed
     */
    public static function cleanup() {
        self::initStorage();

        // Read all secrets
        $data = json_decode(file_get_contents(STORAGE_FILE), true) ?: [];
        $now = time();
        $removed = 0;

        // Find and remove expired secrets
        foreach ($data as $token => $secret) {
            $age = $now - $secret['created_at'];
            if ($age > EXPIRATION_TIME) {
                unset($data[$token]);
                $removed++;
            }
        }

        // Only write back if we removed something
        if ($removed > 0) {
            file_put_contents(STORAGE_FILE, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
        }

        return $removed;
    }

    /**
     * Get the expiration timestamp for a secret
     *
     * Calculates when a secret will expire based on its creation time.
     *
     * @param string $token The unique token for the secret
     * @return int|null Unix timestamp of expiration, or null if secret not found
     */
    public static function getExpirationTime($token) {
        $secret = self::retrieve($token);
        if ($secret) {
            return $secret['created_at'] + EXPIRATION_TIME;
        }
        return null;
    }

    /**
     * Validate that a secret doesn't exceed the maximum size
     *
     * Prevents storage of excessively large secrets that could cause
     * performance issues or resource exhaustion.
     *
     * @param string $secret The plaintext secret to validate
     * @return bool True if valid size, false if too large
     */
    public static function validateSize($secret) {
        return strlen($secret) <= MAX_SECRET_SIZE;
    }

    /**
     * Get statistics about stored secrets (for debugging)
     *
     * Returns information about the number of secrets stored and their ages.
     * Not used in normal operation but useful for monitoring/debugging.
     *
     * @return array Statistics array with 'total', 'expired', and 'active' counts
     */
    public static function getStats() {
        self::initStorage();

        $data = json_decode(file_get_contents(STORAGE_FILE), true) ?: [];
        $now = time();
        $stats = [
            'total' => count($data),
            'expired' => 0,
            'active' => 0
        ];

        foreach ($data as $secret) {
            $age = $now - $secret['created_at'];
            if ($age > EXPIRATION_TIME) {
                $stats['expired']++;
            } else {
                $stats['active']++;
            }
        }

        return $stats;
    }
}
