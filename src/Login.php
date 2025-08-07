<?php
/**
 * Login class for authentication
 * 
 * @author Junie
 * @version 1.0
 */
class Login {
    /**
     * Initialize session
     */
    public static function initSession(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    /**
     * Check if user is logged in
     * 
     * @return bool
     */
    public static function isLoggedIn(): bool {
        return isset($_SESSION["user_id"]);
    }
    
    /**
     * Check if user is admin
     * 
     * @return bool
     */
    public static function isAdmin(): bool {
        return isset($_SESSION["is_admin"]) && $_SESSION["is_admin"] === true;
    }
    
    /**
     * Authenticate user
     * 
     * @param string $username
     * @param string $password
     * @return bool
     */
    public static function authenticate(string $username, string $password): bool {
        global $d;
        
        try {
            $user = $d->fetchOnePDO("
                SELECT userId, username, password, isAdmin 
                FROM user 
                WHERE LOWER(username) = LOWER(?)
            ", [$username]);
            
            if ($user && password_verify($password, $user["password"])) {
                $_SESSION["user_id"] = $user["userId"];
                $_SESSION["username"] = $user["username"];
                $_SESSION["is_admin"] = (bool)$user["isAdmin"];
                
                // Update last login
                $d->queryPDO("
                    UPDATE user 
                    SET lastLogin = CURRENT_TIMESTAMP 
                    WHERE userId = ?
                ", [$user["userId"]]);
                
                return true;
            }
            
            return false;
        } catch (\Database\DatabaseQueryException $e) {
            error_log("Authentication error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Logout user
     */
    public static function logout(): void {
        $_SESSION = [];
        
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                "",
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }
        
        session_destroy();
    }
}