<?php
/**
 * User Add controller
 * 
 * This file handles adding a new user.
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

// Initialize models
$userModel = new \Model\User();

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirmPassword'] ?? '';
    $email = trim($_POST['email'] ?? '');
    $isAdmin = isset($_POST['isAdmin']) ? (bool)$_POST['isAdmin'] : false;
    
    // Validate input
    $errors = [];
    
    if (empty($username)) {
        $errors[] = 'Username is required.';
    } elseif ($userModel->usernameExists($username)) {
        $errors[] = 'Username already exists.';
    }
    
    if (empty($password)) {
        $errors[] = 'Password is required.';
    } elseif ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }
    
    if (!empty($email) && $userModel->emailExists($email)) {
        $errors[] = 'Email already exists.';
    }
    
    if (empty($errors)) {
        // Create new user
        if ($userModel->createUser($username, $password, $email, $isAdmin)) {
            // Set success message
            $_SESSION['flash_message'] = 'User added successfully.';
            $_SESSION['flash_type'] = 'success';
            
            // Redirect to user list
            header('Location: ' . getRelativeUrl('users.php'));
            exit;
        } else {
            $errors[] = 'Failed to add user.';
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
$s->assign('pageTitle', 'Add User');
$s->assign('activePage', 'users');
$s->assign('isEdit', false);
$s->assign('user', []);
$s->assign('isLastAdmin', false);

// Display user form
$s->display('user_form.tpl');