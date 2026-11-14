<?php
namespace App\Controllers;

use App\Helpers\ResponseHelper;
use App\Helpers\ValidationHelper;
use App\Models\FarmerModel;
use App\Models\FarmModel;
use App\Models\CropModel;
use App\Models\LivestockModel;

class FarmerController extends BaseController
{
    private FarmerModel $farmerModel;
    private FarmModel $farmModel;
    private CropModel $cropModel;
    private LivestockModel $livestockModel;
    
    public function __construct(array $config)
    {
        parent::__construct($config);
        $this->farmerModel = new FarmerModel();
        $this->farmModel = new FarmModel();
        $this->cropModel = new CropModel();
        $this->livestockModel = new LivestockModel();
    }
    
    /**
     * List farmers
     */
    public function index(array $input): void
    {
        $this->requireAuth();
        
        list($page, $perPage) = $this->getPagination($input);
        $filters = $this->getFilters($input, ['type', 'verification', 'district', 'search']);
        
        $result = $this->farmerModel->getFarmers($page, $perPage, $filters);
        ResponseHelper::success($result);
    }
    
    /**
     * Get farmer details
     */
    public function show(string $id, array $input = []): void
    {
        $this->requireAuth();
        
        $farmer = $this->farmerModel->getFarmerWithUser((int) $id);
        if (!$farmer) {
            ResponseHelper::notFound('Farmer');
            return;
        }
        
        // Get farms
        $farmer['farms'] = $this->farmModel->getByFarmer((int) $id);
        
        // Get crops and livestock
        $farmer['crops'] = $this->cropModel->getByFarmer((int) $id);
        $farmer['livestock'] = $this->livestockModel->getByFarmer((int) $id);
        
        ResponseHelper::success($farmer);
    }
    
    /**
     * Create/update farmer
     */
    public function store(array $input): void
    {
        $this->requireAuth();
        
        $validator = new ValidationHelper();
        $validator->setRules([
            'user_id' => 'required|integer',
            'farmer_type' => 'required|in:small_scale,commercial,cooperative_member,subsistence',
            'years_of_experience' => 'integer',
        ]);
        
        if (!$validator->validate($input)) {
            ResponseHelper::validationError($validator->getErrors());
            return;
        }
        
        $farmerCode = $this->farmerModel->generateFarmerCode();
        
        $data = [
            'user_id' => (int) $input['user_id'],
            'farmer_code' => $farmerCode,
            'farmer_type' => $input['farmer_type'],
            'years_of_experience' => (int) ($input['years_of_experience'] ?? 0),
            'primary_crops' => isset($input['primary_crops']) ? json_encode($input['primary_crops']) : null,
            'primary_livestock' => isset($input['primary_livestock']) ? json_encode($input['primary_livestock']) : null,
            'farming_methods' => isset($input['farming_methods']) ? json_encode($input['farming_methods']) : null,
            'mobile_money_number' => $input['mobile_money_number'] ?? null,
            'verification_status' => 'pending',
        ];
        
        $id = $this->farmerModel->create($data);
        
        $this->audit('create', 'farmer', $id, $data);
        
        ResponseHelper::success(['id' => $id, 'farmer_code' => $farmerCode], 'Farmer registered successfully', 201);
    }
    
    /**
     * Update farmer
     */
    public function update(string $id, array $input): void
    {
        $this->requireAuth();
        
        $data = array_intersect_key($input, array_flip([
            'farmer_type', 'years_of_experience', 'primary_crops', 'primary_livestock',
            'farming_methods', 'bank_account', 'mobile_money_number', 'sms_subscribed', 'whatsapp_subscribed'
        ]));
        
        // JSON encode arrays
        foreach (['primary_crops', 'primary_livestock', 'farming_methods'] as $field) {
            if (isset($data[$field]) && is_array($data[$field])) {
                $data[$field] = json_encode($data[$field]);
            }
        }
        
        $this->farmerModel->update((int) $id, $data);
        $this->audit('update', 'farmer', (int) $id, $data);
        
        ResponseHelper::success(null, 'Farmer updated successfully');
    }
    
    /**
     * Verify farmer
     */
    public function verify(array $input): void
    {
        $this->requireAuth();
        $this->requirePermission('farmers.verify');
        
        $validator = new ValidationHelper();
        $validator->setRules([
            'farmer_id' => 'required|integer',
            'status' => 'required|in:verified,rejected',
        ]);
        
        if (!$validator->validate($input)) {
            ResponseHelper::validationError($validator->getErrors());
            return;
        }
        
        $this->farmerModel->update((int) $input['farmer_id'], [
            'verification_status' => $input['status'],
            'verification_date' => date('Y-m-d H:i:s'),
            'verified_by' => $this->userId(),
        ]);
        
        $this->audit('verify', 'farmer', (int) $input['farmer_id'], ['status' => $input['status']]);
        
        ResponseHelper::success(null, 'Farmer verification status updated');
    }
    
    /**
     * Get farmer statistics
     */
    public function statistics(array $input = []): void
    {
        $this->requireAuth();
        
        $stats = $this->farmerModel->getStatistics();
        $stats['crop_stats'] = $this->cropModel->getStatistics();
        
        ResponseHelper::success($stats);
    }
}

class FarmController extends BaseController
{
    private FarmModel $farmModel;
    private CropModel $cropModel;
    private LivestockModel $livestockModel;
    
