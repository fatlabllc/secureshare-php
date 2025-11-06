# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

SecureShare is a PHP-based encrypted secret sharing application that allows users to securely share sensitive information via time-limited, encrypted links. It uses AES-256-CBC encryption and file-based storage.

**Repository Structure:** The application files are in the `secureshare/` subdirectory. This allows users to deploy it alongside existing websites without conflicts.

## Development Commands

### Initial Setup
```bash
# Generate encryption key
php -r "echo bin2hex(random_bytes(32)) . PHP_EOL;"

# Create config from example
cp config-sample.php config.php

# Set storage permissions
chmod 755 storage
chmod 644 storage/*.json
```

### Testing
```bash
# Test encryption key generation
php -r "require 'lib/encryption.php'; echo Encryption::generateKey() . PHP_EOL;"

# Check PHP version and extensions
php -v
php -m | grep openssl

# Test storage permissions
sudo -u www-data touch storage/test.txt
```

### Docker Development
```bash
# Start container
docker-compose up -d

# View logs
docker-compose logs -f

# Stop container
docker-compose down
```

## Architecture

### Core Components

**Router-Based Request Flow:**
- `.htaccess` → `router.php` handles all URL routing
- `router.php` routes requests to either `index.php` (create form) or `view.php` (display secret)
- Clean URLs: `/view/{token}` instead of `/view.php?token={token}`

**Encryption System (`lib/encryption.php`):**
- Uses `Encryption` class for AES-256-CBC encryption/decryption
- Key derivation: ENCRYPTION_KEY → SHA-256 hash → 32-byte key
- Random IV per secret prevents pattern detection
- Token: 32-char hex (16 random bytes hex-encoded)

**Storage System (`lib/storage.php`):**
- File-based JSON storage in `storage/secrets.json`
- Structure: `{ "token": { "encrypted": "...", "iv": "...", "created_at": timestamp } }`
- Rate limiting stored in `storage/rate_limits.json`
- Uses `LOCK_EX` for file locking to prevent race conditions
- Auto-cleanup on store/retrieve operations removes expired secrets

**Request Handling:**
1. POST `/create` → validates, checks rate limit, encrypts, stores, returns JSON with URL
2. GET `/view/{token}` → validates token format, retrieves from storage, decrypts, displays
3. GET `/` → shows create form

### Security Architecture

**Multi-Layer Secrets NOT Burned After Reading:**
- Secrets can be viewed multiple times until expiration
- Only time-based expiration (not view-based)

**Rate Limiting:**
- IP-based tracking in `storage/rate_limits.json`
- Default: 5 secrets per hour per IP
- Automatic cleanup of old rate limit entries

**Input Validation:**
- Token format: exact 32-char hex via regex `^[a-f0-9]{32}$/i`
- Secret size: MAX_SECRET_SIZE (default 2000 chars)
- XSS prevention: `htmlspecialchars()` on output

**Storage Protection:**
- `storage/.htaccess` blocks direct web access
- `config.php` blocked by root `.htaccess`
- File permissions: storage dir 755, JSON files 644

### Configuration (`config.php`)

Critical settings:
- `ENCRYPTION_KEY` - Must be 64-char hex (32 bytes), changing invalidates all secrets
- `APP_URL` - Base URL for link generation (no trailing slash)
- `EXPIRATION_TIME` - Seconds until auto-deletion (default 86400 = 24h)
- `RATE_LIMIT_MAX` / `RATE_LIMIT_WINDOW` - Abuse prevention
- `MAX_SECRET_SIZE` - Character limit for secrets

### File Structure

```
/var/www/html/secureshare/  # Application directory
├── router.php          # Main router - handles all requests
├── index.php           # Create secret form page
├── view.php            # View/decrypt secret page
├── config.php          # Configuration (create from config-sample.php)
├── .htaccess           # Apache routing + security headers
├── lib/
│   ├── encryption.php  # Encryption class (encrypt/decrypt/validate)
│   └── storage.php     # Storage class (store/retrieve/cleanup/rate limiting)
├── storage/
│   ├── secrets.json    # Encrypted secrets storage
│   ├── rate_limits.json # Rate limiting data
│   └── .htaccess       # Blocks direct access
├── includes/
│   ├── header.php      # HTML header
│   └── footer.php      # HTML footer + JS includes
├── js/
│   └── secureshare.js  # Client-side form handling and copy functionality
└── css/
    └── styles.css      # All styles (no external CSS frameworks)
```

## Common Development Patterns

### Adding New Validation
Modify `router.php` `handleCreate()` function - validate before encryption.

### Changing Encryption Method
Edit `Encryption::ENCRYPTION_METHOD` constant in `lib/encryption.php`. Note: changing this invalidates all existing secrets.

### Adding New Routes
Add pattern matching in `router.php` between lines 33-49 using `preg_match()`.

### Modifying Storage Format
Update both `Storage::store()` and `Storage::retrieve()` methods to maintain backward compatibility.

### Subdirectory Installation
The application is pre-configured for subdirectory installation in `/secureshare/`. The `.htaccess` has `RewriteBase /secureshare/` and `config-sample.php` shows `APP_URL` as `https://example.com/secureshare`.

To use a different subdirectory name:
1. Rename the `secureshare/` folder
2. Update `RewriteBase` in `.htaccess`
3. Update the PHP file protection rule in `.htaccess` to match the new path
4. Update `APP_URL` in `config.php`

## Important Constraints

**Data Persistence:**
- Changing `ENCRYPTION_KEY` makes all existing secrets unrecoverable
- Storage is file-based - not suitable for high-traffic production
- Secrets stored until expiration OR manual deletion

**Security Limitations:**
- NOT burn-after-reading - secrets viewable multiple times
- No authentication - anyone with link can view
- No audit logging of secret access
- File-based rate limiting can be bypassed with IP rotation

**Web Server Requirements:**
- Apache needs mod_rewrite enabled
- Nginx requires custom rewrite rules (see INSTALL.md)
- Storage directory must be writable by web server user

## Debugging

Enable debug mode in `config.php`:
```php
define('DEBUG_MODE', true);
define('ERROR_LOG_FILE', '/tmp/secureshare.log');
```

Check logs:
```bash
# Apache error log
tail -f /var/log/apache2/error.log

# Custom error log (if configured)
tail -f /tmp/secureshare.log
```

Common issues:
- "Encryption key not set" → Update ENCRYPTION_KEY in config.php
- "Storage directory not writable" → Fix permissions with `chmod 755 storage`
- "Failed to decrypt" → Encryption key was changed after secret creation
- Rate limit issues → Clear `storage/rate_limits.json` with `{}`
