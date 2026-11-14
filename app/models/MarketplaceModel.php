<?php
namespace App\Models;

class ProductModel extends BaseModel
{
    protected string $table = 'products';
    protected array $fillable = [
        'seller_id', 'category_id', 'name', 'slug', 'description', 'product_type',
        'variety', 'quantity_available', 'unit', 'price', 'price_negotiable',
        'minimum_order', 'location', 'district', 'quality_grade', 'certifications',
        'harvest_date', 'expiry_date', 'status', 'is_featured'
    ];
    
    public function findWithDetails(int $id): ?array
    {
        $product = $this->db->fetchOne(
            "SELECT p.*, pc.name as category_name, pc.slug as category_slug,
                    u.first_name, u.last_name, u.phone as seller_phone, u.avatar as seller_avatar,
                    f.rating as seller_rating, f.verification_status as seller_verified
             FROM products p
             JOIN product_categories pc ON p.category_id = pc.id
             JOIN users u ON p.seller_id = u.id
             LEFT JOIN farmers f ON u.id = f.user_id
             WHERE p.id = ?",
            [$id]
        );
        
        if ($product) {
            $product['images'] = $this->db->fetchAll(
                "SELECT id, image_path, is_primary FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order",
                [$id]
            );
            $product['reviews'] = $this->db->fetchAll(
                "SELECT r.*, u.first_name, u.last_name, u.avatar 
                 FROM product_reviews r 
                 JOIN users u ON r.reviewer_id = u.id 
                 WHERE r.product_id = ? ORDER BY r.created_at DESC LIMIT 10",
                [$id]
            );
        }
        
        return $product;
    }
    
    public function getProducts(int $page = 1, int $perPage = 20, array $filters = []): array
    {
        $offset = ($page - 1) * $perPage;
        $where = ['p.status = ?'];
        $params = ['available'];
        
        if (!empty($filters['category'])) {
            $where[] = "pc.slug = ?";
            $params[] = $filters['category'];
        }
        if (!empty($filters['type'])) {
            $where[] = "p.product_type = ?";
            $params[] = $filters['type'];
        }
        if (!empty($filters['district'])) {
            $where[] = "p.district = ?";
            $params[] = $filters['district'];
        }
        if (!empty($filters['min_price'])) {
            $where[] = "p.price >= ?";
            $params[] = $filters['min_price'];
        }
        if (!empty($filters['max_price'])) {
            $where[] = "p.price <= ?";
            $params[] = $filters['max_price'];
        }
        if (!empty($filters['search'])) {
            $where[] = "(p.name LIKE ? OR p.description LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
        }
        
        $whereClause = 'WHERE ' . implode(' AND ', $where);
        
        $sql = "SELECT p.*, pc.name as category_name, pc.slug as category_slug,
                       u.first_name, u.last_name,
                       (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = TRUE LIMIT 1) as primary_image
                FROM products p
                JOIN product_categories pc ON p.category_id = pc.id
                JOIN users u ON p.seller_id = u.id
                {$whereClause}
                ORDER BY p.is_featured DESC, p.created_at DESC
                LIMIT ? OFFSET ?";
        
        $params[] = $perPage;
        $params[] = $offset;
        
        $items = $this->db->fetchAll($sql, $params);
        
        $countSql = "SELECT COUNT(*) FROM products p JOIN product_categories pc ON p.category_id = pc.id JOIN users u ON p.seller_id = u.id {$whereClause}";
        $total = (int) $this->db->fetchColumn($countSql, array_slice($params, 0, -2));
        
        return ['items' => $items, 'page' => $page, 'per_page' => $perPage, 'total' => $total, 'total_pages' => (int) ceil($total / $perPage)];
    }
    
    public function generateSlug(string $name): string
    {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
        $original = $slug;
        $count = 1;
        
        while ($this->db->fetchOne("SELECT id FROM products WHERE slug = ?", [$slug])) {
            $slug = $original . '-' . $count++;
        }
        
        return $slug;
    }
}

class OrderModel extends BaseModel
{
    protected string $table = 'orders';
    protected array $fillable = [
        'order_number', 'buyer_id', 'seller_id', 'total_amount', 'negotiated_amount',
        'currency', 'status', 'delivery_method', 'delivery_address', 'delivery_date',
        'payment_method', 'payment_status', 'buyer_notes', 'seller_notes', 'contract_url'
    ];
    
    public function getWithDetails(int $id): ?array
    {
        $order = $this->db->fetchOne(
            "SELECT o.*, b.first_name as buyer_first, b.last_name as buyer_last, b.phone as buyer_phone,
                    s.first_name as seller_first, s.last_name as seller_last, s.phone as seller_phone
             FROM orders o
             JOIN users b ON o.buyer_id = b.id
             JOIN users s ON o.seller_id = s.id
             WHERE o.id = ?",
            [$id]
        );
        
        if ($order) {
            $order['items'] = $this->db->fetchAll(
                "SELECT oi.*, p.name as product_name, p.slug as product_slug, p.product_type
                 FROM order_items oi
                 JOIN products p ON oi.product_id = p.id
                 WHERE oi.order_id = ?",
                [$id]
            );
        }
        
        return $order;
    }
    
    public function getOrdersForUser(int $userId, string $as = 'buyer', int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;
        $field = $as === 'buyer' ? 'buyer_id' : 'seller_id';
        
        $sql = "SELECT o.*, b.first_name as buyer_name, s.first_name as seller_name,
                       (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
                FROM orders o
                JOIN users b ON o.buyer_id = b.id
                JOIN users s ON o.seller_id = s.id
                WHERE o.{$field} = ?
                ORDER BY o.created_at DESC
                LIMIT ? OFFSET ?";
        
        $items = $this->db->fetchAll($sql, [$userId, $perPage, $offset]);
        $total = (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM orders WHERE {$field} = ?",
            [$userId]
        );
        
        return ['items' => $items, 'page' => $page, 'per_page' => $perPage, 'total' => $total, 'total_pages' => (int) ceil($total / $perPage)];
    }
    
    public function generateOrderNumber(): string
    {
        $prefix = 'ORD-' . date('Y') . '-';
        $last = $this->db->fetchOne(
            "SELECT order_number FROM orders WHERE order_number LIKE ? ORDER BY id DESC LIMIT 1",
            ["{$prefix}%"]
        );
        
        $lastNum = $last ? (int) substr($last['order_number'], -5) : 0;
        return $prefix . str_pad((string) ($lastNum + 1), 5, '0', STR_PAD_LEFT);
    }
    
    public function getStatistics(): array
    {
        return [
            'total' => $this->count(),
            'by_status' => $this->db->fetchAll("SELECT status, COUNT(*) as count, SUM(total_amount) as value FROM orders GROUP BY status"),
            'recent_revenue' => (float) $this->db->fetchColumn("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'completed' AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)"),
        ];
    }
}

class ProductCategoryModel extends BaseModel
{
    protected string $table = 'product_categories';
    protected array $fillable = ['parent_id', 'name', 'slug', 'description', 'icon', 'image', 'is_active', 'sort_order'];
    
    public function getActiveWithCounts(): array
    {
        return $this->db->fetchAll(
            "SELECT pc.*, (SELECT COUNT(*) FROM products WHERE category_id = pc.id AND status = 'available') as product_count
             FROM product_categories pc
             WHERE pc.is_active = TRUE
             ORDER BY pc.sort_order, pc.name"
        );
    }
}