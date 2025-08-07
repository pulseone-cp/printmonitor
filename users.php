<?php
/**
 * Users controller
 * 
 * This file displays the list of users.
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

// Get all users
$users = $userModel->findAll(null, [], 'username ASC');

// Get current user ID
$currentUserId = $_SESSION['user_id'];

// Get current user
$currentUser = null;
foreach ($users as $user) {
    if ($user['userId'] == $currentUserId) {
        $currentUser = $user;
        break;
    }
}

// If current user not found, get it directly
if (!$currentUser) {
    $currentUserObj = new \Model\User();
    $currentUserObj->find($currentUserId);
    $currentUser = $currentUserObj->toArray();
}

// Assign data to template
$s->assign('pageTitle', 'User Management');
$s->assign('activePage', 'users');
$s->assign('users', $users);
$s->assign('currentUserId', $currentUserId);
$s->assign('currentUser', $currentUser);

// Display user list
$s->display('users.tpl');