<?php
/**
 * SecureShare - View Secret Page
 *
 * Displays a decrypted secret retrieved by its token.
 * Validates the token, retrieves the encrypted data, and decrypts it for display.
 *
 * @package SecureShare
 * @author  FatLab
 * @license MIT
 */

// Load configuration
require_once __DIR__ . '/config.php';

// Load required libraries
require_once __DIR__ . '/lib/encryption.php';
require_once __DIR__ . '/lib/storage.php';

// Validate token
if (!isset($token) || !Encryption::isValidToken($token)) {
    header("HTTP/1.0 404 Not Found");
    $error = "Invalid secret link.";
    $errorType = "invalid";
} else {
    // Try to retrieve the secret
    $secretData = Storage::retrieve($token);

    if (!$secretData) {
        header("HTTP/1.0 404 Not Found");
        $error = "This secret has expired or does not exist.";
        $errorType = "expired";
    } else {
        // Decrypt the secret
        $decryptedSecret = Encryption::decrypt($secretData['encrypted'], $secretData['iv']);

        if ($decryptedSecret === false) {
            header("HTTP/1.0 500 Internal Server Error");
            $error = "Failed to decrypt secret. The encryption key may have changed.";
            $errorType = "decrypt_failed";
        } else {
            // Calculate expiration time
            $expirationTime = Storage::getExpirationTime($token);
            $expirationDate = date('F j, Y \a\t g:i A T', $expirationTime);
            $timeRemaining = $expirationTime - time();
            $hoursRemaining = floor($timeRemaining / 3600);
            $minutesRemaining = floor(($timeRemaining % 3600) / 60);
        }
    }
}

// Set page metadata
$pageTitle = isset($error) ? 'Secret Not Found' : 'View Secret';
$pageDescription = 'View your encrypted secret. This page can be accessed multiple times until the secret expires.';

// Include header
require_once __DIR__ . '/includes/header.php';
?>

<div class="container-sm">
    <h1 class="page-title"><?php echo APP_NAME; ?></h1>
    <p class="page-subtitle">View Your Encrypted Secret</p>

    <?php if (isset($error)): ?>
        <!-- Error Display -->
        <div class="card">
            <div class="alert alert-danger">
                <h3>
                    <?php
                    if ($errorType === 'expired') {
                        echo '⏰ Secret Expired or Not Found';
                    } elseif ($errorType === 'invalid') {
                        echo '❌ Invalid Link';
                    } else {
                        echo '⚠️ Error';
                    }
                    ?>
                </h3>
                <p><?php echo htmlspecialchars($error); ?></p>

                <?php if ($errorType === 'expired'): ?>
                    <p>Secrets are automatically deleted after <?php echo floor(EXPIRATION_TIME / 3600); ?> hours for security. This ensures that sensitive information doesn't remain accessible indefinitely.</p>
                <?php elseif ($errorType === 'invalid'): ?>
                    <p>The link you followed is not valid. Please check that you copied the entire URL correctly.</p>
                <?php endif; ?>

                <hr style="margin: 1.5rem 0; border: 0; border-top: 1px solid #f5c6cb;">

                <a href="<?php echo APP_URL; ?>/" class="btn btn-primary btn-lg">
                    Create a New Secret
                </a>
            </div>
        </div>

    <?php else: ?>
        <!-- Success Display -->
        <div class="card">
            <div class="alert alert-info mb-4">
                <strong>✅ Secret Retrieved Successfully</strong><br>
                <strong>Expires:</strong> <?php echo $expirationDate; ?>
                <?php if ($timeRemaining > 0): ?>
                    (<?php echo $hoursRemaining; ?>h <?php echo $minutesRemaining; ?>m remaining)
                <?php endif; ?>
            </div>

            <div class="card-gray">
                <div class="form-group">
                    <label for="secret-content" class="form-label">Secret Content:</label>
                    <textarea
                        id="secret-content"
                        class="form-control secret-display"
                        readonly
                        rows="12"
                    ><?php echo htmlspecialchars($decryptedSecret); ?></textarea>
                </div>

                <div class="actions">
                    <button class="btn btn-secondary btn-lg" id="copy-secret-btn">
                        📋 Copy Secret
                    </button>
                    <a href="<?php echo APP_URL; ?>/" class="btn btn-primary btn-lg">
                        ➕ Create New Secret
                    </a>
                </div>
            </div>

            <div class="security-notice mt-4">
                <h5>🛡️ Security Notice</h5>
                <ul>
                    <li>This secret can be viewed multiple times until it expires</li>
                    <li>Make sure you're on a secure network when viewing secrets</li>
                    <li>Clear your browser history after viewing sensitive information</li>
                    <li>The secret will be automatically deleted on <?php echo $expirationDate; ?></li>
                    <li>Anyone with this link can view the secret until it expires</li>
                </ul>
            </div>
        </div>

    <?php endif; ?>
</div>

<?php if (!isset($error)): ?>
<!-- Copy functionality for secret content -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const copyBtn = document.getElementById('copy-secret-btn');
    const secretContent = document.getElementById('secret-content');

    if (copyBtn && secretContent) {
        copyBtn.addEventListener('click', function() {
            // Select the text
            secretContent.select();
            secretContent.setSelectionRange(0, 99999); // For mobile devices

            try {
                // Try modern clipboard API first
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(secretContent.value).then(function() {
                        showCopySuccess();
                    }).catch(function() {
                        // Fallback to execCommand
                        fallbackCopy();
                    });
                } else {
                    // Use execCommand for older browsers
                    fallbackCopy();
                }
            } catch (err) {
                console.error('Copy failed:', err);
                alert('Failed to copy secret. Please copy manually.');
            }
        });

        function fallbackCopy() {
            try {
                const successful = document.execCommand('copy');
                if (successful) {
                    showCopySuccess();
                } else {
                    alert('Failed to copy secret. Please copy manually.');
                }
            } catch (err) {
                alert('Failed to copy secret. Please copy manually.');
            }
        }

        function showCopySuccess() {
            const originalText = copyBtn.textContent;
            copyBtn.textContent = '✓ Copied!';
            copyBtn.classList.remove('btn-secondary');
            copyBtn.classList.add('btn-success');

            setTimeout(function() {
                copyBtn.textContent = originalText;
                copyBtn.classList.remove('btn-success');
                copyBtn.classList.add('btn-secondary');
            }, 2000);
        }
    }
});
</script>
<?php endif; ?>

<?php
// Include footer
require_once __DIR__ . '/includes/footer.php';
?>
