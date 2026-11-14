<?php
namespace App\Models;

class SmsLogModel extends BaseModel
{
    protected string $table = 'sms_logs';
    protected array $fillable = [
        'recipient', 'user_id', 'template_id', 'message', 'purpose',
        'status', 'provider', 'provider_message_id', 'delivery_report',
        'sent_at', 'delivered_at', 'failed_reason', 'cost'
    ];
    
    public function getLogs(int $page = 1, int $perPage = 20, array $filters = []): array
    {
        $offset = ($page - 1) * $perPage;
        $where = [];
        $params = [];
        
        if (!empty($filters['status'])) {
            $where[] = "status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['purpose'])) {
            $where[] = "purpose = ?";
            $params[] = $filters['purpose'];
        }
        if (!empty($filters['phone'])) {
            $where[] = "recipient LIKE ?";
            $params[] = '%' . $filters['phone'] . '%';
        }
        if (!empty($filters['date_from'])) {
            $where[] = "created_at >= ?";
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = "created_at <= ?";
            $params[] = $filters['date_to'];
        }
        
        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        $sql = "SELECT * FROM sms_logs {$whereClause} ORDER BY created_at DESC LIMIT ? OFFSET ?";
        $params[] = $perPage;
        $params[] = $offset;
        
        $items = $this->db->fetchAll($sql, $params);
        $total = (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM sms_logs {$whereClause}",
            array_slice($params, 0, -2)
        );
        
        return ['items' => $items, 'page' => $page, 'per_page' => $perPage, 'total' => $total, 'total_pages' => (int) ceil($total / $perPage)];
    }
    
    public function getStatistics(): array
    {
        return [
            'total_sent' => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM sms_logs WHERE status = 'sent'"),
            'total_delivered' => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM sms_logs WHERE status = 'delivered'"),
            'total_failed' => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM sms_logs WHERE status = 'failed'"),
            'recent_24h' => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM sms_logs WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)"),
            'by_purpose' => $this->db->fetchAll("SELECT purpose, COUNT(*) as count, SUM(cost) as total_cost FROM sms_logs GROUP BY purpose"),
        ];
    }
}

class SmsTemplateModel extends BaseModel
{
    protected string $table = 'sms_templates';
    protected array $fillable = ['name', 'purpose', 'template_body', 'variables', 'language', 'is_active', 'created_by'];
}

class NotificationModel extends BaseModel
{
    protected string $table = 'notifications';
    protected array $fillable = [
        'user_id', 'type', 'title', 'message', 'action_url', 'action_text',
        'is_read', 'read_at', 'sent_via'
    ];
    
    public function getForUser(int $userId, int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;
        
        $items = $this->db->fetchAll(
            "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?",
            [$userId, $perPage, $offset]
        );
        
        $total = (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM notifications WHERE user_id = ?",
            [$userId]
        );
        
        return ['items' => $items, 'page' => $page, 'per_page' => $perPage, 'total' => $total, 'total_pages' => (int) ceil($total / $perPage)];
    }
    
    public function getUnreadCount(int $userId): int
    {
        return (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = FALSE",
            [$userId]
        );
    }
    
    public function markAsRead(int $notificationId, int $userId): bool
    {
        $rows = $this->db->update(
            'notifications',
            ['is_read' => true, 'read_at' => date('Y-m-d H:i:s')],
            'id = :id AND user_id = :user_id',
            ['id' => $notificationId, 'user_id' => $userId]
        );
        return $rows > 0;
    }
    
    public function markAllAsRead(int $userId): void
    {
        $this->db->query(
            "UPDATE notifications SET is_read = TRUE, read_at = NOW() WHERE user_id = ? AND is_read = FALSE",
            [$userId]
        );
    }
}

class ConversationModel extends BaseModel
{
    protected string $table = 'conversations';
    protected array $fillable = [
        'participant_one', 'participant_two', 'conversation_type',
        'related_id', 'last_message', 'last_message_at',
        'unread_count_one', 'unread_count_two', 'is_active'
    ];
    
    public function getForUser(int $userId, int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;
        
        $items = $this->db->fetchAll(
            "SELECT c.*, 
                    CASE WHEN c.participant_one = ? THEN u2.first_name ELSE u1.first_name END as other_name,
                    CASE WHEN c.participant_one = ? THEN u2.last_name ELSE u1.last_name END as other_last_name,
                    CASE WHEN c.participant_one = ? THEN u2.avatar ELSE u1.avatar END as other_avatar
             FROM conversations c
             JOIN users u1 ON c.participant_one = u1.id
             JOIN users u2 ON c.participant_two = u2.id
             WHERE (c.participant_one = ? OR c.participant_two = ?) AND c.is_active = TRUE
             ORDER BY c.last_message_at DESC
             LIMIT ? OFFSET ?",
            [$userId, $userId, $userId, $userId, $userId, $perPage, $offset]
        );
        
        $total = (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM conversations WHERE (participant_one = ? OR participant_two = ?) AND is_active = TRUE",
            [$userId, $userId]
        );
        
        return ['items' => $items, 'page' => $page, 'per_page' => $perPage, 'total' => $total, 'total_pages' => (int) ceil($total / $perPage)];
    }
    
    public function getMessages(int $conversationId, int $page = 1, int $perPage = 50): array
    {
        $offset = ($page - 1) * $perPage;
        
        return $this->db->fetchAll(
            "SELECT m.*, u.first_name, u.last_name, u.avatar
             FROM messages m
             JOIN users u ON m.sender_id = u.id
             WHERE m.conversation_id = ?
             ORDER BY m.created_at DESC
             LIMIT ? OFFSET ?",
            [$conversationId, $perPage, $offset]
        );
    }
    
    public function findOrCreate(int $userOne, int $userTwo, string $type = 'direct'): int
    {
        $existing = $this->db->fetchOne(
            "SELECT id FROM conversations 
             WHERE ((participant_one = ? AND participant_two = ?) OR (participant_one = ? AND participant_two = ?))
             AND conversation_type = ?",
            [$userOne, $userTwo, $userTwo, $userOne, $type]
        );
        
        if ($existing) {
            return $existing['id'];
        }
        
        return $this->create([
            'participant_one' => $userOne,
            'participant_two' => $userTwo,
            'conversation_type' => $type,
            'is_active' => true
        ]);
    }
}