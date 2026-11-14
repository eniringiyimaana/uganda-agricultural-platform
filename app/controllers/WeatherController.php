<?php
namespace App\Controllers;

use App\Helpers\ResponseHelper;
use App\Models\WeatherLocationModel;
use App\Models\WeatherForecastModel;
use App\Models\WeatherAlertModel;

class WeatherController extends BaseController
{
    private WeatherLocationModel $locationModel;
    private WeatherForecastModel $forecastModel;
    private WeatherAlertModel $alertModel;
    
    public function __construct(array $config)
    {
        parent::__construct($config);
        $this->locationModel = new WeatherLocationModel();
        $this->forecastModel = new WeatherForecastModel();
        $this->alertModel = new WeatherAlertModel();
    }
    
    public function locations(array $input = []): void
    {
        $locations = $this->locationModel->getActive();
        ResponseHelper::success($locations);
    }
    
    public function forecast(string $locationId, array $input = []): void
    {
        $type = $input['type'] ?? 'daily';
        $days = min(14, (int) ($input['days'] ?? 7));
        
        $forecasts = $this->forecastModel->getForecast((int) $locationId, $type, $days);
        ResponseHelper::success($forecasts);
    }
    
    public function current(array $input = []): void
    {
        $locationId = $input['location_id'] ?? null;
        
        if ($locationId) {
            $forecast = $this->forecastModel->getCurrent((int) $locationId);
            ResponseHelper::success($forecast);
        } else {
            $forecasts = $this->forecastModel->getAllCurrent();
            ResponseHelper::success($forecasts);
        }
    }
    
    public function alerts(array $input = []): void
    {
        $locationId = !empty($input['location_id']) ? (int) $input['location_id'] : null;
        $district = $input['district'] ?? null;
        
        if ($district) {
            $alerts = $this->alertModel->getByDistrict($district);
        } else {
            $alerts = $this->alertModel->getActiveAlerts($locationId);
        }
        
        ResponseHelper::success($alerts);
    }
}

class ContentController extends BaseController
{
    private \App\Models\ArticleModel $articleModel;
    private \App\Models\ContentCategoryModel $categoryModel;
    
    public function __construct(array $config)
    {
        parent::__construct($config);
        $this->articleModel = new \App\Models\ArticleModel();
        $this->categoryModel = new \App\Models\ContentCategoryModel();
    }
    
    public function articles(array $input): void
    {
        list($page, $perPage) = $this->getPagination($input);
        $filters = $this->getFilters($input, ['category', 'type', 'featured', 'search']);
        
        $result = $this->articleModel->getArticles($page, $perPage, $filters);
        ResponseHelper::success($result);
    }
    
    public function articleBySlug(string $slug, array $input = []): void
    {
        if ($slug === 'featured') {
            $this->featured($input);
            return;
        }
        
        $article = $this->articleModel->getArticleBySlug($slug);
        if (!$article) {
            ResponseHelper::notFound('Article');
            return;
        }
        
        $article['related'] = $this->articleModel->getRelated($article['id'], $article['category_id']);
        ResponseHelper::success($article);
    }
    
    public function featured(array $input = []): void
    {
        $limit = min(10, (int) ($input['limit'] ?? 5));
        $articles = $this->articleModel->getFeatured($limit);
        ResponseHelper::success($articles);
    }
    
    public function categories(array $input = []): void
    {
        $categories = $this->categoryModel->getWithSubcategories();
        ResponseHelper::success($categories);
    }
}

class SmsController extends BaseController
{
    public function send(array $input): void
    {
        $this->requireAuth();
        $this->requirePermission('sms.send');
        
        if ($this->config['sms']['mock_mode']) {
            $this->db->insert('sms_logs', [
                'recipient' => $input['phone'] ?? '',
                'message' => $input['message'] ?? '',
                'purpose' => $input['purpose'] ?? 'custom',
                'status' => 'sent',
                'provider' => 'mock',
                'sent_at' => date('Y-m-d H:i:s'),
            ]);
            
            ResponseHelper::success(null, 'SMS sent (mock mode)');
            return;
        }
        
        // Real SMS sending would go here
        ResponseHelper::success(null, 'SMS queued');
    }
    
    public function templates(array $input = []): void
    {
        $this->requireAuth();
        $templates = $this->db->fetchAll("SELECT * FROM sms_templates WHERE is_active = TRUE");
        ResponseHelper::success($templates);
    }
    
    public function logs(array $input): void
    {
        $this->requireAuth();
        list($page, $perPage) = $this->getPagination($input);
        $filters = $this->getFilters($input, ['status', 'purpose', 'phone', 'date_from', 'date_to']);
        
        $result = (new \App\Models\SmsLogModel())->getLogs($page, $perPage, $filters);
        ResponseHelper::success($result);
    }
    
    public function statistics(array $input = []): void
    {
        $this->requireAuth();
        $stats = (new \App\Models\SmsLogModel())->getStatistics();
        ResponseHelper::success($stats);
    }
}

