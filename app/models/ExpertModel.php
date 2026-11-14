<?php
namespace App\Models;

class ExpertProfileModel extends BaseModel
{
    protected string $table = 'expert_profiles';
    protected array $fillable = [
        'user_id', 'expert_code', 'title', 'qualifications', 'specializations',
        'years_of_experience', 'institution', 'department', 'bio', 'consultation_fee',
        'available_for_consultation', 'consultation_type', 'is_featured', 'is_verified', 'status'
    ];
    
    public function getExpertWithUser(int $expertId): ?array
    {
        return $this->db->fetchOne(
            "SELECT ep.*, u.email, u.phone, u.first_name, u.last_name, u.avatar,
                    (SELECT AVG(rating) FROM expert_reviews WHERE expert_id = ep.id) as avg_rating,
                    (SELECT COUNT(*) FROM expert_consultations WHERE expert_id = u.id AND status = 'completed') as total_consultations
             FROM expert_profiles ep
             JOIN users u ON ep.user_id = u.id
             WHERE ep.id = ? AND ep.status = 'active'",
            [$expertId]
        );
    }
    
    public function getExpertDirectory(int $page = 1, int $perPage = 20, array $filters = []): array
    {
        $offset = ($page - 1) * $perPage;
        $where = ['ep.status = ?'];
        $params = ['active'];
        
        if (!empty($filters['specialization'])) {
            $where[] = "JSON_CONTAINS(ep.specializations, JSON_QUOTE(?))";
            $params[] = $filters['specialization'];
        }
        if (!empty($filters['verified'])) {
            $where[] = "ep.is_verified = TRUE";
        }
        if (!empty($filters['search'])) {
            $where[] = "(u.first_name LIKE ? OR u.last_name LIKE ? OR ep.bio LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }
        
        $whereClause = 'WHERE ' . implode(' AND ', $where);
        
        $sql = "SELECT ep.id, ep.expert_code, ep.title, ep.specializations, ep.years_of_experience,
                       ep.institution, ep.consultation_fee, ep.available_for_consultation, 
                       ep.consultation_type, ep.is_verified, ep.is_featured, ep.rating,
                       u.id as user_id, u.first_name, u.last_name, u.email, u.phone, u.avatar
                FROM expert_profiles ep
                JOIN users u ON ep.user_id = u.id
                {$whereClause}
                ORDER BY ep.is_featured DESC, ep.rating DESC
                LIMIT ? OFFSET ?";
        
        $params[] = $perPage;
        $params[] = $offset;
        
        $items = $this->db->fetchAll($sql, $params);
        $total = (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM expert_profiles ep JOIN users u ON ep.user_id = u.id {$whereClause}",
            array_slice($params, 0, -2)
        );
        
        return ['items' => $items, 'page' => $page, 'per_page' => $perPage, 'total' => $total, 'total_pages' => (int) ceil($total / $perPage)];
    }
    
    public function generateExpertCode(): string
    {
        $prefix = 'EXP-' . date('Y') . '-';
        $last = $this->db->fetchOne(
            "SELECT expert_code FROM expert_profiles WHERE expert_code LIKE ? ORDER BY id DESC LIMIT 1",
            ["{$prefix}%"]
        );
        $lastNum = $last ? (int) substr($last['expert_code'], -5) : 0;
        return $prefix . str_pad((string) ($lastNum + 1), 5, '0', STR_PAD_LEFT);
    }
}

class ExpertQuestionModel extends BaseModel
{
    protected string $table = 'expert_questions';
    protected array $fillable = [
        'asked_by', 'expert_id', 'category', 'title', 'question', 'attachments',
        'status', 'is_public', 'views'
    ];
    
