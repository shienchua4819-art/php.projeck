<?php
/**
 * CSRF protection helpers.
 * A single token is stored per session and must be echoed into every
 * form (or AJAX request header) that performs a write operation.
 */

function csrfToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField()
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken()) . '">';
}

/**
 * Validates a token coming from POST body, JSON payload, or the
 * X-CSRF-Token header (used by the AJAX helper in assets/js/ajax.js).
 * Ends the request with a 403 if validation fails.
 */
function verifyCsrfToken($token = null)
{
    if ($token === null) {
        $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    }

    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid or expired security token. Please refresh the page.']);
        exit;
    }
}
