# Uganda Agricultural Enhancement Platform (UAEP)

## System Overview

A comprehensive, multi-channel Agricultural Enhancement Management System designed specifically for Uganda. The platform bridges the agricultural information gap by providing knowledge, weather updates, market information, expert consultations, and direct farmer-buyer connections through web, SMS, and WhatsApp channels.

**Version:** 1.0.0  
**License:** Proprietary  
**Target Users:** Small-scale farmers, commercial farmers, buyers, agricultural experts, cooperative administrators, and system administrators.

---

## Table of Contents

1. [System Architecture](#system-architecture)
2. [Technology Stack](#technology-stack)
3. [Database Design](#database-design)
4. [User Roles & Permissions](#user-roles--permissions)
5. [Module Breakdown](#module-breakdown)
6. [API Documentation](#api-documentation)
7. [Installation Guide](#installation-guide)
8. [Configuration](#configuration)
9. [Security Features](#security-features)
10. [Development Roadmap](#development-roadmap)

---

## System Architecture

```
UAEP Architecture
==================
                    +------------------+
                    |   Web Browser    |
                    | (SPA - HTML/CSS/ |
                    |    Tailwind/JS)  |
                    +--------+---------+
                             |
                    +--------v---------+
                    |   Apache/Nginx   |
                    |   (.htaccess)    |
                    +--------+---------+
                             |
          +------------------+------------------+
          |                                     |
+---------v---------+                +---------v---------+
|   /api/*          |                |   /* (non-api)    |
|   PHP 8+ Backend  |                |   index.html      |
|   RESTful API     |                |   (SPA Router)    |
+---------+---------+                +-------------------+
          |
+---------v---------+
|   MySQL 8.0+      |
|   Database        |
|   (30+ tables)    |
+-------------------+
```

### Architecture Pattern: MVC (Model-View-Controller)

- **Models:** Data layer with PDO for database interaction
- **Views:** Frontend SPA with HTML5, Tailwind CSS, vanilla JS
- **Controllers:** API endpoints handling business logic
- **Middleware:** Authentication, authorization, rate limiting

---

## Technology Stack

### Frontend
| Technology | Purpose |
|------------|---------|
| HTML5 | Semantic markup, semantic structure |
| CSS3 + Tailwind CSS | Utility-first responsive styling |
| JavaScript (ES6+) | SPA functionality, routing, state management |
| Font Awesome 6 | Icons |
| Inter Font | Typography |

### Backend
| Technology | Purpose |
|------------|---------|
| PHP 8+ | Server-side logic |
| MySQL 8.0+ | Relational database |
| PDO | Database abstraction |
| JWT | Token-based authentication |

### External Integrations (Mock/Simulated)
| Service | Purpose |
|---------|---------|
| Africa's Talking / Twilio | SMS gateway |
| WhatsApp Business API | WhatsApp bot |
| MTN/Airtel Mobile Money | Payments |
| OpenWeatherMap | Weather data |
| SMTP | Email notifications |

---

## Database Design

### Core Tables (30+)

#### Authentication & Users
- `roles` - User role definitions (10 roles)
- `permissions` - Granular permission system (30+ permissions)
- `role_permissions` - Role-permission mapping
- `users` - Core user accounts with security features
- `user_profiles` - Extended user profile information
- `user_sessions` - Active session tracking
- `password_resets` - Password reset tokens
- `otp_verifications` - Phone verification OTPs

#### Farmer Management
- `farmers` - Farmer-specific data and verification
- `farmer_verifications` - Document verification records
- `farms` - Farm locations and details
- `farm_images` - Farm photo gallery
- `crops` - Crop planting and harvest tracking
- `livestock` - Livestock inventory and health

#### Expert System
- `expert_profiles` - Expert qualifications and availability
- `expert_specializations` - Detailed specializations
- `expert_questions` - Q&A from farmers
- `question_answers` - Expert responses
- `expert_consultations` - Scheduled consultations
- `expert_reviews` - Rating and feedback system

#### Content Management
- `content_categories` - Hierarchical article categories
- `tags` - Article tags
- `content_articles` - Articles, guides, tutorials
- `article_tags` - Article-tag relationships
- `media_library` - Shared media repository

#### Marketplace
- `product_categories` - Product classifications
- `products` - Product listings with search
- `product_images` - Product photos
- `product_reviews` - Buyer reviews
- `orders` - Order management
- `order_items` - Order line items
- `buyer_requests` - Buyer procurement requests

#### Communication
- `conversations` - Message threads
- `messages` - Individual messages
- `notifications` - System notifications
- `sms_logs` - SMS delivery tracking
- `sms_templates` - Reusable SMS templates
- `sms_subscriptions` - SMS opt-in management
- `whatsapp_logs` - WhatsApp message history
- `whatsapp_sessions` - WhatsApp bot sessions
- `whatsapp_templates` - WhatsApp message templates

#### Weather
- `weather_locations` - Monitored locations
- `weather_forecasts` - Daily/weekly forecasts
- `weather_alerts` - Severe weather warnings

#### Subscriptions & Payments
- `subscription_plans` - Available pricing tiers
- `subscriptions` - User subscriptions
- `subscription_payments` - Subscription billing
- `payment_transactions` - All financial transactions

#### Cooperatives
- `cooperatives` - Cooperative organizations
- `cooperative_members` - Membership records

#### Audit & Security
- `audit_logs` - Complete audit trail

### Database Features
- **Views:** vw_user_roles, vw_farmer_details, vw_product_details, vw_order_details, vw_expert_directory
- **Stored Procedures:** sp_get_dashboard_stats, sp_get_farmer_stats
- **Triggers:** Auto-audit logging, notification creation
- **Events:** Session cleanup, OTP expiry, subscription renewal
- **Indexes:** Optimized for common query patterns
- **Fulltext Search:** Articles and products
- **Spatial Data:** GPS coordinates for farms

---

## User Roles & Permissions

| Role | Level | Key Capabilities |
|------|-------|-----------------|
| **Super Administrator** | 100 | Full system control |
| **Administrator** | 90 | User management, system config |
| **Agricultural Expert** | 70 | Answer questions, consultations |
| **Content Manager** | 60 | Publish articles, manage content |
| **Customer Support** | 50 | Handle tickets, send SMS |
| **Cooperative Admin** | 40 | Manage cooperative members |
| **Commercial Farmer** | 30 | Unlimited listings, analytics |
| **Farmer** | 20 | List products, ask questions |
| **Buyer** | 15 | Purchase products, contact farmers |
| **Guest** | 5 | Browse only |

### Permission System (RBAC)
30+ granular permissions organized by module:
- users.view, users.create, users.edit, users.delete
- farmers.view, farmers.create, farmers.verify
- products.view, products.create, products.edit
- articles.view, articles.create, articles.publish
- sms.send, sms.manage
- And more...

---

## Module Breakdown

### Module 1: Authentication & User Management
- Registration with email/phone
- JWT-based authentication with refresh tokens
- Password reset via email
- Phone verification with OTP (6-digit)
- Role-based access control (RBAC)
- Account lockout after 5 failed attempts
- Session management and tracking
- Profile management with extended fields

### Module 2: Farmer Management
- Farmer registration with unique codes (FRM-YYYY-XXXXX)
- Complete profile: experience, crops, livestock
- Farm registration with GPS coordinates
- Crop tracking: planting to harvest
- Livestock inventory and health records
- Multi-farm support
- Verification workflow with document upload

### Module 3: Agricultural Knowledge Center
- Categorized articles and guides
- Full-text search functionality
- Featured content highlighting
- Related articles suggestions
- Reading time estimation
- Category hierarchy with subcategories
- View counting and analytics

### Module 4: Weather Information
- 14 locations across Uganda
- Daily forecasts with farming advisories
- Weekly extended forecasts
- Weather alerts (drought, flood, storms)
- Severity classification
- Agricultural recommendations

### Module 5: Marketplace
- Product listings with photos
- Category-based browsing
- Price negotiation support
- Quality grading system
- Search and filtering
- Order management workflow
- Buyer request system
- Review and rating system

### Module 6: Buyer Management
- Buyer profiles and verification
- Purchase request system
- Order history and tracking
- Direct farmer messaging
- Contract management

### Module 7: Expert System
- Expert directory with search
- Specialization categorization
- Q&A forum (public/private)
- Consultation booking
- Video/chat/phone/in-person options
- Rating and review system
- Knowledge base integration

### Module 8: SMS Management
- Bulk SMS sending
- Template management
- Delivery tracking
- Subscription-based alerts
- Scheduled messaging
- Usage analytics

### Module 9: WhatsApp Integration
- Bot-based interactions
- Session management
- Template messages
- Knowledge base search via chat
- Broadcast capabilities
- Media sharing support

### Module 10: Notifications
- Multi-channel delivery (web, email, SMS, push)
- Unread count badges
- Mark as read functionality
- Notification preferences

### Module 11: Reports & Analytics
- Dashboard with KPI widgets
- User registration trends
- Revenue analytics
- SMS delivery reports
- Marketplace activity
- Export capabilities

### Module 12: Subscription Management
- Three-tier plans (Basic, Premium, Commercial)
- Mobile Money payments
- Automatic renewal
- Trial periods
- Billing history

### Module 13: Content Management
- Hierarchical categories
- Article CRUD operations
- Publishing workflow (draft → published)
- Media library
- SEO-friendly slugs

### Module 14: Admin Dashboard
- Real-time statistics
- Activity feed
- Chart visualizations
- Recent registrations
- Quick action shortcuts

---

## API Documentation

### Authentication Endpoints
| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | /api/auth/register | Register new user |
| POST | /api/auth/login | Login and get token |
| POST | /api/auth/logout | Invalidate session |
| POST | /api/auth/refresh | Refresh JWT token |
| POST | /api/auth/forgot-password | Request password reset |
| POST | /api/auth/reset-password | Reset with token |
| POST | /api/auth/verify-phone | Verify phone OTP |
| GET | /api/auth/me | Get current user |

### Farmer Endpoints
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | /api/farmers | List farmers |
| GET | /api/farmers/:id | Get farmer details |
| POST | /api/farmers | Register farmer |
| PUT | /api/farmers/:id | Update farmer |
| POST | /api/farmers/verify | Verify farmer |
| GET | /api/farms | List farms |
| GET | /api/farms/farmer/:id | Get farmer's farms |

### Marketplace Endpoints
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | /api/products | List products |
| GET | /api/products/:id | Product detail |
| POST | /api/products | Create listing |
| PUT | /api/products/:id | Update listing |
| DELETE | /api/products/:id | Delete listing |
| GET | /api/orders | List orders |
| POST | /api/orders | Place order |

### Expert Endpoints
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | /api/experts | List experts |
| GET | /api/experts/:id | Expert profile |
| GET | /api/questions | List questions |
| POST | /api/questions | Ask question |
| POST | /api/questions/:id/answers | Submit answer |

### Weather Endpoints
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | /api/weather/locations | Get locations |
| GET | /api/weather/forecast/:id | Get forecast |
| GET | /api/weather/current | Current weather |
| GET | /api/weather/alerts | Active alerts |

### Content Endpoints
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | /api/articles | List articles |
| GET | /api/articles/:slug | Article by slug |
| GET | /api/categories | List categories |

### Additional Endpoints
- **Notifications:** /api/notifications, /api/notifications/unread-count
- **Messages:** /api/conversations, /api/conversations/:id/messages
- **SMS:** /api/sms/send, /api/sms/logs, /api/sms/templates
- **Subscription:** /api/subscription/plans, /api/subscription/subscribe
- **Payments:** /api/payments, /api/payments/initiate
- **Reports:** /api/reports/farmers, /api/reports/marketplace, /api/reports/revenue
- **Dashboard:** /api/dashboard/stats, /api/dashboard/charts

---

## Installation Guide

### Prerequisites
- PHP 8.0 or higher
- MySQL 8.0 or higher
- Apache 2.4+ with mod_rewrite
- Composer (optional, for autoloading)
- 512MB RAM minimum
- 1GB storage minimum

### Step 1: Clone/Download
```bash
cd /var/www/html
git clone <repository-url> uganda-agriculture
cd uganda-agriculture
```

### Step 2: Database Setup
```bash
mysql -u root -p
CREATE DATABASE uganda_agriculture CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
EXIT;
mysql -u root -p uganda_agriculture < database/schema.sql
mysql -u root -p uganda_agriculture < database/seed_data.sql
```

### Step 3: Configuration
```bash
cp .env.example .env
# Edit .env with your database credentials and API keys
```

### Step 4: Permissions
```bash
chmod 755 -R public/uploads
chmod 644 public/.htaccess
chown -R www-data:www-data .
```

### Step 5: Web Server Configuration

#### Apache Virtual Host
```apache
<VirtualHost *:80>
    ServerName agriculture.local
    DocumentRoot /var/www/html/uganda-agriculture/public
    
    <Directory /var/www/html/uganda-agriculture/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

#### Enable required modules
```bash
sudo a2enmod rewrite headers deflate expires
sudo systemctl restart apache2
```

### Step 6: Access the Application
- Web Application: http://your-domain.com
- API Base: http://your-domain.com/api/
- Demo Login: See .env.example for credentials

---

## Configuration

### Environment Variables

| Variable | Description | Default |
|----------|-------------|---------|
| APP_ENV | Environment mode | development |
| APP_DEBUG | Show debug info | true |
| DB_HOST | Database host | localhost |
| DB_NAME | Database name | uganda_agriculture |
| DB_USER | Database username | root |
| DB_PASS | Database password | (empty) |
| JWT_SECRET | JWT signing key | (required) |
| SMS_PROVIDER | SMS gateway | mock |
| PAYMENT_PROVIDER | Payment gateway | mock |
| WEATHER_API_KEY | OpenWeather key | (optional) |

### Feature Flags

All features can be toggled in the configuration:
- SMS notifications
- WhatsApp integration
- Weather alerts
- Marketplace
- Expert consultations
- Subscription plans
- Dark mode
- Multi-language (prepared)
- Offline mode (prepared)

---

## Security Features

### Authentication & Authorization
- JWT tokens with expiration
- Bcrypt password hashing (cost 10)
- Account lockout after 5 failed attempts
- Rate limiting on login endpoints
- Role-based access control (RBAC)
- Permission-based access control

### Data Protection
- Prepared statements (PDO) - SQL injection prevention
- XSS protection via output escaping
- CSRF token validation
- Input sanitization and validation
- Password strength requirements

### Audit & Compliance
- Complete audit trail (audit_logs table)
- User action tracking
- IP address logging
- Session management
- Soft deletes for data integrity

### Infrastructure
- CORS configuration
- Security headers (XSS, clickjacking protection)
- GZIP compression
- Browser caching
- Directory browsing disabled
- Sensitive file protection

---

## Development Roadmap

### Phase 1: Core Platform (Complete)
- [x] Authentication & User Management
- [x] Dashboard & Analytics
- [x] Profile Management
- [x] Dark Mode Support
- [x] Responsive Design

### Phase 2: Farmer Tools (Complete)
- [x] Farmer Registration & Profiles
- [x] Farm Management
- [x] Crop Tracking
- [x] Livestock Management
- [x] Farmer Verification

### Phase 3: Knowledge & Expertise (Complete)
- [x] Content Management System
- [x] Expert Directory
- [x] Q&A Forum
- [x] Consultation Booking
- [x] Article Search

### Phase 4: Commerce (Complete)
- [x] Product Listings
- [x] Order Management
- [x] Buyer Management
- [x] Review System
- [x] Category Browsing

### Phase 5: Communication (Complete - Mock)
- [x] SMS Management Framework
- [x] WhatsApp Integration Framework
- [x] Notification System
- [x] Messaging System
- [x] Template Management

### Phase 6: Business Operations (Complete)
- [x] Subscription Plans
- [x] Payment Integration Framework
- [x] Reporting & Analytics
- [x] Audit Logging
- [x] Weather Integration

### Future Enhancements
- [ ] Mobile App (PWA)
- [ ] Offline Mode with Service Workers
- [ ] Multi-language Support (Swahili, Luganda)
- [ ] AI-powered Crop Disease Detection
- [ ] Drone Integration for Farm Monitoring
- [ ] Blockchain for Supply Chain Tracking
- [ ] IoT Sensor Integration
- [ ] Advanced Analytics with ML
- [ ] USSD Integration for Feature Phones
- [ ] Radio Integration for Remote Areas

---

## File Structure

```
uganda_agricultural_platform/
├── public/                     # Web root
│   ├── index.html             # SPA entry point
│   ├── api/                   # API entry point
│   │   └── index.php         # API router
│   ├── assets/               # Static assets
│   │   ├── css/              # Stylesheets
│   │   └── js/               # JavaScript
│   │       └── app.js        # Main application
│   └── uploads/              # User uploads
│
├── app/                       # Application code
│   ├── config/               # Configuration
│   │   ├── config.php       # Main config
│   │   └── Database.php     # Database class
│   ├── controllers/          # API Controllers
│   │   ├── AuthController.php
│   │   ├── DashboardController.php
│   │   ├── FarmerController.php
│   │   ├── MarketplaceController.php
│   │   ├── ExpertController.php
│   │   ├── WeatherController.php
│   │   └── ...
│   ├── models/               # Data Models
│   │   ├── BaseModel.php
│   │   ├── UserModel.php
│   │   ├── FarmerModel.php
│   │   └── ...
│   ├── middleware/           # Middleware
│   │   └── AuthMiddleware.php
│   ├── helpers/              # Helper classes
│   │   ├── JwtHelper.php
│   │   ├── ResponseHelper.php
│   │   └── ValidationHelper.php
│   └── views/                # View templates
│
├── database/                  # Database files
│   ├── schema.sql            # Full schema
│   └── seed_data.sql         # Sample data
│
├── storage/                   # Storage
│   ├── logs/                 # Application logs
│   └── cache/                # Cached data
│
├── .env.example              # Environment template
├── .htaccess                 # Apache config
└── README.md                 # This file
```

---

## Support & Contact

For technical support, feature requests, or partnership inquiries:

- **Ministry of Agriculture, Animal Industry and Fisheries (MAAIF)**
- **Email:** info@agriculture.go.ug
- **Phone:** +256 414 320 002
- **Address:** Embassy House, Parliament Avenue, Kampala, Uganda

---

*Built with pride for Ugandan farmers.*
*Empowering agriculture through technology.*