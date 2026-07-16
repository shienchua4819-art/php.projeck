<?php
/**
 * Authentication and role-based access control helpers.
 * config.php includes this file on every page, so calling
 * requireAdmin() / requireRider() at the top of a page is enough
 * to protect it.
 */

function isLoggedIn()
{
    return !empty($_SESSION['user_id']);
}

function currentUserId()
{
    return $_SESSION['user_id'] ?? null;
}

function currentUserRole()
{
    return $_SESSION['role'] ?? null;
}

/** Convenience getter, e.g. currentRiderId() for the riders.id of the logged-in rider. */
function currentRiderId()
{
    return $_SESSION['rider_id'] ?? null;
}

function redirectTo($path)
{
    header('Location: ' . $path);
    exit;
}

/** Blocks the page unless someone is logged in at all. */
function requireLogin()
{
    if (!isLoggedIn()) {
        redirectTo(BASE_URL . '/login.php');
    }
}

function requireAdmin()
{
    requireLogin();
    if (currentUserRole() !== 'admin') {
        redirectTo(BASE_URL . '/login.php');
    }
}

function requireRider()
{
    requireLogin();
    if (currentUserRole() !== 'rider') {
        redirectTo(BASE_URL . '/login.php');
    }
}

/**
 * Same role checks, but for API endpoints: returns a 401/403 JSON
 * response instead of redirecting (there is no page to redirect to).
 */
function apiRequireLogin()
{
    if (!isLoggedIn()) {
        jsonResponse(['success' => false, 'message' => 'Not authenticated.'], 401);
    }
}

function apiRequireAdmin()
{
    apiRequireLogin();
    if (currentUserRole() !== 'admin') {
        jsonResponse(['success' => false, 'message' => 'Admins only.'], 403);
    }
}

function apiRequireRider()
{
    apiRequireLogin();
    if (currentUserRole() !== 'rider') {
        jsonResponse(['success' => false, 'message' => 'Riders only.'], 403);
    }
}
