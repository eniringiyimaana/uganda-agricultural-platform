-- ============================================================
-- UGANDA AGRICULTURAL ENHANCEMENT PLATFORM
-- Complete MySQL Database Schema
-- Version: 1.0.0
-- Author: Senior Full-Stack Architect
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

-- Drop existing tables if they exist (for clean setup)
DROP TABLE IF EXISTS `audit_logs`;
DROP TABLE IF EXISTS `user_sessions`;
DROP TABLE IF EXISTS `password_resets`;
DROP TABLE IF EXISTS `otp_verifications`;
DROP TABLE IF EXISTS `role_permissions`;
DROP TABLE IF EXISTS `permissions`;
DROP TABLE IF EXISTS `weather_alerts`;
DROP TABLE IF EXISTS `weather_forecasts`;
DROP TABLE IF EXISTS `weather_locations`;
DROP TABLE IF EXISTS `expert_consultations`;
DROP TABLE IF EXISTS `expert_specializations`;
DROP TABLE IF EXISTS `expert_reviews`;
DROP TABLE IF EXISTS `question_answers`;
DROP TABLE IF EXISTS `expert_questions`;
DROP TABLE IF EXISTS `knowledge_base_articles`;
DROP TABLE IF EXISTS `knowledge_base_categories`;
DROP TABLE IF EXISTS `media_library`;
DROP TABLE IF EXISTS `article_tags`;
DROP TABLE IF EXISTS `tags`;
DROP TABLE IF EXISTS `content_articles`;
DROP TABLE IF EXISTS `content_categories`;
DROP TABLE IF EXISTS `cms_pages`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `product_reviews`;
DROP TABLE IF EXISTS `product_images`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `product_categories`;
DROP TABLE IF EXISTS `buyer_requests`;
DROP TABLE IF EXISTS `buyer_suppliers`;
DROP TABLE IF EXISTS `buyer_contracts`;
DROP TABLE IF EXISTS `buyers`;
DROP TABLE IF EXISTS `messages`;
DROP TABLE IF EXISTS `conversations`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `sms_templates`;
DROP TABLE IF EXISTS `sms_logs`;
DROP TABLE IF EXISTS `sms_subscriptions`;
DROP TABLE IF EXISTS `whatsapp_logs`;
DROP TABLE IF EXISTS `whatsapp_templates`;
DROP TABLE IF EXISTS `whatsapp_sessions`;
DROP TABLE IF EXISTS `payment_transactions`;
DROP TABLE IF EXISTS `subscription_payments`;
DROP TABLE IF EXISTS `subscriptions`;
DROP TABLE IF EXISTS `subscription_plans`;
DROP TABLE IF EXISTS `livestock`;
DROP TABLE IF EXISTS `crops`;
DROP TABLE IF EXISTS `farm_images`;
DROP TABLE IF EXISTS `farms`;
DROP TABLE IF EXISTS `farmer_verifications`;
DROP TABLE IF EXISTS `farmers`;
DROP TABLE IF EXISTS `expert_profiles`;
DROP TABLE IF EXISTS `user_profiles`;
DROP TABLE IF EXISTS `cooperative_members`;
DROP TABLE IF EXISTS `cooperatives`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `roles`;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- 1. ROLES & PERMISSIONS SYSTEM
-- ============================================================

CREATE TABLE `roles` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(50) NOT NULL UNIQUE,
    `display_name` VARCHAR(100) NOT NULL,
    `description` TEXT,
    `level` INT UNSIGNED DEFAULT 0 COMMENT 'Hierarchy level - higher = more access',
    `is_system` BOOLEAN DEFAULT FALSE COMMENT 'System roles cannot be deleted',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_level` (`level`),
    INDEX `idx_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `permissions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL UNIQUE,
    `display_name` VARCHAR(150) NOT NULL,
    `module` VARCHAR(50) NOT NULL COMMENT 'Which module this permission belongs to',
    `description` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_module` (`module`),
    INDEX `idx_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `role_permissions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `role_id` INT UNSIGNED NOT NULL,
    `permission_id` INT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_role_permission` (`role_id`, `permission_id`),
    FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`permission_id`) REFERENCES `permissions`(`id`) ON DELETE CASCADE,
    INDEX `idx_role` (`role_id`),
    INDEX `idx_permission` (`permission_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 2. USERS & AUTHENTICATION
-- ============================================================

