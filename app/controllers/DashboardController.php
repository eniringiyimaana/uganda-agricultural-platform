<?php
namespace App\Controllers;

use App\Helpers\ResponseHelper;

class DashboardController extends BaseController
{
    /**
     * Get dashboard statistics
     */
    public function stats(array $input = []): void
    {
        $this->requireAuth();
        
        try {
            $stats = $this->db->fetchOne("CALL sp_get_dashboard_stats()");
            
            ResponseHelper::success([
                'users' => [
                    'total' => (int) ($stats['total_users'] ?? 0),
                    'farmers' => (int) ($stats['total_farmers'] ?? 0),
                    'buyers' => (int) ($stats['total_buyers'] ?? 0),
                    'experts' => (int) ($stats['active_experts'] ?? 0),
                ],
                'marketplace' => [
                    'active_products' => (int) ($stats['active_products'] ?? 0),
                    'active_orders' => (int) ($stats['active_orders'] ?? 0),
                ],
                'subscriptions' => [
                    'active' => (int) ($stats['active_subscriptions'] ?? 0),
                    'revenue_30d' => (float) ($stats['revenue_30d'] ?? 0),
                ],
                'communication' => [
                    'sms_sent_30d' => (int) ($stats['sms_sent_30d'] ?? 0),
                ],
                'content' => [
                    'total_articles' => (int) ($stats['total_articles'] ?? 0),
                ],
            ]);
        } catch (\Exception $e) {
            // Fallback if stored procedure fails
            ResponseHelper::success([
                'users' => [
                    'total' => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM users WHERE deleted_at IS NULL"),
                    'farmers' => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM farmers"),
                    'buyers' => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM buyers"),
                    'experts' => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM expert_profiles WHERE status = 'active'"),
                ],
                'marketplace' => [
                    'active_products' => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM products WHERE status = 'available'"),
                    'active_orders' => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM orders WHERE status IN ('confirmed', 'processing', 'paid')"),
                ],
                'subscriptions' => [
                    'active' => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM subscriptions WHERE status = 'active'"),
                    'revenue_30d' => (float) $this->db->fetchColumn("SELECT COALESCE(SUM(amount), 0) FROM payment_transactions WHERE status = 'completed' AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)"),
                ],
                'communication' => [
                    'sms_sent_30d' => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM sms_logs WHERE status = 'sent' AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)"),
                ],
                'content' => [
                    'total_articles' => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM content_articles WHERE status = 'published'"),
                ],
            ]);
        }
    }
    
    /**
     * Get recent activities
     */
    public function activities(array $input = []): void
    {
        $this->requireAuth();
        
        $activities = $this->db->fetchAll(
            "SELECT al.*, u.first_name, u.last_name 
             FROM audit_logs al
             LEFT JOIN users u ON al.user_id = u.id
             ORDER BY al.created_at DESC
             LIMIT 20"
        );
        
        ResponseHelper::success($activities);
    }
    
    /**
     * Get chart data
     */
    public function charts(array $input = []): void
    {
        $this->requireAuth();
        
        $type = $input['type'] ?? 'users';
        $period = $input['period'] ?? '30d';
        
        switch ($type) {
            case 'users':
                $data = $this->getUserRegistrationData($period);
                break;
            case 'orders':
                $data = $this->getOrderData($period);
                break;
            case 'revenue':
                $data = $this->getRevenueData($period);
                break;
            case 'sms':
                $data = $this->getSmsData($period);
                break;
            default:
                ResponseHelper::error('Invalid chart type', 400);
                return;
        }
        
        ResponseHelper::success($data);
    }
    
    private function getUserRegistrationData(string $period): array
    {
        $interval = $period === '7d' ? '7 DAY' : ($period === '90d' ? '90 DAY' : '30 DAY');
        
        return $this->db->fetchAll(
            "SELECT DATE(created_at) as date, COUNT(*) as count 
             FROM users 
             WHERE created_at >= DATE_SUB(NOW(), INTERVAL {$interval}) AND deleted_at IS NULL
             GROUP BY DATE(created_at) 
             ORDER BY date"
        );
    }
    
    private function getOrderData(string $period): array
    {
        $interval = $period === '7d' ? '7 DAY' : ($period === '90d' ? '90 DAY' : '30 DAY');
        
        return $this->db->fetchAll(
            "SELECT DATE(created_at) as date, COUNT(*) as count, SUM(total_amount) as value 
             FROM orders 
             WHERE created_at >= DATE_SUB(NOW(), INTERVAL {$interval})
             GROUP BY DATE(created_at) 
             ORDER BY date"
        );
    }
    
    private function getRevenueData(string $period): array
    {
        $interval = $period === '7d' ? '7 DAY' : ($period === '90d' ? '90 DAY' : '30 DAY');
        
        return $this->db->fetchAll(
            "SELECT DATE(created_at) as date, SUM(amount) as revenue 
             FROM payment_transactions 
             WHERE status = 'completed' AND created_at >= DATE_SUB(NOW(), INTERVAL {$interval})
             GROUP BY DATE(created_at) 
             ORDER BY date"
        );
    }
    
    private function getSmsData(string $period): array
    {
        $interval = $period === '7d' ? '7 DAY' : ($period === '90d' ? '90 DAY' : '30 DAY');
        
        return $this->db->fetchAll(
            "SELECT DATE(created_at) as date, COUNT(*) as count 
             FROM sms_logs 
             WHERE created_at >= DATE_SUB(NOW(), INTERVAL {$interval})
             GROUP BY DATE(created_at) 
             ORDER BY date"
        );
    }
}