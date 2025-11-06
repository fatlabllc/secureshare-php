<?php
/**
 * SecureShare - Main Router
 *
 * Routes all requests to appropriate handlers.
 * Handles secret creation (POST /create) and viewing (GET /view/{token}).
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

// Get the current URL path
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);

// Remove leading slash first
$path = ltrim($path, '/');

// Get the script directory (handles subdirectory installations)
$script_dir = dirname($_SERVER['SCRIPT_NAME']);
if ($script_dir !== '/') {
    $path = preg_replace('#^' . preg_quote(trim($script_dir, '/'), '#') . '/?#', '', $path);
}

// Remove trailing slash
$path = rtrim($path, '/');

// Route based on path
if (empty($path)) {
    // Homepage - show create form
    require_once __DIR__ . '/index.php';

} elseif ($path === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle secret creation (AJAX request)
    handleCreate();

} elseif (preg_match('#^view/([a-f0-9]{32})$#i', $path, $matches)) {
    // View secret page
    $token = $matches[1];
    require_once __DIR__ . '/view.php';

} else {
    // 404 - Page not found
    show404();
}

/**
 * Handle secret creation (AJAX endpoint)
 *
 * Validates input, checks rate limits, encrypts the secret,
 * and returns a JSON response with the secret URL.
 *
 * @return void Outputs JSON and exits
 */
function handleCreate() {
    header('Content-Type: application/json');

    // Check if secret was provided
    if (!isset($_POST['secret']) || empty(trim($_POST['secret']))) {
        http_response_code(400);
        echo json_encode([
            'error' => 'No secret provided'
        ]);
        return;
    }

    $secret = trim($_POST['secret']);

    // Validate size
    if (!Storage::validateSize($secret)) {
        http_response_code(400);
        echo json_encode([
            'error' => 'Secret is too large (max ' . number_format(MAX_SECRET_SIZE) . ' characters)'
        ]);
        return;
    }

    // Check rate limit
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    if (!Storage::checkRateLimit($ip)) {
        http_response_code(429);
        echo json_encode([
            'error' => 'Rate limit exceeded. You can only create ' . RATE_LIMIT_MAX . ' secrets per hour. Please try again later.'
        ]);
        return;
    }

    try {
        // Encrypt the secret
        $encryptionResult = Encryption::encrypt($secret);

        // Store it
        if (Storage::store($encryptionResult['token'], $encryptionResult['encrypted'], $encryptionResult['iv'])) {
            // Build the secret URL
            $secretUrl = APP_URL . '/view/' . $encryptionResult['token'];
            $expiresAt = time() + EXPIRATION_TIME;

            echo json_encode([
                'success' => true,
                'url' => $secretUrl,
                'token' => $encryptionResult['token'],
                'expires' => date('c', $expiresAt),
                'expires_human' => date('F j, Y \a\t g:i A T', $expiresAt)
            ]);
        } else {
            http_response_code(500);
            echo json_encode([
                'error' => 'Failed to save secret. Please try again.'
            ]);
        }
    } catch (Exception $e) {
        // Log error if debugging is enabled
        if (defined('DEBUG_MODE') && DEBUG_MODE && defined('ERROR_LOG_FILE') && ERROR_LOG_FILE) {
            error_log('[SecureShare] Encryption error: ' . $e->getMessage(), 3, ERROR_LOG_FILE);
        }

        http_response_code(500);
        echo json_encode([
            'error' => 'An error occurred while creating the secret. Please try again.'
        ]);
    }
}

/**
 * Display 404 Not Found page
 *
 * @return void
 */
function show404() {
    header("HTTP/1.0 404 Not Found");

    $pageTitle = 'Page Not Found';
    $pageDescription = 'The requested page could not be found.';

    require_once __DIR__ . '/includes/header.php';
    ?>

    <div class="container-sm">
        <div class="card">
            <h1 style="text-align: center; margin-bottom: 1rem;">404 - Page Not Found</h1>
            <p style="text-align: center; font-size: 1.125rem; color: #6c757d;">
                The page you are looking for does not exist or has been moved.
            </p>
            <div style="text-align: center; margin-top: 2rem;">
                <a href="<?php echo APP_URL; ?>/" class="btn btn-primary btn-lg">
                    ← Back to <?php echo APP_NAME; ?>
                </a>
            </div>
        </div>
    </div>

    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}