class SubscriptionController extends BaseController
{
    public function plans(array $input = []): void
    {
        $plans = (new \App\Models\SubscriptionPlanModel())->getActive();
        ResponseHelper::success($plans);
    }
    
    public function subscribe(array $input): void
    {
        $this->requireAuth();
        
        $plan = (new \App\Models\SubscriptionPlanModel())->getBySlug($input['plan_slug'] ?? '');
        if (!$plan) {
            ResponseHelper::notFound('Plan');
            return;
        }
        
        $cycle = $input['billing_cycle'] ?? 'monthly';
        $price = $cycle === 'yearly' ? $plan['price_yearly'] : $plan['price_monthly'];
        
        $subscriptionId = (new \App\Models\SubscriptionModel())->create([
            'user_id' => $this->userId(),
            'plan_id' => $plan['id'],
            'status' => 'pending_payment',
            'billing_cycle' => $cycle,
            'start_date' => date('Y-m-d'),
            'end_date' => date('Y-m-d', strtotime("+1 {$cycle}")),
            'auto_renew' => true,
        ]);
        
        ResponseHelper::success([
            'subscription_id' => $subscriptionId,
            'amount' => $price,
            'currency' => $plan['currency'],
        ], 'Subscription created. Please complete payment.');
    }
    
    public function mySubscription(array $input = []): void
    {
        $this->requireAuth();
        $subscription = (new \App\Models\SubscriptionModel())->getUserSubscription($this->userId());
        ResponseHelper::success($subscription);
    }
    
    public function cancel(array $input): void
    {
        $this->requireAuth();
        (new \App\Models\SubscriptionModel())->update(
            (int) ($input['subscription_id'] ?? 0),
            [
                'status' => 'cancelled',
                'cancelled_at' => date('Y-m-d H:i:s'),
                'cancellation_reason' => $input['reason'] ?? null,
                'auto_renew' => false,
            ]
        );
        ResponseHelper::success(null, 'Subscription cancelled');
    }
}

class PaymentController extends BaseController
{
    public function index(array $input): void
    {
        $this->requireAuth();
        list($page, $perPage) = $this->getPagination($input);
        $filters = $this->getFilters($input, ['status', 'type', 'date_from']);
        $filters['user_id'] = $this->userId();
        
        $result = (new \App\Models\PaymentTransactionModel())->getTransactions($page, $perPage, $filters);
        ResponseHelper::success($result);
    }
    
    public function initiate(array $input): void
    {
        $this->requireAuth();
        
        if ($this->config['payments']['mock_mode']) {
            $txId = (new \App\Models\PaymentTransactionModel())->create([
                'user_id' => $this->userId(),
                'transaction_type' => $input['type'] ?? 'subscription',
                'reference_id' => (int) ($input['reference_id'] ?? 0),
                'amount' => (float) ($input['amount'] ?? 0),
                'currency' => 'UGX',
                'fee' => 0,
                'net_amount' => (float) ($input['amount'] ?? 0),
                'payment_method' => $input['method'] ?? 'mobile_money',
                'status' => 'completed',
                'description' => $input['description'] ?? null,
                'paid_at' => date('Y-m-d H:i:s'),
            ]);
            
            ResponseHelper::success(['transaction_id' => $txId, 'status' => 'completed'], 'Payment completed (mock mode)');
            return;
        }
        
        ResponseHelper::success(['status' => 'pending'], 'Payment initiated');
    }
    
    public function callback(array $input): void
    {
        // Handle mobile money callback
        ResponseHelper::success(null, 'Callback processed');
    }
    
    public function statistics(array $input = []): void
    {
        $this->requireAuth();
        $stats = (new \App\Models\PaymentTransactionModel())->getStatistics();
        ResponseHelper::success($stats);
    }
}

class NotificationController extends BaseController
{
    public function index(array $input): void
    {
        $this->requireAuth();
        list($page, $perPage) = $this->getPagination($input);
        $result = (new \App\Models\NotificationModel())->getForUser($this->userId(), $page, $perPage);
        ResponseHelper::success($result);
    }
    
    public function unreadCount(array $input = []): void
    {
        $this->requireAuth();
        $count = (new \App\Models\NotificationModel())->getUnreadCount($this->userId());
        ResponseHelper::success(['count' => $count]);
    }
    
    public function markRead(string $id, array $input = []): void
    {
        $this->requireAuth();
        (new \App\Models\NotificationModel())->markAsRead((int) $id, $this->userId());
        ResponseHelper::success(null, 'Marked as read');
    }
    
    public function markAllRead(array $input = []): void
    {
        $this->requireAuth();
        (new \App\Models\NotificationModel())->markAllAsRead($this->userId());
        ResponseHelper::success(null, 'All notifications marked as read');
    }
}

class MessageController extends BaseController
{
    public function conversations(array $input): void
    {
        $this->requireAuth();
        list($page, $perPage) = $this->getPagination($input);
        $result = (new \App\Models\ConversationModel())->getForUser($this->userId(), $page, $perPage);
        ResponseHelper::success($result);
    }
    
