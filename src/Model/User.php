<?php
/**
 * User model
 * 
 * @author Junie
 * @version 1.0
 */

namespace Model;

class User extends Model
{
    /**
     * Constructor
     * 
     * @param \Database\Database|null $db The database connection
     */
    public function __construct(?\Database\Database $db = null)
    {
        parent::__construct($db);
        $this->table = 'user';
        $this->primaryKey = 'userId';
    }
    
    /**
     * Find a user by username
     * 
     * @param string $username The username
     * @return static|null The user or null if not found
     */
    public function findByUsername(string $username): ?static
    {
        $result = $this->db->fetchOnePDO("SELECT * FROM {$this->table} WHERE username = ?", [$username]);
        
        if ($result) {
            return $this->fromArray($result);
        }
        
        return null;
    }
    
    /**
     * Check if a username exists
     * 
     * @param string $username The username
     * @param int|null $excludeUserId User ID to exclude from the check (for updates)
     * @return bool True if the username exists, false otherwise
     */
    public function usernameExists(string $username, ?int $excludeUserId = null): bool
    {
        $query = "SELECT COUNT(*) as count FROM {$this->table} WHERE username = ?";
        $params = [$username];
        
        if ($excludeUserId !== null) {
            $query .= " AND {$this->primaryKey} != ?";
            $params[] = $excludeUserId;
        }
        
        $result = $this->db->fetchOnePDO($query, $params);
        
        return (int)($result['count'] ?? 0) > 0;
    }
    
    /**
     * Check if an email exists
     * 
     * @param string $email The email
     * @param int|null $excludeUserId User ID to exclude from the check (for updates)
     * @return bool True if the email exists, false otherwise
     */
    public function emailExists(string $email, ?int $excludeUserId = null): bool
    {
        if (empty($email)) {
            return false;
        }
        
        $query = "SELECT COUNT(*) as count FROM {$this->table} WHERE email = ?";
        $params = [$email];
        
        if ($excludeUserId !== null) {
            $query .= " AND {$this->primaryKey} != ?";
            $params[] = $excludeUserId;
        }
        
        $result = $this->db->fetchOnePDO($query, $params);
        
        return (int)($result['count'] ?? 0) > 0;
    }
    
    /**
     * Create a new user
     * 
     * @param string $username The username
     * @param string $password The password (will be hashed)
     * @param string|null $email The email
     * @param bool $isAdmin Whether the user is an admin
     * @return bool True if the user was created, false otherwise
     */
    public function createUser(string $username, string $password, ?string $email = null, bool $isAdmin = false): bool
    {
        // Check if username already exists
        if ($this->usernameExists($username)) {
            return false;
        }
        
        // Check if email already exists
        if (!empty($email) && $this->emailExists($email)) {
            return false;
        }
        
        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // Create user
        $this->username = $username;
        $this->password = $hashedPassword;
        $this->email = $email;
        $this->isAdmin = $isAdmin;
        
        return $this->save();
    }
    
    /**
     * Update a user
     * 
     * @param string $username The username
     * @param string|null $email The email
     * @param bool $isAdmin Whether the user is an admin
     * @return bool True if the user was updated, false otherwise
     */
    public function updateUser(string $username, ?string $email = null, bool $isAdmin = false): bool
    {
        if (!isset($this->data[$this->primaryKey])) {
            return false;
        }
        
        $userId = $this->data[$this->primaryKey];
        
        // Check if username already exists
        if ($this->usernameExists($username, $userId)) {
            return false;
        }
        
        // Check if email already exists
        if (!empty($email) && $this->emailExists($email, $userId)) {
            return false;
        }
        
        // Update user
        $this->username = $username;
        $this->email = $email;
        $this->isAdmin = $isAdmin;
        
        return $this->save();
    }
    
    /**
     * Change a user's password
     * 
     * @param string $password The new password (will be hashed)
     * @return bool True if the password was changed, false otherwise
     */
    public function changePassword(string $password): bool
    {
        if (!isset($this->data[$this->primaryKey])) {
            return false;
        }
        
        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // Update password
        $this->password = $hashedPassword;
        
        return $this->save();
    }
    
    /**
     * Verify a password
     * 
     * @param string $password The password to verify
     * @return bool True if the password is correct, false otherwise
     */
    public function verifyPassword(string $password): bool
    {
        if (!isset($this->data['password'])) {
            return false;
        }
        
        return password_verify($password, $this->data['password']);
    }
    
    /**
     * Get all admins
     * 
     * @return array The admins
     */
    public function getAdmins(): array
    {
        return $this->findAll('isAdmin = ?', [true], 'username ASC');
    }
    
    /**
     * Count admins
     * 
     * @return int The number of admins
     */
    public function countAdmins(): int
    {
        return $this->count('isAdmin = ?', [true]);
    }
}