    public function getQuestions(int $page = 1, int $perPage = 20, array $filters = []): array
    {
        $offset = ($page - 1) * $perPage;
        $where = [];
        $params = [];
        
        if (!empty($filters['status'])) {
            $where[] = "eq.status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['category'])) {
            $where[] = "eq.category = ?";
            $params[] = $filters['category'];
        }
        if (!empty($filters['expert_id'])) {
            $where[] = "eq.expert_id = ?";
            $params[] = $filters['expert_id'];
        }
        if (!empty($filters['mine'])) {
            $where[] = "eq.asked_by = ?";
            $params[] = $filters['mine'];
        }
        
        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        $sql = "SELECT eq.*, u.first_name as asker_first, u.last_name as asker_last, u.avatar as asker_avatar,
                       e.first_name as expert_first, e.last_name as expert_last,
                       (SELECT COUNT(*) FROM question_answers WHERE question_id = eq.id) as answer_count
                FROM expert_questions eq
                JOIN users u ON eq.asked_by = u.id
                LEFT JOIN users e ON eq.expert_id = e.id
                {$whereClause}
                ORDER BY eq.created_at DESC
                LIMIT ? OFFSET ?";
        
        $params[] = $perPage;
        $params[] = $offset;
        
        $items = $this->db->fetchAll($sql, $params);
        $total = (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM expert_questions eq {$whereClause}",
            array_slice($params, 0, -2)
        );
        
        return ['items' => $items, 'page' => $page, 'per_page' => $perPage, 'total' => $total, 'total_pages' => (int) ceil($total / $perPage)];
    }
    
    public function getQuestionWithAnswers(int $questionId): ?array
    {
        $question = $this->db->fetchOne(
            "SELECT eq.*, u.first_name as asker_first, u.last_name as asker_last, u.avatar as asker_avatar
             FROM expert_questions eq
             JOIN users u ON eq.asked_by = u.id
             WHERE eq.id = ?",
            [$questionId]
        );
        
        if ($question) {
            $question['answers'] = $this->db->fetchAll(
                "SELECT qa.*, u.first_name, u.last_name, u.avatar, ep.title as expert_title
                 FROM question_answers qa
                 JOIN users u ON qa.answered_by = u.id
                 LEFT JOIN expert_profiles ep ON u.id = ep.user_id
                 WHERE qa.question_id = ?
                 ORDER BY qa.is_accepted DESC, qa.upvotes DESC, qa.created_at DESC",
                [$questionId]
            );
            
            // Increment views
            $this->db->query("UPDATE expert_questions SET views = views + 1 WHERE id = ?", [$questionId]);
        }
        
        return $question;
    }
}

class ConsultationModel extends BaseModel
{
    protected string $table = 'expert_consultations';
    protected array $fillable = [
        'farmer_id', 'expert_id', 'consultation_type', 'scheduled_date',
        'duration_minutes', 'topic', 'description', 'fee', 'payment_status',
        'status', 'meeting_link', 'notes', 'farmer_rating', 'farmer_review'
    ];
    
    public function getConsultations(int $userId, string $role, int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;
        $field = $role === 'expert' ? 'ec.expert_id' : 'ec.farmer_id';
        
        $sql = "SELECT ec.*, f.first_name as farmer_first, f.last_name as farmer_last,
                       e.first_name as expert_first, e.last_name as expert_last,
                       ep.title as expert_title
                FROM expert_consultations ec
                JOIN users f ON ec.farmer_id = f.id
                JOIN users e ON ec.expert_id = e.id
                LEFT JOIN expert_profiles ep ON e.id = ep.user_id
                WHERE {$field} = ?
                ORDER BY ec.scheduled_date DESC
                LIMIT ? OFFSET ?";
        
        $items = $this->db->fetchAll($sql, [$userId, $perPage, $offset]);
        $total = (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM expert_consultations WHERE {$field} = ?",
            [$userId]
        );
        
        return ['items' => $items, 'page' => $page, 'per_page' => $perPage, 'total' => $total, 'total_pages' => (int) ceil($total / $perPage)];
    }
}