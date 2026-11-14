-- ============================================================
-- UGANDA AGRICULTURAL ENHANCEMENT PLATFORM
-- Seed Data for Development & Testing
-- ============================================================

-- ============================================================
-- 1. ROLES
-- ============================================================

INSERT INTO `roles` (`name`, `display_name`, `description`, `level`, `is_system`) VALUES
('super_admin', 'Super Administrator', 'Full system access and control', 100, TRUE),
('admin', 'Administrator', 'System administration and user management', 90, TRUE),
('agricultural_expert', 'Agricultural Expert', 'Provides agricultural expertise and consultations', 70, TRUE),
('content_manager', 'Content Manager', 'Manages articles, guides, and educational content', 60, TRUE),
('customer_support', 'Customer Support Officer', 'Handles support tickets and user inquiries', 50, TRUE),
('cooperative_admin', 'Cooperative Administrator', 'Manages cooperative members and activities', 40, TRUE),
('commercial_farmer', 'Commercial Farmer', 'Large-scale farming operations', 30, TRUE),
('farmer', 'Farmer', 'Small-scale and subsistence farmers', 20, TRUE),
('buyer', 'Buyer', 'Product purchasers and procurement officers', 15, TRUE),
('guest', 'Guest', 'Unauthenticated visitors with limited access', 5, TRUE);

-- ============================================================
-- 2. PERMISSIONS
-- ============================================================

INSERT INTO `permissions` (`name`, `display_name`, `module`, `description`) VALUES
-- User Management
('users.view', 'View Users', 'users', 'View user accounts'),
('users.create', 'Create Users', 'users', 'Create new user accounts'),
('users.edit', 'Edit Users', 'users', 'Edit existing users'),
('users.delete', 'Delete Users', 'users', 'Delete user accounts'),
('users.verify', 'Verify Users', 'users', 'Verify user accounts'),

-- Farmer Management
('farmers.view', 'View Farmers', 'farmers', 'View farmer profiles'),
('farmers.create', 'Register Farmers', 'farmers', 'Register new farmers'),
('farmers.edit', 'Edit Farmers', 'farmers', 'Edit farmer information'),
('farmers.verify', 'Verify Farmers', 'farmers', 'Verify farmer accounts'),
('farms.view', 'View Farms', 'farmers', 'View farm information'),
('farms.manage', 'Manage Farms', 'farmers', 'Create and edit farms'),

-- Expert System
('experts.view', 'View Experts', 'experts', 'View expert profiles'),
('experts.manage', 'Manage Experts', 'experts', 'Create and edit experts'),
('questions.answer', 'Answer Questions', 'experts', 'Answer farmer questions'),
('consultations.manage', 'Manage Consultations', 'experts', 'Schedule and manage consultations'),

-- Knowledge Base
('articles.view', 'View Articles', 'content', 'View knowledge base articles'),
('articles.create', 'Create Articles', 'content', 'Create new articles'),
('articles.edit', 'Edit Articles', 'content', 'Edit existing articles'),
('articles.delete', 'Delete Articles', 'content', 'Delete articles'),
('articles.publish', 'Publish Articles', 'content', 'Publish articles'),
('categories.manage', 'Manage Categories', 'content', 'Manage content categories'),

-- Marketplace
('products.view', 'View Products', 'marketplace', 'View product listings'),
('products.create', 'Create Products', 'marketplace', 'Create product listings'),
('products.edit', 'Edit Products', 'marketplace', 'Edit product listings'),
('products.delete', 'Delete Products', 'marketplace', 'Delete product listings'),
('orders.view', 'View Orders', 'marketplace', 'View orders'),
('orders.manage', 'Manage Orders', 'marketplace', 'Manage order processing'),
('buyers.view', 'View Buyers', 'marketplace', 'View buyer profiles'),
('buyers.verify', 'Verify Buyers', 'marketplace', 'Verify buyer accounts'),

-- Weather
('weather.view', 'View Weather', 'weather', 'View weather information'),
('weather.manage', 'Manage Weather', 'weather', 'Update weather data'),
('alerts.create', 'Create Alerts', 'weather', 'Create weather alerts'),

-- SMS & WhatsApp
('sms.send', 'Send SMS', 'sms', 'Send SMS messages'),
('sms.manage', 'Manage SMS', 'sms', 'Manage SMS templates and logs'),
('whatsapp.send', 'Send WhatsApp', 'whatsapp', 'Send WhatsApp messages'),
('whatsapp.manage', 'Manage WhatsApp', 'whatsapp', 'Manage WhatsApp integration'),

-- Subscriptions & Payments
('subscriptions.view', 'View Subscriptions', 'subscriptions', 'View subscription information'),
('subscriptions.manage', 'Manage Subscriptions', 'subscriptions', 'Manage subscription plans'),
('payments.view', 'View Payments', 'subscriptions', 'View payment transactions'),
('payments.manage', 'Manage Payments', 'subscriptions', 'Manage payment processing'),

-- Reports
('reports.view', 'View Reports', 'reports', 'View system reports'),
('reports.export', 'Export Reports', 'reports', 'Export report data'),

-- Settings & Admin
('settings.view', 'View Settings', 'admin', 'View system settings'),
('settings.manage', 'Manage Settings', 'admin', 'Manage system configuration'),
('audit.view', 'View Audit Logs', 'admin', 'View audit logs');

-- ============================================================
-- 3. ROLE PERMISSIONS - Assign permissions to roles
-- ============================================================

-- Super Admin gets all permissions
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 1, id FROM permissions;

