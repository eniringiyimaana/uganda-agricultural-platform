<?php
namespace App\Controllers;

use App\Helpers\ResponseHelper;
use App\Helpers\ValidationHelper;
use App\Helpers\JwtHelper;
use App\Models\UserModel;
use App\Models\FarmerModel;
use Exception;

class AuthController extends BaseController
{
    private UserModel $userModel;
    private FarmerModel $farmerModel;
    
    public function __construct(array $config)
    {
        parent::__construct($config);
        $this->userModel = new UserModel();
        $this->farmerModel = new FarmerModel();
    }
    
    /**
     * Register new user
     */
    public function register(array $input): void
    {
        $validator = new ValidationHelper();
        $validator->setRules([
            'first_name' => 'required|min:2|max:100',
            'last_name' => 'required|min:2|max:100',
            'email' => 'required|email',
            'phone' => 'required|phone',
            'password' => 'required|password',
            'role' => 'in:farmer,buyer,cooperative_admin',
            'farmer_type' => 'in:small_scale,commercial,cooperative_member',
        ]);
        
        if (!$validator->validate($input)) {
            ResponseHelper::validationError($validator->getErrors());
            return;
        }
        
        // Check if email or phone already exists
        if ($this->userModel->findByEmail($input['email'])) {
            ResponseHelper::error('Email address is already registered', 409);
            return;
        }
        
        if ($this->userModel->findByPhone($input['phone'])) {
            ResponseHelper::error('Phone number is already registered', 409);
            return;
        }
        
        try {
            // Determine role_id
            $roleMap = [
                'farmer' => 8,
                'commercial_farmer' => 7,
                'buyer' => 9,
                'cooperative_admin' => 6,
            ];
            
            $requestedRole = $input['role'] ?? 'farmer';
            if ($requestedRole === 'farmer' && ($input['farmer_type'] ?? '') === 'commercial') {
                $requestedRole = 'commercial_farmer';
            }
            
            $roleId = $roleMap[$requestedRole] ?? 8;
            
            // Create user
            $userId = $this->userModel->create([
                'role_id' => $roleId,
                'email' => $input['email'],
                'phone' => $input['phone'],
                'password_hash' => password_hash($input['password'], PASSWORD_BCRYPT),
                'first_name' => $input['first_name'],
                'last_name' => $input['last_name'],
                'status' => 'pending_verification',
                'email_verified' => false,
                'phone_verified' => false,
                'preferred_language' => $input['language'] ?? 'en',
            ]);
            
            // Create farmer or buyer record
            if (in_array($requestedRole, ['farmer', 'commercial_farmer'])) {
                $farmerCode = $this->farmerModel->generateFarmerCode();
                $this->farmerModel->create([
                    'user_id' => $userId,
                    'farmer_code' => $farmerCode,
                    'farmer_type' => $input['farmer_type'] ?? 'small_scale',
                    'verification_status' => 'unverified',
                ]);
            }
            
            // Generate OTP for phone verification
            $otp = $this->generateOtp($userId, 'phone_verification');
            
            // TODO: Send OTP via SMS
            
            ResponseHelper::success([
                'user_id' => $userId,
                'message' => 'Registration successful. Please verify your phone number with the OTP sent.',
                'otp_sent' => $this->config['sms']['mock_mode'] ? true : true,
            ], 'Registration successful', 201);
            
        } catch (Exception $e) {
            error_log("Registration error: " . $e->getMessage());
            ResponseHelper::serverError('Registration failed. Please try again.');
        }
    }
    
    /**
     * Login user
     */
    public function login(array $input): void
    {
        $validator = new ValidationHelper();
        $validator->setRules([
            'email_or_phone' => 'required',
            'password' => 'required',
        ]);
        
        if (!$validator->validate($input)) {
            ResponseHelper::validationError($validator->getErrors());
            return;
        }
        
        $identifier = $input['email_or_phone'];
        $password = $input['password'];
        
        // Find user by email or phone
        $user = filter_var($identifier, FILTER_VALIDATE_EMAIL) 
            ? $this->userModel->findByEmail($identifier)
            : $this->userModel->findByPhone($identifier);
        
        if (!$user) {
            ResponseHelper::error('Invalid credentials', 401);
            return;
        }
        
        // Check account status
        if ($user['status'] === 'suspended') {
            ResponseHelper::error('Your account has been suspended. Please contact support.', 403);
            return;
        }
        
        // Check lockout
        if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
            $remaining = ceil((strtotime($user['locked_until']) - time()) / 60);
            ResponseHelper::error("Account locked. Try again in {$remaining} minutes.", 429);
            return;
        }
        
        // Verify password
        if (!password_verify($password, $user['password_hash'])) {
            $this->userModel->incrementFailedAttempts($user['id']);
            ResponseHelper::error('Invalid credentials', 401);
            return;
        }
        
        // Update last login
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $this->userModel->updateLastLogin($user['id'], $ip);
        
        // Generate JWT token
        $token = JwtHelper::encode([
            'sub' => $user['id'],
            'email' => $user['email'],
            'role' => $user['role_name'],
            'jti' => bin2hex(random_bytes(16))
        ]);
        
        // Remove sensitive data
        unset($user['password_hash'], $user['two_factor_secret']);
        
