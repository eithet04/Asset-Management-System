-- Asset Management System final schema (MySQL 8+ / MariaDB)
-- Import into an empty database. In MySQL Workbench, reverse-engineer this
-- script to generate an ER diagram.
-- This represents the final migration state; removed legacy tables are omitted.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE roles (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL,
    description TEXT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY roles_name_unique (name),
    UNIQUE KEY roles_slug_unique (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE departments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(255) NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY departments_code_unique (code),
    UNIQUE KEY departments_name_unique (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE branches (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(255) NOT NULL,
    name VARCHAR(255) NOT NULL,
    address VARCHAR(255) NULL,
    phone VARCHAR(255) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY branches_code_unique (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    role_id BIGINT UNSIGNED NULL,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    email_verified_at TIMESTAMP NULL DEFAULT NULL,
    password VARCHAR(255) NOT NULL,
    must_change_password TINYINT(1) NOT NULL DEFAULT 0,
    remember_token VARCHAR(100) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    profile_photo_path VARCHAR(255) NULL,
    phone VARCHAR(13) NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY users_email_unique (email),
    UNIQUE KEY users_phone_unique (phone),
    KEY users_role_id_foreign (role_id),
    CONSTRAINT users_role_id_foreign
        FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE locations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    branch_id BIGINT UNSIGNED NULL,
    parent_id BIGINT UNSIGNED NULL,
    code VARCHAR(255) NULL,
    name VARCHAR(255) NOT NULL,
    location_type VARCHAR(255) NOT NULL DEFAULT 'office',
    description TEXT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY locations_code_unique (code),
    KEY locations_branch_id_foreign (branch_id),
    KEY locations_parent_id_foreign (parent_id),
    CONSTRAINT locations_branch_id_foreign
        FOREIGN KEY (branch_id) REFERENCES branches (id) ON DELETE SET NULL,
    CONSTRAINT locations_parent_id_foreign
        FOREIGN KEY (parent_id) REFERENCES locations (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    parent_id BIGINT UNSIGNED NULL,
    code VARCHAR(255) NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY categories_code_unique (code),
    UNIQUE KEY categories_name_unique (name),
    KEY categories_parent_id_foreign (parent_id),
    CONSTRAINT categories_parent_id_foreign
        FOREIGN KEY (parent_id) REFERENCES categories (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE employees (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NULL,
    department_id BIGINT UNSIGNED NULL,
    branch_id BIGINT UNSIGNED NULL,
    location_id BIGINT UNSIGNED NULL,
    employee_code VARCHAR(255) NOT NULL,
    first_name VARCHAR(255) NOT NULL,
    last_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NULL,
    phone VARCHAR(255) NULL,
    job_title VARCHAR(255) NULL,
    employment_status VARCHAR(255) NOT NULL DEFAULT 'active',
    hire_date DATE NULL,
    termination_date DATE NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY employees_user_id_unique (user_id),
    UNIQUE KEY employees_employee_code_unique (employee_code),
    UNIQUE KEY employees_email_unique (email),
    KEY employees_department_id_foreign (department_id),
    KEY employees_branch_id_foreign (branch_id),
    KEY employees_location_id_foreign (location_id),
    CONSTRAINT employees_user_id_foreign
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT employees_department_id_foreign
        FOREIGN KEY (department_id) REFERENCES departments (id) ON DELETE SET NULL,
    CONSTRAINT employees_branch_id_foreign
        FOREIGN KEY (branch_id) REFERENCES branches (id) ON DELETE SET NULL,
    CONSTRAINT employees_location_id_foreign
        FOREIGN KEY (location_id) REFERENCES locations (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE assets (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_id BIGINT UNSIGNED NOT NULL,
    location_id BIGINT UNSIGNED NULL,
    current_employee_id BIGINT UNSIGNED NULL,
    created_by BIGINT UNSIGNED NULL,
    updated_by BIGINT UNSIGNED NULL,
    asset_code VARCHAR(255) NOT NULL,
    name VARCHAR(255) NOT NULL,
    brand VARCHAR(255) NULL,
    model VARCHAR(255) NULL,
    serial_number VARCHAR(255) NULL,
    purchase_date DATE NULL,
    purchase_cost DECIMAL(12,2) NULL,
    warranty_expiry_date DATE NULL,
    `condition` VARCHAR(255) NOT NULL DEFAULT 'good',
    status VARCHAR(255) NOT NULL DEFAULT 'available',
    description TEXT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY assets_asset_code_unique (asset_code),
    UNIQUE KEY assets_serial_number_unique (serial_number),
    KEY assets_category_id_foreign (category_id),
    KEY assets_location_id_foreign (location_id),
    KEY assets_current_employee_id_foreign (current_employee_id),
    KEY assets_created_by_foreign (created_by),
    KEY assets_updated_by_foreign (updated_by),
    KEY assets_status_index (status),
    CONSTRAINT assets_category_id_foreign
        FOREIGN KEY (category_id) REFERENCES categories (id),
    CONSTRAINT assets_location_id_foreign
        FOREIGN KEY (location_id) REFERENCES locations (id) ON DELETE SET NULL,
    CONSTRAINT assets_current_employee_id_foreign
        FOREIGN KEY (current_employee_id) REFERENCES employees (id) ON DELETE SET NULL,
    CONSTRAINT assets_created_by_foreign
        FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT assets_updated_by_foreign
        FOREIGN KEY (updated_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE asset_purchase_records (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    asset_id BIGINT UNSIGNED NULL,
    category_id BIGINT UNSIGNED NULL,
    recorded_by_user_id BIGINT UNSIGNED NULL,
    supplier VARCHAR(255) NOT NULL,
    purchase_order_reference VARCHAR(255) NULL,
    invoice_path VARCHAR(255) NULL,
    purchase_cost DECIMAL(12,2) NOT NULL,
    received_at DATE NOT NULL,
    item_name VARCHAR(255) NULL,
    brand VARCHAR(255) NULL,
    model VARCHAR(255) NULL,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    warranty_expiry_date DATE NULL,
    description TEXT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY asset_purchase_records_asset_received_index (asset_id, received_at),
    KEY asset_purchase_records_category_id_foreign (category_id),
    KEY asset_purchase_records_recorded_by_user_id_foreign (recorded_by_user_id),
    CONSTRAINT asset_purchase_records_asset_id_foreign
        FOREIGN KEY (asset_id) REFERENCES assets (id) ON DELETE RESTRICT,
    CONSTRAINT asset_purchase_records_category_id_foreign
        FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE SET NULL,
    CONSTRAINT asset_purchase_records_recorded_by_user_id_foreign
        FOREIGN KEY (recorded_by_user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE assets
    ADD COLUMN purchase_record_id BIGINT UNSIGNED NULL AFTER location_id,
    ADD KEY assets_purchase_record_id_foreign (purchase_record_id),
    ADD CONSTRAINT assets_purchase_record_id_foreign
        FOREIGN KEY (purchase_record_id) REFERENCES asset_purchase_records (id) ON DELETE SET NULL;

CREATE TABLE asset_assignments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    asset_id BIGINT UNSIGNED NOT NULL,
    employee_id BIGINT UNSIGNED NOT NULL,
    department_id BIGINT UNSIGNED NULL,
    assigned_by_user_id BIGINT UNSIGNED NULL,
    assigned_at DATETIME NOT NULL,
    closed_at DATETIME NULL,
    remarks TEXT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY asset_assignments_asset_closed_index (asset_id, closed_at),
    KEY asset_assignments_employee_id_foreign (employee_id),
    KEY asset_assignments_department_id_foreign (department_id),
    KEY asset_assignments_assigned_by_user_id_foreign (assigned_by_user_id),
    CONSTRAINT asset_assignments_asset_id_foreign
        FOREIGN KEY (asset_id) REFERENCES assets (id),
    CONSTRAINT asset_assignments_employee_id_foreign
        FOREIGN KEY (employee_id) REFERENCES employees (id),
    CONSTRAINT asset_assignments_department_id_foreign
        FOREIGN KEY (department_id) REFERENCES departments (id) ON DELETE SET NULL,
    CONSTRAINT asset_assignments_assigned_by_user_id_foreign
        FOREIGN KEY (assigned_by_user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE asset_returns (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    asset_assignment_id BIGINT UNSIGNED NOT NULL,
    asset_id BIGINT UNSIGNED NOT NULL,
    received_by_user_id BIGINT UNSIGNED NULL,
    returned_at DATETIME NOT NULL,
    returned_condition VARCHAR(255) NOT NULL,
    next_status VARCHAR(255) NOT NULL DEFAULT 'available',
    remarks TEXT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY asset_returns_asset_assignment_id_unique (asset_assignment_id),
    KEY asset_returns_asset_id_foreign (asset_id),
    KEY asset_returns_received_by_user_id_foreign (received_by_user_id),
    CONSTRAINT asset_returns_asset_assignment_id_foreign
        FOREIGN KEY (asset_assignment_id) REFERENCES asset_assignments (id),
    CONSTRAINT asset_returns_asset_id_foreign
        FOREIGN KEY (asset_id) REFERENCES assets (id),
    CONSTRAINT asset_returns_received_by_user_id_foreign
        FOREIGN KEY (received_by_user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE asset_return_requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    asset_assignment_id BIGINT UNSIGNED NOT NULL,
    asset_id BIGINT UNSIGNED NOT NULL,
    employee_id BIGINT UNSIGNED NOT NULL,
    requested_by_user_id BIGINT UNSIGNED NULL,
    reason_type VARCHAR(255) NOT NULL,
    reason TEXT NOT NULL,
    photo_path VARCHAR(255) NULL,
    status VARCHAR(255) NOT NULL DEFAULT 'pending',
    asset_return_id BIGINT UNSIGNED NULL,
    handled_by_user_id BIGINT UNSIGNED NULL,
    handled_at DATETIME NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY asset_return_requests_status_index (status),
    KEY asset_return_requests_asset_assignment_id_foreign (asset_assignment_id),
    KEY asset_return_requests_asset_id_foreign (asset_id),
    KEY asset_return_requests_employee_id_foreign (employee_id),
    KEY asset_return_requests_requested_by_user_id_foreign (requested_by_user_id),
    KEY asset_return_requests_asset_return_id_foreign (asset_return_id),
    KEY asset_return_requests_handled_by_user_id_foreign (handled_by_user_id),
    CONSTRAINT asset_return_requests_asset_assignment_id_foreign
        FOREIGN KEY (asset_assignment_id) REFERENCES asset_assignments (id) ON DELETE CASCADE,
    CONSTRAINT asset_return_requests_asset_id_foreign
        FOREIGN KEY (asset_id) REFERENCES assets (id),
    CONSTRAINT asset_return_requests_employee_id_foreign
        FOREIGN KEY (employee_id) REFERENCES employees (id),
    CONSTRAINT asset_return_requests_requested_by_user_id_foreign
        FOREIGN KEY (requested_by_user_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT asset_return_requests_asset_return_id_foreign
        FOREIGN KEY (asset_return_id) REFERENCES asset_returns (id) ON DELETE SET NULL,
    CONSTRAINT asset_return_requests_handled_by_user_id_foreign
        FOREIGN KEY (handled_by_user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE asset_transfers (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    asset_id BIGINT UNSIGNED NOT NULL,
    from_employee_id BIGINT UNSIGNED NULL,
    to_employee_id BIGINT UNSIGNED NULL,
    from_location_id BIGINT UNSIGNED NULL,
    to_location_id BIGINT UNSIGNED NULL,
    authorized_by_user_id BIGINT UNSIGNED NULL,
    transferred_at DATETIME NOT NULL,
    reason TEXT NOT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY asset_transfers_from_employee_id_foreign (from_employee_id),
    KEY asset_transfers_to_employee_id_foreign (to_employee_id),
    KEY asset_transfers_from_location_id_foreign (from_location_id),
    KEY asset_transfers_to_location_id_foreign (to_location_id),
    KEY asset_transfers_authorized_by_user_id_foreign (authorized_by_user_id),
    CONSTRAINT asset_transfers_asset_id_foreign
        FOREIGN KEY (asset_id) REFERENCES assets (id),
    CONSTRAINT asset_transfers_from_employee_id_foreign
        FOREIGN KEY (from_employee_id) REFERENCES employees (id) ON DELETE SET NULL,
    CONSTRAINT asset_transfers_to_employee_id_foreign
        FOREIGN KEY (to_employee_id) REFERENCES employees (id) ON DELETE SET NULL,
    CONSTRAINT asset_transfers_from_location_id_foreign
        FOREIGN KEY (from_location_id) REFERENCES locations (id) ON DELETE SET NULL,
    CONSTRAINT asset_transfers_to_location_id_foreign
        FOREIGN KEY (to_location_id) REFERENCES locations (id) ON DELETE SET NULL,
    CONSTRAINT asset_transfers_authorized_by_user_id_foreign
        FOREIGN KEY (authorized_by_user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE asset_status_histories (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    asset_id BIGINT UNSIGNED NOT NULL,
    changed_by_user_id BIGINT UNSIGNED NULL,
    old_status VARCHAR(255) NULL,
    new_status VARCHAR(255) NOT NULL,
    old_condition VARCHAR(255) NULL,
    new_condition VARCHAR(255) NULL,
    changed_at DATETIME NOT NULL,
    remarks TEXT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY asset_status_histories_changed_by_user_id_foreign (changed_by_user_id),
    CONSTRAINT asset_status_histories_asset_id_foreign
        FOREIGN KEY (asset_id) REFERENCES assets (id),
    CONSTRAINT asset_status_histories_changed_by_user_id_foreign
        FOREIGN KEY (changed_by_user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE asset_activities (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    asset_id BIGINT UNSIGNED NULL,
    user_id BIGINT UNSIGNED NULL,
    action_type VARCHAR(255) NOT NULL,
    description TEXT NULL,
    details JSON NULL,
    occurred_at DATETIME NOT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY asset_activities_action_type_index (action_type),
    KEY asset_activities_asset_id_foreign (asset_id),
    KEY asset_activities_user_id_foreign (user_id),
    CONSTRAINT asset_activities_asset_id_foreign
        FOREIGN KEY (asset_id) REFERENCES assets (id) ON DELETE SET NULL,
    CONSTRAINT asset_activities_user_id_foreign
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE asset_warranties (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    asset_id BIGINT UNSIGNED NOT NULL,
    recorded_by_user_id BIGINT UNSIGNED NULL,
    provider VARCHAR(255) NOT NULL,
    starts_at DATE NOT NULL,
    expires_at DATE NOT NULL,
    document_path VARCHAR(255) NULL,
    reminder_days_sent JSON NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY asset_warranties_expires_at_index (expires_at),
    KEY asset_warranties_recorded_by_user_id_foreign (recorded_by_user_id),
    CONSTRAINT asset_warranties_asset_id_foreign
        FOREIGN KEY (asset_id) REFERENCES assets (id) ON DELETE RESTRICT,
    CONSTRAINT asset_warranties_recorded_by_user_id_foreign
        FOREIGN KEY (recorded_by_user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE warranty_claims (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    asset_warranty_id BIGINT UNSIGNED NOT NULL,
    created_by_user_id BIGINT UNSIGNED NULL,
    claim_reference VARCHAR(255) NULL,
    description TEXT NOT NULL,
    submitted_at DATE NOT NULL,
    status VARCHAR(255) NOT NULL DEFAULT 'submitted',
    resolution TEXT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY warranty_claims_status_index (status),
    KEY warranty_claims_created_by_user_id_foreign (created_by_user_id),
    CONSTRAINT warranty_claims_asset_warranty_id_foreign
        FOREIGN KEY (asset_warranty_id) REFERENCES asset_warranties (id) ON DELETE CASCADE,
    CONSTRAINT warranty_claims_created_by_user_id_foreign
        FOREIGN KEY (created_by_user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE asset_verification_sessions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    verified_by_user_id BIGINT UNSIGNED NOT NULL,
    verified_at DATETIME NOT NULL,
    notes TEXT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY asset_verification_sessions_verified_by_user_id_foreign (verified_by_user_id),
    CONSTRAINT asset_verification_sessions_verified_by_user_id_foreign
        FOREIGN KEY (verified_by_user_id) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE asset_verification_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    asset_verification_session_id BIGINT UNSIGNED NOT NULL,
    asset_id BIGINT UNSIGNED NULL,
    observed_asset_code VARCHAR(255) NULL,
    finding VARCHAR(255) NOT NULL,
    notes TEXT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY asset_verification_items_finding_index (finding),
    KEY asset_verification_items_asset_id_foreign (asset_id),
    CONSTRAINT asset_verification_items_session_id_foreign
        FOREIGN KEY (asset_verification_session_id) REFERENCES asset_verification_sessions (id) ON DELETE CASCADE,
    CONSTRAINT asset_verification_items_asset_id_foreign
        FOREIGN KEY (asset_id) REFERENCES assets (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE asset_disposals (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    asset_id BIGINT UNSIGNED NOT NULL,
    requested_by_user_id BIGINT UNSIGNED NOT NULL,
    reviewed_by_user_id BIGINT UNSIGNED NULL,
    reason TEXT NOT NULL,
    status VARCHAR(255) NOT NULL DEFAULT 'pending',
    reviewer_remarks TEXT NULL,
    disposed_at DATETIME NULL,
    reviewed_at DATETIME NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY asset_disposals_status_index (status),
    KEY asset_disposals_asset_status_index (asset_id, status),
    KEY asset_disposals_requested_by_user_id_foreign (requested_by_user_id),
    KEY asset_disposals_reviewed_by_user_id_foreign (reviewed_by_user_id),
    CONSTRAINT asset_disposals_asset_id_foreign
        FOREIGN KEY (asset_id) REFERENCES assets (id) ON DELETE RESTRICT,
    CONSTRAINT asset_disposals_requested_by_user_id_foreign
        FOREIGN KEY (requested_by_user_id) REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT asset_disposals_reviewed_by_user_id_foreign
        FOREIGN KEY (reviewed_by_user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE maintenance_records (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    asset_id BIGINT UNSIGNED NOT NULL,
    assigned_to_user_id BIGINT UNSIGNED NULL,
    created_by_user_id BIGINT UNSIGNED NULL,
    description TEXT NOT NULL,
    status VARCHAR(255) NOT NULL DEFAULT 'requested',
    outcome VARCHAR(255) NULL,
    reported_at DATETIME NOT NULL,
    sent_to_it_at DATETIME NULL,
    sent_by_user_id BIGINT UNSIGNED NULL,
    completed_at DATETIME NULL,
    cost DECIMAL(12,2) NULL,
    attachment_path VARCHAR(255) NULL,
    approved_by_user_id BIGINT UNSIGNED NULL,
    approved_at DATETIME NULL,
    problem_type VARCHAR(255) NULL,
    repair_description TEXT NULL,
    technical_notes TEXT NULL,
    replaced_parts TEXT NULL,
    final_condition VARCHAR(255) NULL,
    returned_at DATETIME NULL,
    received_by_user_id BIGINT UNSIGNED NULL,
    received_at DATETIME NULL,
    handover_remarks TEXT NULL,
    rejection_reason TEXT NULL,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY maintenance_records_status_index (status),
    KEY maintenance_records_assigned_to_user_id_foreign (assigned_to_user_id),
    KEY maintenance_records_created_by_user_id_foreign (created_by_user_id),
    KEY maintenance_records_sent_by_user_id_foreign (sent_by_user_id),
    KEY maintenance_records_approved_by_user_id_foreign (approved_by_user_id),
    KEY maintenance_records_received_by_user_id_foreign (received_by_user_id),
    CONSTRAINT maintenance_records_asset_id_foreign
        FOREIGN KEY (asset_id) REFERENCES assets (id) ON DELETE RESTRICT,
    CONSTRAINT maintenance_records_assigned_to_user_id_foreign
        FOREIGN KEY (assigned_to_user_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT maintenance_records_created_by_user_id_foreign
        FOREIGN KEY (created_by_user_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT maintenance_records_sent_by_user_id_foreign
        FOREIGN KEY (sent_by_user_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT maintenance_records_approved_by_user_id_foreign
        FOREIGN KEY (approved_by_user_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT maintenance_records_received_by_user_id_foreign
        FOREIGN KEY (received_by_user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE maintenance_histories (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    maintenance_record_id BIGINT UNSIGNED NOT NULL,
    asset_id BIGINT UNSIGNED NOT NULL,
    action VARCHAR(255) NOT NULL,
    previous_status VARCHAR(255) NULL,
    new_status VARCHAR(255) NOT NULL,
    performed_by_user_id BIGINT UNSIGNED NULL,
    occurred_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    remarks TEXT NULL,
    PRIMARY KEY (id),
    KEY maintenance_histories_record_occurred_index (maintenance_record_id, occurred_at),
    KEY maintenance_histories_asset_id_foreign (asset_id),
    KEY maintenance_histories_performed_by_user_id_foreign (performed_by_user_id),
    CONSTRAINT maintenance_histories_record_id_foreign
        FOREIGN KEY (maintenance_record_id) REFERENCES maintenance_records (id) ON DELETE RESTRICT,
    CONSTRAINT maintenance_histories_asset_id_foreign
        FOREIGN KEY (asset_id) REFERENCES assets (id) ON DELETE RESTRICT,
    CONSTRAINT maintenance_histories_performed_by_user_id_foreign
        FOREIGN KEY (performed_by_user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE asset_requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    requester_user_id BIGINT UNSIGNED NOT NULL,
    category_id BIGINT UNSIGNED NULL,
    department_id BIGINT UNSIGNED NULL,
    reviewed_by_user_id BIGINT UNSIGNED NULL,
    fulfilled_asset_id BIGINT UNSIGNED NULL,
    business_reason TEXT NOT NULL,
    status VARCHAR(255) NOT NULL DEFAULT 'pending',
    reviewer_remarks TEXT NULL,
    reviewed_at DATETIME NULL,
    cancellation_reason TEXT NULL,
    cancelled_by_user_id BIGINT UNSIGNED NULL,
    cancelled_at DATETIME NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY asset_requests_status_index (status),
    KEY asset_requests_requester_status_index (requester_user_id, status),
    KEY asset_requests_department_status_index (department_id, status),
    KEY asset_requests_category_id_foreign (category_id),
    KEY asset_requests_reviewed_by_user_id_foreign (reviewed_by_user_id),
    KEY asset_requests_fulfilled_asset_id_foreign (fulfilled_asset_id),
    KEY asset_requests_cancelled_by_user_id_foreign (cancelled_by_user_id),
    CONSTRAINT asset_requests_requester_user_id_foreign
        FOREIGN KEY (requester_user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT asset_requests_category_id_foreign
        FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE SET NULL,
    CONSTRAINT asset_requests_department_id_foreign
        FOREIGN KEY (department_id) REFERENCES departments (id) ON DELETE SET NULL,
    CONSTRAINT asset_requests_reviewed_by_user_id_foreign
        FOREIGN KEY (reviewed_by_user_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT asset_requests_fulfilled_asset_id_foreign
        FOREIGN KEY (fulfilled_asset_id) REFERENCES assets (id) ON DELETE SET NULL,
    CONSTRAINT asset_requests_cancelled_by_user_id_foreign
        FOREIGN KEY (cancelled_by_user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE asset_request_histories (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    asset_request_id BIGINT UNSIGNED NOT NULL,
    action VARCHAR(255) NOT NULL,
    previous_status VARCHAR(255) NULL,
    new_status VARCHAR(255) NOT NULL,
    performed_by_user_id BIGINT UNSIGNED NULL,
    asset_id BIGINT UNSIGNED NULL,
    remarks TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY asset_request_histories_request_created_index (asset_request_id, created_at),
    KEY asset_request_histories_performed_by_user_id_foreign (performed_by_user_id),
    KEY asset_request_histories_asset_id_foreign (asset_id),
    CONSTRAINT asset_request_histories_request_id_foreign
        FOREIGN KEY (asset_request_id) REFERENCES asset_requests (id) ON DELETE RESTRICT,
    CONSTRAINT asset_request_histories_performed_by_user_id_foreign
        FOREIGN KEY (performed_by_user_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT asset_request_histories_asset_id_foreign
        FOREIGN KEY (asset_id) REFERENCES assets (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE company_settings (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    company_name VARCHAR(255) NOT NULL DEFAULT 'Axora',
    contact_email VARCHAR(255) NULL,
    phone VARCHAR(255) NULL,
    timezone VARCHAR(255) NOT NULL DEFAULT 'UTC',
    currency VARCHAR(3) NOT NULL DEFAULT 'USD',
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sessions (
    id VARCHAR(255) NOT NULL,
    user_id BIGINT UNSIGNED NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    payload LONGTEXT NOT NULL,
    last_activity INT NOT NULL,
    PRIMARY KEY (id),
    KEY sessions_user_id_index (user_id),
    KEY sessions_last_activity_index (last_activity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE password_reset_tokens (
    email VARCHAR(255) NOT NULL,
    token VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cache (
    `key` VARCHAR(255) NOT NULL,
    value MEDIUMTEXT NOT NULL,
    expiration BIGINT NOT NULL,
    PRIMARY KEY (`key`),
    KEY cache_expiration_index (expiration)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cache_locks (
    `key` VARCHAR(255) NOT NULL,
    owner VARCHAR(255) NOT NULL,
    expiration BIGINT NOT NULL,
    PRIMARY KEY (`key`),
    KEY cache_locks_expiration_index (expiration)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE jobs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    queue VARCHAR(255) NOT NULL,
    payload LONGTEXT NOT NULL,
    attempts SMALLINT UNSIGNED NOT NULL,
    reserved_at INT UNSIGNED NULL,
    available_at INT UNSIGNED NOT NULL,
    created_at INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    KEY jobs_queue_index (queue)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE job_batches (
    id VARCHAR(255) NOT NULL,
    name VARCHAR(255) NOT NULL,
    total_jobs INT NOT NULL,
    pending_jobs INT NOT NULL,
    failed_jobs INT NOT NULL,
    failed_job_ids LONGTEXT NOT NULL,
    options MEDIUMTEXT NULL,
    cancelled_at INT NULL,
    created_at INT NOT NULL,
    finished_at INT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE failed_jobs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    uuid VARCHAR(255) NOT NULL,
    connection VARCHAR(255) NOT NULL,
    queue VARCHAR(255) NOT NULL,
    payload LONGTEXT NOT NULL,
    exception LONGTEXT NOT NULL,
    failed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY failed_jobs_uuid_unique (uuid),
    KEY failed_jobs_connection_queue_failed_at_index (connection, queue, failed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notifications (
    id CHAR(36) NOT NULL,
    type VARCHAR(255) NOT NULL,
    notifiable_type VARCHAR(255) NOT NULL,
    notifiable_id BIGINT UNSIGNED NOT NULL,
    data TEXT NOT NULL,
    read_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY notifications_notifiable_read_index (notifiable_type, notifiable_id, read_at),
    KEY notifications_notifiable_type_notifiable_id_index (notifiable_type, notifiable_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
