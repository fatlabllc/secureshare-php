# SecureShare

> **Securely share passwords, API keys, and sensitive information with encrypted, time-limited links.**

[![License: GPL v2](https://img.shields.io/badge/License-GPL%20v2-blue.svg)](LICENSE)
[![PHP Version](https://img.shields.io/badge/PHP-%3E%3D7.4-8892BF.svg)](https://php.net)

🚀 **[Live Demo](https://fatlabwebsupport.com/secret/)** | 📚 **[Installation Guide](INSTALL.md)** | 🐛 **[Report Bug](https://github.com/fatlabllc/secureshare-php/issues)**

⭐ **Star this repo** to follow development | 👀 **Watch** for WordPress plugin updates

---

## 🎯 Why SecureShare?

After 14 years of managing hundreds of WordPress sites for nonprofits, political organizations, and growing businesses at **[FatLab Web Support](https://fatlabwebsupport.com)**, we faced a constant challenge: **how do you securely share credentials with clients?**

- ❌ **Email?** Passwords sit in inboxes forever
- ❌ **Slack/Teams?** Message history is searchable and archived
- ❌ **Password managers?** Requires both parties to use the same service
- ❌ **External services?** Your sensitive data on someone else's server

**SecureShare solves this.** Self-hosted, time-limited, encrypted secrets. No database required. Battle-tested in production at **[FatLab Web Support](https://fatlabwebsupport.com)** for secure client credential sharing.

---

## 🎉 Coming Soon: WordPress Plugin

We're building a native WordPress plugin version of SecureShare!

**Want to be notified when it launches?**
- ⭐ **Star this repo** for updates
- 👀 **Watch the WordPress version:** [secureshare-wordpress](https://github.com/fatlabllc/secureshare-wordpress)
- 📧 **Email us:** support@fatlabwebsupport.com to join the beta list

**Expected:** Q1 2025

---

## ✨ Features

- 🔐 **Strong Encryption** - AES-256-CBC encryption using OpenSSL
- ⏰ **Time-Based Expiration** - Secrets automatically delete after 24 hours (configurable)
- 🪶 **Lightweight** - Zero dependencies, file-based storage
- 🏠 **Self-Hosted** - Your data stays on your server, not third-party services
- 🚫 **Rate Limiting** - Prevents abuse with IP-based rate limiting
- 📱 **Mobile-Friendly** - Clean, responsive design that works on all devices
- ⚡ **Fast Setup** - No database, no Composer, just PHP
- 🎨 **Clean UI** - Simple, intuitive interface
- 🔒 **Security Headers** - Built-in CSRF protection and security headers

---

## 🚀 Quick Start

### Requirements

- PHP 7.4 or higher (tested up to PHP 8.3)
- OpenSSL PHP extension (usually enabled by default)
- Apache with mod_rewrite OR Nginx with URL rewriting
- Writable `storage/` directory

### Installation (5 Minutes)

> **📁 Important:** This repository contains a `secureshare/` subdirectory with the application files. When deploying, use the contents of the `secureshare/` folder (not the repository root). Deploy to your web server root or subdirectory (e.g., `/var/www/html/secureshare/`).

```bash
# 1. Clone the repository
git clone https://github.com/fatlabllc/secureshare-php.git
cd secureshare/secureshare

# 2. Create configuration file
cp config-sample.php config.php

# 3. Generate a secure encryption key
php -r "echo bin2hex(random_bytes(32)) . PHP_EOL;"

# 4. Edit config.php and update:
#    - ENCRYPTION_KEY (use the generated key above)
#    - APP_URL (should be https://example.com/secureshare)
nano config.php

# 5. Set permissions
chmod 755 storage
chmod 644 storage/*.json

# 6. Configure your web server (see INSTALL.md)
# Apache: Enable mod_rewrite
sudo a2enmod rewrite
sudo systemctl restart apache2

# 7. Visit your installation URL and test!
```

📖 **Detailed installation instructions:** See [INSTALL.md](INSTALL.md)

---

## 📖 Usage

### Creating a Secret

1. Navigate to your SecureShare installation
2. Enter your sensitive information (password, API key, private message)
3. Click "Generate Secure Link"
4. Share the link with your recipient via a secure channel

### Viewing a Secret

1. Recipient clicks the link
2. Secret is displayed in the browser
3. Secret remains accessible until it expires (default: 24 hours)

### Best Practices

- ✅ **Use the shortest expiration time practical** - Configure in `config.php`
- ✅ **Verify recipient before sharing** - Confirm you're sending to the right person
- ✅ **Use secure channels for links** - Don't share links in public forums
- ✅ **Combine with other security** - For critical data, share the link via one channel and confirm via another

---

## 🔌 API

SecureShare includes an optional, token-protected endpoint for creating secrets from scripts, CLIs, and ticketing tools. It is **off by default** and the public form is unchanged.

### Enable the API

Generate a token and set `API_TOKEN` in `config.php`:

```bash
php -r "echo bin2hex(random_bytes(32)) . PHP_EOL;"
```

```php
define('API_TOKEN', 'your-generated-token');
```

Leave `API_TOKEN` empty (or undefined, as in configs from before v1.1.0) and the endpoint returns 404.

### Create a secret

```bash
curl -X POST https://example.com/secureshare/api/create \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"secret": "my-database-password"}'
```

Response (same shape as the web form):

```json
{
  "success": true,
  "url": "https://example.com/secureshare/view/3d22d182ab4f3b5e8a351f6e0b9085c9",
  "token": "3d22d182ab4f3b5e8a351f6e0b9085c9",
  "expires": "2026-11-11T13:02:49-05:00",
  "expires_human": "November 11, 2026 at 1:02 PM EST"
}
```

| Status | Meaning |
|--------|---------|
| `200` | Secret created |
| `400` | Missing or empty secret, secret too large, or body is not JSON |
| `401` | Missing or invalid token |
| `404` | API disabled (`API_TOKEN` is empty) |

Notes:
- Requests with a valid token are **not** subject to the per-IP rate limit, so keep the token private.
- The token is compared in constant time (`hash_equals`). All API responses send `Cache-Control: no-store`.
- Always call the API over HTTPS.

---

## ⚙️ Configuration

All configuration is done in `config.php`. Key settings:

```php
// Security
define('ENCRYPTION_KEY', 'your-64-character-hex-key');  // REQUIRED: Generate with bin2hex(random_bytes(32))
define('EXPIRATION_TIME', 86400);   // 24 hours (in seconds)
define('MAX_SECRET_SIZE', 2000);    // Maximum secret size in characters

// Rate Limiting
define('RATE_LIMIT_MAX', 5);        // Max secrets per hour per IP
define('RATE_LIMIT_WINDOW', 3600);  // 1 hour (in seconds)

// API (optional)
define('API_TOKEN', '');           // Empty disables the API. See the API section.

// Application
define('APP_NAME', 'SecureShare');
define('APP_URL', 'https://example.com');  // No trailing slash
define('TIMEZONE', 'America/New_York');
```

### Common Expiration Times

```php
define('EXPIRATION_TIME', 3600);    // 1 hour
define('EXPIRATION_TIME', 86400);   // 24 hours (default)
define('EXPIRATION_TIME', 604800);  // 7 days
```

---

## 🏗️ Architecture

SecureShare uses a simple, self-contained architecture designed for reliability and ease of deployment:

- **File-based storage** - No database required, uses JSON files
- **AES-256-CBC encryption** - Industry-standard encryption
- **Router-based** - Clean URLs via `.htaccess` (Apache) or Nginx configuration
- **Vanilla PHP** - No frameworks or external dependencies
- **Vanilla JavaScript** - No jQuery or frontend frameworks

### Directory Structure

```
secureshare/                  # Repository root
├── README.md                 # This file
├── INSTALL.md                # Installation guide
├── LICENSE                   # MIT License
└── secureshare/              # Application directory (deploy this folder)
    ├── index.php             # Create secret page
    ├── view.php              # View secret page
    ├── router.php            # Main routing handler
    ├── config-sample.php     # Configuration template
    ├── .htaccess             # Apache URL rewriting + security
    ├── lib/
    │   ├── encryption.php    # Encryption/decryption class
    │   └── storage.php       # File-based storage class
    ├── storage/
    │   ├── .htaccess         # Blocks web access
    │   ├── secrets.json      # Encrypted secrets (auto-created)
    │   └── rate_limits.json  # Rate limiting data (auto-created)
    ├── includes/
    │   ├── header.php        # Page header
    │   └── footer.php        # Page footer
    ├── js/
    │   └── secureshare.js    # Client-side JavaScript
    └── css/
        └── styles.css        # All styles (no external frameworks)
```

---

## 🔒 Security

SecureShare implements multiple layers of security:

### Encryption
- **AES-256-CBC** with OpenSSL
- **Random IVs** per secret (prevents pattern detection)
- **32-byte encryption key** (SHA-256 hashed)
- **Cryptographically secure** token generation

### Storage Protection
- **.htaccess** blocks all web access to storage directory
- **File locking** prevents race conditions
- **Automatic cleanup** of expired secrets

### Input Validation
- **Token validation** (hex format, 32 characters)
- **Size limits** (configurable, default 2,000 characters)
- **XSS prevention** (htmlspecialchars on output)
- **Rate limiting** (configurable per IP)

### HTTP Security
- **Security headers** (X-Frame-Options, CSP, X-Content-Type-Options)
- **HTTPS ready** (configure in web server)
- **CSRF protection** on all forms

### Important Security Notes

⚠️ **Understand the Security Model:**

- **Time-based expiration only** - Secrets can be viewed multiple times until they expire
- **No authentication** - Anyone with the link can view the secret
- **File-based storage** - Suitable for small-to-medium deployments
- **No audit logging** - Access to secrets is not logged by default
- **Encryption key in config** - Use proper file permissions (chmod 600)

**For Production Use:**
- ✅ Use HTTPS (required for secure transmission)
- ✅ Set restrictive file permissions on `config.php`
- ✅ Consider moving `config.php` outside web root
- ✅ Monitor storage directory size
- ✅ Implement regular backups
- ✅ Keep PHP and web server updated

---

## 🎨 Customization

### Branding

Edit `config.php`:
```php
define('APP_NAME', 'Your Brand SecureShare');
```

### Styling

Edit `css/styles.css` to customize colors, fonts, and layout. All styles are self-contained - no external CSS frameworks.

---

## 🛠️ Use Cases

SecureShare is perfect for:

- **WordPress Agencies** - Share staging/production passwords with clients
- **Development Teams** - Distribute API keys to contractors
- **IT Support** - Emergency credential sharing
- **Client Handoffs** - Secure transfer of admin credentials
- **Small Teams** - Internal password sharing without complex infrastructure
- **Nonprofits** - Budget-friendly alternative to commercial services

---

## 🐛 Troubleshooting

### Common Issues

**"Encryption key not set" error:**
```bash
# Generate a new key
php -r "echo bin2hex(random_bytes(32)) . PHP_EOL;"
# Update ENCRYPTION_KEY in config.php
```

**Storage directory not writable:**
```bash
chmod 755 storage
chown www-data:www-data storage
```

**CSS/JS not loading:**
- Verify `APP_URL` in `config.php` is correct
- Check that mod_rewrite is enabled (Apache)

**Secrets can't be decrypted:**
- Encryption key was changed after secret creation
- Old secrets are unrecoverable if key changed

📖 **More troubleshooting:** See [INSTALL.md](INSTALL.md#troubleshooting)

---

## 🗺️ Roadmap

### 🔥 High Priority (Next Release)
- [ ] **Burn-after-reading mode** - One-time view option with auto-delete
- [ ] **Password protection** - Optional password on secrets for extra security
- [ ] **Custom expiration UI** - Easy selector for 1h, 12h, 24h, 7d options
- [ ] **Enhanced rate limiting** - More granular controls

### 📋 Future Enhancements
- [ ] **Database storage option** - MySQL/PostgreSQL for high-volume deployments
- [ ] **Email notifications** - Alert when secret is viewed
- [ ] **Audit logging** - Track secret access for compliance
- [x] **API access** - Token-protected secret creation (v1.1.0, see [API](#-api))
- [ ] **API retrieval** - Programmatic secret retrieval
- [ ] **WordPress plugin** - Native WordPress integration ⭐ (In active development)
- [ ] **Docker image** - Pre-configured container for easy deployment
- [ ] **Multi-language support** - Internationalization (i18n)

**Want a feature?** [Open an issue](https://github.com/fatlabllc/secureshare-php/issues) or submit a pull request!

---

## 🤝 Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

1. Fork the repository
2. Create your feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add some amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

### Reporting Issues

Found a bug or security issue?

- **Security issues:** Email security@fatlabwebsupport.com (**do NOT** open public issue)
- **Bugs:** [Open an issue](https://github.com/fatlabllc/secureshare-php/issues)
- **Feature requests:** [Start a discussion](https://github.com/fatlabllc/secureshare-php/discussions)

---

## 📜 License

This project is licensed under the GNU General Public License v2.0 or later - see the [LICENSE](LICENSE) file for details.

This ensures compatibility with WordPress and the broader open-source ecosystem.

---

## 💼 About FatLab Web Support

**[FatLab Web Support](https://fatlabwebsupport.com)** has been providing secure WordPress hosting and development services since 2010, specializing in nonprofits, political organizations, and growing businesses.

We manage hundreds of WordPress sites and understand the critical importance of secure credential sharing in agency work. SecureShare was built from 14 years of real-world experience handling sensitive client data.

### Our Services

- **Managed WordPress Hosting** - Cloudways Gold Agency Partner
- **Security Hardening & Monitoring** - Comprehensive WordPress security
- **Custom WordPress Development** - Tailored solutions for your needs
- **White-Label Support** - Support services for agencies
- **Political Campaign Compliance** - FEC-compliant hosting and development

**Need WordPress support?** → **[fatlabwebsupport.com](https://fatlabwebsupport.com)**

**Follow our work:**
- 🌐 Website: [fatlabwebsupport.com](https://fatlabwebsupport.com)
- 💼 LinkedIn: [linkedin.com/company/fatlab](https://linkedin.com/company/fatlab)
- 🐙 GitHub: [github.com/fatlabllc](https://github.com/fatlabllc)

---

## 🙏 Acknowledgments

- Built and maintained by **[FatLab Web Support](https://fatlabwebsupport.com)**
- Inspired by [PrivateBin](https://privatebin.info/) and [One-Time Secret](https://onetimesecret.com/)
- Built with security best practices from [OWASP](https://owasp.org/)

---

## 🌟 Support This Project

If SecureShare saves you time or improves your security workflow:

- ⭐ **Star this repo** - Help others discover it
- 👀 **Watch for updates** - Be notified of new releases
- 🐦 **Share on social media** - Spread the word
- 📝 **Write about it** - Blog post, tutorial, or review
- 🤝 **Contribute** - Code, documentation, or translations
- 💬 **Join discussions** - Share your use case or suggestions
- 🎯 **Request features** - Tell us what you need

**Building a WordPress site?** Check out our [WordPress plugin version](https://github.com/fatlabllc/secureshare-wordpress) (coming Q1 2025)

---

## 📞 Need Help?

- 📚 **Documentation:** [Installation Guide](INSTALL.md)
- 💬 **Discussions:** [GitHub Discussions](https://github.com/fatlabllc/secureshare-php/discussions)
- 🐛 **Issues:** [Bug Reports](https://github.com/fatlabllc/secureshare-php/issues)
- 📧 **Email:** support@fatlabwebsupport.com
- 🌐 **Website:** [fatlabwebsupport.com](https://fatlabwebsupport.com)

---

## ❓ FAQ

### Can I use this in production?

Yes! SecureShare is stable for production use in small-to-medium deployments. We recommend:
- Using HTTPS (required)
- Setting proper file permissions
- Regular backups
- Monitoring storage directory size

For high-traffic production deployments, consider the planned database storage option (roadmap).

### How is this different from OneTimeSecret.com or other services?

- **Self-hosted** - Your data stays on your server
- **No account required** - No registration or API keys
- **File-based** - No database to manage
- **Open source** - Fully auditable code
- **Free** - No usage limits or paid tiers
- **Customizable** - Modify to fit your exact needs

### Can secrets be viewed multiple times?

Yes. Unlike "burn-after-reading" services, SecureShare uses **time-based expiration**. Secrets can be viewed multiple times until they expire (default: 24 hours). This is by design for flexibility. A burn-after-reading mode is planned for a future release.

### How do I change the encryption key?

⚠️ **Warning:** Changing the encryption key will make all existing secrets unrecoverable. If you must change it:

1. Let existing secrets expire naturally, OR
2. Clear storage: `echo "{}" > storage/secrets.json`
3. Generate new key: `php -r "echo bin2hex(random_bytes(32)) . PHP_EOL;"`
4. Update `ENCRYPTION_KEY` in `config.php`

### Can I install this in a subdirectory?

Yes! See [INSTALL.md - Subdirectory Installation](INSTALL.md#3-subdirectory-installation) for instructions.

### Does this work with Nginx?

Yes! Nginx configuration is included in [INSTALL.md](INSTALL.md#nginx).

---

<div align="center">

**Built with ❤️ by [FatLab Web Support](https://fatlabwebsupport.com)**

Secure WordPress hosting and development for nonprofits, political organizations, and growing businesses since 2010.

**WordPress Plugin Coming Q1 2025** | [Watch secureshare-wordpress →](https://github.com/fatlabllc/secureshare-wordpress)

[⬆ Back to Top](#secureshare)

</div>
