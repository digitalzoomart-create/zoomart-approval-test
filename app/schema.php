<?php
/** Database tables (MySQL 5.6+ / MariaDB 10+). Used by install.php. */
return array(
"CREATE TABLE IF NOT EXISTS departments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  manager_id INT UNSIGNED NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  UNIQUE KEY uq_departments_name (name),
  KEY ix_departments_manager (manager_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"CREATE TABLE IF NOT EXISTS categories (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  description VARCHAR(255) NOT NULL DEFAULT '',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(150) NOT NULL,
  password VARCHAR(255) NOT NULL,
  first_name VARCHAR(150) NOT NULL DEFAULT '',
  last_name VARCHAR(150) NOT NULL DEFAULT '',
  email VARCHAR(254) NOT NULL DEFAULT '',
  phone VARCHAR(32) NOT NULL DEFAULT '',
  role VARCHAR(32) NOT NULL DEFAULT 'Employee',
  department_id INT UNSIGNED NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  is_superuser TINYINT(1) NOT NULL DEFAULT 0,
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  last_login DATETIME NULL,
  created_at DATETIME NOT NULL,
  UNIQUE KEY uq_users_username (username),
  KEY ix_users_department (department_id),
  KEY ix_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"CREATE TABLE IF NOT EXISTS requests (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  request_number VARCHAR(20) NOT NULL,
  title VARCHAR(200) NOT NULL,
  description TEXT NOT NULL,
  requester_id INT UNSIGNED NOT NULL,
  department_id INT UNSIGNED NULL,
  category_id INT UNSIGNED NOT NULL,
  request_type VARCHAR(32) NOT NULL DEFAULT 'PURCHASE',
  priority VARCHAR(10) NOT NULL DEFAULT 'MEDIUM',
  estimated_cost DECIMAL(12,2) NOT NULL,
  actual_cost DECIMAL(12,2) NULL,
  currency VARCHAR(3) NOT NULL DEFAULT 'GEL',
  quantity INT UNSIGNED NOT NULL DEFAULT 1,
  vendor_name VARCHAR(200) NOT NULL DEFAULT '',
  vendor_url VARCHAR(500) NOT NULL DEFAULT '',
  product_url VARCHAR(500) NOT NULL DEFAULT '',
  required_by_date DATE NULL,
  business_justification TEXT NOT NULL,
  notes TEXT NULL,
  is_confidential TINYINT(1) NOT NULL DEFAULT 0,
  status VARCHAR(32) NOT NULL DEFAULT 'DRAFT',
  current_approver_id INT UNSIGNED NULL,
  current_approver_role VARCHAR(32) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  submitted_at DATETIME NULL,
  UNIQUE KEY uq_requests_number (request_number),
  KEY ix_requests_requester (requester_id),
  KEY ix_requests_department (department_id),
  KEY ix_requests_status (status),
  KEY ix_requests_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"CREATE TABLE IF NOT EXISTS request_approvals (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  request_id INT UNSIGNED NOT NULL,
  step_order INT UNSIGNED NOT NULL,
  approver_role VARCHAR(32) NOT NULL,
  assigned_to_id INT UNSIGNED NULL,
  decision VARCHAR(16) NOT NULL DEFAULT 'NOT_STARTED',
  comment TEXT NULL,
  decided_by_id INT UNSIGNED NULL,
  decided_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  KEY ix_ra_request (request_id),
  KEY ix_ra_assigned (assigned_to_id),
  KEY ix_ra_decision (decision)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"CREATE TABLE IF NOT EXISTS request_comments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  request_id INT UNSIGNED NOT NULL,
  author_id INT UNSIGNED NOT NULL,
  message TEXT NOT NULL,
  created_at DATETIME NOT NULL,
  KEY ix_rc_request (request_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"CREATE TABLE IF NOT EXISTS request_attachments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  request_id INT UNSIGNED NOT NULL,
  stored_name VARCHAR(255) NOT NULL DEFAULT '',
  original_filename VARCHAR(255) NOT NULL,
  content_type VARCHAR(100) NOT NULL DEFAULT '',
  file_size INT UNSIGNED NOT NULL DEFAULT 0,
  uploaded_by_id INT UNSIGNED NOT NULL,
  uploaded_at DATETIME NOT NULL,
  KEY ix_att_request (request_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"CREATE TABLE IF NOT EXISTS payment_details (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  request_id INT UNSIGNED NOT NULL,
  actual_amount DECIMAL(12,2) NULL,
  invoice_number VARCHAR(100) NOT NULL DEFAULT '',
  payment_date DATE NULL,
  recorded_by_id INT UNSIGNED NOT NULL,
  notes TEXT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uq_payment_request (request_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"CREATE TABLE IF NOT EXISTS login_attempts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(150) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  attempted_at DATETIME NOT NULL,
  KEY ix_la_user (username, attempted_at),
  KEY ix_la_ip (ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
);
