<?php
namespace App\Models;

class FarmerModel extends BaseModel
{
    protected string $table = 'farmers';
    protected array $fillable = [
        'user_id', 'farmer_code', 'farmer_type', 'years_of_experience',
        'primary_crops', 'primary_livestock', 'farming_methods', 'certifications',
        'bank_account', 'mobile_money_number', 'verification_status',
        'subscription_plan_id', 'subscription_expires', 'sms_subscribed', 'whatsapp_subscribed'
    ];
    
    /**
     * Get farmer with user details
     */
    public function getFarmerWithUser(int $farmerId): ?array
    {
        return $this->db->fetchOne(
            "SELECT f.*, u.email, u.phone, u.first_name, u.last_name, u.avatar, u.status as user_status,
                    r.name as role_name,
                    (SELECT COUNT(*) FROM farms WHERE farmer_id = f.id) as farm_count,
                    (SELECT COUNT(*) FROM products WHERE seller_id = u.id AND status = 'available') as active_listings
             FROM farmers f 
             JOIN users u ON f.user_id = u.id 
             JOIN roles r ON u.role_id = r.id 
             WHERE f.id = ? AND u.deleted_at IS NULL",
            [$farmerId]
        );
    }
    
    /**
     * Get farmer by user ID
     */
    public function getByUserId(int $userId): ?array
    {
        return $this->db->fetchOne(
            "SELECT f.*, u.email, u.phone, u.first_name, u.last_name, u.avatar
             FROM farmers f 
             JOIN users u ON f.user_id = u.id 
             WHERE f.user_id = ? AND u.deleted_at IS NULL",
            [$userId]
        );
    }
    
    /**
     * Get all farmers with details and pagination
     */
    public function getFarmers(int $page = 1, int $perPage = 20, array $filters = []): array
    {
        $offset = ($page - 1) * $perPage;
        $where = ['u.deleted_at IS NULL'];
        $params = [];
        
        if (!empty($filters['type'])) {
            $where[] = "f.farmer_type = ?";
            $params[] = $filters['type'];
        }
        if (!empty($filters['verification'])) {
            $where[] = "f.verification_status = ?";
            $params[] = $filters['verification'];
        }
        if (!empty($filters['district'])) {
            $where[] = "EXISTS (SELECT 1 FROM farms WHERE farmer_id = f.id AND district = ?)";
            $params[] = $filters['district'];
        }
        if (!empty($filters['search'])) {
            $where[] = "(u.first_name LIKE ? OR u.last_name LIKE ? OR f.farmer_code LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }
        
        $whereClause = 'WHERE ' . implode(' AND ', $where);
        
        $sql = "SELECT f.id, f.farmer_code, f.farmer_type, f.years_of_experience, 
                       f.primary_crops, f.primary_livestock, f.verification_status, 
                       f.rating, f.total_reviews, f.sms_subscribed, f.created_at,
                       u.id as user_id, u.first_name, u.last_name, u.email, u.phone, u.avatar, u.status,
                       (SELECT COUNT(*) FROM farms WHERE farmer_id = f.id) as farm_count
                FROM farmers f 
                JOIN users u ON f.user_id = u.id 
                {$whereClause} 
                ORDER BY f.created_at DESC 
                LIMIT ? OFFSET ?";
        
        $params[] = $perPage;
        $params[] = $offset;
        
        $items = $this->db->fetchAll($sql, $params);
        
        $countSql = "SELECT COUNT(*) FROM farmers f JOIN users u ON f.user_id = u.id {$whereClause}";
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
     * Generate unique farmer code
     */
    public function generateFarmerCode(): string
    {
        $year = date('Y');
        $prefix = "FRM-{$year}-";
        
        $last = $this->db->fetchOne(
            "SELECT farmer_code FROM farmers WHERE farmer_code LIKE ? ORDER BY id DESC LIMIT 1",
            ["{$prefix}%"]
        );
        
        if ($last) {
            $lastNum = (int) substr($last['farmer_code'], -5);
            $newNum = $lastNum + 1;
        } else {
            $newNum = 1;
        }
        
        return $prefix . str_pad((string) $newNum, 5, '0', STR_PAD_LEFT);
    }
    
    /**
     * Get farmer statistics
     */
    public function getStatistics(): array
    {
        return [
            'total' => $this->count(),
            'by_type' => $this->db->fetchAll("SELECT farmer_type, COUNT(*) as count FROM farmers GROUP BY farmer_type"),
            'by_verification' => $this->db->fetchAll("SELECT verification_status, COUNT(*) as count FROM farmers GROUP BY verification_status"),
            'recent' => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM farmers WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)"),
        ];
    }
}

class FarmModel extends BaseModel
{
    protected string $table = 'farms';
    protected array $fillable = [
        'farmer_id', 'farm_name', 'farm_size', 'size_unit', 'farm_type',
        'ownership_type', 'district', 'sub_county', 'parish', 'village',
        'address', 'soil_type', 'water_source', 'has_irrigation',
        'infrastructure', 'established_date', 'is_primary', 'status'
    ];
    
    public function getByFarmer(int $farmerId): array
    {
        return $this->db->fetchAll(
            "SELECT f.*, 
                    (SELECT image_path FROM farm_images WHERE farm_id = f.id AND is_primary = TRUE LIMIT 1) as primary_image
             FROM farms f 
             WHERE f.farmer_id = ? AND f.status = 'active' 
             ORDER BY f.is_primary DESC, f.created_at DESC",
            [$farmerId]
        );
    }
}

class CropModel extends BaseModel
{
    protected string $table = 'crops';
    protected array $fillable = [
        'farm_id', 'crop_name', 'crop_variety', 'category', 'planting_date',
        'harvest_date_expected', 'harvest_date_actual', 'area_planted',
        'quantity_expected', 'quantity_actual', 'unit', 'status',
        'fertilizer_used', 'pesticide_used', 'notes'
    ];
    
    public function getByFarm(int $farmId): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM crops WHERE farm_id = ? ORDER BY created_at DESC",
            [$farmId]
        );
    }
    
    public function getByFarmer(int $farmerId): array
    {
        return $this->db->fetchAll(
            "SELECT c.*, f.farm_name 
             FROM crops c 
             JOIN farms f ON c.farm_id = f.id 
             WHERE f.farmer_id = ? 
             ORDER BY c.created_at DESC",
            [$farmerId]
        );
    }
    
    public function getStatistics(): array
    {
        return [
            'by_category' => $this->db->fetchAll("SELECT category, COUNT(*) as count, SUM(quantity_expected) as total_expected FROM crops GROUP BY category"),
            'by_status' => $this->db->fetchAll("SELECT status, COUNT(*) as count FROM crops GROUP BY status"),
        ];
    }
}

class LivestockModel extends BaseModel
{
    protected string $table = 'livestock';
    protected array $fillable = [
        'farm_id', 'animal_type', 'breed', 'quantity', 'purpose',
        'housing_type', 'feeding_system', 'health_status', 'vaccination_records',
        'acquisition_date', 'notes'
    ];
    
    public function getByFarm(int $farmId): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM livestock WHERE farm_id = ? ORDER BY created_at DESC",
            [$farmId]
        );
    }
    
    public function getByFarmer(int $farmerId): array
    {
        return $this->db->fetchAll(
            "SELECT l.*, f.farm_name 
             FROM livestock l 
             JOIN farms f ON l.farm_id = f.id 
             WHERE f.farmer_id = ? 
             ORDER BY l.created_at DESC",
            [$farmerId]
        );
    }
}