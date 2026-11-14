<?php
namespace App\Controllers;

use App\Helpers\ResponseHelper;
use App\Helpers\ValidationHelper;
use App\Models\ExpertProfileModel;
use App\Models\ExpertQuestionModel;
use App\Models\ConsultationModel;

class ExpertController extends BaseController
{
    private ExpertProfileModel $expertModel;
    
    public function __construct(array $config)
    {
        parent::__construct($config);
        $this->expertModel = new ExpertProfileModel();
    }
    
    public function index(array $input): void
    {
        $this->requireAuth();
        list($page, $perPage) = $this->getPagination($input);
        $filters = $this->getFilters($input, ['specialization', 'verified', 'search']);
        $result = $this->expertModel->getExpertDirectory($page, $perPage, $filters);
        ResponseHelper::success($result);
    }
    
    public function show(string $id, array $input = []): void
    {
        $this->requireAuth();
        $expert = $this->expertModel->getExpertWithUser((int) $id);
        if (!$expert) {
            ResponseHelper::notFound('Expert');
            return;
        }
        ResponseHelper::success($expert);
    }
    
    public function directory(array $input): void
    {
        list($page, $perPage) = $this->getPagination($input);
        $filters = $this->getFilters($input, ['specialization', 'verified', 'search']);
        $result = $this->expertModel->getExpertDirectory($page, $perPage, $filters);
        ResponseHelper::success($result);
    }
}

class QuestionController extends BaseController
{
    private ExpertQuestionModel $questionModel;
    
    public function __construct(array $config)
    {
        parent::__construct($config);
        $this->questionModel = new ExpertQuestionModel();
    }
    
    public function index(array $input): void
    {
        $this->requireAuth();
        list($page, $perPage) = $this->getPagination($input);
        $filters = $this->getFilters($input, ['status', 'category', 'expert_id']);
        
        if (isset($input['mine']) && $input['mine'] === 'true') {
            $filters['mine'] = $this->userId();
        }
        
        $result = $this->questionModel->getQuestions($page, $perPage, $filters);
        ResponseHelper::success($result);
    }
    
    public function show(string $id, array $input = []): void
    {
        $question = $this->questionModel->getQuestionWithAnswers((int) $id);
        if (!$question) {
            ResponseHelper::notFound('Question');
            return;
        }
        ResponseHelper::success($question);
    }
    
    public function store(array $input): void
    {
        $this->requireAuth();
        
        $validator = new ValidationHelper();
        $validator->setRules([
            'category' => 'required',
            'title' => 'required|min:10|max:255',
            'question' => 'required|min:20',
        ]);
        
        if (!$validator->validate($input)) {
            ResponseHelper::validationError($validator->getErrors());
            return;
        }
        
        $id = $this->questionModel->create([
            'asked_by' => $this->userId(),
            'expert_id' => !empty($input['expert_id']) ? (int) $input['expert_id'] : null,
            'category' => $input['category'],
            'title' => $input['title'],
            'question' => $input['question'],
            'attachments' => isset($input['attachments']) ? json_encode($input['attachments']) : null,
            'status' => 'open',
            'is_public' => (bool) ($input['is_public'] ?? true),
        ]);
        
        ResponseHelper::success(['id' => $id], 'Question submitted', 201);
    }
    
    public function answer(string $id, array $input): void
    {
        $this->requireAuth();
        
        $validator = new ValidationHelper();
        $validator->setRules(['answer' => 'required|min:10']);
        
        if (!$validator->validate($input)) {
            ResponseHelper::validationError($validator->getErrors());
            return;
        }
        
        $this->db->insert('question_answers', [
            'question_id' => (int) $id,
            'answered_by' => $this->userId(),
            'answer' => $input['answer'],
            'attachments' => isset($input['attachments']) ? json_encode($input['attachments']) : null,
        ]);
        
        // Update question status
        $this->db->query("UPDATE expert_questions SET status = 'answered' WHERE id = ?", [(int) $id]);
        
        ResponseHelper::success(null, 'Answer submitted');
    }
}

class ConsultationController extends BaseController
{
    private ConsultationModel $consultationModel;
    
    public function __construct(array $config)
    {
        parent::__construct($config);
        $this->consultationModel = new ConsultationModel();
    }
    
    public function index(array $input): void
    {
        $this->requireAuth();
        $role = in_array($this->auth->getUserRole(), ['agricultural_expert', 'admin', 'super_admin']) ? 'expert' : 'farmer';
        list($page, $perPage) = $this->getPagination($input);
        $result = $this->consultationModel->getConsultations($this->userId(), $role, $page, $perPage);
        ResponseHelper::success($result);
    }
    
    public function show(string $id, array $input = []): void
    {
        $this->requireAuth();
        $consultation = $this->consultationModel->find((int) $id);
        if (!$consultation) {
            ResponseHelper::notFound('Consultation');
            return;
        }
        ResponseHelper::success($consultation);
    }
    
    public function store(array $input): void
    {
        $this->requireAuth();
        
        $validator = new ValidationHelper();
        $validator->setRules([
            'expert_id' => 'required|integer',
            'consultation_type' => 'required|in:chat,video,phone,in_person',
            'scheduled_date' => 'required',
            'topic' => 'required|min:5|max:255',
        ]);
        
        if (!$validator->validate($input)) {
            ResponseHelper::validationError($validator->getErrors());
            return;
        }
        
        $id = $this->consultationModel->create([
            'farmer_id' => $this->userId(),
            'expert_id' => (int) $input['expert_id'],
            'consultation_type' => $input['consultation_type'],
            'scheduled_date' => $input['scheduled_date'],
            'duration_minutes' => (int) ($input['duration'] ?? 30),
            'topic' => $input['topic'],
            'description' => $input['description'] ?? null,
            'fee' => (float) ($input['fee'] ?? 0),
            'status' => 'scheduled',
        ]);
        
        ResponseHelper::success(['id' => $id], 'Consultation scheduled', 201);
    }
    
    public function update(string $id, array $input): void
    {
        $this->requireAuth();
        $data = array_intersect_key($input, array_flip(['status', 'meeting_link', 'notes', 'farmer_rating', 'farmer_review']));
        $this->consultationModel->update((int) $id, $data);
        ResponseHelper::success(null, 'Consultation updated');
    }
}