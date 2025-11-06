<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">

    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' - ' . APP_NAME : APP_NAME . ' - Secure Secret Sharing'; ?></title>

    <meta name="description" content="<?php echo isset($pageDescription) ? htmlspecialchars($pageDescription) : 'SecureShare allows you to securely share sensitive information using end-to-end encryption. Secrets expire after 24 hours.'; ?>">
    <meta name="robots" content="noindex, nofollow">

    <!-- Favicon (using data URI for standalone) -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='0.9em' font-size='90'>🔒</text></svg>">

    <!-- Stylesheets -->
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/css/styles.css">

    <!-- Security Headers (meta tags) -->
    <meta http-equiv="X-Content-Type-Options" content="nosniff">
    <meta http-equiv="X-Frame-Options" content="DENY">
    <meta http-equiv="X-XSS-Protection" content="1; mode=block">
    <meta name="referrer" content="no-referrer">
</head>
<body>
    <header class="site-header">
        <div class="container">
            <a href="<?php echo APP_URL; ?>/" class="site-logo">
                <span class="site-logo-icon">🔒</span>
                <span><?php echo APP_NAME; ?></span>
            </a>
            <nav>
                <a href="<?php echo APP_URL; ?>/" class="btn btn-outline-secondary">New Secret</a>
            </nav>
        </div>
    </header>

    <main class="main-content">
