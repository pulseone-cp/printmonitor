<?php

namespace Auth;

/**
 * User class for authentication and permission management
 */
class User
{
    private ?int $userId = null;
    private ?string $username = null;
    private ?string $email = null;
    private bool $isAdmin = false;
    private ?string $lastLogin = null;
    private bool $isActive = true;
    
    /**
     * Authenticate a user with username and password
     *
     * @param string $username The username
     * @param string $password The password (plain text)
     * @return User|null Returns User object if authentication successful, null otherwise
     */
    public static function authenticate(string $username, string $password): ?User
    {
        global $d, $DB_PREFIX;
        
        $userData = $d->fetchOnePDO(
            "SELECT userId, username, password, email, isAdmin, lastLogin, active 
             FROM {$DB_PREFIX}user 
             WHERE username = ? AND active = 1", 
            [$username]
        );
        
        if ($userData && password_verify($password, $userData['password'])) {
            // Update last login time
            $d->query("UPDATE {$DB_PREFIX}user SET lastLogin = NOW() WHERE userId = {$userData['userId']}");
            
            // Create and return user object
            $user = new self();
            $user->userId = (int)$userData['userId'];
            $user->username = $userData['username'];
            $user->email = $userData['email'];
            $user->isAdmin = (bool)$userData['isAdmin'];
            $user->lastLogin = $userData['lastLogin'];
            $user->isActive = (bool)$userData['active'];
            
            return $user;
        }
        
        return null;
    }
    
    /**
     * Load user from session
     *
     * @return User|null Returns User object if session contains valid user, null otherwise
     */
    public static function fromSession(): ?User
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (isset($_SESSION['user_id'])) {
            global $d, $DB_PREFIX;
            
            $userData = $d->fetchOnePDO(
                "SELECT userId, username, email, isAdmin, lastLogin, active 
                 FROM {$DB_PREFIX}user 
                 WHERE userId = ? AND active = 1", 
                [$_SESSION['user_id']]
            );
            
            if ($userData) {
                $user = new self();
                $user->userId = (int)$userData['userId'];
                $user->username = $userData['username'];
                $user->email = $userData['email'];
                $user->isAdmin = (bool)$userData['isAdmin'];
                $user->lastLogin = $userData['lastLogin'];
                $user->isActive = (bool)$userData['active'];
                
                return $user;
            }
        }
        
