<?php
/**
 * Uganda Agricultural Enhancement Platform - API Router
 * Main entry point for all RESTful API endpoints
 */

// Error handling
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Headers
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-Token, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Autoloader
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../../app/';
    
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    
    if (file_exists($file)) {
        require_once $file;
    }
});

// Load config
$config = require __DIR__ . '/../../app/config/config.php';

// Initialize JWT
App\Helpers\JwtHelper::init($config['security']['jwt_secret']);

// Parse request URI
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$basePath = '/api/';

if (strpos($uri, $basePath) !== 0) {
    App\Helpers\ResponseHelper::error('Invalid API endpoint', 404);
}

$route = trim(substr($uri, strlen($basePath)), '/');
$method = $_SERVER['REQUEST_METHOD'];

// Parse JSON body for POST/PUT/PATCH
$input = [];
if (in_array($method, ['POST', 'PUT', 'PATCH'])) {
    $rawInput = file_get_contents('php://input');
    if (!empty($rawInput)) {
        $input = json_decode($rawInput, true) ?? [];
    }
    // Merge with POST data
    $input = array_merge($_POST, $input);
}

// Parse query params for GET
if ($method === 'GET') {
    $input = $_GET;
}

// Route definitions
$routes = [
    // Auth routes
    'auth/register' => ['POST' => 'AuthController@register'],
    'auth/login' => ['POST' => 'AuthController@login'],
    'auth/logout' => ['POST' => 'AuthController@logout'],
    'auth/refresh' => ['POST' => 'AuthController@refresh'],
    'auth/forgot-password' => ['POST' => 'AuthController@forgotPassword'],
    'auth/reset-password' => ['POST' => 'AuthController@resetPassword'],
    'auth/verify-email' => ['GET' => 'AuthController@verifyEmail'],
    'auth/verify-phone' => ['POST' => 'AuthController@verifyPhone'],
    'auth/resend-otp' => ['POST' => 'AuthController@resendOtp'],
    'auth/me' => ['GET' => 'AuthController@me'],
    
    // User routes
    'users' => ['GET' => 'UserController@index', 'POST' => 'UserController@store'],
    'users/(\d+)' => ['GET' => 'UserController@show', 'PUT' => 'UserController@update', 'DELETE' => 'UserController@destroy'],
    'users/profile' => ['GET' => 'UserController@profile', 'PUT' => 'UserController@updateProfile'],
    
    // Farmer routes
    'farmers' => ['GET' => 'FarmerController@index', 'POST' => 'FarmerController@store'],
    'farmers/(\d+)' => ['GET' => 'FarmerController@show', 'PUT' => 'FarmerController@update'],
    'farmers/statistics' => ['GET' => 'FarmerController@statistics'],
    'farmers/verify' => ['POST' => 'FarmerController@verify'],
    
    // Farm routes
    'farms' => ['GET' => 'FarmController@index', 'POST' => 'FarmController@store'],
    'farms/(\d+)' => ['GET' => 'FarmController@show', 'PUT' => 'FarmController@update', 'DELETE' => 'FarmController@destroy'],
    'farms/farmer/(\d+)' => ['GET' => 'FarmController@byFarmer'],
    
    // Crop routes
    'crops' => ['GET' => 'CropController@index', 'POST' => 'CropController@store'],
    'crops/(\d+)' => ['GET' => 'CropController@show', 'PUT' => 'CropController@update', 'DELETE' => 'CropController@destroy'],
    
    // Livestock routes
    'livestock' => ['GET' => 'LivestockController@index', 'POST' => 'LivestockController@store'],
    'livestock/(\d+)' => ['GET' => 'LivestockController@show', 'PUT' => 'LivestockController@update', 'DELETE' => 'LivestockController@destroy'],
    
    // Expert routes
    'experts' => ['GET' => 'ExpertController@index'],
    'experts/(\d+)' => ['GET' => 'ExpertController@show'],
    'experts/directory' => ['GET' => 'ExpertController@directory'],
    
    // Question routes
    'questions' => ['GET' => 'QuestionController@index', 'POST' => 'QuestionController@store'],
    'questions/(\d+)' => ['GET' => 'QuestionController@show'],
    'questions/(\d+)/answers' => ['POST' => 'QuestionController@answer'],
    
    // Consultation routes
    'consultations' => ['GET' => 'ConsultationController@index', 'POST' => 'ConsultationController@store'],
    'consultations/(\d+)' => ['GET' => 'ConsultationController@show', 'PUT' => 'ConsultationController@update'],
    
    // Weather routes
    'weather/locations' => ['GET' => 'WeatherController@locations'],
    'weather/forecast/(\d+)' => ['GET' => 'WeatherController@forecast'],
    'weather/current' => ['GET' => 'WeatherController@current'],
    'weather/alerts' => ['GET' => 'WeatherController@alerts'],
    
    // Content routes
    'articles' => ['GET' => 'ContentController@articles'],
    'articles/(.*)' => ['GET' => 'ContentController@articleBySlug'],
    'articles/featured' => ['GET' => 'ContentController@featured'],
    'categories' => ['GET' => 'ContentController@categories'],
    
    // Marketplace routes
    'products' => ['GET' => 'MarketplaceController@products', 'POST' => 'MarketplaceController@storeProduct'],
    'products/(\d+)' => ['GET' => 'MarketplaceController@productDetail', 'PUT' => 'MarketplaceController@updateProduct', 'DELETE' => 'MarketplaceController@deleteProduct'],
    'product-categories' => ['GET' => 'MarketplaceController@categories'],
    
    // Order routes
    'orders' => ['GET' => 'OrderController@index', 'POST' => 'OrderController@store'],
    'orders/(\d+)' => ['GET' => 'OrderController@show', 'PUT' => 'OrderController@update'],
    'orders/my-orders' => ['GET' => 'OrderController@myOrders'],
    
    // Notification routes
    'notifications' => ['GET' => 'NotificationController@index'],
    'notifications/unread-count' => ['GET' => 'NotificationController@unreadCount'],
    'notifications/(\d+)/read' => ['POST' => 'NotificationController@markRead'],
    'notifications/read-all' => ['POST' => 'NotificationController@markAllRead'],
    
    // Message routes
    'conversations' => ['GET' => 'MessageController@conversations', 'POST' => 'MessageController@startConversation'],
    'conversations/(\d+)/messages' => ['GET' => 'MessageController@messages', 'POST' => 'MessageController@sendMessage'],
    
    // SMS routes
    'sms/send' => ['POST' => 'SmsController@send'],
    'sms/templates' => ['GET' => 'SmsController@templates'],
    'sms/logs' => ['GET' => 'SmsController@logs'],
    'sms/statistics' => ['GET' => 'SmsController@statistics'],
    
    // Subscription routes
    'subscription/plans' => ['GET' => 'SubscriptionController@plans'],
    'subscription/subscribe' => ['POST' => 'SubscriptionController@subscribe'],
    'subscription/my' => ['GET' => 'SubscriptionController@mySubscription'],
    'subscription/cancel' => ['POST' => 'SubscriptionController@cancel'],
    
    // Payment routes
    'payments' => ['GET' => 'PaymentController@index'],
    'payments/initiate' => ['POST' => 'PaymentController@initiate'],
    'payments/callback' => ['POST' => 'PaymentController@callback'],
    'payments/statistics' => ['GET' => 'PaymentController@statistics'],
    
    // Dashboard routes
    'dashboard/stats' => ['GET' => 'DashboardController@stats'],
    'dashboard/activities' => ['GET' => 'DashboardController@activities'],
    'dashboard/charts' => ['GET' => 'DashboardController@charts'],
    
    // Report routes
    'reports/farmers' => ['GET' => 'ReportController@farmerReport'],
    'reports/marketplace' => ['GET' => 'ReportController@marketplaceReport'],
    'reports/revenue' => ['GET' => 'ReportController@revenueReport'],
    'reports/sms' => ['GET' => 'ReportController@smsReport'],
];