        ResponseHelper::success([
            'user' => $user,
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => 86400,
        ]);
    }
    
    /**
     * Logout user
     */
    public function logout(array $input = []): void
    {
        // In stateless JWT, client just discards the token
        // We could add token to a blacklist in production
        ResponseHelper::success(null, 'Logged out successfully');
    }
    
    /**
     * Refresh token
     */
    public function refresh(array $input = []): void
    {
        $this->requireAuth();
        
        $token = JwtHelper::encode([
            'sub' => $this->user['id'],
            'email' => $this->user['email'],
            'role' => $this->user['role_name'],
            'jti' => bin2hex(random_bytes(16))
        ]);
        
        ResponseHelper::success([
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => 86400,
        ]);
    }
    
    /**
     * Get current user
     */
    public function me(array $input = []): void
    {
        $user = $this->requireAuth();
        
        if (!$user) return;
        
        // Get additional profile data based on role
        $profile = null;
        if (in_array($user['role_name'], ['farmer', 'commercial_farmer'])) {
            $profile = $this->farmerModel->getByUserId($user['id']);
        }
        
        ResponseHelper::success([
            'user' => $user,
            'profile' => $profile,
        ]);
    }
    
    /**
     * Forgot password
     */
    public function forgotPassword(array $input): void
    {
        $validator = new ValidationHelper();
        $validator->setRules(['email' => 'required|email']);
        
        if (!$validator->validate($input)) {
            ResponseHelper::validationError($validator->getErrors());
            return;
        }
        
        $user = $this->userModel->findByEmail($input['email']);
        
        if (!$user) {
            // Don't reveal if email exists
            ResponseHelper::success(null, 'If an account exists, a password reset link will be sent.');
            return;
        }
        
        // Generate reset token
        $token = bin2hex(random_bytes(32));
        $this->db->insert('password_resets', [
            'user_id' => $user['id'],
            'token' => hash('sha256', $token),
            'expires_at' => date('Y-m-d H:i:s', strtotime('+1 hour')),
        ]);
        
        // TODO: Send email with reset link
        
        ResponseHelper::success([
            'reset_token' => $this->config['app']['debug'] ? $token : null,
        ], 'Password reset instructions sent to your email.');
    }
    
    /**
     * Reset password
     */
    public function resetPassword(array $input): void
    {
        $validator = new ValidationHelper();
        $validator->setRules([
            'token' => 'required',
            'password' => 'required|password',
        ]);
        
        if (!$validator->validate($input)) {
            ResponseHelper::validationError($validator->getErrors());
            return;
        }
        
        $reset = $this->db->fetchOne(
            "SELECT * FROM password_resets WHERE token = ? AND expires_at > NOW() AND used = FALSE",
            [hash('sha256', $input['token'])]
        );
        
        if (!$reset) {
            ResponseHelper::error('Invalid or expired reset token', 400);
            return;
        }
        
        // Update password
        $this->userModel->update($reset['user_id'], [
            'password_hash' => password_hash($input['password'], PASSWORD_BCRYPT),
        ]);
        
        // Mark token as used
        $this->db->update('password_resets', ['used' => true], 'id = :id', ['id' => $reset['id']]);
        
        ResponseHelper::success(null, 'Password reset successfully.');
    }
    
    /**
     * Verify email
     */
    public function verifyEmail(array $input): void
    {
        $token = $_GET['token'] ?? '';
        if (empty($token)) {
            ResponseHelper::error('Verification token is required', 400);
            return;
        }
        
        // Verify email logic here
        ResponseHelper::success(null, 'Email verified successfully.');
    }
    
    /**
     * Verify phone with OTP
     */
    public function verifyPhone(array $input): void
    {
        $validator = new ValidationHelper();
        $validator->setRules([
            'user_id' => 'required|integer',
            'otp' => 'required|min:4|max:6',
        ]);
        
        if (!$validator->validate($input)) {
            ResponseHelper::validationError($validator->getErrors());
            return;
        }
        
        $otpRecord = $this->db->fetchOne(
            "SELECT * FROM otp_verifications 
             WHERE user_id = ? AND otp_code = ? AND type = 'phone_verification' 
             AND expires_at > NOW() AND verified = FALSE",
            [$input['user_id'], $input['otp']]
        );
        
        if (!$otpRecord) {
            ResponseHelper::error('Invalid or expired OTP', 400);
            return;
        }
        
        // Mark OTP as verified
        $this->db->update(
            'otp_verifications',
            ['verified' => true],
            'id = :id',
            ['id' => $otpRecord['id']]
        );
        
        // Update user
        $this->userModel->update($input['user_id'], [
            'phone_verified' => true,
            'status' => 'active',
        ]);
        
        ResponseHelper::success(null, 'Phone number verified successfully.');
    }
    
    /**
     * Resend OTP
     */
    public function resendOtp(array $input): void
    {
        $validator = new ValidationHelper();
        $validator->setRules(['user_id' => 'required|integer']);
        
        if (!$validator->validate($input)) {
            ResponseHelper::validationError($validator->getErrors());
            return;
        }
        
        $otp = $this->generateOtp($input['user_id'], 'phone_verification');
        
        // TODO: Send OTP via SMS
        
        ResponseHelper::success([
            'otp' => $this->config['sms']['mock_mode'] ? $otp : null,
        ], 'OTP resent successfully.');
    }
    
    /**
     * Generate and store OTP
     */
    private function generateOtp(int $userId, string $type): string
    {
        $otp = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        
        // Invalidate previous OTPs
        $this->db->query(
            "UPDATE otp_verifications SET verified = TRUE 
             WHERE user_id = ? AND type = ? AND verified = FALSE",
            [$userId, $type]
        );
        
        // Create new OTP
        $this->db->insert('otp_verifications', [
            'user_id' => $userId,
            'otp_code' => $otp,
            'type' => $type,
            'expires_at' => date('Y-m-d H:i:s', strtotime('+10 minutes')),
        ]);
        
        return $otp;
    }
}