        return null;
    }
    
    /**
     * Save user to session
     *
     * @return void
     */
    public function saveToSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $_SESSION['user_id'] = $this->userId;
        $_SESSION['username'] = $this->username;
        $_SESSION['is_admin'] = $this->isAdmin;
    }
    
    /**
     * Clear user session (logout)
     *
     * @return void
     */
    public static function logout(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Unset all session variables
        $_SESSION = [];
        
        // If it's desired to kill the session, also delete the session cookie.
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        
        // Finally, destroy the session.
        session_destroy();
    }
    
    /**
     * Check if user is authenticated
     *
     * @return bool True if user is authenticated, false otherwise
     */
    public function isAuthenticated(): bool
    {
        return $this->userId !== null;
    }
    
    /**
     * Check if user is an admin
     *
     * @return bool True if user is an admin, false otherwise
     */
    public function isAdmin(): bool
    {
        return $this->isAdmin;
    }
    
    /**
     * Get user ID
     *
     * @return int|null User ID or null if not authenticated
     */
    public function getUserId(): ?int
    {
        return $this->userId;
    }
    
    /**
     * Get username
     *
     * @return string|null Username or null if not authenticated
     */
    public function getUsername(): ?string
    {
        return $this->username;
    }
    
    /**
     * Get user email
     *
     * @return string|null User email or null if not set
     */
    public function getEmail(): ?string
    {
        return $this->email;
    }
    
    /**
     * Get last login timestamp
     *
     * @return string|null Last login timestamp or null if not set
     */
    public function getLastLogin(): ?string
    {
        return $this->lastLogin;
    }
    
    /**
     * Check if user is active
     *
     * @return bool True if user is active, false otherwise
     */
    public function isActive(): bool
    {
        return $this->isActive;
    }
    
    /**
     * Create a new user
     *
     * @param string $username Username
     * @param string $password Password (plain text, will be hashed)
     * @param string|null $email Email (optional)
     * @param bool $isAdmin Whether the user is an admin (default: false)
     * @return int|null New user ID or null if creation failed
     */
    public static function create(string $username, string $password, ?string $email = null, bool $isAdmin = false): ?int
    {
        global $d, $DB_PREFIX;
        
        // Check if username already exists
        $existingUser = $d->fetchOnePDO(
            "SELECT userId FROM {$DB_PREFIX}user WHERE username = ?", 
            [$username]
        );
        
        if ($existingUser) {
            return null; // Username already exists
        }
        
        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert new user
        $d->queryPDO(
            "INSERT INTO {$DB_PREFIX}user (username, password, email, isAdmin, created, active) 
             VALUES (?, ?, ?, ?, NOW(), 1)",
            [$username, $hashedPassword, $email, $isAdmin ? 1 : 0]
        );
        
        return $d->lastInsertIdFromPdo();
    }
    
    /**
     * Update user password
     *
     * @param int $userId User ID
     * @param string $newPassword New password (plain text, will be hashed)
     * @return bool True if password was updated, false otherwise
     */
    public static function updatePassword(int $userId, string $newPassword): bool
    {
        global $d, $DB_PREFIX;
        
        // Hash new password
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        
        // Update password
        $d->queryPDO(
            "UPDATE {$DB_PREFIX}user SET password = ? WHERE userId = ?",
            [$hashedPassword, $userId]
        );
        
        return $d->getLink()->affected_rows > 0;
    }
    
    /**
     * Get all users
     *
     * @param bool $activeOnly Whether to return only active users (default: true)
     * @return array Array of user data
     */
    public static function getAll(bool $activeOnly = true): array
    {
        global $d, $DB_PREFIX;
        
        $query = "SELECT userId, username, email, isAdmin, lastLogin, created, active FROM {$DB_PREFIX}user";
        
        if ($activeOnly) {
            $query .= " WHERE active = 1";
        }
        
        $query .= " ORDER BY username";
        
        return $d->getPDO($query);
    }
    
    /**
     * Get user by ID
     *
     * @param int $userId User ID
     * @return array|null User data or null if not found
     */
    public static function getById(int $userId): ?array
    {
        global $d, $DB_PREFIX;
        
        return $d->fetchOnePDO(
            "SELECT userId, username, email, isAdmin, lastLogin, created, active 
             FROM {$DB_PREFIX}user 
             WHERE userId = ?",
            [$userId]
        );
    }
    
    /**
     * Update user active status
     *
     * @param int $userId User ID
     * @param bool $active New active status
     * @return bool True if status was updated, false otherwise
     */
    public static function setActive(int $userId, bool $active): bool
    {
        global $d, $DB_PREFIX;
        
        $d->queryPDO(
            "UPDATE {$DB_PREFIX}user SET active = ? WHERE userId = ?",
            [$active ? 1 : 0, $userId]
        );
        
        return $d->getLink()->affected_rows > 0;
    }
    
    /**
     * Update user admin status
     *
     * @param int $userId User ID
     * @param bool $isAdmin New admin status
     * @return bool True if status was updated, false otherwise
     */
    public static function setAdmin(int $userId, bool $isAdmin): bool
    {
        global $d, $DB_PREFIX;
        
        $d->queryPDO(
            "UPDATE {$DB_PREFIX}user SET isAdmin = ? WHERE userId = ?",
            [$isAdmin ? 1 : 0, $userId]
        );
        
        return $d->getLink()->affected_rows > 0;
    }
}