<?php
/**
 * SecureShare - Create Secret Page
 *
 * Main page for creating encrypted secrets that can be shared via secure links.
 *
 * @package SecureShare
 * @author  FatLab
 * @license MIT
 */

// Load configuration
require_once __DIR__ . '/config.php';

// Set page metadata
$pageTitle = 'Create Secret';
$pageDescription = 'Share sensitive information securely with encrypted, time-limited links. Secrets automatically expire after ' . floor(EXPIRATION_TIME / 3600) . ' hours.';

// Include header
require_once __DIR__ . '/includes/header.php';
?>

<div class="container-sm">
    <h1 class="page-title"><?php echo APP_NAME; ?></h1>
    <p class="page-subtitle">
        Share sensitive information securely with encrypted links.<br>
        Your secrets are encrypted and automatically expire after <?php echo floor(EXPIRATION_TIME / 3600); ?> hours.
    </p>

    <div class="card">
        <div class="card-gray">
            <form id="secret-form" method="POST" action="<?php echo APP_URL; ?>/create">
                <div class="form-group">
                    <label for="secret-input" class="form-label">Enter your secret:</label>
                    <textarea
                        id="secret-input"
                        name="secret"
                        class="form-control"
                        rows="8"
                        placeholder="Paste your sensitive information here... (passwords, API keys, private messages, etc.)"
                        maxlength="<?php echo MAX_SECRET_SIZE; ?>"
                        required
                    ></textarea>
                    <small class="form-text form-text-right">
                        <span id="char-count">0</span> / <?php echo number_format(MAX_SECRET_SIZE); ?> characters
                    </small>
                </div>

                <div class="security-info">
                    <h5>🔒 How your secret will be protected:</h5>
                    <ul>
                        <li>Encrypted using AES-256-CBC encryption</li>
                        <li>Accessible for <?php echo floor(EXPIRATION_TIME / 3600); ?> hours only</li>
                        <li>Automatically deleted after expiration</li>
                        <li>Viewable multiple times until it expires</li>
                    </ul>
                </div>

                <button type="submit" class="btn btn-primary btn-lg btn-block" id="create-btn">
                    Generate Secure Link
                </button>
            </form>
        </div>

        <!-- Success message (hidden by default) -->
        <div id="success-message" class="alert alert-success mt-4" style="display: none;">
            <h4>✅ Your secure link has been created!</h4>
            <p>Share this link with the intended recipient. It will expire automatically.</p>

            <div class="input-group mt-3">
                <input type="text" id="secret-url" class="form-control" readonly>
                <button class="btn btn-success" type="button" id="copy-btn">
                    Copy Link
                </button>
            </div>

            <p class="mt-3 mb-0">
                <small class="text-muted">
                    <strong>Link expires:</strong> <span id="expiration-time"></span>
                </small>
            </p>
        </div>

        <!-- Error message (hidden by default) -->
        <div id="error-message" class="alert alert-danger mt-4" style="display: none;">
            <strong>❌ Error:</strong> <span id="error-text"></span>
        </div>
    </div>

    <!-- Additional info -->
    <div class="card">
        <h3>How It Works</h3>
        <ol>
            <li><strong>Enter your secret</strong> - Type or paste sensitive information in the form above</li>
            <li><strong>Generate link</strong> - We encrypt your secret using AES-256-CBC and create a unique link</li>
            <li><strong>Share securely</strong> - Send the link via your preferred communication channel</li>
            <li><strong>Auto-delete</strong> - The secret is automatically deleted after <?php echo floor(EXPIRATION_TIME / 3600); ?> hours</li>
        </ol>

        <h3 class="mt-4">Best Practices</h3>
        <ul>
            <li>Share links through secure channels (encrypted messaging, secure email)</li>
            <li>Verify the recipient received the link before it expires</li>
            <li>Never include sensitive context in the same message as the link</li>
            <li>Be aware that secrets can be viewed multiple times before expiration</li>
            <li>For maximum security, delete the original secret from your device after sharing</li>
        </ul>

        <h3 class="mt-4">What NOT to Share</h3>
        <ul>
            <li>Credit card numbers or financial account details</li>
            <li>Social security numbers or national ID numbers</li>
            <li>Medical records or protected health information (unless compliant with regulations)</li>
            <li>Anything illegal or that violates terms of service</li>
        </ul>
    </div>
</div>

<?php
// Include footer
require_once __DIR__ . '/includes/footer.php';
?>
