<?php
/**
 * SecureShare - Main Router
 *
 * Routes all requests to appropriate handlers.
 * Handles secret creation (POST /create), viewing (GET /view/{token}),
 * and the optional token-protected API (POST /api/create).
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

} elseif ($path === 'api/create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // Token-protected API endpoint (disabled unless API_TOKEN is set)
    handleApiCreate();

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

    $error = validateSecret($_POST['secret'] ?? null);
    if ($error !== null) {
        http_response_code(400);
        echo json_encode([
            'error' => $error
        ]);
        return;
    }

    $secret = trim($_POST['secret']);

    // Check rate limit
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    if (!Storage::checkRateLimit($ip)) {
        http_response_code(429);
        echo json_encode([
            'error' => 'Rate limit exceeded. You can only create ' . RATE_LIMIT_MAX . ' secrets per hour. Please try again later.'
        ]);
        return;
    }

    createSecretAndRespond($secret);
}

/**
 * Handle secret creation via the token-protected API
 *
 * Requires "Authorization: Bearer <API_TOKEN>" and a JSON body of
 * {"secret": "..."}. A valid token bypasses the per-IP rate limit.
 * Returns 404 when API_TOKEN is empty or not defined.
 *
 * @return void Outputs JSON and exits
 */
function handleApiCreate() {
    if (!isApiEnabled()) {
        show404();
    }

    header('Content-Type: application/json');
    header('Cache-Control: no-store');

    if (!isValidApiToken(getAuthorizationHeader())) {
        http_response_code(401);
        header('WWW-Authenticate: Bearer');
        echo json_encode([
            'error' => 'Unauthorized'
        ]);
        return;
    }

    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)) {
        http_response_code(400);
        echo json_encode([
            'error' => 'Request body must be JSON, for example {"secret": "..."}'
        ]);
        return;
    }

    $error = validateSecret($data['secret'] ?? null);
    if ($error !== null) {
        http_response_code(400);
        echo json_encode([
            'error' => $error
        ]);
        return;
    }

    createSecretAndRespond(trim($data['secret']));
}

/**
 * Validate a submitted secret (shared by the form and the API)
 *
 * @param mixed $value Raw submitted value
 * @return string|null Error message, or null if valid
 */
function validateSecret($value) {
    if (!is_string($value) || empty(trim($value))) {
        return 'No secret provided';
    }

    if (!Storage::validateSize(trim($value))) {
        return 'Secret is too large (max ' . number_format(MAX_SECRET_SIZE) . ' characters)';
    }

    return null;
}

/**
 * Encrypt, store, and output the JSON response for a new secret
 * (shared by the form and the API)
 *
 * @param string $secret Validated, trimmed secret
 * @return void Outputs JSON
 */
function createSecretAndRespond($secret) {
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
 * Whether the API is enabled
 *
 * Config files from before v1.1.0 do not define API_TOKEN; treat that as off.
 *
 * @return bool
 */
function isApiEnabled() {
    return defined('API_TOKEN') && is_string(API_TOKEN) && API_TOKEN !== '';
}

/**
 * Read the Authorization header
 *
 * Apache often strips it before PHP sees it (CGI/FastCGI), so also check
 * REDIRECT_HTTP_AUTHORIZATION, which the .htaccess rewrite rule sets.
 *
 * @return string Header value, or empty string
 */
function getAuthorizationHeader() {
    foreach (['HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION'] as $key) {
        if (!empty($_SERVER[$key])) {
            return $_SERVER[$key];
        }
    }

    if (function_exists('getallheaders')) {
        foreach (getallheaders() as $name => $value) {
            if (strcasecmp($name, 'Authorization') === 0) {
                return $value;
            }
        }
    }

    return '';
}

/**
 * Check a "Bearer <token>" header against API_TOKEN in constant time
 *
 * @param string $header Authorization header value
 * @return bool
 */
function isValidApiToken($header) {
    if (!preg_match('/^Bearer\s+(\S+)$/i', trim($header), $matches)) {
        return false;
    }

    return hash_equals((string) API_TOKEN, $matches[1]);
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
