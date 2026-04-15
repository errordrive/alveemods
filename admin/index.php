<?php
/**
 * Admin Panel Entry Point
 * Redirects to login if not authenticated, dashboard if authenticated
 */

session_start();

// Check if user is logged in
if (isset($_SESSION['user_id']) && isset($_SESSION['email'])) {
    // Redirect to dashboard
    header('Location: dashboard.php');
} else {
    // Redirect to login
    header('Location: login.php');
}
exit;
