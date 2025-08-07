<?php
/**
 * User Change Password controller
 * 
 * This file handles changing a user's password.
 * 
 * @author Junie
 * @version 1.0
 */

// Include bootstrap to get database connection and models
require_once __DIR__ . '/src/bootstrap.php';

// Include model classes
require_once __DIR__ . '/src/Model/Model.php';
require_once __DIR__ . '/src/Model/User.php';

// Global Smarty instance
global $s;

// Check if user is logged in
if (!Login::isLoggedIn()) {
    // Redirect to login page
    header('Location: ' . getRelativeUrl('login.php'));
    exit;
}

// Check if user is admin
if (!Login::isAdmin()) {
    // Redirect to dashboard
    $_SESSION['flash_message'] = 'You do not have permission to access the user management page.';
    $_SESSION['flash_type'] = 'danger';
    header('Location: ' . getRelativeUrl('index.php'));
    exit;
}

// Check if this is a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    // Redirect to user list
    header('Location: ' . getRelativeUrl('users.php'));
    exit;
}

// Get form data
$userId = isset($_POST['userId']) ? (int)$_POST['userId'] : 0;
$newPassword = $_POST['newPassword'] ?? '';
$confirmNewPassword = $_POST['confirmNewPassword'] ?? '';

// Validate input
$errors = [];

if ($userId <= 0) {
    $errors[] = 'Invalid user ID.';
}

if (empty($newPassword)) {
    $errors[] = 'New password is required.';
} elseif ($newPassword !== $confirmNewPassword) {
    $errors[] = 'New passwords do not match.';
}

if (empty($errors)) {
    // Get user
    $userObj = new \Model\User();
    if ($userObj->find($userId)) {
        // Change password
        if ($userObj->changePassword($newPassword)) {
            // Set success message
            $_SESSION['flash_message'] = 'Password changed successfully.';
            $_SESSION['flash_type'] = 'success';
        } else {
            $errors[] = 'Failed to change password.';
        }
    } else {
        $errors[] = 'User not found.';
    }
}

// If there were errors, set error message
if (!empty($errors)) {
    $errorMessage = implode(' ', $errors);
    $_SESSION['flash_message'] = $errorMessage;
    $_SESSION['flash_type'] = 'danger';
}

// Redirect back to user edit page
header('Location: ' . getRelativeUrl('user_edit.php') . '?id=' . $userId);
exit;