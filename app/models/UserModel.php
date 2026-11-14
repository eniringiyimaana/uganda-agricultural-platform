<?php
namespace App\Models;

class UserModel extends BaseModel
{
    protected string $table = 'users';
    protected array $fillable = [
        'role_id', 'email', 'phone', 'password_hash', 'first_name', 'last_name',
        'avatar', 'status', 'email_verified', 'phone_verified', 'two_factor_enabled',
        'two_factor_secret', 'preferred_language', 'timezone'
    ];
    
    /**
     * Find user by email
     */
    public function findByEmail(string $email): ?array
    {
        return $this->db->fetchOne(
            "SELECT u.*, r.name as role_name, r.display_name as role_display 
             FROM users u 
             JOIN roles r ON u.role_id = r.id 
             WHERE u.email = ? AND u.deleted_at IS NULL",
            [$email]
        );
    }
    
    /**
     * Find user by phone
     */
    public function findByPhone(string $phone): ?array
    {
        return $this->db->fetchOne(
            "SELECT u.*, r.name as role_name, r.display_name as role_display 
             FROM users u 
             JOIN roles r ON u.role_id = r.id 
             WHERE u.phone = ? AND u.deleted_at IS NULL",
            [$phone]
        );
    }
    
    /**
     * Get users with roles and pagination
     */
    public function getUsersWithRoles(int $page = 1, int $perPage = 20, array $filters = []): array
    {
        $offset = ($page - 1) * $perPage;
        $where = ['u.deleted_at IS NULL'];
        $params = [];
        
        if (!empty($filters['role'])) {
            $where[] = "r.name = ?";
            $params[] = $filters['role'];
        }
        if (!empty($filters['status'])) {
            $where[] = "u.status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['search'])) {
            $where[] = "(u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }
        
        $whereClause = 'WHERE ' . implode(' AND ', $where);
        
        $sql = "SELECT u.id, u.email, u.phone, u.first_name, u.last_name, u.avatar, 
                       u.status, u.email_verified, u.phone_verified, u.last_login, u.created_at,
                       r.id as role_id, r.name as role_name, r.display_name as role_display
                FROM users u 
                JOIN roles r ON u.role_id = r.id 
                {$whereClause} 
                ORDER BY u.created_at DESC 
                LIMIT ? OFFSET ?";
        
        $params[] = $perPage;
        $params[] = $offset;
        
        $items = $this->db->fetchAll($sql, $params);
        
        $countSql = "SELECT COUNT(*) FROM users u JOIN roles r ON u.role_id = r.id {$whereClause}";
        $total = (int) $this->db->fetchColumn($countSql, array_slice($params, 0, -2));
        
        return [
            'items' => $items,
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => (int) ceil($total / $perPage)
        ];
    }
    
    /**
     * Update last login
     */
    public function updateLastLogin(int $userId, string $ip): void
    {
        $this->db->update(
            'users',
            ['last_login' => date('Y-m-d H:i:s'), 'login_ip' => $ip, 'failed_login_attempts' => 0, 'locked_until' => null],
            'id = :id',
            ['id' => $userId]
        );
    }
    
    /**
     * Increment failed login attempts
     */
    public function incrementFailedAttempts(int $userId): void
    {
        $this->db->query(
            "UPDATE users SET failed_login_attempts = failed_login_attempts + 1, 
             locked_until = CASE WHEN failed_login_attempts >= 4 THEN DATE_ADD(NOW(), INTERVAL 15 MINUTE) ELSE locked_until END
             WHERE id = ?",
            [$userId]
        );
    }
    
    /**
     * Get user count by role
     */
    public function getUserStats(): array
    {
        return $this->db->fetchAll(
            "SELECT r.display_name as role, COUNT(*) as count 
             FROM users u 
             JOIN roles r ON u.role_id = r.id 
             WHERE u.deleted_at IS NULL 
             GROUP BY r.id, r.display_name"
        );
    }
}