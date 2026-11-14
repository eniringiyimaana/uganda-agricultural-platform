<?php
/**
 * Validation Helper
 * Input validation and sanitization
 */

namespace App\Helpers;

class ValidationHelper
{
    private array $errors = [];
    private array $data = [];
    private array $rules = [];
    
    /**
     * Set validation rules
     * Rules format: ['field' => 'rule1|rule2:params|rule3']
     */
    public function setRules(array $rules): self
    {
        $this->rules = $rules;
        return $this;
    }
    
    /**
     * Validate data against rules
     */
    public function validate(array $data): bool
    {
        $this->data = $data;
        $this->errors = [];
        
        foreach ($this->rules as $field => $rules) {
            $value = $data[$field] ?? null;
            $ruleList = explode('|', $rules);
            
            foreach ($ruleList as $rule) {
                $this->applyRule($field, $value, $rule);
            }
        }
        
        return empty($this->errors);
    }
    
    /**
     * Apply single validation rule
     */
    private function applyRule(string $field, mixed $value, string $rule): void
    {
        // Parse rule with parameters
        $params = [];
        if (strpos($rule, ':') !== false) {
            list($ruleName, $paramStr) = explode(':', $rule, 2);
            $params = explode(',', $paramStr);
        } else {
            $ruleName = $rule;
        }
        
        $method = 'validate' . str_replace('_', '', ucwords($ruleName, '_'));
        
        if (method_exists($this, $method)) {
            $result = $this->$method($field, $value, $params);
            if ($result !== true) {
                $this->errors[$field][] = $result;
            }
        }
    }
    
    // === Validation Rules ===
    
    private function validateRequired(string $field, mixed $value): bool|string
    {
        if ($value === null || $value === '' || (is_array($value) && empty($value))) {
            return "The {$field} field is required.";
        }
        return true;
    }
    
