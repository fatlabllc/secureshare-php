<?php
/**
 * SecureShare - Encryption Library
 *
 * Handles encryption and decryption of secrets using AES-256-CBC with OpenSSL.
 * Uses a configurable encryption key from config.php for security.
 *
 * @package SecureShare
 * @author  FatLab
 * @license MIT
 */

// Load configuration
require_once __DIR__ . '/../config.php';

class Encryption {
    /**
     * Encryption method/cipher
     * AES-256-CBC provides strong encryption with good performance
     */
    const ENCRYPTION_METHOD = 'AES-256-CBC';

    /**
     * Encrypt a secret message
     *
     * Generates a unique token, encrypts the plaintext using AES-256-CBC,
     * and returns all components needed for later decryption.
     *
     * @param string $plaintext The secret message to encrypt
     * @return array Associative array containing:
     *               - 'token': 32-character hex token (unique identifier)
     *               - 'encrypted': Base64-encoded encrypted data
     *               - 'iv': Base64-encoded initialization vector
     * @throws Exception If encryption fails
     */
    public static function encrypt($plaintext) {
        // Generate a unique token for this secret (16 bytes = 32 hex chars)
        $token = bin2hex(random_bytes(16));

        // Create encryption key from configured key using SHA-256
        // This ensures the key is exactly 32 bytes (256 bits) for AES-256
        $key = hash('sha256', ENCRYPTION_KEY, true);

        // Generate a random initialization vector (IV)
        // The IV ensures that identical plaintext produces different ciphertext
        $ivLength = openssl_cipher_iv_length(self::ENCRYPTION_METHOD);
        $iv = openssl_random_pseudo_bytes($ivLength);

        // Encrypt the data using AES-256-CBC
        $encrypted = openssl_encrypt(
            $plaintext,
            self::ENCRYPTION_METHOD,
            $key,
            0, // Use default options (OPENSSL_RAW_DATA would give raw binary)
            $iv
        );

        if ($encrypted === false) {
            throw new Exception('Encryption failed: ' . openssl_error_string());
        }

        return [
            'token' => $token,
            'encrypted' => $encrypted, // Already base64 encoded by openssl_encrypt
            'iv' => base64_encode($iv)
        ];
    }

    /**
     * Decrypt a secret message
     *
     * Decrypts data that was previously encrypted with the encrypt() method.
     * Requires the encrypted data and the original initialization vector.
     *
     * @param string $encrypted The encrypted data (base64 encoded)
     * @param string $iv The initialization vector (base64 encoded)
     * @return string|false The decrypted plaintext, or false if decryption fails
     */
    public static function decrypt($encrypted, $iv) {
        // Create encryption key from configured key using SHA-256
        $key = hash('sha256', ENCRYPTION_KEY, true);

        // Decode the base64-encoded IV back to binary
        $iv = base64_decode($iv);

        // Decrypt the data using AES-256-CBC
        $decrypted = openssl_decrypt(
            $encrypted,
            self::ENCRYPTION_METHOD,
            $key,
            0, // Use default options (matches encryption)
            $iv
        );

        return $decrypted;
    }

    /**
     * Validate that a token matches the expected format
     *
     * Tokens should be 32-character hexadecimal strings (case-insensitive).
     * This prevents injection attacks and ensures only valid tokens are processed.
     *
     * @param string $token The token to validate
     * @return bool True if valid, false otherwise
     */
    public static function isValidToken($token) {
        // Token must be exactly 32 hexadecimal characters (16 bytes hex-encoded)
        return preg_match('/^[a-f0-9]{32}$/i', $token) === 1;
    }

    /**
     * Generate a secure encryption key suitable for config.php
     *
     * This is a utility method for generating new encryption keys.
     * Not used during normal operation.
     *
     * @return string A 64-character hexadecimal string (32 bytes)
     */
    public static function generateKey() {
        return bin2hex(random_bytes(32));
    }
}
