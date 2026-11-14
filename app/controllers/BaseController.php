<?php
namespace App\Controllers;

use App\Config\Database;
use App\Middleware\AuthMiddleware;
use App\Helpers\ResponseHelper;

abstract class BaseController
{
    protected Database $db;
    protected AuthMiddleware $auth;
    protected array $config;
    protected ?array $user = null;
    
    public function __construct(array $config)
    {
        $this->config = $config;
        $this->db = Database::getInstance();
        $this->auth = new AuthMiddleware();
    }
    
    /**
     * Require authentication
     */
    protected function requireAuth(): ?array
    {
        $this->user = $this->auth->authenticate(true);
        return $this->user;
    }
    
    /**
     * Require specific role
     */
    protected function requireRole(string|array $roles): void
    {
        $this->requireAuth();
        $this->auth->requireRole($roles);
    }
    
    /**
     * Require specific permission
     */
    protected function requirePermission(string $permission): void
    {
        $this->requireAuth();
        $this->auth->requirePermission($permission);
    }
    
    /**
     * Get authenticated user
     */
    protected function user(): ?array
    {
        return $this->user;
    }
    
    /**
     * Get user ID
     */
    protected function userId(): ?int
    {
        return $this->user['id'] ?? null;
    }
    
    /**
     * Parse pagination from input
     */
    protected function getPagination(array $input): array
    {
        $page = max(1, (int) ($input['page'] ?? 1));
        $perPage = min($this->config['pagination']['max_per_page'], max(1, (int) ($input['per_page'] ?? $this->config['pagination']['default_per_page'])));
        return [$page, $perPage];
    }
    
    /**
     * Parse filters from input
     */
    protected function getFilters(array $input, array $allowed): array
    {
        $filters = [];
        foreach ($allowed as $key) {
            if (isset($input[$key]) && $input[$key] !== '') {
                $filters[$key] = $input[$key];
            }
        }
        return $filters;
    }
    
    /**
     * Log audit action
     */
    protected function audit(string $action, string $entityType, ?int $entityId = null, array $details = []): void
    {
        try {
            $this->db->insert('audit_logs', [
                'user_id' => $this->userId(),
                'action' => $action,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'new_values' => json_encode($details),
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
                'description' => $action . ' ' . $entityType . ($entityId ? ' #' . $entityId : ''),
            ]);
        } catch (\Exception $e) {
            error_log("Audit log failed: " . $e->getMessage());
        }
    }
}