-- Admin gets most permissions (except some super-admin only)
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 2, id FROM permissions WHERE name NOT LIKE '%delete' OR name = 'articles.delete';

-- Content Manager
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 4, id FROM permissions WHERE module = 'content';

-- Customer Support
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 5, id FROM permissions WHERE name IN ('users.view', 'farmers.view', 'buyers.view', 'questions.answer', 'orders.view', 'sms.send', 'whatsapp.send', 'reports.view');

-- Expert
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 3, id FROM permissions WHERE name IN ('questions.answer', 'consultations.manage', 'articles.view', 'farmers.view');

-- Cooperative Admin
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 6, id FROM permissions WHERE name IN ('farmers.view', 'farmers.edit', 'farms.view', 'products.view', 'orders.view');

-- Commercial Farmer
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 7, id FROM permissions WHERE name IN ('products.create', 'products.edit', 'products.delete', 'orders.manage', 'articles.view', 'questions.answer');

-- Regular Farmer
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 8, id FROM permissions WHERE name IN ('products.create', 'products.edit', 'orders.view', 'articles.view', 'weather.view');

-- Buyer
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 9, id FROM permissions WHERE name IN ('products.view', 'orders.view', 'orders.manage', 'articles.view', 'experts.view');

-- ============================================================
-- 4. SAMPLE USERS (Password: Password123! for all)
-- ============================================================

