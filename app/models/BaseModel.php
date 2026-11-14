<?php
/**
 * Base Model Class
 * Provides common CRUD operations for all models
 */

namespace App\Models;

use App\Config\Database;

abstract class BaseModel
{
    protected Database $db;
    protected string $table;
    protected string $primaryKey = 'id';
    protected array $fillable = [];
    protected array $hidden = ['password_hash', 'two_factor_secret'];
    protected bool $timestamps = true;
    protected ?string $deletedAt = 'deleted_at';
    
    public function __construct()
    {
        $this->db = Database::getInstance();
    }
    
    /**
     * Find by ID
     */
    public function find(int $id): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = :id";
        
        if ($this->deletedAt) {
            $sql .= " AND {$this->deletedAt} IS NULL";
        }
        
        return $this->db->fetchOne($sql, ['id' => $id]);
    }
    
    /**
     * Find by specific column
     */
    public function findBy(string $column, mixed $value): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$column} = :value";
        
        if ($this->deletedAt) {
            $sql .= " AND {$this->deletedAt} IS NULL";
        }
        
        return $this->db->fetchOne($sql, ['value' => $value]);
    }
    
    /**
     * Get all records with pagination
     */
    public function getAll(int $page = 1, int $perPage = 20, array $filters = [], array $orderBy = []): array
    {
        $offset = ($page - 1) * $perPage;
        $where = [];
        $params = [];
        
        if ($this->deletedAt) {
            $where[] = "{$this->deletedAt} IS NULL";
        }
        
        foreach ($filters as $key => $value) {
            if (is_array($value)) {
                $placeholders = implode(',', array_fill(0, count($value), '?'));
                $where[] = "{$key} IN ({$placeholders})";
                $params = array_merge($params, array_values($value));
            } elseif ($value === null) {
                $where[] = "{$key} IS NULL";
            } else {
                $where[] = "{$key} = ?";
                $params[] = $value;
            }
        }
        
        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        $orderClause = '';
        if (!empty($orderBy)) {
            $orders = [];
            foreach ($orderBy as $col => $dir) {
                $orders[] = "{$col} {$dir}";
            }
            $orderClause = 'ORDER BY ' . implode(', ', $orders);
        }
        
        $sql = "SELECT * FROM {$this->table} {$whereClause} {$orderClause} LIMIT ? OFFSET ?";
        $params[] = $perPage;
        $params[] = $offset;
        
        $items = $this->db->fetchAll($sql, $params);
        
        // Get total count
        $countSql = "SELECT COUNT(*) FROM {$this->table} {$whereClause}";
        $countParams = array_slice($params, 0, -2);
        $total = (int) $this->db->fetchColumn($countSql, $countParams);
        
        return [
            'items' => $this->cleanHidden($items),
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => (int) ceil($total / $perPage)
        ];
    }
    
    /**
     * Create new record
     */
    public function create(array $data): int
    {
        $data = $this->filterFillable($data);
        
        if ($this->timestamps && !isset($data['created_at'])) {
            $data['created_at'] = date('Y-m-d H:i:s');
        }
        
        return $this->db->insert($this->table, $data);
    }
    
    /**
     * Update record
     */
    public function update(int $id, array $data): bool
    {
        $data = $this->filterFillable($data);
        
        if ($this->timestamps) {
            $data['updated_at'] = date('Y-m-d H:i:s');
        }
        
        $rows = $this->db->update(
            $this->table,
            $data,
            "{$this->primaryKey} = :id",
            ['id' => $id]
        );
        
        return $rows > 0;
    }
    
    /**
     * Delete record (soft delete)
     */
    public function delete(int $id): bool
    {
        if ($this->deletedAt) {
            $rows = $this->db->update(
                $this->table,
                [$this->deletedAt => date('Y-m-d H:i:s')],
                "{$this->primaryKey} = :id",
                ['id' => $id]
            );
        } else {
            $rows = $this->db->delete(
                $this->table,
                "{$this->primaryKey} = :id",
                ['id' => $id]
            );
        }
        
        return $rows > 0;
    }
    
    /**
     * Hard delete record
     */
    public function forceDelete(int $id): bool
    {
        $rows = $this->db->delete(
            $this->table,
            "{$this->primaryKey} = :id",
            ['id' => $id]
        );
        
        return $rows > 0;
    }
    
    /**
     * Restore soft-deleted record
     */
    public function restore(int $id): bool
    {
        if (!$this->deletedAt) {
            return false;
        }
        
        $rows = $this->db->update(
            $this->table,
            [$this->deletedAt => null],
            "{$this->primaryKey} = :id",
            ['id' => $id]
        );
        
        return $rows > 0;
    }
    
    /**
     * Count records
     */
    public function count(array $filters = []): int
    {
        $where = [];
        $params = [];
        
        if ($this->deletedAt) {
            $where[] = "{$this->deletedAt} IS NULL";
        }
        
        foreach ($filters as $key => $value) {
            $where[] = "{$key} = ?";
            $params[] = $value;
        }
        
        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        return (int) $this->db->fetchColumn("SELECT COUNT(*) FROM {$this->table} {$whereClause}", $params);
    }
    
    /**
     * Check if record exists
     */
    public function exists(int $id): bool
    {
        $sql = "SELECT 1 FROM {$this->table} WHERE {$this->primaryKey} = ?";
        
        if ($this->deletedAt) {
            $sql .= " AND {$this->deletedAt} IS NULL";
        }
        
        return $this->db->fetchOne($sql, [$id]) !== null;
    }
    
    /**
     * Filter data to only fillable fields
     */
    protected function filterFillable(array $data): array
    {
        if (empty($this->fillable)) {
            return $data;
        }
        
        return array_intersect_key($data, array_flip($this->fillable));
    }
    
    /**
     * Remove hidden fields from results
     */
    protected function cleanHidden(array $items): array
    {
        foreach ($items as &$item) {
            foreach ($this->hidden as $field) {
                unset($item[$field]);
            }
        }
        return $items;
    }
    
    /**
     * Get table name
     */
    public function getTable(): string
    {
        return $this->table;
    }
}