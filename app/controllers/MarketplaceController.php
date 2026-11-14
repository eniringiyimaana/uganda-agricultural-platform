<?php
namespace App\Controllers;

use App\Helpers\ResponseHelper;
use App\Helpers\ValidationHelper;
use App\Models\ProductModel;
use App\Models\ProductCategoryModel;
use App\Models\OrderModel;

class MarketplaceController extends BaseController
{
    private ProductModel $productModel;
    private ProductCategoryModel $categoryModel;
    
    public function __construct(array $config)
    {
        parent::__construct($config);
        $this->productModel = new ProductModel();
        $this->categoryModel = new ProductCategoryModel();
    }
    
    /**
     * List products
     */
    public function products(array $input): void
    {
        list($page, $perPage) = $this->getPagination($input);
        $filters = $this->getFilters($input, ['category', 'type', 'district', 'min_price', 'max_price', 'search']);
        
        $result = $this->productModel->getProducts($page, $perPage, $filters);
        ResponseHelper::success($result);
    }
    
    /**
     * Get product detail
     */
    public function productDetail(string $id, array $input = []): void
    {
        $product = $this->productModel->findWithDetails((int) $id);
        if (!$product) {
            ResponseHelper::notFound('Product');
            return;
        }
        ResponseHelper::success($product);
    }
    
    /**
     * Create product
     */
    public function storeProduct(array $input): void
    {
        $this->requireAuth();
        
        $validator = new ValidationHelper();
        $validator->setRules([
            'name' => 'required|min:3|max:255',
            'category_id' => 'required|integer',
            'product_type' => 'required|in:crop,livestock,processed,input,equipment,service,other',
            'quantity_available' => 'required|numeric',
            'unit' => 'required|in:kg,tonnes,bags,pieces,liters,units,bundles',
            'price' => 'required|numeric',
        ]);
        
        if (!$validator->validate($input)) {
            ResponseHelper::validationError($validator->getErrors());
            return;
        }
        
        $slug = $this->productModel->generateSlug($input['name']);
        
        $data = [
            'seller_id' => $this->userId(),
            'category_id' => (int) $input['category_id'],
            'name' => $input['name'],
            'slug' => $slug,
            'description' => $input['description'] ?? null,
            'product_type' => $input['product_type'],
            'variety' => $input['variety'] ?? null,
            'quantity_available' => (float) $input['quantity_available'],
            'unit' => $input['unit'],
            'price' => (float) $input['price'],
            'price_negotiable' => (bool) ($input['price_negotiable'] ?? true),
            'minimum_order' => (float) ($input['minimum_order'] ?? 1),
            'location' => $input['location'] ?? null,
            'district' => $input['district'] ?? null,
            'quality_grade' => $input['quality_grade'] ?? 'ungraded',
            'certifications' => isset($input['certifications']) ? json_encode($input['certifications']) : null,
            'harvest_date' => $input['harvest_date'] ?? null,
            'status' => 'available',
        ];
        
        $id = $this->productModel->create($data);
        
        $this->audit('create', 'product', $id, $data);
        
        ResponseHelper::success(['id' => $id, 'slug' => $slug], 'Product listed successfully', 201);
    }
    
    /**
     * Update product
     */
    public function updateProduct(string $id, array $input): void
    {
        $this->requireAuth();
        
        $product = $this->productModel->find((int) $id);
        if (!$product) {
            ResponseHelper::notFound('Product');
            return;
        }
        
        if ($product['seller_id'] != $this->userId() && !$this->auth->isAdmin()) {
            ResponseHelper::forbidden('You can only edit your own products');
            return;
        }
        
        $data = array_intersect_key($input, array_flip($this->productModel->fillable));
        if (isset($data['certifications']) && is_array($data['certifications'])) {
            $data['certifications'] = json_encode($data['certifications']);
        }
        
        $this->productModel->update((int) $id, $data);
        ResponseHelper::success(null, 'Product updated');
    }
    
    /**
     * Delete product
     */
    public function deleteProduct(string $id, array $input = []): void
    {
        $this->requireAuth();
        
        $product = $this->productModel->find((int) $id);
        if (!$product) {
            ResponseHelper::notFound('Product');
            return;
        }
        
        if ($product['seller_id'] != $this->userId() && !$this->auth->isAdmin()) {
            ResponseHelper::forbidden('You can only delete your own products');
            return;
        }
        
        $this->productModel->delete((int) $id);
        ResponseHelper::success(null, 'Product deleted');
    }
    
    /**
     * Get product categories
     */
    public function categories(array $input = []): void
    {
        $categories = $this->categoryModel->getActiveWithCounts();
        ResponseHelper::success($categories);
    }
}

class OrderController extends BaseController
{
    private OrderModel $orderModel;
    
    public function __construct(array $config)
    {
        parent::__construct($config);
        $this->orderModel = new OrderModel();
    }
    
    public function index(array $input): void
    {
        $this->requireAuth();
        $this->requirePermission('orders.view');
        
        list($page, $perPage) = $this->getPagination($input);
        $result = $this->orderModel->getAll($page, $perPage, $input);
        ResponseHelper::success($result);
    }
    
    public function show(string $id, array $input = []): void
    {
        $this->requireAuth();
        $order = $this->orderModel->getWithDetails((int) $id);
        if (!$order) {
            ResponseHelper::notFound('Order');
            return;
        }
        ResponseHelper::success($order);
    }
    
    public function store(array $input): void
    {
        $this->requireAuth();
        
        $validator = new ValidationHelper();
        $validator->setRules([
            'seller_id' => 'required|integer',
            'product_id' => 'required|integer',
            'quantity' => 'required|numeric',
        ]);
        
        if (!$validator->validate($input)) {
            ResponseHelper::validationError($validator->getErrors());
            return;
        }
        
        // Get product info
        $product = (new ProductModel())->find((int) $input['product_id']);
        if (!$product) {
            ResponseHelper::notFound('Product');
            return;
        }
        
        $totalAmount = $product['price'] * (float) $input['quantity'];
        $orderNumber = $this->orderModel->generateOrderNumber();
        
        $orderId = $this->orderModel->create([
            'order_number' => $orderNumber,
            'buyer_id' => $this->userId(),
            'seller_id' => (int) $input['seller_id'],
            'total_amount' => $totalAmount,
            'currency' => 'UGX',
            'status' => 'pending',
            'delivery_method' => $input['delivery_method'] ?? 'pickup',
            'delivery_address' => $input['delivery_address'] ?? null,
            'payment_method' => $input['payment_method'] ?? null,
        ]);
        
        // Add order item
        $this->db->insert('order_items', [
            'order_id' => $orderId,
            'product_id' => (int) $input['product_id'],
            'quantity' => (float) $input['quantity'],
            'unit' => $product['unit'],
            'unit_price' => $product['price'],
            'total_price' => $totalAmount,
        ]);
        
        ResponseHelper::success(['order_id' => $orderId, 'order_number' => $orderNumber], 'Order placed', 201);
    }
    
    public function update(string $id, array $input): void
    {
        $this->requireAuth();
        
        $data = array_intersect_key($input, array_flip(['status', 'payment_status', 'delivery_date', 'seller_notes']));
        $this->orderModel->update((int) $id, $data);
        
        ResponseHelper::success(null, 'Order updated');
    }
    
    public function myOrders(array $input): void
    {
        $this->requireAuth();
        list($page, $perPage) = $this->getPagination($input);
        $as = $input['as'] ?? 'buyer';
        $result = $this->orderModel->getOrdersForUser($this->userId(), $as, $page, $perPage);
        ResponseHelper::success($result);
    }
}