<?php
namespace App\Controllers;

use App\Helpers\ResponseHelper;
use App\Helpers\ValidationHelper;
use App\Models\UserModel;

class UserController extends BaseController
{
    private UserModel $userModel;
    
    public function __construct(array $config)
    {
        parent::__construct($config);
        $this->userModel = new UserModel();
    }
    
    /**
     * List users
     */
    public function index(array $input): void
    {
        $this->requireAuth();
        $this->requirePermission('users.view');
        
        list($page, $perPage) = $this->getPagination($input);
        $filters = $this->getFilters($input, ['role', 'status', 'search']);
        
        $result = $this->userModel->getUsersWithRoles($page, $perPage, $filters);
        ResponseHelper::success($result);
    }
    
    /**
     * Get user details
     */
    public function show(string $id, array $input = []): void
    {
        $this->requireAuth();
        
        $user = $this->userModel->find((int) $id);
        if (!$user) {
            ResponseHelper::notFound('User');
            return;
        }
        
        unset($user['password_hash'], $user['two_factor_secret']);
        ResponseHelper::success($user);
    }
    
    /**
     * Create user (admin only)
     */
    public function store(array $input): void
    {
        $this->requireAuth();
        $this->requirePermission('users.create');
        
        $validator = new ValidationHelper();
        $validator->setRules([
            'first_name' => 'required|min:2|max:100',
            'last_name' => 'required|min:2|max:100',
            'email' => 'required|email',
            'phone' => 'required|phone',
            'role_id' => 'required|integer',
            'password' => 'required|password',
        ]);
        
        if (!$validator->validate($input)) {
            ResponseHelper::validationError($validator->getErrors());
            return;
        }
        
        if ($this->userModel->findByEmail($input['email'])) {
            ResponseHelper::error('Email already registered', 409);
            return;
        }
        
        $id = $this->userModel->create([
            'role_id' => (int) $input['role_id'],
            'email' => $input['email'],
            'phone' => $input['phone'],
            'password_hash' => password_hash($input['password'], PASSWORD_BCRYPT),
            'first_name' => $input['first_name'],
            'last_name' => $input['last_name'],
            'status' => $input['status'] ?? 'active',
        ]);
        
        $this->audit('create', 'user', $id, ['email' => $input['email']]);
        
        ResponseHelper::success(['id' => $id], 'User created', 201);
    }
    
    /**
     * Update user
     */
    public function update(string $id, array $input): void
    {
        $this->requireAuth();
        
        // Users can only update themselves unless admin
        if ((int) $id !== $this->userId() && !$this->auth->isAdmin()) {
            ResponseHelper::forbidden('You can only update your own profile');
            return;
        }
        
        $data = array_intercept_key($input, array_flip([
            'first_name', 'last_name', 'phone', 'preferred_language', 'timezone'
        ]));
        
        if (isset($input['role_id']) && $this->auth->isAdmin()) {
            $data['role_id'] = (int) $input['role_id'];
        }
        
        if (isset($input['status']) && $this->auth->isAdmin()) {
            $data['status'] = $input['status'];
        }
        
        $this->userModel->update((int) $id, $data);
        $this->audit('update', 'user', (int) $id, $data);
        
        ResponseHelper::success(null, 'User updated');
    }
    
    /**
     * Delete user (soft delete)
     */
    public function destroy(string $id, array $input = []): void
    {
        $this->requireAuth();
        $this->requirePermission('users.delete');
        
        $this->userModel->delete((int) $id);
        $this->audit('delete', 'user', (int) $id, []);
        
        ResponseHelper::success(null, 'User deleted');
    }
    
    /**
     * Get current user profile
     */
    public function profile(array $input = []): void
    {
        $user = $this->requireAuth();
        if (!$user) return;
        
        // Get profile
        $profile = $this->db->fetchOne(
            "SELECT * FROM user_profiles WHERE user_id = ?",
            [$this->userId()]
        );
        
        unset($user['password_hash'], $user['two_factor_secret']);
        
        ResponseHelper::success([
            'user' => $user,
            'profile' => $profile,
        ]);
    }
    
    /**
     * Update profile
     */
    public function updateProfile(array $input): void
    {
        $user = $this->requireAuth();
        if (!$user) return;
        
        $userId = $this->userId();
        
        // Update user basic info
        $userData = array_intersect_key($input, array_flip([
            'first_name', 'last_name', 'phone', 'avatar'
        ]));
        
        if (!empty($userData)) {
            $this->userModel->update($userId, $userData);
        }
        
        // Update or create profile
        $profileData = array_intersect_key($input, array_flip([
            'date_of_birth', 'gender', 'national_id', 'address', 'district',
            'sub_county', 'parish', 'village', 'region', 'education_level',
            'occupation', 'organization', 'bio', 'emergency_contact', 'emergency_contact_name'
        ]));
        
        if (!empty($profileData)) {
            $existing = $this->db->fetchOne(
                "SELECT id FROM user_profiles WHERE user_id = ?",
                [$userId]
            );
            
            if ($existing) {
                $this->db->update('user_profiles', $profileData, 'user_id = :user_id', ['user_id' => $userId]);
            } else {
                $profileData['user_id'] = $userId;
                $this->db->insert('user_profiles', $profileData);
            }
        }
        
        ResponseHelper::success(null, 'Profile updated successfully');
    }
}