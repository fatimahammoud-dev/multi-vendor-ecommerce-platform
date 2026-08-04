<div align="center">

# 🛒 Multi-Vendor E-Commerce Platform

### Full-Stack E-Commerce Management System

**Internship Project — SIGMA SMART TECH**

A complete role-based e-commerce platform connecting **Administrators, Companies, and Customers** through product management, inventory, ordering, shipping, analytics, reviews, and approval workflows.

<br>

[![Live Website](https://img.shields.io/badge/🌐_LIVE_WEBSITE-Visit_Platform-2563EB?style=for-the-badge)](https://sigmasmarttech.com/ecommerce/index.php)
![PHP](https://img.shields.io/badge/PHP-8+-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-Database-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-ES6-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)
![Responsive](https://img.shields.io/badge/Responsive-Desktop%20%7C%20Tablet%20%7C%20Mobile-16A34A?style=for-the-badge)

</div>

---

## 📌 Table of Contents

- [Project Overview](#-project-overview)
- [Live Website](#-live-website)
- [Platform Roles](#-platform-roles)
- [Core Features](#-core-features)
- [Platform Workflow](#-platform-workflow)
- [Screenshots](#-screenshots)
  - [Marketplace](#-marketplace)
  - [Authentication](#-authentication)
  - [Customer Experience](#-customer-experience)
  - [Company Portal](#-company-portal)
  - [Admin Portal](#-admin-portal)
  - [Analytics & Inventory](#-analytics--inventory)
- [Shipping System](#-shipping-system)
- [Technology Stack](#-technology-stack)
- [Database](#-database)
- [Project Structure](#-project-structure)
- [Security](#-security)
- [Responsive Design](#-responsive-design)
- [Experimental AI Assistant](#-experimental-ai-assistant)
- [Local Installation](#-local-installation)
- [Email Configuration](#-email-configuration)
- [Project Status](#-project-status)
- [Internship Context](#-internship-context)
- [Author](#-author)

---

# 📖 Project Overview

The **Multi-Vendor E-Commerce Platform** is a full-stack web application developed during my internship at **SIGMA SMART TECH**.

The platform was designed to support a complete e-commerce ecosystem with three dedicated user experiences:

- **Customers** browse products, search and filter the marketplace, manage their cart, complete checkout, and follow their orders.
- **Companies** manage products, product media, inventory, shipping-related information, and incoming orders.
- **Administrators** supervise the full platform, including companies, users, products, approvals, orders, reviews, inventory, shipping rules, commissions, and analytics.

The project focuses on practical full-stack development, structured database-driven workflows, role-based access control, responsive interfaces, and realistic marketplace operations.

---

# 🌐 Live Website

The deployed platform is available online:

### ➜ [Visit the Live E-Commerce Platform](https://sigmasmarttech.com/ecommerce/index.php)

> The live deployment mainly demonstrates the public/customer-facing experience.  
> Administrative and company areas are protected by authentication and are demonstrated through the screenshots below.

---

# 👥 Platform Roles

| Role | Responsibility |
|---|---|
| 👑 **Admin** | Controls and monitors the complete platform |
| 🏢 **Company** | Manages products, inventory, and orders |
| 🛍️ **Customer** | Browses products and completes purchases |

Each role has a separate interface, permission scope, and workflow.

---

# ✨ Core Features

## 👑 Administrator

The Admin portal acts as the central management layer of the platform.

- Dashboard with key platform statistics
- Company registration review and approval
- User and customer management
- Product approval workflow
- Product edit approval
- Product inventory monitoring
- Order management
- Review moderation
- Commission management
- Shipping rules configuration
- Product view analytics
- Website analytics
- Platform activity monitoring

## 🏢 Company

Approved companies receive a dedicated management environment.

- Company dashboard
- Add new products
- Edit product details
- Product media management
- Product status tracking
- Inventory and stock monitoring
- Order management
- Shipping calculations
- Company-specific activity statistics

## 🛍️ Customer

Customers interact with the marketplace through the public shopping experience.

- Browse available products
- Search products
- Filter by category
- View product details
- Add items to cart
- Update quantities
- Review cart totals
- Checkout
- Shipping calculation
- Place orders
- View order history
- Customer authentication

---

# 🔄 Platform Workflow

The system follows a structured multi-vendor workflow:

```text
Company Registration
        ↓
Admin Review & Approval
        ↓
Company Dashboard Access
        ↓
Product Submission
        ↓
Admin Product Review
        ↓
Product Approval
        ↓
Product Published in Marketplace
        ↓
Customer Browsing
        ↓
Shopping Cart
        ↓
Checkout
        ↓
Shipping Calculation
        ↓
Order Placement
        ↓
Company Order Processing
        ↓
Admin Monitoring & Analytics
```

This workflow keeps responsibilities separated while maintaining centralized administrative control.

---

# 📸 Screenshots

> Screenshots are stored in `docs/image/`.

## 🏠 Marketplace

The public homepage introduces the marketplace and gives users direct access to products, categories, authentication, and shopping features.

![Marketplace Homepage](docs/image/index.png)

---

## 🔐 Authentication

The platform provides dedicated authentication flows for customers, companies, and administrators.

![Login Interface](docs/image/login.png)

---

## 🛍️ Customer Experience

### Product Marketplace

Customers can browse available products, search the catalog, and filter products by category.

![Customer Shop](docs/image/customrpage.png)

### Shopping Cart

The shopping cart allows customers to review and manage selected products before checkout.

![Shopping Cart](docs/image/mycart.png)

The cart dynamically displays:

- Product information
- Unit price
- Quantity
- Item subtotal
- Cart total
- Checkout access

---

## 🏢 Company Portal

Companies receive a dedicated dashboard for managing marketplace activity.

![Company Dashboard](docs/image/company.png)

The Company Dashboard provides quick visibility into:

- Total products
- Pending products
- Approved products
- Total orders
- Pending orders
- Processing orders
- Product status overview
- Recent activity

This allows each company to manage its own operations independently.

---

## 👑 Admin Portal

The Administrator Dashboard provides a high-level view of the marketplace.

![Admin Dashboard](docs/image/admin.png)

Administrators can access and manage:

- Users
- Companies
- Products
- Product approvals
- Orders
- Inventory
- Reviews
- Commissions
- Shipping
- Analytics

The dashboard acts as the main control center of the system.

---

## 📊 Analytics & Inventory

The platform includes dedicated analytics interfaces for monitoring marketplace activity and product performance.

![Admin Analytics](docs/image/analysis.png)

Analytics include information such as:

- Product views
- User activity
- Most viewed products
- Registered-user activity
- Guest activity
- Recent views
- Inventory-oriented operational visibility

Responsive layouts preserve readability on smaller devices by stacking analytics sections and allowing tables to scroll horizontally where necessary.

---

# 🚚 Shipping System

The platform includes configurable shipping logic integrated into the marketplace workflow.

Shipping-related data can include:

- Country
- City
- Shipping method
- Product weight
- Quantity
- CBM calculation
- Delivery fees
- Shipping rules

Shipping logic connects customer checkout with company and administrative workflows, allowing more realistic order handling across different destinations and delivery conditions.

---

# 🧰 Technology Stack

## Backend

![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)

**PHP** is used for:

- Authentication
- Session handling
- Role authorization
- Product operations
- Order processing
- Database communication
- Shipping calculations
- Analytics
- Administrative operations

## Frontend

![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=for-the-badge&logo=html5&logoColor=white)
![CSS3](https://img.shields.io/badge/CSS3-1572B6?style=for-the-badge&logo=css3&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)
![Bootstrap](https://img.shields.io/badge/Bootstrap-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)

The interface uses responsive layouts and reusable styling components across the customer, company, and administrator environments.

## Database & Development Tools

![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Git](https://img.shields.io/badge/Git-F05032?style=for-the-badge&logo=git&logoColor=white)
![GitHub](https://img.shields.io/badge/GitHub-181717?style=for-the-badge&logo=github&logoColor=white)
![XAMPP](https://img.shields.io/badge/XAMPP-FB7A24?style=for-the-badge&logo=xampp&logoColor=white)

Additional technology:

- **PHPMailer** for password-recovery email delivery
- **Apache / XAMPP** for local development
- **Git / GitHub** for source control and portfolio presentation

---

# 🗄️ Database

The application uses a relational **MySQL** database.

The repository includes:

```text
ecommerce_platform.sql
```

The public SQL file contains the database structure required to run the application locally while excluding private production account information and administrator credentials.

The database covers entities related to:

- Users
- Roles
- Companies
- Products
- Product media
- Product edits
- Categories
- Cart data
- Orders
- Order items
- Reviews
- Shipping rules
- Delivery fees
- Analytics
- Platform settings
- Experimental AI chat data structure

Foreign keys and table relationships maintain consistency between marketplace entities.

---

# 📁 Project Structure

```text
ecommerce/
│
├── admin/          # Administration and platform management
├── company/        # Company dashboard and product management
├── customer/       # Customer shopping experience
├── auth/           # Authentication and password recovery
├── ai/             # Experimental AI shopping assistant
├── assets/         # CSS, JavaScript, images, and media
├── config/         # Database configuration
├── includes/       # Shared interface components
├── uploads/        # Runtime user uploads
├── docs/
│   └── image/      # README screenshots
│
├── index.php
├── product.php
├── About.php
├── contactus.php
├── ecommerce_platform.sql
├── .gitignore
└── README.md
```

---

# 🔐 Security

The platform applies several security practices throughout the application.

## Authentication & Authorization

- Session-based authentication
- Role-based access control
- Protected administrator operations
- Protected company operations

## Database & Application Security

- Prepared database statements
- Password hashing
- Input validation
- Output escaping
- File upload validation
- Password reset token handling
- Role verification for sensitive operations

## Repository Security

Sensitive credentials are intentionally excluded from the public repository.

The public repository does **not** expose:

- Administrator credentials
- Production user accounts
- Gmail App Passwords
- AI API keys
- Private production database information

---

# 📱 Responsive Design

The platform supports:

- Desktop
- Tablet
- Mobile

Responsive behavior includes:

- Adaptive navigation
- Mobile-friendly administrator navigation
- Responsive dashboard cards
- Stacked analytics layouts
- Responsive search controls
- Horizontally scrollable data tables where appropriate
- Mobile-friendly marketplace and cart interfaces

The goal is to preserve functionality and readability without compressing complex administrative data into unusable layouts.

---

# 🤖 Experimental AI Assistant

The repository contains an experimental AI shopping assistant under:

```text
ai/
```

The assistant was explored as an extension of the marketplace for product and shipping-related interactions.

> **Status:** Experimental / Incomplete

The AI assistant is **not part of the currently deployed live website**.

API credentials are intentionally excluded from the repository.

The module remains available in the source code as an experimental feature for future development.

---

# ⚙️ Local Installation

## 1. Clone the Repository

```bash
git clone YOUR_REPOSITORY_URL
```

## 2. Move the Project

Place the project inside:

```text
C:\xampp\htdocs\ecommerce
```

## 3. Start XAMPP

Start:

```text
Apache
MySQL
```

## 4. Import the Database

Open **phpMyAdmin** and import:

```text
ecommerce_platform.sql
```

## 5. Verify Database Configuration

Check:

```text
config/db.php
```

Example local configuration:

```php
$host = "localhost";
$user = "root";
$pass = "";
$db_name = "ecommerce_platform";
```

## 6. Run the Application

Open:

```text
http://localhost/ecommerce/
```

---

# ✉️ Email Configuration

Password recovery is implemented using **PHPMailer**.

SMTP credentials are intentionally excluded from the public repository.

To activate email delivery locally, configure your own SMTP account and application password.

---

# 🚧 Project Status

## Main E-Commerce Platform

**Completed ✅**

Core functionality includes:

- Multi-role authentication
- Company management
- Product management
- Product approval
- Product edit approval
- Inventory
- Shopping cart
- Checkout
- Orders
- Shipping
- Reviews
- Analytics
- Responsive dashboards

## AI Shopping Assistant

**Experimental 🧪**

The AI module remains under development and is not included in the live deployment.

---

# 🎓 Internship Context

This project was developed as part of my internship at **SIGMA SMART TECH**.

The internship provided practical experience in designing and developing a complete database-driven web application involving multiple user roles and interconnected business workflows.

### Key areas strengthened during the project

- Full-stack PHP development
- Relational database design
- MySQL integration
- Role-based access control
- Authentication workflows
- E-commerce architecture
- Product lifecycle management
- Product approval workflows
- Inventory management
- Shipping logic
- Analytics dashboards
- Responsive UI development
- Code organization
- Security-conscious repository preparation
- Git and GitHub project documentation

---
# 🙏 Acknowledgment

Special thanks to **Dr. Mohammad Alwan** for his guidance, technical support, and valuable feedback throughout my internship at **SIGMA SMART TECH** and the development of this project.

---
# 👩‍💻 Author

## Fatimah Hammoud

**Junior Full-Stack Developer**

Interested in building practical web applications and structured backend systems using PHP, Laravel, Python, FastAPI, Vue.js, and MySQL.

### Connect with me

[![GitHub](https://img.shields.io/badge/GitHub-fatimahammoud--dev-181717?style=for-the-badge&logo=github)](https://github.com/fatimahammoud-dev)

[![LinkedIn](https://img.shields.io/badge/LinkedIn-Fatimah_Hammoud-0A66C2?style=for-the-badge&logo=linkedin)](https://www.linkedin.com/in/fatima-hammoud-6219b735a)

[![Email](https://img.shields.io/badge/Email-fatimahammoud517%40icloud.com-EA4335?style=for-the-badge&logo=gmail&logoColor=white)](mailto:fatimahammoud517@icloud.com)

---

<div align="center">

### Developed during the SIGMA SMART TECH Internship

**Building practical software through real-world development experience.**

<br>

[🌐 Live Website](https://sigmasmarttech.com/ecommerce/index.php)
&nbsp; • &nbsp;
[GitHub Profile](https://github.com/fatimahammoud-dev)
&nbsp; • &nbsp;
[LinkedIn](https://www.linkedin.com/in/fatima-hammoud-6219b735a)

</div>
