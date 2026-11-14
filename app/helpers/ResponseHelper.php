<?php
/**
 * HTTP Response Helper
 * Standardized API response formatting
 */

namespace App\Helpers;

class ResponseHelper
{
    /**
     * Send JSON response
     */
    public static function json(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-Token');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit;
        }
        
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    /**
     * Success response
     */
    public static function success(mixed $data = null, string $message = 'Success', int $code = 200): void
    {
        self::json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'timestamp' => date('c')
        ], $code);
    }
    
    /**
     * Error response
     */
    public static function error(string $message = 'An error occurred', int $code = 400, mixed $errors = null): void
    {
        self::json([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
            'timestamp' => date('c')
        ], $code);
    }
    
    /**
     * Validation error
     */
    public static function validationError(array $errors): void
    {
        self::error('Validation failed', 422, $errors);
    }
    
    /**
     * Not found
     */
    public static function notFound(string $resource = 'Resource'): void
    {
        self::error("{$resource} not found", 404);
    }
    
    /**
     * Unauthorized
     */
    public static function unauthorized(string $message = 'Unauthorized'): void
    {
        self::error($message, 401);
    }
    
    /**
     * Forbidden
     */
    public static function forbidden(string $message = 'Forbidden'): void
    {
        self::error($message, 403);
    }
    
    /**
     * Server error
     */
    public static function serverError(string $message = 'Internal server error'): void
    {
        self::error($message, 500);
    }
    
    /**
     * Paginated response
     */
    public static function paginated(array $items, int $page, int $perPage, int $total, array $meta = []): void
    {
        $totalPages = (int) ceil($total / $perPage);
        
        self::success([
            'items' => $items,
            'pagination' => array_merge([
                'current_page' => $page,
                'per_page' => $perPage,
                'total_items' => $total,
                'total_pages' => $totalPages,
                'has_next' => $page < $totalPages,
                'has_prev' => $page > 1
            ], $meta)
        ]);
    }
    
    /**
     * Send file download
     */
    public static function download(string $filePath, ?string $fileName = null): void
    {
        if (!file_exists($filePath)) {
            self::notFound('File');
            return;
        }
        
        $name = $fileName ?? basename($filePath);
        $mimeType = mime_content_type($filePath) ?: 'application/octet-stream';
        
        header('Content-Type: ' . $mimeType);
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Content-Length: ' . filesize($filePath));
        header('Cache-Control: no-cache, must-revalidate');
        
        readfile($filePath);
        exit;
    }
    
    /**
     * Redirect
     */
    public static function redirect(string $url, int $code = 302): void
    {
        header("Location: {$url}", true, $code);
        exit;
    }
}