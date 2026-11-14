<?php
/**
 * Authentication & Authorization Middleware
 * Handles user authentication, role-based access control, and session management
 */

namespace App\Middleware;

use App\Config\Database;
use App\Helpers\JwtHelper;
use App\Helpers\ResponseHelper;
use Exception;

class AuthMiddleware
{
    private Database $db;
    private ?array $currentUser = null;
    private ?array $userPermissions = null;
    
    public function __construct()
    {
        $this->db = Database::getInstance();
    }
    
    /**
     * Authenticate request via JWT or Session
     */
    public function authenticate(bool $requireAuth = true): ?array
    {
        $token = $this->getBearerToken();
        
        if ($token) {
            try {
                $payload = JwtHelper::decode($token);
                $userId = $payload['sub'] ?? null;
                
                if ($userId) {
                    $this->currentUser = $this->loadUser($userId);
                }
            } catch (Exception $e) {
                error_log("JWT authentication failed: " . $e->getMessage());
            }
        }
        
        // Fallback to session authentication
        if (!$this->currentUser && session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['user_id'])) {
            $this->currentUser = $this->loadUser($_SESSION['user_id']);
        }
        
        if ($requireAuth && !$this->currentUser) {
            ResponseHelper::unauthorized('Authentication required. Please log in.');
            return null;
        }
        
        return $this->currentUser;
    }
    
    /**
     * Check if user has required role
     */
    public function requireRole(string|array $roles): void
    {
        if (!$this->currentUser) {
            ResponseHelper::unauthorized('Authentication required');
            return;
        }
        
        $allowedRoles = is_array($roles) ? $roles : [$roles];
        $userRole = $this->currentUser['role_name'] ?? '';
        
        if (!in_array($userRole, $allowedRoles)) {
            ResponseHelper::forbidden('You do not have permission to access this resource');
            return;
        }
    }
    
    /**
     * Check if user has specific permission
     */
    public function requirePermission(string $permission): void
    {
        if (!$this->currentUser) {
            ResponseHelper::unauthorized('Authentication required');
            return;
        }
        
        if (!$this->hasPermission($permission)) {
            ResponseHelper::forbidden('Insufficient permissions');
            return;
        }
    }
    
    /**
     * Check if user has permission
     */
    public function hasPermission(string $permission): bool
    {
        if (!$this->currentUser) {
            return false;
        }
        
        // Super admin has all permissions
        if (($this->currentUser['role_name'] ?? '') === 'super_admin') {
            return true;
        }
        
        if ($this->userPermissions === null) {
            $this->loadPermissions();
        }
        
        return in_array($permission, $this->userPermissions ?? []);
    }
    
    /**
     * Get current authenticated user
     */
    public function getCurrentUser(): ?array
    {
        return $this->currentUser;
    }
    
    /**
     * Get user ID
     */
    public function getUserId(): ?int
    {
        return $this->currentUser['id'] ?? null;
    }
    
    /**
     * Get user role
     */
    public function getUserRole(): ?string
    {
        return $this->currentUser['role_name'] ?? null;
    }
    
    /**
     * Check if user owns a resource
     */
    public function isOwner(int $resourceUserId): bool
    {
        return $this->getUserId() === $resourceUserId;
    }
    
    /**
     * Check if user is admin level
     */
    public function isAdmin(): bool
    {
        $adminRoles = ['super_admin', 'admin'];
        return in_array($this->getUserRole() ?? '', $adminRoles);
    }
    
    /**
     * Check if user is expert
     */
    public function isExpert(): bool
    {
        return $this->getUserRole() === 'agricultural_expert';
    }
    
    /**
     * Load user data from database
     */
    private function loadUser(int $userId): ?array
    {
        $user = $this->db->fetchOne(
            "SELECT u.*, r.name as role_name, r.display_name as role_display, r.level as role_level 
             FROM users u 
             JOIN roles r ON u.role_id = r.id 
             WHERE u.id = :id AND u.deleted_at IS NULL AND u.status = 'active'",
            ['id' => $userId]
        );
        
        if (!$user) {
            return null;
        }
        
        // Unserialize JSON fields
        if (isset($user['preferences'])) {
            $user['preferences'] = json_decode($user['preferences'] ?? '{}', true);
        }
        
        return $user;
    }
    
    /**
     * Load user permissions
     */
    private function loadPermissions(): void
    {
        if (!$this->currentUser) {
            $this->userPermissions = [];
            return;
        }
        
        $permissions = $this->db->fetchAll(
            "SELECT p.name 
             FROM permissions p 
             JOIN role_permissions rp ON p.id = rp.permission_id 
             WHERE rp.role_id = :role_id",
            ['role_id' => $this->currentUser['role_id']]
        );
        
        $this->userPermissions = array_column($permissions, 'name');
    }
    
    /**
     * Get Bearer token from Authorization header
     */
    private function getBearerToken(): ?string
    {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        
        if (preg_match('/Bearer\s+(\S+)/i', $authHeader, $matches)) {
            return $matches[1];
        }
        
        return null;
    }
    
    /**
     * Generate CSRF token
     */
    public static function generateCsrfToken(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['csrf_token_time'] = time();
        }
        
        return $_SESSION['csrf_token'];
    }
    
    /**
     * Validate CSRF token
     */
    public static function validateCsrfToken(?string $token): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        
        if (empty($token) || empty($_SESSION['csrf_token'])) {
            return false;
        }
        
        // Check token expiry (1 hour)
        if ((time() - ($_SESSION['csrf_token_time'] ?? 0)) > 3600) {
            return false;
        }
        
        return hash_equals($_SESSION['csrf_token'], $token);
    }
    
    /**
     * Check rate limiting for login attempts
     */
    public function checkRateLimit(string $identifier, int $maxAttempts = 5, int $decayMinutes = 15): bool
    {
        $key = 'login_attempts_' . md5($identifier);
        $attempts = $_SESSION[$key]['count'] ?? 0;
        $lastAttempt = $_SESSION[$key]['time'] ?? 0;
        
        // Reset if decay period has passed
        if ((time() - $lastAttempt) > ($decayMinutes * 60)) {
            $_SESSION[$key] = ['count' => 0, 'time' => time()];
            return true;
        }
        
        if ($attempts >= $maxAttempts) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Increment rate limit counter
     */
    public function incrementRateLimit(string $identifier): void
    {
        $key = 'login_attempts_' . md5($identifier);
        $_SESSION[$key]['count'] = ($_SESSION[$key]['count'] ?? 0) + 1;
        $_SESSION[$key]['time'] = time();
    }
    
    /**
     * Clear rate limit
     */
    public function clearRateLimit(string $identifier): void
    {
        $key = 'login_attempts_' . md5($identifier);
        unset($_SESSION[$key]);
    }
}