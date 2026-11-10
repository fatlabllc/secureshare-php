# SecureShare Installation Guide

Complete installation instructions for SecureShare on various platforms and configurations.

## Table of Contents

1. [Requirements](#requirements)
2. [Installation Methods](#installation-methods)
3. [Configuration](#configuration)
4. [Web Server Setup](#web-server-setup)
5. [Security Hardening](#security-hardening)
6. [API (Optional)](#api-optional)
7. [Troubleshooting](#troubleshooting)
8. [Upgrading](#upgrading)

## Requirements

### Minimum Requirements

- **PHP**: 7.4 or higher
- **PHP Extensions**:
  - OpenSSL (for encryption)
  - JSON (core extension)
- **Web Server**: Apache 2.4+ with mod_rewrite OR Nginx 1.18+
- **Disk Space**: ~5MB for application + storage for secrets
- **Permissions**: Writable `storage/` directory

### Recommended Requirements

- **PHP**: 8.0 or higher
- **HTTPS**: SSL/TLS certificate (Let's Encrypt recommended)
- **Server Memory**: 128MB+ PHP memory_limit
- **Backup System**: Automated backups of `config.php` and `storage/`

### Checking Requirements

```bash
# Check PHP version
php -v

# Check for OpenSSL extension
php -m | grep openssl

# Check for mod_rewrite (Apache)
apache2ctl -M | grep rewrite
```

## Installation Methods

### Method 1: Git Clone (Recommended)

```bash
# Clone the repository
git clone https://github.com/fatlabllc/secureshare-php.git /var/www/secureshare

# Navigate to application directory
cd /var/www/secureshare/secureshare

# Set up configuration
cp config-sample.php config.php

# Generate encryption key
php -r "echo bin2hex(random_bytes(32)) . PHP_EOL;"

# Edit config with your favorite editor
nano config.php
```

### Method 2: Download ZIP

```bash
# Download latest release
wget https://github.com/fatlabllc/secureshare-php/archive/main.zip

# Extract
unzip main.zip
mv secureshare-main /var/www/secureshare

# Continue with configuration...
cd /var/www/secureshare
cp config-sample.php config.php
```

### Method 3: Manual Upload (Shared Hosting)

1. Download the ZIP file from GitHub
2. Extract on your local computer
3. Upload via FTP/SFTP to your web host
4. Create `config.php` from `config-sample.php`
5. Set proper permissions via FTP client

## Configuration

### Step 1: Create config.php

```bash
cp config-sample.php config.php
```

### Step 2: Generate Encryption Key

**Option A: Command Line**
```bash
php -r "echo bin2hex(random_bytes(32)) . PHP_EOL;"
```

**Option B: OpenSSL**
```bash
openssl rand -hex 32
```

**Option C: Online** (if you trust the source)
Visit: https://www.random.org/strings/ and generate a 64-character hex string

### Step 3: Edit Configuration

Edit `config.php` with your settings:

```php
<?php
// CRITICAL: Update this with your generated key
define('ENCRYPTION_KEY', 'your-64-character-hex-key-here');

// Update with your actual URL (no trailing slash)
define('APP_URL', 'https://example.com/secureshare');

// Optional: Customize other settings
define('EXPIRATION_TIME', 86400);  // 24 hours
define('TIMEZONE', 'America/New_York');
```

### Step 4: Set Permissions

**Linux/Unix:**
```bash
# Application directory
chmod 755 /var/www/secureshare

# Storage directory (must be writable)
chmod 755 /var/www/secureshare/storage
chmod 644 /var/www/secureshare/storage/*.json
chmod 644 /var/www/secureshare/storage/.htaccess

# Config file (readable by web server only)
chmod 600 /var/www/secureshare/config.php

# If web server user is different (e.g., www-data)
chown -R www-data:www-data /var/www/secureshare
```

**Shared Hosting:**
- Set `storage/` to 755 (rwxr-xr-x)
- Set `storage/*.json` to 644 (rw-r--r--)
- Set `config.php` to 600 or 400 (read-only)

## Web Server Setup

### Apache (with .htaccess)

SecureShare includes a `.htaccess` file that should work automatically if mod_rewrite is enabled.

#### 1. Enable mod_rewrite

```bash
# Ubuntu/Debian
sudo a2enmod rewrite
sudo systemctl restart apache2

# CentOS/RHEL
# Usually enabled by default, check with:
httpd -M | grep rewrite
```

#### 2. Configure Virtual Host

**/etc/apache2/sites-available/secureshare.conf:**
```apache
<VirtualHost *:80>
    ServerName secrets.example.com
    DocumentRoot /var/www/secureshare/secureshare

    <Directory /var/www/secureshare/secureshare>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    # Redirect to HTTPS (after SSL setup)
    # Redirect permanent / https://secrets.example.com/

    ErrorLog ${APACHE_LOG_DIR}/secureshare-error.log
    CustomLog ${APACHE_LOG_DIR}/secureshare-access.log combined
</VirtualHost>
```

Enable the site:
```bash
sudo a2ensite secureshare
sudo systemctl reload apache2
```

#### 3. Subdirectory Installation

If installing in a subdirectory (e.g., `https://example.com/secureshare/`):

Edit `.htaccess` and update:
```apache
# Change this line:
RewriteBase /

# To:
RewriteBase /secureshare/
```

Update `config.php`:
```php
define('APP_URL', 'https://example.com/secureshare');
```

### Nginx

Create Nginx configuration:

**/etc/nginx/sites-available/secureshare:**
```nginx
server {
    listen 80;
    server_name secrets.example.com;
    root /var/www/secureshare/secureshare;
    index router.php index.php;

    # Security headers
    add_header X-Frame-Options "DENY" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header Referrer-Policy "no-referrer" always;

    # Main location
    location / {
        try_files $uri $uri/ /router.php?$query_string;
    }

    # PHP processing
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
        fastcgi_index router.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    # Deny access to config and sensitive files
    location ~ ^/(config\.php|\.git|storage/|\.htaccess|README\.md|INSTALL\.md|LICENSE) {
        deny all;
        return 404;
    }

    # Deny access to hidden files
    location ~ /\. {
        deny all;
        return 404;
    }

    # Static files caching
    location ~* \.(css|js|jpg|jpeg|png|gif|ico|svg|woff|woff2|ttf|eot)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }

    access_log /var/log/nginx/secureshare-access.log;
    error_log /var/log/nginx/secureshare-error.log;
}
```

Enable the site:
```bash
sudo ln -s /etc/nginx/sites-available/secureshare /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

## SSL/HTTPS Setup

### Using Let's Encrypt (Recommended)

#### Apache:
```bash
sudo apt install certbot python3-certbot-apache
sudo certbot --apache -d secrets.example.com
```

#### Nginx:
```bash
sudo apt install certbot python3-certbot-nginx
sudo certbot --nginx -d secrets.example.com
```

### After SSL Setup

1. Update `config.php` with HTTPS URL:
```php
define('APP_URL', 'https://secrets.example.com');
```

2. Enable HSTS in `.htaccess` (Apache) or Nginx config:
```apache
# Apache (.htaccess)
Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains; preload"
```

```nginx
# Nginx
add_header Strict-Transport-Security "max-age=31536000; includeSubDomains; preload" always;
```

## Security Hardening

### 1. File Permissions

```bash
# Restrict config.php (only web server can read)
chmod 400 config.php
chown www-data:www-data config.php

# Restrict storage directory
chmod 700 storage
chown www-data:www-data storage
```

### 2. Move Sensitive Files

Consider moving `config.php` outside the web root:

```php
// In router.php, index.php, view.php, change:
require_once __DIR__ . '/config.php';

// To:
require_once '/var/secure/secureshare-config.php';
```

### 3. Disable PHP Execution in Storage

Already included in `storage/.htaccess`, but verify:

```apache
<FilesMatch "\.php$">
    Require all denied
</FilesMatch>
```

### 4. Enable PHP Security Features

In `php.ini` or `.htaccess`:

```ini
expose_php = Off
display_errors = Off
log_errors = On
error_log = /var/log/php/errors.log
```

### 5. Firewall Rules

```bash
# UFW (Ubuntu)
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw enable

# Fail2ban (optional, for brute-force protection)
sudo apt install fail2ban
```

## API (Optional)

SecureShare can expose a token-protected endpoint, `POST /api/create`, for creating secrets from scripts and other tools. It is disabled until you set a token.

### Step 1: Generate a token

```bash
php -r "echo bin2hex(random_bytes(32)) . PHP_EOL;"
```

### Step 2: Add it to config.php

```php
define('API_TOKEN', 'your-generated-token');
```

The token must be at least 32 characters. Leave it empty (`''`) to keep the API off; the endpoint then returns 404.

### Step 3: Test it

```bash
curl -X POST https://example.com/secureshare/api/create \
  -H "Authorization: Bearer your-generated-token" \
  -H "Content-Type: application/json" \
  -d '{"secret": "test secret"}'
```

A successful call returns `{"success": true, "url": "...", "expires": "..."}`, the same as the web form. A missing or wrong token returns 401. Requests with a valid token skip the per-IP rate limit.

### Authorization header on Apache

Under PHP-FPM or CGI, Apache often drops the `Authorization` header. The bundled `.htaccess` passes it through, and SecureShare also reads `REDIRECT_HTTP_AUTHORIZATION`. If you get 401 with the correct token, confirm `mod_rewrite` is enabled and `.htaccess` is being read (`AllowOverride All`). Nginx passes the header by default.

## Troubleshooting

### Issue: "Encryption key not set" Error

**Solution:** Edit `config.php` and update `ENCRYPTION_KEY` with a generated key:
```bash
php -r "echo bin2hex(random_bytes(32)) . PHP_EOL;"
```

### Issue: 500 Internal Server Error

**Possible Causes:**
1. `.htaccess` syntax error - check Apache error log
2. mod_rewrite not enabled - run `sudo a2enmod rewrite`
3. PHP errors - enable `display_errors` temporarily to see errors

**Check logs:**
```bash
# Apache
tail -f /var/log/apache2/error.log

# Nginx
tail -f /var/log/nginx/error.log

# PHP-FPM
tail -f /var/log/php8.1-fpm.log
```

### Issue: Storage Directory Not Writable

**Solution:**
```bash
chmod 755 storage
chown www-data:www-data storage
```

Test by creating a file:
```bash
sudo -u www-data touch storage/test.txt
```

### Issue: CSS/JS Not Loading

**Possible Causes:**
1. Incorrect `APP_URL` in config.php
2. RewriteBase not set correctly (subdirectory install)

**Solution:** Check browser console for 404 errors and verify paths

### Issue: "Rate limit exceeded" Immediately

**Cause:** System clock incorrect or storage/rate_limits.json corrupted

**Solution:**
```bash
# Reset rate limits
echo "{}" > storage/rate_limits.json

# Check system time
date
```

### Issue: Secrets Can't Be Decrypted

**Cause:** Encryption key changed after secrets were created

**Solution:** If you changed the encryption key, old secrets are unrecoverable. Use the original key or clear storage:
```bash
echo "{}" > storage/secrets.json
```

## Upgrading

### Standard Upgrade

```bash
# 1. Backup current installation
cp config.php config.php.backup
tar -czf storage-backup-$(date +%Y%m%d).tar.gz storage/

# 2. Pull latest code
git pull origin main

# 3. Compare config files
diff config.php config-sample.php

# 4. Update config.php with any new options

# 5. Test in staging environment first!
```

### Upgrading to 1.1.0

Version 1.1.0 adds the optional API. No changes are required: a `config.php` without `API_TOKEN` keeps the API disabled. To enable it, add `define('API_TOKEN', '...');` (see [API (Optional)](#api-optional)) and update `APP_VERSION` to `'1.1.0'` in your `config.php` so the footer shows the new version. Also copy the new `.htaccess`, which passes the `Authorization` header through to PHP.

### Breaking Changes

Always check the [CHANGELOG.md](CHANGELOG.md) for breaking changes before upgrading.

## Post-Installation

### Testing Checklist

- [ ] Visit homepage - form loads correctly
- [ ] Create a test secret - link is generated
- [ ] View the secret - decrypts correctly
- [ ] Wait for expiration (or manually edit created_at in storage/secrets.json)
- [ ] Verify expired secret shows error
- [ ] Test rate limiting (create 6 secrets quickly)
- [ ] Check mobile responsiveness
- [ ] Verify HTTPS (if configured)
- [ ] Test copy-to-clipboard functionality

### Monitoring

Set up monitoring for:
- Disk space (storage directory)
- HTTP 500 errors
- SSL certificate expiration
- Backup success

### Backups

Automated backup script example:

```bash
#!/bin/bash
# /usr/local/bin/backup-secureshare.sh

BACKUP_DIR="/backups/secureshare"
TIMESTAMP=$(date +%Y%m%d-%H%M%S)

# Create backup directory
mkdir -p "$BACKUP_DIR"

# Backup config and storage
tar -czf "$BACKUP_DIR/secureshare-$TIMESTAMP.tar.gz" \
    /var/www/secureshare/config.php \
    /var/www/secureshare/storage/

# Keep only last 30 days
find "$BACKUP_DIR" -name "secureshare-*.tar.gz" -mtime +30 -delete
```

Add to crontab:
```bash
# Daily backup at 2 AM
0 2 * * * /usr/local/bin/backup-secureshare.sh
```

## Support

If you encounter issues not covered here:

1. Check [GitHub Issues](https://github.com/fatlabllc/secureshare-php/issues)
2. Review the [FAQ in README.md](README.md#faq)
3. Open a new issue with:
   - PHP version (`php -v`)
   - Web server (Apache/Nginx + version)
   - Error messages from logs
   - Steps to reproduce

---

**Need help?** Visit [https://fatlabwebsupport.com](https://fatlabwebsupport.com) or open an issue on GitHub.