    public function startConversation(array $input): void
    {
        $this->requireAuth();
        
        $conversationId = (new \App\Models\ConversationModel())->findOrCreate(
            $this->userId(),
            (int) ($input['recipient_id'] ?? 0),
            $input['type'] ?? 'direct'
        );
        
        ResponseHelper::success(['conversation_id' => $conversationId]);
    }
    
    public function messages(string $conversationId, array $input): void
    {
        $this->requireAuth();
        list($page, $perPage) = $this->getPagination($input);
        $messages = (new \App\Models\ConversationModel())->getMessages((int) $conversationId, $page, $perPage);
        ResponseHelper::success($messages);
    }
    
    public function sendMessage(string $conversationId, array $input): void
    {
        $this->requireAuth();
        
        $message = $input['message'] ?? '';
        if (empty($message)) {
            ResponseHelper::error('Message is required', 422);
            return;
        }
        
        $this->db->insert('messages', [
            'conversation_id' => (int) $conversationId,
            'sender_id' => $this->userId(),
            'message' => $message,
            'message_type' => $input['type'] ?? 'text',
            'attachment' => $input['attachment'] ?? null,
        ]);
        
        // Update conversation
        $this->db->query(
            "UPDATE conversations SET last_message = ?, last_message_at = NOW() WHERE id = ?",
            [$message, (int) $conversationId]
        );
        
        ResponseHelper::success(null, 'Message sent');
    }
}

class ReportController extends BaseController
{
    public function farmerReport(array $input): void
    {
        $this->requireAuth();
        $this->requirePermission('reports.view');
        
        $stats = [
            'total_farmers' => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM farmers"),
            'by_type' => $this->db->fetchAll("SELECT farmer_type, COUNT(*) as count FROM farmers GROUP BY farmer_type"),
            'by_district' => $this->db->fetchAll("SELECT district, COUNT(*) as count FROM farms GROUP BY district ORDER BY count DESC LIMIT 10"),
            'top_crops' => $this->db->fetchAll("SELECT crop_name, COUNT(*) as count FROM crops GROUP BY crop_name ORDER BY count DESC LIMIT 10"),
        ];
        
        ResponseHelper::success($stats);
    }
    
    public function marketplaceReport(array $input): void
    {
        $this->requireAuth();
        $this->requirePermission('reports.view');
        
        $stats = [
            'total_products' => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM products WHERE status = 'available'"),
            'total_orders' => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM orders"),
            'total_revenue' => (float) $this->db->fetchColumn("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'completed'"),
            'by_category' => $this->db->fetchAll("SELECT pc.name, COUNT(*) as count FROM products p JOIN product_categories pc ON p.category_id = pc.id GROUP BY pc.id, pc.name"),
        ];
        
        ResponseHelper::success($stats);
    }
    
    public function revenueReport(array $input): void
    {
        $this->requireAuth();
        $this->requirePermission('reports.view');
        
        $period = $input['period'] ?? '30d';
        $interval = $period === '7d' ? '7 DAY' : ($period === '90d' ? '90 DAY' : '30 DAY');
        
        $stats = [
            'total_revenue' => (float) $this->db->fetchColumn("SELECT COALESCE(SUM(amount), 0) FROM payment_transactions WHERE status = 'completed'"),
            'period_revenue' => (float) $this->db->fetchColumn("SELECT COALESCE(SUM(amount), 0) FROM payment_transactions WHERE status = 'completed' AND created_at >= DATE_SUB(NOW(), INTERVAL {$interval})"),
            'by_type' => $this->db->fetchAll("SELECT transaction_type, COUNT(*) as count, SUM(amount) as total FROM payment_transactions WHERE status = 'completed' GROUP BY transaction_type"),
            'daily_breakdown' => $this->db->fetchAll("SELECT DATE(created_at) as date, SUM(amount) as revenue FROM payment_transactions WHERE status = 'completed' AND created_at >= DATE_SUB(NOW(), INTERVAL {$interval}) GROUP BY DATE(created_at) ORDER BY date"),
        ];
        
        ResponseHelper::success($stats);
    }
    
    public function smsReport(array $input): void
    {
        $this->requireAuth();
        $this->requirePermission('reports.view');
        
        $stats = [
            'total_sent' => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM sms_logs WHERE status IN ('sent', 'delivered')"),
            'total_delivered' => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM sms_logs WHERE status = 'delivered'"),
            'total_failed' => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM sms_logs WHERE status = 'failed'"),
            'by_purpose' => $this->db->fetchAll("SELECT purpose, COUNT(*) as count FROM sms_logs GROUP BY purpose"),
            'by_status' => $this->db->fetchAll("SELECT status, COUNT(*) as count FROM sms_logs GROUP BY status"),
        ];
        
        ResponseHelper::success($stats);
    }
}