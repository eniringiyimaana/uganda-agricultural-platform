<?php
namespace App\Models;

class SubscriptionPlanModel extends BaseModel
{
    protected string $table = 'subscription_plans';
    protected array $fillable = [
        'name', 'slug', 'description', 'target_role', 'price_monthly', 'price_yearly',
        'currency', 'features', 'sms_credits', 'consultation_credits',
        'product_listing_limit', 'storage_limit', 'is_featured', 'is_active', 'sort_order'
    ];
    
    public function getActive(): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM subscription_plans WHERE is_active = TRUE ORDER BY sort_order, price_monthly"
        );
    }
    
    public function getBySlug(string $slug): ?array
    {
        return $this->db->fetchOne(
            "SELECT * FROM subscription_plans WHERE slug = ? AND is_active = TRUE",
            [$slug]
        );
    }
}

class SubscriptionModel extends BaseModel
{
    protected string $table = 'subscriptions';
    protected array $fillable = [
        'user_id', 'plan_id', 'status', 'billing_cycle', 'start_date', 'end_date',
        'trial_ends_at', 'auto_renew', 'cancelled_at', 'cancellation_reason'
    ];
    
    public function getUserSubscription(int $userId): ?array
    {
        return $this->db->fetchOne(
            "SELECT s.*, sp.name as plan_name, sp.slug as plan_slug, sp.features, sp.price_monthly, sp.price_yearly
             FROM subscriptions s
             JOIN subscription_plans sp ON s.plan_id = sp.id
             WHERE s.user_id = ? AND s.status IN ('active', 'trial')
             ORDER BY s.created_at DESC
             LIMIT 1",
            [$userId]
        );
    }
    
    public function getSubscriptions(int $page = 1, int $perPage = 20, array $filters = []): array
    {
        $offset = ($page - 1) * $perPage;
        $where = [];
        $params = [];
        
        if (!empty($filters['status'])) {
            $where[] = "s.status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['plan'])) {
            $where[] = "sp.slug = ?";
            $params[] = $filters['plan'];
        }
        
        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        $sql = "SELECT s.*, sp.name as plan_name, sp.slug as plan_slug,
                       u.first_name, u.last_name, u.email
                FROM subscriptions s
                JOIN subscription_plans sp ON s.plan_id = sp.id
                JOIN users u ON s.user_id = u.id
                {$whereClause}
                ORDER BY s.created_at DESC
                LIMIT ? OFFSET ?";
        
        $params[] = $perPage;
        $params[] = $offset;
        
        $items = $this->db->fetchAll($sql, $params);
        $total = (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM subscriptions s JOIN subscription_plans sp ON s.plan_id = sp.id JOIN users u ON s.user_id = u.id {$whereClause}",
            array_slice($params, 0, -2)
        );
        
        return ['items' => $items, 'page' => $page, 'per_page' => $perPage, 'total' => $total, 'total_pages' => (int) ceil($total / $perPage)];
    }
    
    public function getStatistics(): array
    {
        return [
            'total_active' => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM subscriptions WHERE status = 'active'"),
            'by_plan' => $this->db->fetchAll("SELECT sp.name, COUNT(*) as count FROM subscriptions s JOIN subscription_plans sp ON s.plan_id = sp.id WHERE s.status = 'active' GROUP BY sp.id, sp.name"),
            'expiring_soon' => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM subscriptions WHERE status = 'active' AND end_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)"),
        ];
    }
}

class PaymentTransactionModel extends BaseModel
{
    protected string $table = 'payment_transactions';
    protected array $fillable = [
        'user_id', 'transaction_type', 'reference_id', 'amount', 'currency',
        'fee', 'net_amount', 'payment_method', 'provider', 'provider_transaction_id',
        'status', 'description', 'metadata', 'paid_at'
    ];
    
    public function getTransactions(int $page = 1, int $perPage = 20, array $filters = []): array
    {
        $offset = ($page - 1) * $perPage;
        $where = [];
        $params = [];
        
        if (!empty($filters['user_id'])) {
            $where[] = "pt.user_id = ?";
            $params[] = $filters['user_id'];
        }
        if (!empty($filters['status'])) {
            $where[] = "pt.status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['type'])) {
            $where[] = "pt.transaction_type = ?";
            $params[] = $filters['type'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = "pt.created_at >= ?";
            $params[] = $filters['date_from'];
        }
        
        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        $sql = "SELECT pt.*, u.first_name, u.last_name, u.email
                FROM payment_transactions pt
                JOIN users u ON pt.user_id = u.id
                {$whereClause}
                ORDER BY pt.created_at DESC
                LIMIT ? OFFSET ?";
        
        $params[] = $perPage;
        $params[] = $offset;
        
        $items = $this->db->fetchAll($sql, $params);
        $total = (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM payment_transactions pt {$whereClause}",
            array_slice($params, 0, -2)
        );
        
        return ['items' => $items, 'page' => $page, 'per_page' => $perPage, 'total' => $total, 'total_pages' => (int) ceil($total / $perPage)];
    }
    
    public function getStatistics(): array
    {
        return [
            'total_revenue' => (float) $this->db->fetchColumn("SELECT COALESCE(SUM(amount), 0) FROM payment_transactions WHERE status = 'completed'"),
            'revenue_30d' => (float) $this->db->fetchColumn("SELECT COALESCE(SUM(amount), 0) FROM payment_transactions WHERE status = 'completed' AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)"),
            'by_type' => $this->db->fetchAll("SELECT transaction_type, COUNT(*) as count, SUM(amount) as total FROM payment_transactions WHERE status = 'completed' GROUP BY transaction_type"),
            'by_method' => $this->db->fetchAll("SELECT payment_method, COUNT(*) as count, SUM(amount) as total FROM payment_transactions WHERE status = 'completed' GROUP BY payment_method"),
        ];
    }
}