// Route matching
dispatchRoute($route, $method, $routes, $input, $config);

/**
 * Route dispatcher
 */
function dispatchRoute(string $requestRoute, string $method, array $routes, array $input, array $config): void
{
    // Try exact match first
    if (isset($routes[$requestRoute][$method])) {
        $handler = $routes[$requestRoute][$method];
    } else {
        // Try regex match
        $handler = null;
        $matches = [];
        foreach ($routes as $pattern => $methods) {
            if (!isset($methods[$method])) continue;
            $regex = '#^' . $pattern . '$#';
            if (preg_match($regex, $requestRoute, $matches)) {
                $handler = $methods[$method];
                array_shift($matches); // Remove full match
                break;
            }
        }
    }
    
    if (!$handler) {
        App\Helpers\ResponseHelper::error('Endpoint not found: ' . $requestRoute, 404);
        return;
    }
    
    // Parse controller and method
    list($controllerName, $action) = explode('@', $handler);
    $controllerClass = "App\\Controllers\\{$controllerName}";
    
    if (!class_exists($controllerClass)) {
        App\Helpers\ResponseHelper::error('Controller not found: ' . $controllerName, 500);
        return;
    }
    
    try {
        $controller = new $controllerClass($config);
        
        if (!method_exists($controller, $action)) {
            App\Helpers\ResponseHelper::error('Action not found: ' . $action, 500);
            return;
        }
        
        // Call action with matched params and input
        $controller->$action(...array_merge($matches, [$input]));
        
    } catch (Exception $e) {
        error_log("API Error: " . $e->getMessage());
        error_log($e->getTraceAsString());
        
        if ($config['app']['debug']) {
            App\Helpers\ResponseHelper::error($e->getMessage(), 500, ['trace' => $e->getTraceAsString()]);
        } else {
            App\Helpers\ResponseHelper::serverError('An unexpected error occurred');
        }
    }
}