    public function __construct(array $config)
    {
        parent::__construct($config);
        $this->farmModel = new FarmModel();
        $this->cropModel = new CropModel();
        $this->livestockModel = new LivestockModel();
    }
    
    public function index(array $input): void
    {
        $this->requireAuth();
        list($page, $perPage) = $this->getPagination($input);
        $result = $this->farmModel->getAll($page, $perPage, $input);
        ResponseHelper::success($result);
    }
    
    public function show(string $id, array $input = []): void
    {
        $this->requireAuth();
        $farm = $this->farmModel->find((int) $id);
        if (!$farm) {
            ResponseHelper::notFound('Farm');
            return;
        }
        $farm['crops'] = $this->cropModel->getByFarm((int) $id);
        $farm['livestock'] = $this->livestockModel->getByFarm((int) $id);
        ResponseHelper::success($farm);
    }
    
    public function store(array $input): void
    {
        $this->requireAuth();
        $data = array_intersect_key($input, array_flip($this->farmModel->fillable));
        if (isset($data['water_source']) && is_array($data['water_source'])) {
            $data['water_source'] = json_encode($data['water_source']);
        }
        if (isset($data['infrastructure']) && is_array($data['infrastructure'])) {
            $data['infrastructure'] = json_encode($data['infrastructure']);
        }
        $id = $this->farmModel->create($data);
        ResponseHelper::success(['id' => $id], 'Farm created', 201);
    }
    
    public function update(string $id, array $input): void
    {
        $this->requireAuth();
        $data = array_intersect_key($input, array_flip($this->farmModel->fillable));
        $this->farmModel->update((int) $id, $data);
        ResponseHelper::success(null, 'Farm updated');
    }
    
    public function destroy(string $id, array $input = []): void
    {
        $this->requireAuth();
        $this->farmModel->delete((int) $id);
        ResponseHelper::success(null, 'Farm deleted');
    }
    
    public function byFarmer(string $farmerId, array $input = []): void
    {
        $this->requireAuth();
        $farms = $this->farmModel->getByFarmer((int) $farmerId);
        ResponseHelper::success($farms);
    }
}

class CropController extends BaseController
{
    private CropModel $cropModel;
    
    public function __construct(array $config)
    {
        parent::__construct($config);
        $this->cropModel = new CropModel();
    }
    
    public function index(array $input): void
    {
        $this->requireAuth();
        list($page, $perPage) = $this->getPagination($input);
        $result = $this->cropModel->getAll($page, $perPage, $input);
        ResponseHelper::success($result);
    }
    
    public function show(string $id, array $input = []): void
    {
        $this->requireAuth();
        $crop = $this->cropModel->find((int) $id);
        if (!$crop) {
            ResponseHelper::notFound('Crop');
            return;
        }
        ResponseHelper::success($crop);
    }
    
    public function store(array $input): void
    {
        $this->requireAuth();
        $data = array_intersect_key($input, array_flip($this->cropModel->fillable));
        if (isset($data['fertilizer_used']) && is_array($data['fertilizer_used'])) {
            $data['fertilizer_used'] = json_encode($data['fertilizer_used']);
        }
        if (isset($data['pesticide_used']) && is_array($data['pesticide_used'])) {
            $data['pesticide_used'] = json_encode($data['pesticide_used']);
        }
        $id = $this->cropModel->create($data);
        ResponseHelper::success(['id' => $id], 'Crop added', 201);
    }
    
    public function update(string $id, array $input): void
    {
        $this->requireAuth();
        $data = array_intersect_key($input, array_flip($this->cropModel->fillable));
        $this->cropModel->update((int) $id, $data);
        ResponseHelper::success(null, 'Crop updated');
    }
    
    public function destroy(string $id, array $input = []): void
    {
        $this->requireAuth();
        $this->cropModel->delete((int) $id);
        ResponseHelper::success(null, 'Crop deleted');
    }
}

class LivestockController extends BaseController
{
    private LivestockModel $livestockModel;
    
    public function __construct(array $config)
    {
        parent::__construct($config);
        $this->livestockModel = new LivestockModel();
    }
    
    public function index(array $input): void
    {
        $this->requireAuth();
        list($page, $perPage) = $this->getPagination($input);
        $result = $this->livestockModel->getAll($page, $perPage, $input);
        ResponseHelper::success($result);
    }
    
    public function show(string $id, array $input = []): void
    {
        $this->requireAuth();
        $animal = $this->livestockModel->find((int) $id);
        if (!$animal) {
            ResponseHelper::notFound('Livestock');
            return;
        }
        ResponseHelper::success($animal);
    }
    
    public function store(array $input): void
    {
        $this->requireAuth();
        $data = array_intersect_key($input, array_flip($this->livestockModel->fillable));
        if (isset($data['vaccination_records']) && is_array($data['vaccination_records'])) {
            $data['vaccination_records'] = json_encode($data['vaccination_records']);
        }
        $id = $this->livestockModel->create($data);
        ResponseHelper::success(['id' => $id], 'Livestock added', 201);
    }
    
    public function update(string $id, array $input): void
    {
        $this->requireAuth();
        $data = array_intersect_key($input, array_flip($this->livestockModel->fillable));
        $this->livestockModel->update((int) $id, $data);
        ResponseHelper::success(null, 'Livestock updated');
    }
    
    public function destroy(string $id, array $input = []): void
    {
        $this->requireAuth();
        $this->livestockModel->delete((int) $id);
        ResponseHelper::success(null, 'Livestock deleted');
    }
}