    private function validateEmail(string $field, mixed $value): bool|string
    {
        if ($value === null || $value === '') return true;
        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
            return "The {$field} must be a valid email address.";
        }
        return true;
    }
    
    private function validatePhone(string $field, mixed $value): bool|string
    {
        if ($value === null || $value === '') return true;
        // Ugandan phone format: +2567XXXXXXXX or 07XXXXXXXX
        if (!preg_match('/^(\+?256|0)?[7]\d{8}$/', (string) $value)) {
            return "The {$field} must be a valid Ugandan phone number.";
        }
        return true;
    }
    
    private function validateMin(string $field, mixed $value, array $params): bool|string
    {
        if ($value === null || $value === '') return true;
        $min = (int) ($params[0] ?? 0);
        
        if (is_string($value) && strlen($value) < $min) {
            return "The {$field} must be at least {$min} characters.";
        }
        if (is_numeric($value) && $value < $min) {
            return "The {$field} must be at least {$min}.";
        }
        return true;
    }
    
    private function validateMax(string $field, mixed $value, array $params): bool|string
    {
        if ($value === null || $value === '') return true;
        $max = (int) ($params[0] ?? PHP_INT_MAX);
        
        if (is_string($value) && strlen($value) > $max) {
            return "The {$field} must not exceed {$max} characters.";
        }
        if (is_numeric($value) && $value > $max) {
            return "The {$field} must not exceed {$max}.";
        }
        return true;
    }
    
    private function validateNumeric(string $field, mixed $value): bool|string
    {
        if ($value === null || $value === '') return true;
        if (!is_numeric($value)) {
            return "The {$field} must be a number.";
        }
        return true;
    }
    
    private function validateInteger(string $field, mixed $value): bool|string
    {
        if ($value === null || $value === '') return true;
        if (!filter_var($value, FILTER_VALIDATE_INT)) {
            return "The {$field} must be an integer.";
        }
        return true;
    }
    
    private function validateDate(string $field, mixed $value): bool|string
    {
        if ($value === null || $value === '') return true;
        $d = \DateTime::createFromFormat('Y-m-d', (string) $value);
        if (!$d || $d->format('Y-m-d') !== (string) $value) {
            return "The {$field} must be a valid date (YYYY-MM-DD).";
        }
        return true;
    }
    
    private function validateIn(string $field, mixed $value, array $params): bool|string
    {
        if ($value === null || $value === '') return true;
        if (!in_array((string) $value, $params)) {
            return "The {$field} must be one of: " . implode(', ', $params) . ".";
        }
        return true;
    }
    
    private function validatePassword(string $field, mixed $value): bool|string
    {
        if ($value === null || $value === '') return true;
        
        if (strlen((string) $value) < 8) {
            return "The {$field} must be at least 8 characters.";
        }
        if (!preg_match('/[A-Z]/', (string) $value)) {
            return "The {$field} must contain at least one uppercase letter.";
        }
        if (!preg_match('/[a-z]/', (string) $value)) {
            return "The {$field} must contain at least one lowercase letter.";
        }
        if (!preg_match('/[0-9]/', (string) $value)) {
            return "The {$field} must contain at least one number.";
        }
        if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', (string) $value)) {
            return "The {$field} must contain at least one special character.";
        }
        return true;
    }
    
    private function validateMatch(string $field, mixed $value, array $params): bool|string
    {
        $otherField = $params[0] ?? '';
        $otherValue = $this->data[$otherField] ?? null;
        if ($value !== $otherValue) {
            return "The {$field} must match {$otherField}.";
        }
        return true;
    }
    
    private function validateJson(string $field, mixed $value): bool|string
    {
        if ($value === null || $value === '') return true;
        if (is_string($value)) {
            json_decode($value);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return "The {$field} must be valid JSON.";
            }
        }
        return true;
    }
    
    private function validateUgandanDistrict(string $field, mixed $value): bool|string
    {
        if ($value === null || $value === '') return true;
        
        $districts = [
            'Kampala', 'Wakiso', 'Mukono', 'Mpigi', 'Mityana', 'Nakaseke', 'Luweero', 'Kayunga', 'Buikwe', 'Buvuma',
            'Jinja', 'Iganga', 'Mayuge', 'Bugiri', 'Namayingo', 'Buyende', 'Kaliro', 'Kamuli', 'Luuka',
            'Mbale', 'Sironko', 'Manafwa', 'Bududa', 'Bukedea', 'Kumi', 'Ngora', 'Soroti', 'Serere', 'Katakwi', 'Amuria', 'Kaberamaido', 'Kalaki',
            'Tororo', 'Busia', 'Butaleja', 'Budaka', 'Pallisa', 'Kibuku',
            'Gulu', 'Amuru', 'Nwoya', 'Omoro', 'Lamwo', 'Kitgum', 'Pader', 'Agago', 'Lira', 'Oyam', 'Apac', 'Kole', 'Dokolo', 'Alebtong', 'Amolatar',
            'Arua', 'Moyo', 'Yumbe', 'Adjumani', 'Koboko', 'Maracha', 'Zombo', 'Nebbi', 'Pakwach',
            'Mbarara', 'Isingiro', 'Kiruhura', 'Ibanda', 'Buhweju', 'Bushenyi', 'Sheema', 'Mitooma', 'Rubirizi', 'Ntungamo', 'Rukungiri', 'Kanungu',
            'Fort Portal', 'Kasese', 'Bundibugyo', 'Kabarole', 'Kyenjojo', 'Kamwenge', 'Kyegegwa', 'Ntoroko',
            'Masaka', 'Rakai', 'Lyantonde', 'Lwengo', 'Bukomansimbi', 'Kalungu', 'Sembabule', 'Mpigi',
            'Hoima', 'Masindi', 'Kibaale', 'Kakumiro', 'Kagadi', 'Kiryandongo', 'Buliisa',
            'Kabale', 'Kisoro', 'Kanungu', 'Rukungiri',
            'Entebbe'
        ];
        
        if (!in_array((string) $value, $districts)) {
            return "The {$field} must be a valid Ugandan district.";
        }
        return true;
    }
    
    /**
     * Get validation errors
     */
    public function getErrors(): array
    {
        return $this->errors;
    }
    
    /**
     * Get first error message
     */
    public function getFirstError(): ?string
    {
        foreach ($this->errors as $fieldErrors) {
            return $fieldErrors[0] ?? null;
        }
        return null;
    }
    
    /**
     * Sanitize string input
     */
    public static function sanitizeString(?string $value): string
    {
        if ($value === null) return '';
        $value = strip_tags($value);
        $value = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
        return trim($value);
    }
    
    /**
     * Sanitize email
     */
    public static function sanitizeEmail(?string $value): string
    {
        if ($value === null) return '';
        return filter_var(trim($value), FILTER_SANITIZE_EMAIL);
    }
    
    /**
     * Sanitize integer
     */
    public static function sanitizeInt(mixed $value, int $default = 0): int
    {
        return filter_var($value, FILTER_VALIDATE_INT) ?: $default;
    }
    
    /**
     * Sanitize float
     */
    public static function sanitizeFloat(mixed $value, float $default = 0.0): float
    {
        return filter_var($value, FILTER_VALIDATE_FLOAT) ?: $default;
    }
    
    /**
     * Sanitize array recursively
     */
    public static function sanitizeArray(array $data): array
    {
        $sanitized = [];
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $sanitized[$key] = self::sanitizeArray($value);
            } elseif (is_string($value)) {
                $sanitized[$key] = self::sanitizeString($value);
            } else {
                $sanitized[$key] = $value;
            }
        }
        return $sanitized;
    }
}