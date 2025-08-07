<?php

namespace Controllers;

use Auth\User;

/**
 * User controller
 */
class UserController extends Controller
{
    /**
     * Handle user request
     *
     * @return void
     */
    public function handle(): void
    {
        // Require authentication and admin privileges
        $this->requireAuthentication();
        $this->requireAdmin();
        
        // Get action
        $action = $this->get('action', 'list');
        
        // Handle action
        switch ($action) {
            case 'list':
                $this->listUsers();
                break;
            case 'add':
                $this->addUser();
                break;
            case 'edit':
                $this->editUser();
                break;
            case 'delete':
                $this->deleteUser();
                break;
            case 'profile':
                $this->userProfile();
                break;
            default:
                $this->redirect('index.php?page=users');
                break;
        }
    }
    
    /**
     * List users
     *
     * @return void
     */
    private function listUsers(): void
    {
        // Get all users
        $users = User::getAll(false);
        
        // Render users template
        $this->render('users', [
            'pageTitle' => 'User Management',
            'users' => $users
        ]);
    }
    
    /**
     * Add user
     *
     * @return void
     */
    private function addUser(): void
    {
        // Check if form was submitted
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Get form data
            $username = $this->post('username');
            $password = $this->post('password');
            $email = $this->post('email');
            $isAdmin = (bool)$this->post('is_admin', false);
            
            // Validate form data
            if (empty($username) || empty($password)) {
                $this->redirect('index.php?page=users&error=Username and password are required');
                return;
            }
            
            // Create user
            $userId = User::create($username, $password, $email, $isAdmin);
            if ($userId) {
                $this->redirect('index.php?page=users&success=User added successfully');
            } else {
                $this->redirect('index.php?page=users&error=Failed to add user. Username may already exist.');
            }
        } else {
            // Render add user template
            $this->render('user_add', [
                'pageTitle' => 'Add User'
            ]);
        }
    }
    
    /**
     * Edit user
     *
     * @return void
     */
    private function editUser(): void
    {
        // Get user ID
        $userId = (int)$this->get('id');
        
        // Check if user exists
        $userData = User::getById($userId);
        if (!$userData) {
            $this->redirect('index.php?page=users&error=User not found');
            return;
        }
        
        // Check if form was submitted
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Get form data
            $email = $this->post('email');
            $isAdmin = (bool)$this->post('is_admin', false);
            $active = (bool)$this->post('active', true);
            $password = $this->post('password');
            
            // Update user admin status
            User::setAdmin($userId, $isAdmin);
            
            // Update user active status
            User::setActive($userId, $active);
            
            // Update password if provided
            if (!empty($password)) {
                User::updatePassword($userId, $password);
            }
            
            // TODO: Update email (not implemented in User class yet)
            
            $this->redirect('index.php?page=users&success=User updated successfully');
        } else {
            // Render edit user template
            $this->render('user_edit', [
                'pageTitle' => 'Edit User',
                'user' => $userData
            ]);
        }
    }
    
    /**
     * Delete user
     *
     * @return void
     */
    private function deleteUser(): void
    {
        // Get user ID
        $userId = (int)$this->get('id');
        
        // Check if user exists
        $userData = User::getById($userId);
        if (!$userData) {
            $this->redirect('index.php?page=users&error=User not found');
            return;
        }
        
        // Prevent deleting self
        if ($userId === $this->user->getUserId()) {
            $this->redirect('index.php?page=users&error=You cannot delete your own account');
            return;
        }
        
        // Delete user (by setting active = false)
        if (User::setActive($userId, false)) {
            $this->redirect('index.php?page=users&success=User deactivated successfully');
        } else {
            $this->redirect('index.php?page=users&error=Failed to deactivate user');
        }
    }
    
    /**
     * User profile
     *
     * @return void
     */
    private function userProfile(): void
    {
        // Get current user
        $userId = $this->user->getUserId();
        $userData = User::getById($userId);
        
        // Check if form was submitted
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Get form data
            $currentPassword = $this->post('current_password');
            $newPassword = $this->post('new_password');
            $confirmPassword = $this->post('confirm_password');
            
            // Validate form data
            if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
                $this->redirect('index.php?page=users&action=profile&error=All fields are required');
                return;
            }
            
            if ($newPassword !== $confirmPassword) {
                $this->redirect('index.php?page=users&action=profile&error=New passwords do not match');
                return;
            }
            
            // Verify current password
            $user = User::authenticate($userData['username'], $currentPassword);
            if (!$user) {
                $this->redirect('index.php?page=users&action=profile&error=Current password is incorrect');
                return;
            }
            
            // Update password
            if (User::updatePassword($userId, $newPassword)) {
                $this->redirect('index.php?page=users&action=profile&success=Password updated successfully');
            } else {
                $this->redirect('index.php?page=users&action=profile&error=Failed to update password');
            }
        } else {
            // Render profile template
            $this->render('user_profile', [
                'pageTitle' => 'My Profile',
                'user' => $userData
            ]);
        }
    }
}