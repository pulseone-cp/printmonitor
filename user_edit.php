<?php
/**
 * User Edit controller
 * 
 * This file handles editing an existing user.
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

// Get user ID from URL parameter
$userId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($userId <= 0) {
    // Invalid user ID, redirect to user list
    $_SESSION['flash_message'] = 'Invalid user ID.';
    $_SESSION['flash_type'] = 'danger';
    header('Location: ' . getRelativeUrl('users.php'));
    exit;
}

// Initialize models
$userModel = new \Model\User();

// Get user details
$userObj = new \Model\User();
if (!$userObj->find($userId)) {
    // User not found, redirect to user list
    $_SESSION['flash_message'] = 'User not found.';
    $_SESSION['flash_type'] = 'danger';
    header('Location: ' . getRelativeUrl('users.php'));
    exit;
}

$user = $userObj->toArray();

// Check if this is the last admin
$isLastAdmin = false;
if ($user['isAdmin'] && $userModel->countAdmins() <= 1) {
    $isLastAdmin = true;
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $isAdmin = isset($_POST['isAdmin']) ? (bool)$_POST['isAdmin'] : false;
    
    // If this is the last admin, force admin status to remain true
    if ($isLastAdmin && $user['isAdmin']) {
        $isAdmin = true;
    }
    
    // Validate input
    $errors = [];
    
    if (empty($username)) {
        $errors[] = 'Username is required.';
    } elseif ($userModel->usernameExists($username, $userId)) {
        $errors[] = 'Username already exists.';
    }
    
    if (!empty($email) && $userModel->emailExists($email, $userId)) {
        $errors[] = 'Email already exists.';
    }
    
    if (empty($errors)) {
        // Update user
        if ($userObj->updateUser($username, $email, $isAdmin)) {
            // Set success message
            $_SESSION['flash_message'] = 'User updated successfully.';
            $_SESSION['flash_type'] = 'success';
            
            // Redirect to user list
            header('Location: ' . getRelativeUrl('users.php'));
            exit;
        } else {
            $errors[] = 'Failed to update user.';
        }
    }
    
    // If we get here, there were errors
    if (!empty($errors)) {
        $errorMessage = implode(' ', $errors);
        $_SESSION['flash_message'] = $errorMessage;
        $_SESSION['flash_type'] = 'danger';
    }
}

// Assign data to template
$s->assign('pageTitle', 'Edit User: ' . $user['username']);
$s->assign('activePage', 'users');
$s->assign('isEdit', true);
$s->assign('user', $user);
$s->assign('isLastAdmin', $isLastAdmin);

// Display user form
$s->display('user_form.tpl');