INSERT INTO `users` (`role_id`, `email`, `phone`, `password_hash`, `first_name`, `last_name`, `status`, `email_verified`, `phone_verified`, `preferred_language`) VALUES
(1, 'superadmin@agriculture.go.ug', '+256700000001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John', 'Mukasa', 'active', TRUE, TRUE, 'en'),
(2, 'admin@agriculture.go.ug', '+256700000002', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sarah', 'Namuli', 'active', TRUE, TRUE, 'en'),
(3, 'expert.dr.kato@agriculture.go.ug', '+256700000003', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Dr. Robert', 'Kato', 'active', TRUE, TRUE, 'en'),
(3, 'expert.prof.akiiki@agriculture.go.ug', '+256700000004', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Prof. Grace', 'Akiiki', 'active', TRUE, TRUE, 'en'),
(4, 'content@agriculture.go.ug', '+256700000005', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'David', 'Opio', 'active', TRUE, TRUE, 'en'),
(5, 'support@agriculture.go.ug', '+256700000006', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Mary', 'Nakato', 'active', TRUE, TRUE, 'en'),
(8, 'farmer.john@email.com', '+256700000007', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John', 'Okello', 'active', TRUE, TRUE, 'en'),
(8, 'farmer.sarah@email.com', '+256700000008', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sarah', 'Auma', 'active', TRUE, TRUE, 'en'),
(8, 'farmer.peter@email.com', '+256700000009', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Peter', 'Ojok', 'active', TRUE, TRUE, 'en'),
(7, 'commercial.mukasa@email.com', '+256700000010', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Charles', 'Mukasa', 'active', TRUE, TRUE, 'en'),
(9, 'buyer.tropical@email.com', '+256700000011', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'James', 'Tumusiime', 'active', TRUE, TRUE, 'en'),
(9, 'buyer.freshfoods@email.com', '+256700000012', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Grace', 'Kobusingye', 'active', TRUE, TRUE, 'en'),
(6, 'coop.kiboko@email.com', '+256700000013', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Joseph', 'Kiboko', 'active', TRUE, TRUE, 'en');

-- ============================================================
-- 5. USER PROFILES
-- ============================================================

INSERT INTO `user_profiles` (`user_id`, `date_of_birth`, `gender`, `national_id`, `address`, `district`, `sub_county`, `region`, `education_level`, `bio`) VALUES
(1, '1980-03-15', 'male', 'CM800315001', 'Plot 45, Kampala Road', 'Kampala', 'Central Division', 'Central', 'Masters', 'System administrator with 10+ years experience'),
(2, '1985-07-22', 'female', 'CM850722002', 'Plot 12, Bombo Road', 'Wakiso', 'Kira Municipality', 'Central', 'Bachelors', 'Agricultural officer and system admin'),
(3, '1975-11-10', 'male', 'CM751110003', 'Makerere University, Kampala', 'Kampala', 'Makerere', 'Central', 'PhD', 'Senior agricultural researcher specializing in crop science'),
(4, '1978-05-18', 'female', 'CM780518004', 'NaCORI, Namulonge', 'Wakiso', 'Namulonge', 'Central', 'PhD', 'Professor of livestock health and management'),
(7, '1990-01-20', 'male', 'CM900120007', 'Village A, Gulu District', 'Gulu', 'Pece Division', 'Northern', 'Secondary', 'Small-scale farmer growing maize and beans'),
(8, '1988-09-12', 'female', 'CM880912008', 'Village B, Mbale District', 'Mbale', 'Mbale Municipality', 'Eastern', 'Secondary', 'Farmer specializing in coffee and bananas'),
(9, '1970-04-05', 'male', 'CM700405009', 'Village C, Mbarara District', 'Mbarara', 'Kamukuzi', 'Western', 'Secondary', 'Experienced dairy farmer with 20+ years'),
(10, '1982-12-28', 'male', 'CM821228010', 'Plot 100, Masaka Road', 'Masaka', 'Masaka Municipality', 'Central', 'Bachelors', 'Commercial farmer with 500+ acres'),
(11, '1975-08-15', 'male', 'CM750815011', 'Plot 25, Jinja Road', 'Jinja', 'Jinja Municipality', 'Eastern', 'Bachelors', 'Procurement manager for Tropical Farmers Ltd'),
(12, '1980-02-28', 'female', 'CM800228012', 'Shop 10, Nakasero Market', 'Kampala', 'Nakasero', 'Central', 'Diploma', 'Owner of Fresh Foods Uganda');

-- ============================================================
-- 6. FARMERS
-- ============================================================

INSERT INTO `farmers` (`user_id`, `farmer_code`, `farmer_type`, `years_of_experience`, `primary_crops`, `primary_livestock`, `farming_methods`, `verification_status`, `mobile_money_number`, `sms_subscribed`, `whatsapp_subscribed`) VALUES
(7, 'FRM-2024-00001', 'small_scale', 8, '["maize", "beans", "groundnuts"]', NULL, '["traditional", "mixed_farming"]', 'verified', '+256700000007', TRUE, FALSE),
(8, 'FRM-2024-00002', 'small_scale', 12, '["coffee", "bananas", "cassava"]', '["goats"]', '["organic", "traditional"]', 'verified', '+256700000008', TRUE, TRUE),
(9, 'FRM-2024-00003', 'commercial', 20, '[" pasture", "maize"]', '["dairy_cattle"]', '["intensive", "dairy_farming"]', 'verified', '+256700000009', TRUE, FALSE),
(10, 'FRM-2024-00004', 'commercial', 15, '["coffee", "maize", "soybeans", "vegetables"]', '["poultry"]', '["commercial", "mechanized"]', 'verified', '+256700000010', TRUE, TRUE);

-- ============================================================
-- 7. FARMS
-- ============================================================

INSERT INTO `farms` (`farmer_id`, `farm_name`, `farm_size`, `size_unit`, `farm_type`, `ownership_type`, `district`, `sub_county`, `village`, `soil_type`, `water_source`, `has_irrigation`, `is_primary`, `status`) VALUES
(1, 'Okello Family Farm', 5.00, 'acres', 'mixed', 'family', 'Gulu', 'Pece', 'Lalogi', 'loamy', '["borehole", "rainwater"]', FALSE, TRUE, 'active'),
(2, 'Auma Coffee Plantation', 12.00, 'acres', 'mixed', 'owned', 'Mbale', 'Bungokho', 'Namanyonyi', 'volcanic', '["stream", "spring"]', FALSE, TRUE, 'active'),
(3, 'Ojok Dairy Farm', 25.00, 'acres', 'livestock', 'owned', 'Mbarara', 'Kashari', 'Bubaare', 'sandy_loam', '["dams", "borehole"]', TRUE, TRUE, 'active'),
(4, 'Mukasa Commercial Estates', 500.00, 'acres', 'mixed', 'leased', 'Masaka', 'Kyanamukaaka', 'Kyesiiga', 'clay_loam', '["dam", "irrigation_system"]', TRUE, TRUE, 'active');

-- ============================================================
-- 8. CROPS
-- ============================================================

INSERT INTO `crops` (`farm_id`, `crop_name`, `crop_variety`, `category`, `planting_date`, `harvest_date_expected`, `area_planted`, `quantity_expected`, `unit`, `status`) VALUES
(1, 'Maize', 'Longe 5', 'cereals', '2024-03-15', '2024-07-15', 2.50, 2500.00, 'kg', 'growing'),
(1, 'Beans', 'K20', 'legumes', '2024-03-20', '2024-06-20', 1.50, 800.00, 'kg', 'growing'),
(2, 'Coffee', 'Robusta', 'cash_crops', '2020-01-15', NULL, 8.00, 3000.00, 'kg', 'growing'),
(2, 'Bananas', 'Matooke', 'fruits', '2019-06-01', NULL, 3.00, 5000.00, 'kg', 'harvesting'),
(3, 'Maize', 'Longe 7H', 'cereals', '2024-02-01', '2024-06-01', 10.00, 12000.00, 'kg', 'growing'),
(3, 'Pasture', 'Napier Grass', 'other', '2023-01-01', NULL, 12.00, NULL, 'kg', 'growing'),
(4, 'Coffee', 'Arabica', 'cash_crops', '2022-03-01', NULL, 200.00, 80000.00, 'kg', 'growing'),
(4, 'Maize', 'Hybrid', 'cereals', '2024-03-01', '2024-07-01', 150.00, 450000.00, 'kg', 'growing'),
(4, 'Soybeans', 'Maksoy 3N', 'legumes', '2024-03-10', '2024-07-10', 100.00, 150000.00, 'kg', 'growing');

-- ============================================================
-- 9. LIVESTOCK
-- ============================================================

INSERT INTO `livestock` (`farm_id`, `animal_type`, `breed`, `quantity`, `purpose`, `housing_type`, `feeding_system`, `health_status`, `acquisition_date`) VALUES
(2, 'Goats', 'Mubende', 15, 'meat', 'semi_intensive', 'grazing_supplement', 'healthy', '2022-01-15'),
(3, 'Cattle', 'Friesian', 45, 'dairy', 'zero_grazing', 'total_mixed_ration', 'healthy', '2020-03-01'),
(3, 'Cattle', 'Ankole', 20, 'mixed', 'free_range', 'pasture_based', 'healthy', '2019-06-01'),
(4, 'Chickens', 'Broiler', 2000, 'meat', 'deep_litter', 'commercial_feed', 'healthy', '2024-01-01'),
(4, 'Chickens', 'Layer', 500, 'eggs', 'cage_system', 'commercial_feed', 'healthy', '2023-06-01');

-- ============================================================
-- 10. EXPERT PROFILES
-- ============================================================

INSERT INTO `expert_profiles` (`user_id`, `expert_code`, `title`, `qualifications`, `specializations`, `years_of_experience`, `institution`, `department`, `bio`, `consultation_fee`, `available_for_consultation`, `consultation_type`, `is_verified`, `is_featured`, `status`) VALUES
(3, 'EXP-2024-00001', 'Dr.', '[{"degree": "PhD Agricultural Sciences", "institution": "Makerere University", "year": 2005}]', '["crop_science", "pest_management", "soil_health"]', 18, 'National Agricultural Research Organisation', 'Crop Science', 'Leading researcher in crop improvement and integrated pest management. Published over 50 papers in international journals.', 50000.00, TRUE, '["chat", "video", "phone"]', TRUE, TRUE, 'active'),
(4, 'EXP-2024-00002', 'Prof.', '[{"degree": "PhD Veterinary Medicine", "institution": "University of Nairobi", "year": 2003}, {"degree": "MSc Animal Science", "institution": "Makerere University", "year": 1998}]', '["livestock_health", "dairy_management", "animal_nutrition"]', 22, 'College of Veterinary Medicine, Makerere', 'Animal Production', 'Expert in livestock health, dairy production systems, and sustainable animal husbandry practices.', 75000.00, TRUE, '["chat", "video", "in_person"]', TRUE, TRUE, 'active');

-- ============================================================
-- 11. CONTENT CATEGORIES
-- ============================================================

INSERT INTO `content_categories` (`parent_id`, `name`, `slug`, `description`, `icon`, `color`, `sort_order`, `is_active`) VALUES
(NULL, 'Crop Production', 'crop-production', 'Guides and information about growing crops', 'sprout', '#16a34a', 1, TRUE),
(NULL, 'Livestock Management', 'livestock-management', 'Best practices for raising animals', 'cow', '#d97706', 2, TRUE),
(NULL, 'Pest & Disease Control', 'pest-disease-control', 'Information on managing pests and diseases', 'shield-virus', '#dc2626', 3, TRUE),
(NULL, 'Soil & Water Management', 'soil-water-management', 'Soil health and irrigation techniques', 'droplet', '#0284c7', 4, TRUE),
(NULL, 'Market Information', 'market-information', 'Prices, trends, and market access', 'chart-line', '#7c3aed', 5, TRUE),
(NULL, 'Climate & Weather', 'climate-weather', 'Weather patterns and climate adaptation', 'cloud-sun', '#0891b2', 6, TRUE),
(NULL, 'Financial Management', 'financial-management', 'Farm finances and access to credit', 'coins', '#059669', 7, TRUE),
(NULL, 'Technology & Innovation', 'technology-innovation', 'Modern farming technologies', 'microchip', '#4f46e5', 8, TRUE);

-- Subcategories
INSERT INTO `content_categories` (`parent_id`, `name`, `slug`, `description`, `sort_order`, `is_active`) VALUES
(1, 'Cereals', 'cereals', 'Maize, rice, sorghum, millet', 1, TRUE),
(1, 'Legumes', 'legumes', 'Beans, peas, groundnuts, soybeans', 2, TRUE),
(1, 'Cash Crops', 'cash-crops', 'Coffee, tea, cotton, tobacco', 3, TRUE),
(1, 'Vegetables', 'vegetables', 'Tomatoes, onions, cabbage, eggplant', 4, TRUE),
(1, 'Fruits', 'fruits', 'Bananas, mangoes, pineapples, citrus', 5, TRUE),
(2, 'Dairy Farming', 'dairy-farming', 'Milk production and processing', 1, TRUE),
(2, 'Poultry', 'poultry', 'Chicken and egg production', 2, TRUE),
(2, 'Beef Production', 'beef-production', 'Cattle for meat', 3, TRUE),
(2, 'Goat & Sheep', 'goat-sheep', 'Small ruminant production', 4, TRUE);

-- ============================================================
-- 12. SAMPLE ARTICLES
-- ============================================================

INSERT INTO `content_articles` (`author_id`, `category_id`, `title`, `slug`, `summary`, `content`, `article_type`, `status`, `is_featured`, `published_at`, `reading_time`, `language`) VALUES
(3, 1, 'Complete Guide to Maize Production in Uganda', 'complete-guide-maize-production-uganda', 'Learn the best practices for growing maize in Uganda\'s climate, from land preparation to harvest.', '<h2>Introduction to Maize Farming</h2><p>Maize is one of Uganda\'s most important staple crops, grown by millions of smallholder farmers across the country. This guide covers everything you need to know for successful maize production.</p><h2>Land Preparation</h2><p>Proper land preparation is crucial for high yields. Begin by clearing the field of all vegetation...</p><h2>Planting</h2><p>The best time to plant maize in Uganda is at the onset of the rainy season...</p><h2>Fertilizer Application</h2><p>Apply organic manure or NPK fertilizer based on soil test results...</p>', 'guide', 'published', TRUE, NOW(), 15, 'en'),
(4, 2, 'Dairy Cattle Management Best Practices', 'dairy-cattle-management-practices', 'Essential practices for managing dairy cattle and maximizing milk production.', '<h2>Introduction</h2><p>Dairy farming is one of the most profitable agricultural enterprises in Uganda. This article covers housing, feeding, health management, and milking practices.</p><h2>Housing</h2><p>Proper housing protects cattle from weather and diseases...</p><h2>Feeding</h2><p>A balanced diet is essential for high milk production...</p>', 'guide', 'published', TRUE, NOW(), 12, 'en'),
(3, 3, 'Managing Fall Armyworm in Maize Fields', 'managing-fall-armyworm-maize', 'Effective strategies for identifying and controlling fall armyworm infestations.', '<h2>What is Fall Armyworm?</h2><p>Fall Armyworm (Spodoptera frugiperda) is a devastating pest that affects maize production...</p><h2>Identification</h2><p>Early identification is key to effective management...</p><h2>Control Methods</h2><p>Integrated Pest Management (IPM) approaches include...</p>', 'article', 'published', TRUE, NOW(), 8, 'en'),
(5, 4, 'Water Harvesting Techniques for Smallholder Farmers', 'water-harvesting-techniques', 'Learn how to collect and store rainwater for irrigation during dry periods.', '<h2>Why Water Harvesting?</h2><p>Uganda experiences increasingly irregular rainfall patterns...</p><h2>Rooftop Collection</h2><p>The simplest method for homesteads...</p><h2>Ground Catchments</h2><p>For larger farming operations...</p>', 'tutorial', 'published', FALSE, NOW(), 10, 'en'),
(3, 1, 'Coffee Post-Harvest Handling Guide', 'coffee-post-harvest-handling', 'Proper techniques for harvesting, processing, and storing coffee beans.', '<h2>Harvesting</h2><p>Only pick fully ripe, red cherries...</p><h2>Processing</h2><p>Choose between wet and dry processing methods...</p><h2>Drying</h2><p>Proper drying is critical for quality...</p>', 'guide', 'published', FALSE, NOW(), 7, 'en');

-- ============================================================
-- 13. PRODUCT CATEGORIES
-- ============================================================

INSERT INTO `product_categories` (`parent_id`, `name`, `slug`, `description`, `is_active`, `sort_order`) VALUES
(NULL, 'Cereals & Grains', 'cereals-grains', 'Maize, rice, sorghum, millet', TRUE, 1),
(NULL, 'Legumes', 'legumes', 'Beans, peas, groundnuts, soybeans', TRUE, 2),
(NULL, 'Coffee & Tea', 'coffee-tea', 'Coffee beans, tea leaves', TRUE, 3),
(NULL, 'Fruits', 'fruits', 'Bananas, mangoes, pineapples', TRUE, 4),
(NULL, 'Vegetables', 'vegetables', 'Tomatoes, onions, cabbage', TRUE, 5),
(NULL, 'Dairy Products', 'dairy', 'Milk, cheese, yogurt', TRUE, 6),
(NULL, 'Livestock', 'livestock', 'Cattle, goats, chickens, pigs', TRUE, 7),
(NULL, 'Poultry Products', 'poultry', 'Eggs, chicken meat', TRUE, 8),
(NULL, 'Farm Inputs', 'farm-inputs', 'Seeds, fertilizers, pesticides', TRUE, 9),
(NULL, 'Processed Foods', 'processed-foods', 'Flour, oils, dried fruits', TRUE, 10);

-- ============================================================
-- 14. SAMPLE PRODUCTS
-- ============================================================

INSERT INTO `products` (`seller_id`, `category_id`, `name`, `slug`, `description`, `product_type`, `variety`, `quantity_available`, `unit`, `price`, `price_negotiable`, `minimum_order`, `location`, `district`, `quality_grade`, `status`) VALUES
(7, 1, 'Dried Maize Grain', 'dried-maize-grain-gulu', 'High quality dried maize grain, well sorted and cleaned. Harvested in July 2024.', 'crop', 'Longe 5', 2500.00, 'kg', 1200.00, TRUE, 100.00, 'Gulu Town', 'Gulu', 'grade_a', 'available'),
(8, 3, 'Robusta Coffee Beans', 'robusta-coffee-beans-mbale', 'Premium Robusta coffee beans from Mt. Elgon region. Wet processed and sun dried.', 'crop', 'Robusta', 1500.00, 'kg', 8500.00, TRUE, 50.00, 'Mbale Town', 'Mbale', 'premium', 'available'),
(9, 6, 'Fresh Cow Milk', 'fresh-cow-milk-mbarara', 'Fresh pasteurized milk from Friesian cows. Daily delivery available.', 'processed', 'Friesian', 500.00, 'liters', 1800.00, FALSE, 20.00, 'Mbarara Town', 'Mbarara', 'premium', 'available'),
(10, 3, 'Arabica Coffee - Bulk', 'arabica-coffee-bulk-masaka', 'Large quantity Arabica coffee available for export. Certified organic.', 'crop', 'Arabica', 50000.00, 'kg', 12000.00, TRUE, 1000.00, 'Masaka Town', 'Masaka', 'premium', 'available'),
(10, 1, 'White Maize - Commercial', 'white-maize-commercial-masaka', 'Commercial quantity white maize. Suitable for milling and export.', 'crop', 'White Maize', 100000.00, 'kg', 1100.00, TRUE, 5000.00, 'Masaka Town', 'Masaka', 'grade_a', 'available'),
(8, 4, 'Matooke Bananas', 'matooke-bananas-fresh', 'Fresh Matooke bananas harvested daily. Various bunch sizes available.', 'crop', 'Matooke', 200.00, 'bunches', 15000.00, TRUE, 10.00, 'Mbale', 'Mbale', 'grade_a', 'available'),
(7, 2, 'NABE 15 Beans', 'nabe-15-beans-uganda', 'Popular bean variety known for high yield and disease resistance.', 'crop', 'NABE 15', 800.00, 'kg', 2500.00, TRUE, 50.00, 'Gulu', 'Gulu', 'grade_a', 'available');

-- ============================================================
-- 15. WEATHER LOCATIONS (Major Ugandan Districts)
-- ============================================================

INSERT INTO `weather_locations` (`name`, `district`, `region`, `latitude`, `longitude`, `is_active`) VALUES
('Kampala Central', 'Kampala', 'Central', 0.347596, 32.582520, TRUE),
('Entebbe', 'Wakiso', 'Central', 0.051831, 32.463303, TRUE),
('Jinja', 'Jinja', 'Eastern', 0.425872, 33.203052, TRUE),
('Mbale', 'Mbale', 'Eastern', 1.075920, 34.178412, TRUE),
('Gulu', 'Gulu', 'Northern', 2.771555, 32.298988, TRUE),
('Lira', 'Lira', 'Northern', 2.251313, 32.919540, TRUE),
('Mbarara', 'Mbarara', 'Western', -0.607159, 30.654510, TRUE),
('Fort Portal', 'Kabarole', 'Western', 0.671091, 30.275200, TRUE),
('Masaka', 'Masaka', 'Central', -0.336660, 31.739930, TRUE),
('Arua', 'Arua', 'Northern', 3.030530, 30.912100, TRUE),
('Hoima', 'Hoima', 'Western', 1.435560, 31.352300, TRUE),
('Soroti', 'Soroti', 'Eastern', 1.714750, 33.611050, TRUE),
('Mukono', 'Mukono', 'Central', 0.353333, 32.755280, TRUE),
('Mityana', 'Mityana', 'Central', 0.417510, 32.022690, TRUE);

-- ============================================================
-- 16. SAMPLE WEATHER FORECASTS
-- ============================================================

INSERT INTO `weather_forecasts` (`location_id`, `forecast_date`, `forecast_type`, `temperature_min`, `temperature_max`, `temperature_avg`, `humidity`, `precipitation_chance`, `precipitation_amount`, `wind_speed`, `condition_code`, `condition_text`, `advisory`) VALUES
(1, CURDATE(), 'daily', 18.50, 28.30, 23.40, 72, 40, 2.50, 12.00, 'partly_cloudy', 'Partly cloudy with occasional sunshine', 'Good conditions for field activities. Consider irrigation for moisture-sensitive crops.'),
(1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'daily', 19.00, 29.00, 24.00, 68, 30, 1.00, 10.00, 'sunny', 'Sunny and warm', 'Ideal for harvesting and drying activities.'),
(2, CURDATE(), 'daily', 17.00, 27.00, 22.00, 78, 70, 15.00, 15.00, 'rainy', 'Heavy rainfall expected', 'Postpone spraying activities. Ensure proper drainage in fields.'),
(3, CURDATE(), 'daily', 19.50, 30.00, 24.75, 65, 20, 0.00, 8.00, 'sunny', 'Clear and sunny', 'Good day for outdoor farming activities.'),
(5, CURDATE(), 'daily', 17.50, 28.50, 23.00, 70, 50, 5.00, 11.00, 'cloudy', 'Overcast with light showers', 'Good for planting. Monitor for fungal diseases.'),
(7, CURDATE(), 'daily', 16.00, 26.00, 21.00, 75, 60, 8.00, 13.00, 'rainy', 'Thunderstorms possible', 'Secure livestock shelters. Delay chemical application.'),
(9, CURDATE(), 'daily', 18.00, 28.00, 23.00, 74, 45, 3.50, 9.00, 'partly_cloudy', 'Partly cloudy', 'Favorable for weeding and mulching activities.');

-- ============================================================
-- 17. SUBSCRIPTION PLANS
-- ============================================================

INSERT INTO `subscription_plans` (`name`, `slug`, `description`, `target_role`, `price_monthly`, `price_yearly`, `currency`, `features`, `sms_credits`, `consultation_credits`, `product_listing_limit`, `is_featured`, `is_active`, `sort_order`) VALUES
('Basic Farmer', 'basic-farmer', 'Essential tools for smallholder farmers', 'farmer', 10000.00, 100000.00, 'UGX', '["weather_alerts", "basic_articles", "market_prices", "5_sms_daily", "community_access"]', 150, 0, 5, FALSE, TRUE, 1),
('Premium Farmer', 'premium-farmer', 'Advanced features for serious farmers', 'farmer', 25000.00, 250000.00, 'UGX', '["all_basic_features", "expert_consultations", "unlimited_articles", "premium_weather", "20_sms_daily", "priority_support", "marketplace_listings"]', 600, 4, 20, TRUE, TRUE, 2),
('Commercial Plan', 'commercial-plan', 'For commercial and large-scale farmers', 'commercial_farmer', 50000.00, 500000.00, 'UGX', '["all_premium_features", "unlimited_listings", "dedicated_support", "analytics_dashboard", "bulk_sms", "expert_priority", "api_access"]', 2000, 10, NULL, TRUE, TRUE, 3),
('Buyer Basic', 'buyer-basic', 'For individual and small buyers', 'buyer', 15000.00, 150000.00, 'UGX', '["product_search", "direct_contact", "order_tracking", "basic_support"]', 0, 0, NULL, FALSE, TRUE, 4),
('Buyer Premium', 'buyer-premium', 'For commercial buyers and processors', 'buyer', 40000.00, 400000.00, 'UGX', '["all_basic_features", "verified_suppliers", "contract_management", "analytics", "priority_support", "bulk_orders"]', 100, 2, NULL, TRUE, TRUE, 5);

-- ============================================================
-- 18. SMS TEMPLATES
-- ============================================================

INSERT INTO `sms_templates` (`name`, `purpose`, `template_body`, `variables`, `language`, `created_by`) VALUES
('OTP Verification', 'verification', 'Your Uganda Agricultural Platform verification code is: {{otp}}. Valid for 10 minutes. Do not share this code.', '["otp"]', 'en', 1),
('Weather Alert', 'alert', 'WEATHER ALERT: {{alert_type}} expected in {{district}} from {{start_time}} to {{end_time}}. {{advisory}}', '["alert_type", "district", "start_time", "end_time", "advisory"]', 'en', 1),
('Daily Weather', 'weather', 'Weather for {{district}}: {{condition}}, {{temp_min}}C to {{temp_max}}C. {{advisory}}', '["district", "condition", "temp_min", "temp_max", "advisory"]', 'en', 1),
('Market Price Update', 'notification', 'MARKET UPDATE: {{product}} prices in {{market}}: UGX {{price}}/{{unit}}. Trend: {{trend}}', '["product", "market", "price", "unit", "trend"]', 'en', 1),
('New Message', 'notification', 'You have a new message from {{sender_name}} on Uganda Agricultural Platform. Login to read: {{link}}', '["sender_name", "link"]', 'en', 1),
('Subscription Expiry', 'reminder', 'Your {{plan_name}} subscription expires on {{expiry_date}}. Renew now to continue enjoying premium features. Pay with MTN/Airtel: {{payment_link}}', '["plan_name", "expiry_date", "payment_link"]', 'en', 1);

-- ============================================================
-- 19. EXPERT QUESTIONS
-- ============================================================

INSERT INTO `expert_questions` (`asked_by`, `expert_id`, `category`, `title`, `question`, `status`, `is_public`, `views`) VALUES
(7, 3, 'crop_science', 'My maize leaves are turning yellow, what could be the cause?', 'I planted maize 3 weeks ago and the lower leaves are turning yellow from the tips. I applied DAP fertilizer at planting. What could be causing this and what should I do?', 'answered', TRUE, 45),
(8, 3, 'pest_management', 'How do I control black sigatoka in my banana plantation?', 'The leaves of my banana plants are showing black streaks and the fruits are not developing properly. I suspect black sigatoka. What are the control measures?', 'answered', TRUE, 67),
(9, 4, 'livestock_health', 'My dairy cows are producing less milk, what should I check?', 'My Friesian cows have dropped from 20 liters to 12 liters per day over the past two weeks. They appear healthy and are eating well. What could be the problem?', 'open', TRUE, 23),
(7, NULL, 'soil_health', 'What soil testing services are available in Gulu?', 'I want to test my soil before this planting season. Are there soil testing services available in Gulu district or nearby?', 'open', TRUE, 12);

-- ============================================================
-- 20. QUESTION ANSWERS
-- ============================================================

INSERT INTO `question_answers` (`question_id`, `answered_by`, `answer`, `is_accepted`, `upvotes`) VALUES
(1, 3, 'Yellowing of lower maize leaves from the tips is typically a sign of nitrogen deficiency, even if you applied DAP. DAP provides phosphorus and some nitrogen, but maize is a heavy nitrogen feeder. <br><br>Recommendations:<br>1. Apply Urea or CAN fertilizer at rate of 50kg per acre<br>2. Top-dress when plants are knee-high<br>3. Ensure adequate soil moisture when applying fertilizer<br>4. Consider soil testing for future seasons<br><br>Act quickly as nitrogen deficiency at this stage can significantly reduce yields.', TRUE, 8),
(2, 3, 'Black sigatoka (Mycosphaerella fijiensis) is a serious fungal disease of bananas. Here\'s an integrated management approach:<br><br>1. <strong>Cultural practices:</strong> Remove and destroy infected leaves. Improve drainage.<br>2. <strong>Resistant varieties:</strong> Consider planting resistant varieties like FHIA.<br>3. <strong>Fungicide application:</strong> Use copper-based fungicides or systemic fungicides like propiconazole. Start applications before symptoms appear.<br>4. <strong>Spacing:</strong> Ensure proper air circulation by maintaining adequate spacing.<br>5. <strong>Monitoring:</strong> Regularly inspect plants, especially during wet seasons.<br><br>Severity of infection may require removing severely affected plants to protect the plantation.', TRUE, 12);

-- ============================================================
-- 21. COOPERATIVES
-- ============================================================

INSERT INTO `cooperatives` (`admin_id`, `name`, `slug`, `registration_number`, `description`, `district`, `sub_county`, `contact_email`, `contact_phone`, `member_count`, `status`) VALUES
(13, 'Gulu District Farmers Cooperative Society', 'gulu-farmers-cooperative', 'UG-CDS-2018-001', 'A cooperative of smallholder farmers in Gulu district focused on cereal production and marketing', 'Gulu', 'Pece', 'info@gulufarmers.co.ug', '+256700000013', 150, 'active'),
(13, 'Mbale Coffee Growers Association', 'mbale-coffee-growers', 'UG-CDS-2019-015', 'Association of coffee farmers in Mbale region working together for better prices and quality', 'Mbale', 'Bungokho', 'info@mbalecoffee.co.ug', '+256700000014', 230, 'active');

-- ============================================================
-- 22. BUYERS
-- ============================================================

INSERT INTO `buyers` (`user_id`, `company_name`, `business_type`, `business_registration`, `industry`, `annual_demand`, `verification_status`, `total_purchases`, `total_spent`) VALUES
(11, 'Tropical Farmers Ltd', 'company', 'UG-REG-2015-00234', 'Food Processing', '500 tonnes', 'verified', 45, 125000000.00),
(12, 'Fresh Foods Uganda', 'company', 'UG-REG-2018-00891', 'Retail', '50 tonnes', 'verified', 23, 45000000.00);

-- ============================================================
-- 23. SAMPLE ORDERS
-- ============================================================

INSERT INTO `orders` (`order_number`, `buyer_id`, `seller_id`, `total_amount`, `currency`, `status`, `delivery_method`, `delivery_address`, `payment_method`, `payment_status`) VALUES
('ORD-2024-00001', 11, 7, 3000000.00, 'UGX', 'completed', 'pickup', 'Gulu Main Market, Plot 45', 'mobile_money', 'paid'),
('ORD-2024-00002', 12, 8, 4250000.00, 'UGX', 'processing', 'delivery', 'Nakasero Market, Shop 12', 'mobile_money', 'paid'),
('ORD-2024-00003', 11, 10, 120000000.00, 'UGX', 'confirmed', 'pickup', 'Masaka Town, Warehouse B', 'bank_transfer', 'pending'),
('ORD-2024-00004', 12, 9, 1800000.00, 'UGX', 'pending', 'delivery', 'Mbarara Central Market', 'mobile_money', 'pending');

INSERT INTO `order_items` (`order_id`, `product_id`, `quantity`, `unit`, `unit_price`, `total_price`) VALUES
(1, 1, 2500.00, 'kg', 1200.00, 3000000.00),
(2, 2, 500.00, 'kg', 8500.00, 4250000.00),
(3, 4, 10000.00, 'kg', 12000.00, 120000000.00),
(4, 3, 1000.00, 'liters', 1800.00, 1800000.00);

-- ============================================================
-- 24. SAMPLE NOTIFICATIONS
-- ============================================================

INSERT INTO `notifications` (`user_id`, `type`, `title`, `message`, `is_read`, `sent_via`) VALUES
(7, 'order', 'New Order Received', 'You have received order #ORD-2024-00001 from Tropical Farmers Ltd', TRUE, '["web", "sms"]'),
(7, 'weather', 'Weather Alert', 'Heavy rainfall expected in Gulu district tomorrow. Secure your crops and livestock.', FALSE, '["web", "sms"]'),
(8, 'system', 'Profile Verified', 'Your farmer profile has been verified. You can now list products on the marketplace.', TRUE, '["web", "email"]'),
(3, 'consultation', 'New Question', 'A farmer has asked a question about maize production', FALSE, '["web", "email"]'),
(10, 'market', 'Price Update', 'Coffee prices have increased by 5% this week', FALSE, '["web"]'),
(11, 'order', 'Order Confirmed', 'Your order #ORD-2024-00001 has been confirmed by the seller', TRUE, '["web", "email"]');

-- ============================================================
-- 25. SAMPLE SMS LOGS
-- ============================================================

INSERT INTO `sms_logs` (`recipient`, `user_id`, `template_id`, `message`, `purpose`, `status`, `sent_at`, `cost`) VALUES
('+256700000007', 7, 3, 'Weather for Gulu: Partly cloudy, 18C to 28C. Good conditions for field activities.', 'weather', 'sent', NOW(), 25.0000),
('+256700000008', 8, 3, 'Weather for Mbale: Rainy, 17C to 27C. Postpone spraying activities.', 'weather', 'sent', NOW(), 25.0000),
('+256700000007', 7, 4, 'MARKET UPDATE: Maize prices in Gulu Market: UGX 1200/kg. Trend: Stable', 'notification', 'sent', NOW(), 25.0000),
('+256700000010', 10, 5, 'You have a new message from James Tumusiime. Login to read.', 'notification', 'delivered', NOW(), 25.0000);

-- ============================================================
-- 26. SAMPLE CONVERSATIONS
-- ============================================================

INSERT INTO `conversations` (`participant_one`, `participant_two`, `conversation_type`, `last_message`, `last_message_at`, `is_active`) VALUES
(7, 11, 'order_related', 'Can you deliver the maize to our warehouse?', NOW(), TRUE),
(8, 12, 'direct', 'Do you have fresh bananas available this week?', NOW(), TRUE),
(7, 3, 'direct', 'Thank you for the advice on nitrogen deficiency!', NOW(), TRUE);

INSERT INTO `messages` (`conversation_id`, `sender_id`, `message`, `message_type`, `is_read`) VALUES
(1, 11, 'Hello, I am interested in buying your maize. Is it still available?', 'text', TRUE),
(1, 7, 'Yes, I have 2500kg available. When do you need it?', 'text', TRUE),
(1, 11, 'Can you deliver the maize to our warehouse?', 'text', FALSE),
(2, 12, 'Do you have fresh bananas available this week?', 'text', TRUE),
(2, 8, 'Yes, we harvest daily. How many bunches do you need?', 'text', FALSE),
(3, 7, 'My maize leaves are turning yellow after 3 weeks', 'text', TRUE),
(3, 3, 'This is likely nitrogen deficiency. Apply Urea fertilizer as top dressing.', 'text', TRUE),
(3, 7, 'Thank you for the advice on nitrogen deficiency!', 'text', FALSE);

-- ============================================================
-- SEED DATA COMPLETE
-- ============================================================

SELECT 'Seed data inserted successfully!' AS status;