CREATE TABLE `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `role_id` INT UNSIGNED NOT NULL,
    `email` VARCHAR(255) UNIQUE,
    `phone` VARCHAR(20) UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `first_name` VARCHAR(100) NOT NULL,
    `last_name` VARCHAR(100) NOT NULL,
    `avatar` VARCHAR(255) DEFAULT NULL,
    `status` ENUM('active', 'inactive', 'suspended', 'pending_verification') DEFAULT 'pending_verification',
    `email_verified` BOOLEAN DEFAULT FALSE,
    `phone_verified` BOOLEAN DEFAULT FALSE,
    `two_factor_enabled` BOOLEAN DEFAULT FALSE,
    `two_factor_secret` VARCHAR(255) DEFAULT NULL,
    `last_login` DATETIME DEFAULT NULL,
    `login_ip` VARCHAR(45) DEFAULT NULL,
    `failed_login_attempts` INT UNSIGNED DEFAULT 0,
    `locked_until` DATETIME DEFAULT NULL,
    `preferred_language` VARCHAR(10) DEFAULT 'en',
    `timezone` VARCHAR(50) DEFAULT 'Africa/Kampala',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` DATETIME DEFAULT NULL,
    FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`),
    INDEX `idx_email` (`email`),
    INDEX `idx_phone` (`phone`),
    INDEX `idx_status` (`status`),
    INDEX `idx_role` (`role_id`),
    INDEX `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `user_profiles` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL UNIQUE,
    `date_of_birth` DATE DEFAULT NULL,
    `gender` ENUM('male', 'female', 'other', 'prefer_not_say') DEFAULT NULL,
    `national_id` VARCHAR(50) DEFAULT NULL COMMENT 'National ID / NIN',
    `address` TEXT,
    `district` VARCHAR(100) DEFAULT NULL,
    `sub_county` VARCHAR(100) DEFAULT NULL,
    `parish` VARCHAR(100) DEFAULT NULL,
    `village` VARCHAR(100) DEFAULT NULL,
    `region` VARCHAR(100) DEFAULT NULL,
    `country` VARCHAR(100) DEFAULT 'Uganda',
    `gps_coordinates` POINT DEFAULT NULL,
    `education_level` VARCHAR(100) DEFAULT NULL,
    `occupation` VARCHAR(100) DEFAULT NULL,
    `organization` VARCHAR(150) DEFAULT NULL,
    `bio` TEXT,
    `emergency_contact` VARCHAR(20) DEFAULT NULL,
    `emergency_contact_name` VARCHAR(100) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_district` (`district`),
    INDEX `idx_region` (`region`),
    SPATIAL INDEX `idx_gps` (`gps_coordinates`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `user_sessions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `session_token` VARCHAR(255) NOT NULL UNIQUE,
    `ip_address` VARCHAR(45) NOT NULL,
    `user_agent` TEXT,
    `device_info` VARCHAR(255),
    `expires_at` DATETIME NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `last_activity` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_token` (`session_token`),
    INDEX `idx_expires` (`expires_at`),
    INDEX `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_resets` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `token` VARCHAR(255) NOT NULL UNIQUE,
    `expires_at` DATETIME NOT NULL,
    `used` BOOLEAN DEFAULT FALSE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_token` (`token`),
    INDEX `idx_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `otp_verifications` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `otp_code` VARCHAR(10) NOT NULL,
    `type` ENUM('phone_verification', 'password_reset', 'login', 'transaction') NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `verified` BOOLEAN DEFAULT FALSE,
    `attempts` INT UNSIGNED DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_user_type` (`user_id`, `type`),
    INDEX `idx_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 3. FARMER MANAGEMENT
-- ============================================================

CREATE TABLE `farmers` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL UNIQUE,
    `farmer_code` VARCHAR(50) NOT NULL UNIQUE COMMENT 'Unique farmer identifier',
    `farmer_type` ENUM('small_scale', 'commercial', 'cooperative_member', 'subsistence') DEFAULT 'small_scale',
    `years_of_experience` INT UNSIGNED DEFAULT 0,
    `primary_crops` JSON DEFAULT NULL,
    `primary_livestock` JSON DEFAULT NULL,
    `farming_methods` JSON DEFAULT NULL COMMENT 'organic, conventional, mixed, etc.',
    `certifications` JSON DEFAULT NULL COMMENT 'Organic, Fair Trade, etc.',
    `bank_account` VARCHAR(100) DEFAULT NULL,
    `mobile_money_number` VARCHAR(20) DEFAULT NULL,
    `verification_status` ENUM('unverified', 'pending', 'verified', 'rejected') DEFAULT 'unverified',
    `verification_date` DATETIME DEFAULT NULL,
    `verified_by` INT UNSIGNED DEFAULT NULL,
    `rating` DECIMAL(2,1) DEFAULT 5.0,
    `total_reviews` INT UNSIGNED DEFAULT 0,
    `subscription_plan_id` INT UNSIGNED DEFAULT NULL,
    `subscription_expires` DATE DEFAULT NULL,
    `sms_subscribed` BOOLEAN DEFAULT TRUE,
    `whatsapp_subscribed` BOOLEAN DEFAULT FALSE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`verified_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    INDEX `idx_farmer_code` (`farmer_code`),
    INDEX `idx_verification` (`verification_status`),
    INDEX `idx_type` (`farmer_type`),
    INDEX `idx_rating` (`rating`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `farmer_verifications` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `farmer_id` INT UNSIGNED NOT NULL,
    `document_type` ENUM('national_id', 'land_title', 'business_registration', 'cooperative_membership', 'certification') NOT NULL,
    `document_number` VARCHAR(100),
    `document_file` VARCHAR(255) NOT NULL,
    `verification_status` ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    `reviewed_by` INT UNSIGNED DEFAULT NULL,
    `review_notes` TEXT,
    `submitted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `reviewed_at` DATETIME DEFAULT NULL,
    FOREIGN KEY (`farmer_id`) REFERENCES `farmers`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`reviewed_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    INDEX `idx_farmer` (`farmer_id`),
    INDEX `idx_status` (`verification_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `farms` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `farmer_id` INT UNSIGNED NOT NULL,
    `farm_name` VARCHAR(150) NOT NULL,
    `farm_size` DECIMAL(10,2) DEFAULT NULL COMMENT 'In acres',
    `size_unit` ENUM('acres', 'hectares', 'square_meters') DEFAULT 'acres',
    `farm_type` ENUM('crop', 'livestock', 'mixed', 'aquaculture', 'horticulture') DEFAULT 'mixed',
    `ownership_type` ENUM('owned', 'rented', 'leased', 'family', 'communal') DEFAULT 'owned',
    `district` VARCHAR(100) NOT NULL,
    `sub_county` VARCHAR(100) DEFAULT NULL,
    `parish` VARCHAR(100) DEFAULT NULL,
    `village` VARCHAR(100) DEFAULT NULL,
    `address` TEXT,
    `gps_coordinates` POINT DEFAULT NULL,
    `soil_type` VARCHAR(100) DEFAULT NULL,
    `water_source` JSON DEFAULT NULL,
    `has_irrigation` BOOLEAN DEFAULT FALSE,
    `infrastructure` JSON DEFAULT NULL COMMENT 'storage, greenhouse, barn, etc.',
    `established_date` YEAR DEFAULT NULL,
    `is_primary` BOOLEAN DEFAULT FALSE,
    `status` ENUM('active', 'inactive', 'sold') DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`farmer_id`) REFERENCES `farmers`(`id`) ON DELETE CASCADE,
    INDEX `idx_farmer` (`farmer_id`),
    INDEX `idx_district` (`district`),
    INDEX `idx_type` (`farm_type`),
    INDEX `idx_status` (`status`),
    SPATIAL INDEX `idx_gps` (`gps_coordinates`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `farm_images` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `farm_id` INT UNSIGNED NOT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `caption` VARCHAR(255) DEFAULT NULL,
    `is_primary` BOOLEAN DEFAULT FALSE,
    `uploaded_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`farm_id`) REFERENCES `farms`(`id`) ON DELETE CASCADE,
    INDEX `idx_farm` (`farm_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `crops` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `farm_id` INT UNSIGNED NOT NULL,
    `crop_name` VARCHAR(100) NOT NULL,
    `crop_variety` VARCHAR(100) DEFAULT NULL,
    `category` ENUM('cereals', 'legumes', 'vegetables', 'fruits', 'cash_crops', 'tubers', 'spices', 'flowers', 'other') DEFAULT 'other',
    `planting_date` DATE DEFAULT NULL,
    `harvest_date_expected` DATE DEFAULT NULL,
    `harvest_date_actual` DATE DEFAULT NULL,
    `area_planted` DECIMAL(10,2) DEFAULT NULL,
    `quantity_expected` DECIMAL(12,2) DEFAULT NULL,
    `quantity_actual` DECIMAL(12,2) DEFAULT NULL,
    `unit` ENUM('kg', 'tonnes', 'bags', 'pieces') DEFAULT 'kg',
    `status` ENUM('planned', 'planted', 'growing', 'flowering', 'harvesting', 'harvested', 'failed') DEFAULT 'planned',
    `fertilizer_used` JSON DEFAULT NULL,
    `pesticide_used` JSON DEFAULT NULL,
    `notes` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`farm_id`) REFERENCES `farms`(`id`) ON DELETE CASCADE,
    INDEX `idx_farm` (`farm_id`),
    INDEX `idx_crop` (`crop_name`),
    INDEX `idx_category` (`category`),
    INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `livestock` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `farm_id` INT UNSIGNED NOT NULL,
    `animal_type` VARCHAR(100) NOT NULL COMMENT 'cattle, goats, chickens, pigs, etc.',
    `breed` VARCHAR(100) DEFAULT NULL,
    `quantity` INT UNSIGNED DEFAULT 0,
    `purpose` ENUM('dairy', 'meat', 'eggs', 'wool', 'breeding', 'mixed', 'other') DEFAULT 'mixed',
    `housing_type` VARCHAR(100) DEFAULT NULL,
    `feeding_system` VARCHAR(100) DEFAULT NULL,
    `health_status` ENUM('healthy', 'sick', 'quarantined', 'under_treatment') DEFAULT 'healthy',
    `vaccination_records` JSON DEFAULT NULL,
    `acquisition_date` DATE DEFAULT NULL,
    `notes` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`farm_id`) REFERENCES `farms`(`id`) ON DELETE CASCADE,
    INDEX `idx_farm` (`farm_id`),
    INDEX `idx_type` (`animal_type`),
    INDEX `idx_status` (`health_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 4. EXPERT SYSTEM
-- ============================================================

CREATE TABLE `expert_profiles` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL UNIQUE,
    `expert_code` VARCHAR(50) NOT NULL UNIQUE,
    `title` VARCHAR(50) DEFAULT NULL COMMENT 'Dr., Prof., etc.',
    `qualifications` JSON NOT NULL,
    `specializations` JSON NOT NULL COMMENT 'crop science, livestock, agribusiness, etc.',
    `years_of_experience` INT UNSIGNED DEFAULT 0,
    `institution` VARCHAR(150) DEFAULT NULL,
    `department` VARCHAR(100) DEFAULT NULL,
    `bio` TEXT,
    `consultation_fee` DECIMAL(10,2) DEFAULT 0.00,
    `available_for_consultation` BOOLEAN DEFAULT TRUE,
    `consultation_type` JSON DEFAULT NULL COMMENT 'chat, video, phone, in_person',
    `rating` DECIMAL(2,1) DEFAULT 5.0,
    `total_consultations` INT UNSIGNED DEFAULT 0,
    `total_reviews` INT UNSIGNED DEFAULT 0,
    `is_featured` BOOLEAN DEFAULT FALSE,
    `is_verified` BOOLEAN DEFAULT FALSE,
    `status` ENUM('active', 'inactive', 'on_leave') DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_expert_code` (`expert_code`),
    INDEX `idx_status` (`status`),
    INDEX `idx_rating` (`rating`),
    INDEX `idx_featured` (`is_featured`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `expert_specializations` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `expert_id` INT UNSIGNED NOT NULL,
    `specialization` VARCHAR(100) NOT NULL,
    `proficiency_level` ENUM('beginner', 'intermediate', 'advanced', 'expert') DEFAULT 'intermediate',
    `years_in_specialization` INT UNSIGNED DEFAULT 0,
    `certification` VARCHAR(255) DEFAULT NULL,
    FOREIGN KEY (`expert_id`) REFERENCES `expert_profiles`(`id`) ON DELETE CASCADE,
    INDEX `idx_expert` (`expert_id`),
    INDEX `idx_specialization` (`specialization`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `expert_questions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `asked_by` INT UNSIGNED NOT NULL,
    `expert_id` INT UNSIGNED DEFAULT NULL COMMENT 'NULL = open to any expert',
    `category` VARCHAR(100) NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `question` TEXT NOT NULL,
    `attachments` JSON DEFAULT NULL,
    `status` ENUM('open', 'assigned', 'answered', 'closed', 'escalated') DEFAULT 'open',
    `is_public` BOOLEAN DEFAULT TRUE COMMENT 'Visible to other farmers',
    `views` INT UNSIGNED DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`asked_by`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`expert_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    INDEX `idx_asker` (`asked_by`),
    INDEX `idx_expert` (`expert_id`),
    INDEX `idx_status` (`status`),
    INDEX `idx_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `question_answers` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `question_id` INT UNSIGNED NOT NULL,
    `answered_by` INT UNSIGNED NOT NULL,
    `answer` TEXT NOT NULL,
    `attachments` JSON DEFAULT NULL,
    `is_accepted` BOOLEAN DEFAULT FALSE,
    `upvotes` INT UNSIGNED DEFAULT 0,
    `downvotes` INT UNSIGNED DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`question_id`) REFERENCES `expert_questions`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`answered_by`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_question` (`question_id`),
    INDEX `idx_answerer` (`answered_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `expert_consultations` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `farmer_id` INT UNSIGNED NOT NULL,
    `expert_id` INT UNSIGNED NOT NULL,
    `consultation_type` ENUM('chat', 'video', 'phone', 'in_person') NOT NULL,
    `scheduled_date` DATETIME NOT NULL,
    `duration_minutes` INT UNSIGNED DEFAULT 30,
    `topic` VARCHAR(255) NOT NULL,
    `description` TEXT,
    `fee` DECIMAL(10,2) DEFAULT 0.00,
    `payment_status` ENUM('pending', 'paid', 'refunded', 'waived') DEFAULT 'pending',
    `status` ENUM('scheduled', 'confirmed', 'in_progress', 'completed', 'cancelled', 'no_show') DEFAULT 'scheduled',
    `meeting_link` VARCHAR(255) DEFAULT NULL,
    `notes` TEXT,
    `farmer_rating` INT UNSIGNED DEFAULT NULL,
    `farmer_review` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`farmer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`expert_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_farmer` (`farmer_id`),
    INDEX `idx_expert` (`expert_id`),
    INDEX `idx_date` (`scheduled_date`),
    INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `expert_reviews` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `expert_id` INT UNSIGNED NOT NULL,
    `reviewer_id` INT UNSIGNED NOT NULL,
    `consultation_id` INT UNSIGNED DEFAULT NULL,
    `rating` INT UNSIGNED NOT NULL COMMENT '1-5',
    `review` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`expert_id`) REFERENCES `expert_profiles`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`reviewer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`consultation_id`) REFERENCES `expert_consultations`(`id`) ON DELETE SET NULL,
    UNIQUE KEY `unique_consultation_review` (`consultation_id`),
    INDEX `idx_expert` (`expert_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 5. KNOWLEDGE BASE / CONTENT MANAGEMENT
-- ============================================================

CREATE TABLE `content_categories` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `parent_id` INT UNSIGNED DEFAULT NULL,
    `name` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(150) NOT NULL UNIQUE,
    `description` TEXT,
    `icon` VARCHAR(100) DEFAULT NULL,
    `color` VARCHAR(20) DEFAULT '#16a34a',
    `sort_order` INT UNSIGNED DEFAULT 0,
    `is_active` BOOLEAN DEFAULT TRUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`parent_id`) REFERENCES `content_categories`(`id`) ON DELETE SET NULL,
    INDEX `idx_slug` (`slug`),
    INDEX `idx_parent` (`parent_id`),
    INDEX `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tags` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(50) NOT NULL UNIQUE,
    `slug` VARCHAR(60) NOT NULL UNIQUE,
    `usage_count` INT UNSIGNED DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `content_articles` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `author_id` INT UNSIGNED NOT NULL,
    `category_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(300) NOT NULL UNIQUE,
    `summary` TEXT,
    `content` LONGTEXT NOT NULL,
    `featured_image` VARCHAR(255) DEFAULT NULL,
    `article_type` ENUM('article', 'guide', 'tutorial', 'news', 'announcement', 'event', 'document') DEFAULT 'article',
    `status` ENUM('draft', 'published', 'archived', 'under_review') DEFAULT 'draft',
    `is_featured` BOOLEAN DEFAULT FALSE,
    `is_downloadable` BOOLEAN DEFAULT FALSE,
    `download_file` VARCHAR(255) DEFAULT NULL,
    `view_count` INT UNSIGNED DEFAULT 0,
    `download_count` INT UNSIGNED DEFAULT 0,
    `published_at` DATETIME DEFAULT NULL,
    `language` VARCHAR(10) DEFAULT 'en',
    `target_audience` JSON DEFAULT NULL,
    `reading_time` INT UNSIGNED DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`author_id`) REFERENCES `users`(`id`),
    FOREIGN KEY (`category_id`) REFERENCES `content_categories`(`id`),
    INDEX `idx_slug` (`slug`),
    INDEX `idx_category` (`category_id`),
    INDEX `idx_author` (`author_id`),
    INDEX `idx_status` (`status`),
    INDEX `idx_type` (`article_type`),
    INDEX `idx_published` (`published_at`),
    FULLTEXT INDEX `idx_search` (`title`, `summary`, `content`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `article_tags` (
    `article_id` INT UNSIGNED NOT NULL,
    `tag_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`article_id`, `tag_id`),
    FOREIGN KEY (`article_id`) REFERENCES `content_articles`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`tag_id`) REFERENCES `tags`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `media_library` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `uploaded_by` INT UNSIGNED NOT NULL,
    `file_name` VARCHAR(255) NOT NULL,
    `file_path` VARCHAR(255) NOT NULL,
    `file_type` ENUM('image', 'video', 'document', 'audio') NOT NULL,
    `mime_type` VARCHAR(100) NOT NULL,
    `file_size` INT UNSIGNED NOT NULL,
    `title` VARCHAR(255) DEFAULT NULL,
    `description` TEXT,
    `alt_text` VARCHAR(255) DEFAULT NULL,
    `usage_count` INT UNSIGNED DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`uploaded_by`) REFERENCES `users`(`id`),
    INDEX `idx_type` (`file_type`),
    INDEX `idx_uploader` (`uploaded_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 6. MARKETPLACE
-- ============================================================

CREATE TABLE `product_categories` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `parent_id` INT UNSIGNED DEFAULT NULL,
    `name` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(150) NOT NULL UNIQUE,
    `description` TEXT,
    `icon` VARCHAR(100) DEFAULT NULL,
    `image` VARCHAR(255) DEFAULT NULL,
    `is_active` BOOLEAN DEFAULT TRUE,
    `sort_order` INT UNSIGNED DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`parent_id`) REFERENCES `product_categories`(`id`) ON DELETE SET NULL,
    INDEX `idx_slug` (`slug`),
    INDEX `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `products` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `seller_id` INT UNSIGNED NOT NULL,
    `category_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(300) NOT NULL UNIQUE,
    `description` TEXT,
    `product_type` ENUM('crop', 'livestock', 'processed', 'input', 'equipment', 'service', 'other') NOT NULL,
    `variety` VARCHAR(100) DEFAULT NULL,
    `quantity_available` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `unit` ENUM('kg', 'tonnes', 'bags', 'pieces', 'liters', 'units', 'bundles') NOT NULL,
    `price` DECIMAL(12,2) NOT NULL,
    `price_negotiable` BOOLEAN DEFAULT TRUE,
    `minimum_order` DECIMAL(12,2) DEFAULT 1,
    `location` VARCHAR(150) DEFAULT NULL,
    `district` VARCHAR(100) DEFAULT NULL,
    `quality_grade` ENUM('premium', 'grade_a', 'grade_b', 'grade_c', 'ungraded') DEFAULT 'ungraded',
    `certifications` JSON DEFAULT NULL,
    `harvest_date` DATE DEFAULT NULL,
    `expiry_date` DATE DEFAULT NULL,
    `status` ENUM('available', 'reserved', 'sold_out', 'draft', 'expired') DEFAULT 'draft',
    `is_featured` BOOLEAN DEFAULT FALSE,
    `view_count` INT UNSIGNED DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`seller_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`category_id`) REFERENCES `product_categories`(`id`),
    INDEX `idx_seller` (`seller_id`),
    INDEX `idx_category` (`category_id`),
    INDEX `idx_slug` (`slug`),
    INDEX `idx_status` (`status`),
    INDEX `idx_type` (`product_type`),
    INDEX `idx_district` (`district`),
    INDEX `idx_price` (`price`),
    FULLTEXT INDEX `idx_search` (`name`, `description`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `product_images` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `product_id` INT UNSIGNED NOT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `is_primary` BOOLEAN DEFAULT FALSE,
    `sort_order` INT UNSIGNED DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE,
    INDEX `idx_product` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `product_reviews` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `product_id` INT UNSIGNED NOT NULL,
    `reviewer_id` INT UNSIGNED NOT NULL,
    `order_id` INT UNSIGNED DEFAULT NULL,
    `rating` INT UNSIGNED NOT NULL COMMENT '1-5',
    `review` TEXT,
    `is_verified_purchase` BOOLEAN DEFAULT FALSE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`reviewer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `unique_order_review` (`order_id`),
    INDEX `idx_product` (`product_id`),
    INDEX `idx_rating` (`rating`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `orders` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_number` VARCHAR(50) NOT NULL UNIQUE,
    `buyer_id` INT UNSIGNED NOT NULL,
    `seller_id` INT UNSIGNED NOT NULL,
    `total_amount` DECIMAL(12,2) NOT NULL,
    `negotiated_amount` DECIMAL(12,2) DEFAULT NULL,
    `currency` VARCHAR(10) DEFAULT 'UGX',
    `status` ENUM('pending', 'negotiating', 'confirmed', 'payment_pending', 'paid', 'processing', 'shipped', 'delivered', 'cancelled', 'disputed', 'refunded', 'completed') DEFAULT 'pending',
    `delivery_method` ENUM('pickup', 'delivery', 'farm_visit') DEFAULT 'pickup',
    `delivery_address` TEXT,
    `delivery_date` DATE DEFAULT NULL,
    `payment_method` ENUM('mobile_money', 'bank_transfer', 'cash', 'platform_wallet') DEFAULT NULL,
    `payment_status` ENUM('pending', 'partial', 'paid', 'refunded', 'failed') DEFAULT 'pending',
    `buyer_notes` TEXT,
    `seller_notes` TEXT,
    `contract_url` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`buyer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`seller_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_order_number` (`order_number`),
    INDEX `idx_buyer` (`buyer_id`),
    INDEX `idx_seller` (`seller_id`),
    INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `order_items` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NOT NULL,
    `quantity` DECIMAL(12,2) NOT NULL,
    `unit` VARCHAR(20) NOT NULL,
    `unit_price` DECIMAL(12,2) NOT NULL,
    `negotiated_price` DECIMAL(12,2) DEFAULT NULL,
    `total_price` DECIMAL(12,2) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE,
    INDEX `idx_order` (`order_id`),
    INDEX `idx_product` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `buyer_requests` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `buyer_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT NOT NULL,
    `product_type` ENUM('crop', 'livestock', 'processed', 'input', 'equipment', 'service', 'other') NOT NULL,
    `category_id` INT UNSIGNED DEFAULT NULL,
    `quantity_needed` DECIMAL(12,2) NOT NULL,
    `unit` VARCHAR(20) NOT NULL,
    `max_budget` DECIMAL(12,2) DEFAULT NULL,
    `preferred_location` VARCHAR(150) DEFAULT NULL,
    `delivery_timeline` VARCHAR(100) DEFAULT NULL,
    `quality_requirements` TEXT,
    `status` ENUM('open', 'negotiating', 'fulfilled', 'closed', 'expired') DEFAULT 'open',
    `responses_count` INT UNSIGNED DEFAULT 0,
    `expires_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`buyer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`category_id`) REFERENCES `product_categories`(`id`) ON DELETE SET NULL,
    INDEX `idx_buyer` (`buyer_id`),
    INDEX `idx_status` (`status`),
    INDEX `idx_type` (`product_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 7. BUYER MANAGEMENT
-- ============================================================

CREATE TABLE `buyers` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL UNIQUE,
    `company_name` VARCHAR(150) DEFAULT NULL,
    `business_type` ENUM('individual', 'company', 'cooperative', 'ngo', 'government', 'processor', 'exporter', 'retailer', 'wholesaler', 'other') DEFAULT 'individual',
    `business_registration` VARCHAR(100) DEFAULT NULL,
    `tax_id` VARCHAR(100) DEFAULT NULL,
    `industry` VARCHAR(100) DEFAULT NULL,
    `annual_demand` VARCHAR(50) DEFAULT NULL,
    `preferred_payment` JSON DEFAULT NULL,
    `delivery_preferences` JSON DEFAULT NULL,
    `verification_status` ENUM('unverified', 'pending', 'verified', 'rejected') DEFAULT 'unverified',
    `rating` DECIMAL(2,1) DEFAULT 5.0,
    `total_purchases` INT UNSIGNED DEFAULT 0,
    `total_spent` DECIMAL(15,2) DEFAULT 0.00,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_verification` (`verification_status`),
    INDEX `idx_type` (`business_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 8. COMMUNICATION (MESSAGES)
-- ============================================================

CREATE TABLE `conversations` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `participant_one` INT UNSIGNED NOT NULL,
    `participant_two` INT UNSIGNED NOT NULL,
    `conversation_type` ENUM('direct', 'order_related', 'consultation', 'support') DEFAULT 'direct',
    `related_id` INT UNSIGNED DEFAULT NULL COMMENT 'order_id or consultation_id',
    `last_message` TEXT,
    `last_message_at` DATETIME DEFAULT NULL,
    `unread_count_one` INT UNSIGNED DEFAULT 0,
    `unread_count_two` INT UNSIGNED DEFAULT 0,
    `is_active` BOOLEAN DEFAULT TRUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_participants` (`participant_one`, `participant_two`, `conversation_type`),
    INDEX `idx_p1` (`participant_one`),
    INDEX `idx_p2` (`participant_two`),
    INDEX `idx_last_message` (`last_message_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `messages` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `conversation_id` INT UNSIGNED NOT NULL,
    `sender_id` INT UNSIGNED NOT NULL,
    `message` TEXT,
    `message_type` ENUM('text', 'image', 'document', 'location', 'product_card', 'order_update') DEFAULT 'text',
    `attachment` VARCHAR(255) DEFAULT NULL,
    `is_read` BOOLEAN DEFAULT FALSE,
    `read_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`conversation_id`) REFERENCES `conversations`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`sender_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_conversation` (`conversation_id`),
    INDEX `idx_sender` (`sender_id`),
    INDEX `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 9. NOTIFICATIONS SYSTEM
-- ============================================================

CREATE TABLE `notifications` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `type` ENUM('system', 'order', 'message', 'consultation', 'weather', 'market', 'subscription', 'verification', 'payment', 'alert') NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `message` TEXT NOT NULL,
    `action_url` VARCHAR(500) DEFAULT NULL,
    `action_text` VARCHAR(100) DEFAULT NULL,
    `is_read` BOOLEAN DEFAULT FALSE,
    `read_at` DATETIME DEFAULT NULL,
    `sent_via` JSON DEFAULT NULL COMMENT 'channels used: web, email, sms, push',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_user` (`user_id`),
    INDEX `idx_type` (`type`),
    INDEX `idx_read` (`is_read`),
    INDEX `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 10. WEATHER INFORMATION SYSTEM
-- ============================================================

CREATE TABLE `weather_locations` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `district` VARCHAR(100) NOT NULL,
    `region` VARCHAR(100) NOT NULL,
    `country` VARCHAR(100) DEFAULT 'Uganda',
    `latitude` DECIMAL(10, 8) NOT NULL,
    `longitude` DECIMAL(11, 8) NOT NULL,
    `timezone` VARCHAR(50) DEFAULT 'Africa/Kampala',
    `is_active` BOOLEAN DEFAULT TRUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_coords` (`latitude`, `longitude`),
    INDEX `idx_district` (`district`),
    INDEX `idx_region` (`region`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `weather_forecasts` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `location_id` INT UNSIGNED NOT NULL,
    `forecast_date` DATE NOT NULL,
    `forecast_type` ENUM('daily', 'weekly', 'hourly') DEFAULT 'daily',
    `temperature_min` DECIMAL(5,2) DEFAULT NULL,
    `temperature_max` DECIMAL(5,2) DEFAULT NULL,
    `temperature_avg` DECIMAL(5,2) DEFAULT NULL,
    `humidity` INT UNSIGNED DEFAULT NULL COMMENT 'Percentage',
    `precipitation_chance` INT UNSIGNED DEFAULT NULL COMMENT 'Percentage',
    `precipitation_amount` DECIMAL(8,2) DEFAULT NULL COMMENT 'mm',
    `wind_speed` DECIMAL(6,2) DEFAULT NULL COMMENT 'km/h',
    `wind_direction` VARCHAR(20) DEFAULT NULL,
    `uv_index` INT UNSIGNED DEFAULT NULL,
    `visibility` DECIMAL(6,2) DEFAULT NULL COMMENT 'km',
    `condition_code` VARCHAR(50) DEFAULT NULL COMMENT 'sunny, cloudy, rainy, etc.',
    `condition_text` VARCHAR(100) DEFAULT NULL,
    `sunrise` TIME DEFAULT NULL,
    `sunset` TIME DEFAULT NULL,
    `advisory` TEXT DEFAULT NULL COMMENT 'Farming advisory based on weather',
    `data_source` VARCHAR(100) DEFAULT 'openweather',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`location_id`) REFERENCES `weather_locations`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `unique_location_date_type` (`location_id`, `forecast_date`, `forecast_type`),
    INDEX `idx_location` (`location_id`),
    INDEX `idx_date` (`forecast_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `weather_alerts` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `location_id` INT UNSIGNED NOT NULL,
    `alert_type` ENUM('drought', 'flood', 'heavy_rain', 'storm', 'heatwave', 'frost', 'pest_outbreak', 'disease_outbreak', 'general') NOT NULL,
    `severity` ENUM('low', 'moderate', 'high', 'extreme', 'critical') NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT NOT NULL,
    `advisory` TEXT NOT NULL COMMENT 'What farmers should do',
    `effective_from` DATETIME NOT NULL,
    `effective_until` DATETIME DEFAULT NULL,
    `is_active` BOOLEAN DEFAULT TRUE,
    `notified_via` JSON DEFAULT NULL,
    `created_by` INT UNSIGNED DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`location_id`) REFERENCES `weather_locations`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    INDEX `idx_location` (`location_id`),
    INDEX `idx_type` (`alert_type`),
    INDEX `idx_severity` (`severity`),
    INDEX `idx_active` (`is_active`),
    INDEX `idx_effective` (`effective_from`, `effective_until`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 11. SMS MANAGEMENT
-- ============================================================

CREATE TABLE `sms_templates` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `purpose` ENUM('verification', 'alert', 'marketing', 'notification', 'weather', 'reminder', 'custom') NOT NULL,
    `template_body` TEXT NOT NULL,
    `variables` JSON DEFAULT NULL COMMENT 'Available variables for template',
    `language` VARCHAR(10) DEFAULT 'en',
    `is_active` BOOLEAN DEFAULT TRUE,
    `created_by` INT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`),
    INDEX `idx_purpose` (`purpose`),
    INDEX `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sms_logs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `recipient` VARCHAR(20) NOT NULL,
    `user_id` INT UNSIGNED DEFAULT NULL,
    `template_id` INT UNSIGNED DEFAULT NULL,
    `message` TEXT NOT NULL,
    `purpose` ENUM('verification', 'alert', 'marketing', 'notification', 'weather', 'reminder', 'custom') NOT NULL,
    `status` ENUM('pending', 'queued', 'sent', 'delivered', 'failed', 'cancelled') DEFAULT 'pending',
    `provider` VARCHAR(50) DEFAULT 'africas_talking',
    `provider_message_id` VARCHAR(255) DEFAULT NULL,
    `delivery_report` TEXT DEFAULT NULL,
    `sent_at` DATETIME DEFAULT NULL,
    `delivered_at` DATETIME DEFAULT NULL,
    `failed_reason` TEXT DEFAULT NULL,
    `cost` DECIMAL(10,4) DEFAULT 0.0000,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`template_id`) REFERENCES `sms_templates`(`id`) ON DELETE SET NULL,
    INDEX `idx_recipient` (`recipient`),
    INDEX `idx_user` (`user_id`),
    INDEX `idx_status` (`status`),
    INDEX `idx_purpose` (`purpose`),
    INDEX `idx_sent` (`sent_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sms_subscriptions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `phone_number` VARCHAR(20) NOT NULL,
    `subscription_type` JSON NOT NULL COMMENT 'weather, market, tips, alerts, etc.',
    `language` VARCHAR(10) DEFAULT 'en',
    `frequency` ENUM('daily', 'weekly', 'on_demand', 'instant') DEFAULT 'daily',
    `preferred_time` TIME DEFAULT '08:00:00',
    `is_active` BOOLEAN DEFAULT TRUE,
    `subscribed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `unsubscribed_at` DATETIME DEFAULT NULL,
    `unsubscribe_reason` TEXT,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_user` (`user_id`),
    INDEX `idx_phone` (`phone_number`),
    INDEX `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 12. WHATSAPP INTEGRATION
-- ============================================================

CREATE TABLE `whatsapp_templates` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `template_id_external` VARCHAR(100) DEFAULT NULL COMMENT 'WhatsApp Business API template ID',
    `category` ENUM('authentication', 'marketing', 'utility', 'alert') NOT NULL,
    `language` VARCHAR(10) DEFAULT 'en',
    `header_type` ENUM('none', 'text', 'image', 'document', 'video') DEFAULT 'none',
    `header_content` TEXT,
    `body` TEXT NOT NULL,
    `footer` TEXT,
    `buttons` JSON DEFAULT NULL,
    `status` ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    `created_by` INT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`),
    INDEX `idx_category` (`category`),
    INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `whatsapp_sessions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED DEFAULT NULL,
    `phone_number` VARCHAR(20) NOT NULL,
    `session_status` ENUM('active', 'inactive', 'blocked') DEFAULT 'active',
    `current_context` VARCHAR(100) DEFAULT NULL COMMENT 'current menu/conversation state',
    `context_data` JSON DEFAULT NULL,
    `last_activity` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `message_count` INT UNSIGNED DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    INDEX `idx_phone` (`phone_number`),
    INDEX `idx_status` (`session_status`),
    INDEX `idx_activity` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `whatsapp_logs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `session_id` INT UNSIGNED DEFAULT NULL,
    `phone_number` VARCHAR(20) NOT NULL,
    `message_type` ENUM('text', 'image', 'document', 'audio', 'video', 'location', 'button', 'template') NOT NULL,
    `direction` ENUM('inbound', 'outbound') NOT NULL,
    `content` TEXT,
    `media_url` VARCHAR(500) DEFAULT NULL,
    `template_id` INT UNSIGNED DEFAULT NULL,
    `provider_message_id` VARCHAR(255) DEFAULT NULL,
    `status` ENUM('received', 'sent', 'delivered', 'read', 'failed') DEFAULT 'sent',
    `processed` BOOLEAN DEFAULT FALSE COMMENT 'Whether bot processed this message',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`session_id`) REFERENCES `whatsapp_sessions`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`template_id`) REFERENCES `whatsapp_templates`(`id`) ON DELETE SET NULL,
    INDEX `idx_phone` (`phone_number`),
    INDEX `idx_direction` (`direction`),
    INDEX `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 13. SUBSCRIPTION & PAYMENTS
-- ============================================================

CREATE TABLE `subscription_plans` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(120) NOT NULL UNIQUE,
    `description` TEXT,
    `target_role` VARCHAR(50) DEFAULT 'farmer' COMMENT 'Which user role this plan is for',
    `price_monthly` DECIMAL(10,2) NOT NULL,
    `price_yearly` DECIMAL(10,2) DEFAULT NULL,
    `currency` VARCHAR(10) DEFAULT 'UGX',
    `features` JSON NOT NULL COMMENT 'List of included features',
    `sms_credits` INT UNSIGNED DEFAULT 0,
    `consultation_credits` INT UNSIGNED DEFAULT 0,
    `product_listing_limit` INT UNSIGNED DEFAULT NULL COMMENT 'NULL = unlimited',
    `storage_limit` INT UNSIGNED DEFAULT NULL COMMENT 'In MB, NULL = unlimited',
    `is_featured` BOOLEAN DEFAULT FALSE,
    `is_active` BOOLEAN DEFAULT TRUE,
    `sort_order` INT UNSIGNED DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_slug` (`slug`),
    INDEX `idx_target` (`target_role`),
    INDEX `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `subscriptions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `plan_id` INT UNSIGNED NOT NULL,
    `status` ENUM('trial', 'active', 'expired', 'cancelled', 'suspended', 'pending_payment') DEFAULT 'pending_payment',
    `billing_cycle` ENUM('monthly', 'yearly') DEFAULT 'monthly',
    `start_date` DATE NOT NULL,
    `end_date` DATE NOT NULL,
    `trial_ends_at` DATETIME DEFAULT NULL,
    `auto_renew` BOOLEAN DEFAULT TRUE,
    `cancelled_at` DATETIME DEFAULT NULL,
    `cancellation_reason` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`plan_id`) REFERENCES `subscription_plans`(`id`),
    INDEX `idx_user` (`user_id`),
    INDEX `idx_plan` (`plan_id`),
    INDEX `idx_status` (`status`),
    INDEX `idx_end_date` (`end_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `subscription_payments` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `subscription_id` INT UNSIGNED NOT NULL,
    `amount` DECIMAL(12,2) NOT NULL,
    `currency` VARCHAR(10) DEFAULT 'UGX',
    `payment_method` ENUM('mobile_money', 'bank_transfer', 'card', 'platform_wallet') NOT NULL,
    `provider` VARCHAR(50) DEFAULT NULL COMMENT 'MTN, Airtel, etc.',
    `provider_transaction_id` VARCHAR(255) DEFAULT NULL,
    `status` ENUM('pending', 'processing', 'completed', 'failed', 'refunded') DEFAULT 'pending',
    `paid_at` DATETIME DEFAULT NULL,
    `failure_reason` TEXT,
    `receipt_number` VARCHAR(100) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions`(`id`) ON DELETE CASCADE,
    INDEX `idx_subscription` (`subscription_id`),
    INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payment_transactions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `transaction_type` ENUM('subscription', 'consultation', 'order', 'wallet_topup', 'refund', 'withdrawal', 'platform_fee') NOT NULL,
    `reference_id` INT UNSIGNED NOT NULL COMMENT 'ID of related record',
    `amount` DECIMAL(12,2) NOT NULL,
    `currency` VARCHAR(10) DEFAULT 'UGX',
    `fee` DECIMAL(10,2) DEFAULT 0.00,
    `net_amount` DECIMAL(12,2) NOT NULL,
    `payment_method` ENUM('mobile_money', 'bank_transfer', 'card', 'platform_wallet', 'cash') NOT NULL,
    `provider` VARCHAR(50) DEFAULT NULL,
    `provider_transaction_id` VARCHAR(255) DEFAULT NULL,
    `status` ENUM('pending', 'processing', 'completed', 'failed', 'refunded', 'cancelled') DEFAULT 'pending',
    `description` VARCHAR(255) DEFAULT NULL,
    `metadata` JSON DEFAULT NULL,
    `paid_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_user` (`user_id`),
    INDEX `idx_type` (`transaction_type`),
    INDEX `idx_status` (`status`),
    INDEX `idx_provider_tx` (`provider_transaction_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 14. COOPERATIVES
-- ============================================================

CREATE TABLE `cooperatives` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `admin_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `slug` VARCHAR(200) NOT NULL UNIQUE,
    `registration_number` VARCHAR(100) DEFAULT NULL,
    `description` TEXT,
    `district` VARCHAR(100) NOT NULL,
    `sub_county` VARCHAR(100) DEFAULT NULL,
    `address` TEXT,
    `contact_email` VARCHAR(255) DEFAULT NULL,
    `contact_phone` VARCHAR(20) DEFAULT NULL,
    `member_count` INT UNSIGNED DEFAULT 0,
    `status` ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    `logo` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`admin_id`) REFERENCES `users`(`id`),
    INDEX `idx_slug` (`slug`),
    INDEX `idx_district` (`district`),
    INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cooperative_members` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `cooperative_id` INT UNSIGNED NOT NULL,
    `farmer_id` INT UNSIGNED NOT NULL,
    `role` ENUM('member', 'officer', 'secretary', 'treasurer', 'chairperson') DEFAULT 'member',
    `joined_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `status` ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    FOREIGN KEY (`cooperative_id`) REFERENCES `cooperatives`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`farmer_id`) REFERENCES `farmers`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `unique_membership` (`cooperative_id`, `farmer_id`),
    INDEX `idx_cooperative` (`cooperative_id`),
    INDEX `idx_farmer` (`farmer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 15. AUDIT LOGS & SECURITY
-- ============================================================

CREATE TABLE `audit_logs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED DEFAULT NULL,
    `action` VARCHAR(100) NOT NULL COMMENT 'create, update, delete, login, logout, etc.',
    `entity_type` VARCHAR(50) NOT NULL COMMENT 'user, farmer, product, order, etc.',
    `entity_id` INT UNSIGNED DEFAULT NULL,
    `old_values` JSON DEFAULT NULL,
    `new_values` JSON DEFAULT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `user_agent` TEXT,
    `description` TEXT,
    `severity` ENUM('info', 'warning', 'critical') DEFAULT 'info',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_user` (`user_id`),
    INDEX `idx_action` (`action`),
    INDEX `idx_entity` (`entity_type`, `entity_id`),
    INDEX `idx_severity` (`severity`),
    INDEX `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- VIEWS FOR REPORTING
-- ============================================================

CREATE VIEW `vw_user_roles` AS
SELECT 
    u.id,
    u.email,
    u.phone,
    CONCAT(u.first_name, ' ', u.last_name) AS full_name,
    r.name AS role_name,
    r.display_name AS role_display,
    u.status,
    u.email_verified,
    u.phone_verified,
    u.created_at,
    u.last_login
FROM users u
JOIN roles r ON u.role_id = r.id
WHERE u.deleted_at IS NULL;

CREATE VIEW `vw_farmer_details` AS
SELECT 
    f.id,
    f.farmer_code,
    f.farmer_type,
    CONCAT(u.first_name, ' ', u.last_name) AS farmer_name,
    u.phone,
    u.email,
    f.years_of_experience,
    f.primary_crops,
    f.primary_livestock,
    f.verification_status,
    f.rating,
    f.sms_subscribed,
    f.whatsapp_subscribed,
    f.created_at,
    (SELECT COUNT(*) FROM farms WHERE farmer_id = f.id) AS farm_count,
    (SELECT COUNT(*) FROM products WHERE seller_id = u.id AND status = 'available') AS active_listings
FROM farmers f
JOIN users u ON f.user_id = u.id
WHERE u.deleted_at IS NULL;

CREATE VIEW `vw_product_details` AS
SELECT 
    p.*,
    CONCAT(u.first_name, ' ', u.last_name) AS seller_name,
    u.phone AS seller_phone,
    pc.name AS category_name,
    (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = TRUE LIMIT 1) AS primary_image
FROM products p
JOIN users u ON p.seller_id = u.id
JOIN product_categories pc ON p.category_id = pc.id;

CREATE VIEW `vw_order_details` AS
SELECT 
    o.*,
    CONCAT(b.first_name, ' ', b.last_name) AS buyer_name,
    CONCAT(s.first_name, ' ', s.last_name) AS seller_name,
    (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) AS item_count
FROM orders o
JOIN users b ON o.buyer_id = b.id
JOIN users s ON o.seller_id = s.id;

CREATE VIEW `vw_expert_directory` AS
SELECT 
    ep.*,
    CONCAT(u.first_name, ' ', u.last_name) AS expert_name,
    u.email,
    u.phone,
    u.avatar,
    r.display_name AS role_name
FROM expert_profiles ep
JOIN users u ON ep.user_id = u.id
JOIN roles r ON u.role_id = r.id
WHERE ep.status = 'active';

-- ============================================================
-- STORED PROCEDURES
-- ============================================================

DELIMITER //

CREATE PROCEDURE `sp_get_dashboard_stats`()
BEGIN
    SELECT 
        (SELECT COUNT(*) FROM users WHERE deleted_at IS NULL) AS total_users,
        (SELECT COUNT(*) FROM farmers) AS total_farmers,
        (SELECT COUNT(*) FROM buyers) AS total_buyers,
        (SELECT COUNT(*) FROM expert_profiles WHERE status = 'active') AS active_experts,
        (SELECT COUNT(*) FROM products WHERE status = 'available') AS active_products,
        (SELECT COUNT(*) FROM orders WHERE status IN ('confirmed', 'processing', 'paid')) AS active_orders,
        (SELECT COUNT(*) FROM subscriptions WHERE status = 'active') AS active_subscriptions,
        (SELECT COALESCE(SUM(amount), 0) FROM payment_transactions WHERE status = 'completed' AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)) AS revenue_30d,
        (SELECT COUNT(*) FROM sms_logs WHERE status = 'sent' AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)) AS sms_sent_30d,
        (SELECT COUNT(*) FROM content_articles WHERE status = 'published') AS total_articles;
END //

CREATE PROCEDURE `sp_get_farmer_stats`(IN farmer_id INT)
BEGIN
    DECLARE uid INT;
    SELECT user_id INTO uid FROM farmers WHERE id = farmer_id;
    
    SELECT 
        (SELECT COUNT(*) FROM farms WHERE farmer_id = farmer_id) AS farm_count,
        (SELECT COUNT(*) FROM crops WHERE farm_id IN (SELECT id FROM farms WHERE farmer_id = farmer_id)) AS crop_count,
        (SELECT COUNT(*) FROM livestock WHERE farm_id IN (SELECT id FROM farms WHERE farmer_id = farmer_id)) AS livestock_count,
        (SELECT COUNT(*) FROM products WHERE seller_id = uid) AS product_listings,
        (SELECT COUNT(*) FROM orders WHERE seller_id = uid AND status = 'completed') AS total_sales,
        (SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE seller_id = uid AND status = 'completed') AS total_revenue,
        (SELECT COUNT(*) FROM expert_questions WHERE asked_by = uid) AS questions_asked,
        (SELECT COUNT(*) FROM expert_consultations WHERE farmer_id = uid AND status = 'completed') AS consultations_completed;
END //

DELIMITER ;

-- ============================================================
-- TRIGGERS
-- ============================================================

DELIMITER //

CREATE TRIGGER `trg_user_audit_insert` 
AFTER INSERT ON `users`
FOR EACH ROW
BEGIN
    INSERT INTO audit_logs (user_id, action, entity_type, entity_id, new_values, description)
    VALUES (NEW.id, 'create', 'user', NEW.id, 
            JSON_OBJECT('email', NEW.email, 'role_id', NEW.role_id, 'status', NEW.status),
            CONCAT('New user created: ', NEW.email));
END //

CREATE TRIGGER `trg_user_audit_update`
AFTER UPDATE ON `users`
FOR EACH ROW
BEGIN
    IF OLD.status != NEW.status THEN
        INSERT INTO audit_logs (user_id, action, entity_type, entity_id, old_values, new_values, description)
        VALUES (NEW.id, 'status_change', 'user', NEW.id,
                JSON_OBJECT('status', OLD.status),
                JSON_OBJECT('status', NEW.status),
                CONCAT('User status changed from ', OLD.status, ' to ', NEW.status));
    END IF;
    
    IF OLD.last_login IS NULL AND NEW.last_login IS NOT NULL THEN
        INSERT INTO audit_logs (user_id, action, entity_type, entity_id, description, ip_address)
        VALUES (NEW.id, 'login', 'user', NEW.id, 'User logged in', NEW.login_ip);
    END IF;
END //

CREATE TRIGGER `trg_order_status_update`
AFTER UPDATE ON `orders`
FOR EACH ROW
BEGIN
    IF OLD.status != NEW.status THEN
        INSERT INTO notifications (user_id, type, title, message, action_url)
        VALUES (
            NEW.buyer_id, 
            'order', 
            CONCAT('Order #', NEW.order_number, ' updated'),
            CONCAT('Your order status has been updated to: ', NEW.status),
            CONCAT('/marketplace/orders/', NEW.id)
        );
        
        INSERT INTO notifications (user_id, type, title, message, action_url)
        VALUES (
            NEW.seller_id,
            'order',
            CONCAT('Order #', NEW.order_number, ' updated'),
            CONCAT('Order status changed to: ', NEW.status),
            CONCAT('/marketplace/orders/', NEW.id)
        );
    END IF;
END //

DELIMITER ;

-- ============================================================
-- DATABASE CONFIGURATION
-- ============================================================

-- Enable event scheduler for automated tasks
SET GLOBAL event_scheduler = ON;

-- Create events for maintenance
DELIMITER //

CREATE EVENT `evt_cleanup_old_sessions`
ON SCHEDULE EVERY 1 HOUR
DO
BEGIN
    DELETE FROM user_sessions WHERE expires_at < NOW();
END //

CREATE EVENT `evt_cleanup_expired_otps`
ON SCHEDULE EVERY 30 MINUTE
DO
BEGIN
    DELETE FROM otp_verifications WHERE expires_at < NOW() AND verified = FALSE;
END //

CREATE EVENT `evt_mark_expired_subscriptions`
ON SCHEDULE EVERY 1 DAY
DO
BEGIN
    UPDATE subscriptions 
    SET status = 'expired' 
    WHERE end_date < CURDATE() 
    AND status = 'active' 
    AND auto_renew = FALSE;
END //

CREATE EVENT `evt_cleanup_old_notifications`
ON SCHEDULE EVERY 1 WEEK
DO
BEGIN
    DELETE FROM notifications WHERE created_at < DATE_SUB(NOW(), INTERVAL 6 MONTH) AND is_read = TRUE;
END //

DELIMITER ;