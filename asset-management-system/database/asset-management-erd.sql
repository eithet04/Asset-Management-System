-- Asset Management System | PostgreSQL | schema only
-- Run in an empty database with a public schema.

CREATE TABLE public.asset_activities (
    id bigint NOT NULL,
    asset_id bigint,
    user_id bigint,
    action_type character varying(255) NOT NULL,
    description text,
    details json,
    occurred_at timestamp(0) without time zone NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

CREATE SEQUENCE public.asset_activities_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.asset_activities_id_seq OWNED BY public.asset_activities.id;

CREATE TABLE public.asset_assignments (
    id bigint NOT NULL,
    asset_id bigint NOT NULL,
    employee_id bigint NOT NULL,
    department_id bigint,
    assigned_by_user_id bigint,
    assigned_at timestamp(0) without time zone NOT NULL,
    closed_at timestamp(0) without time zone,
    remarks text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

CREATE SEQUENCE public.asset_assignments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.asset_assignments_id_seq OWNED BY public.asset_assignments.id;

CREATE TABLE public.asset_disposals (
    id bigint NOT NULL,
    asset_id bigint NOT NULL,
    requested_by_user_id bigint NOT NULL,
    reviewed_by_user_id bigint,
    reason text NOT NULL,
    status character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    reviewer_remarks text,
    disposed_at timestamp(0) without time zone,
    reviewed_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

CREATE SEQUENCE public.asset_disposals_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.asset_disposals_id_seq OWNED BY public.asset_disposals.id;

CREATE TABLE public.asset_purchase_records (
    id bigint NOT NULL,
    asset_id bigint,
    recorded_by_user_id bigint,
    supplier character varying(255) NOT NULL,
    purchase_order_reference character varying(255),
    invoice_path character varying(255),
    purchase_cost numeric(12,2) NOT NULL,
    received_at date NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    category_id bigint,
    item_name character varying(255),
    brand character varying(255),
    model character varying(255),
    quantity integer DEFAULT 1 NOT NULL,
    warranty_expiry_date date,
    description text
);

CREATE SEQUENCE public.asset_purchase_records_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.asset_purchase_records_id_seq OWNED BY public.asset_purchase_records.id;

CREATE TABLE public.asset_request_histories (
    id bigint NOT NULL,
    asset_request_id bigint NOT NULL,
    action character varying(255) NOT NULL,
    previous_status character varying(255),
    new_status character varying(255) NOT NULL,
    performed_by_user_id bigint,
    asset_id bigint,
    remarks text,
    created_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);

CREATE SEQUENCE public.asset_request_histories_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.asset_request_histories_id_seq OWNED BY public.asset_request_histories.id;

CREATE TABLE public.asset_requests (
    id bigint NOT NULL,
    requester_user_id bigint NOT NULL,
    category_id bigint,
    department_id bigint,
    reviewed_by_user_id bigint,
    fulfilled_asset_id bigint,
    business_reason text NOT NULL,
    status character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    reviewer_remarks text,
    reviewed_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    cancellation_reason text,
    cancelled_by_user_id bigint,
    cancelled_at timestamp(0) without time zone
);

CREATE SEQUENCE public.asset_requests_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.asset_requests_id_seq OWNED BY public.asset_requests.id;

CREATE TABLE public.asset_return_requests (
    id bigint NOT NULL,
    asset_assignment_id bigint NOT NULL,
    asset_id bigint NOT NULL,
    employee_id bigint NOT NULL,
    requested_by_user_id bigint,
    reason_type character varying(255) NOT NULL,
    reason text NOT NULL,
    photo_path character varying(255),
    status character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    asset_return_id bigint,
    handled_by_user_id bigint,
    handled_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

CREATE SEQUENCE public.asset_return_requests_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.asset_return_requests_id_seq OWNED BY public.asset_return_requests.id;

CREATE TABLE public.asset_returns (
    id bigint NOT NULL,
    asset_assignment_id bigint NOT NULL,
    asset_id bigint NOT NULL,
    received_by_user_id bigint,
    returned_at timestamp(0) without time zone NOT NULL,
    returned_condition character varying(255) NOT NULL,
    next_status character varying(255) DEFAULT 'available'::character varying NOT NULL,
    remarks text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

CREATE SEQUENCE public.asset_returns_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.asset_returns_id_seq OWNED BY public.asset_returns.id;

CREATE TABLE public.asset_status_histories (
    id bigint NOT NULL,
    asset_id bigint NOT NULL,
    changed_by_user_id bigint,
    old_status character varying(255),
    new_status character varying(255) NOT NULL,
    old_condition character varying(255),
    new_condition character varying(255),
    changed_at timestamp(0) without time zone NOT NULL,
    remarks text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

CREATE SEQUENCE public.asset_status_histories_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.asset_status_histories_id_seq OWNED BY public.asset_status_histories.id;

CREATE TABLE public.asset_transfers (
    id bigint NOT NULL,
    asset_id bigint NOT NULL,
    from_employee_id bigint,
    to_employee_id bigint,
    from_location_id bigint,
    to_location_id bigint,
    authorized_by_user_id bigint,
    transferred_at timestamp(0) without time zone NOT NULL,
    reason text NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

CREATE SEQUENCE public.asset_transfers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.asset_transfers_id_seq OWNED BY public.asset_transfers.id;

CREATE TABLE public.asset_verification_items (
    id bigint NOT NULL,
    asset_verification_session_id bigint NOT NULL,
    asset_id bigint,
    observed_asset_code character varying(255),
    finding character varying(255) NOT NULL,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

CREATE SEQUENCE public.asset_verification_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.asset_verification_items_id_seq OWNED BY public.asset_verification_items.id;

CREATE TABLE public.asset_verification_sessions (
    id bigint NOT NULL,
    verified_by_user_id bigint NOT NULL,
    verified_at timestamp(0) without time zone NOT NULL,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

CREATE SEQUENCE public.asset_verification_sessions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.asset_verification_sessions_id_seq OWNED BY public.asset_verification_sessions.id;

CREATE TABLE public.asset_warranties (
    id bigint NOT NULL,
    asset_id bigint NOT NULL,
    recorded_by_user_id bigint,
    provider character varying(255) NOT NULL,
    starts_at date NOT NULL,
    expires_at date NOT NULL,
    document_path character varying(255),
    reminder_days_sent json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

CREATE SEQUENCE public.asset_warranties_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.asset_warranties_id_seq OWNED BY public.asset_warranties.id;

CREATE TABLE public.assets (
    id bigint NOT NULL,
    category_id bigint NOT NULL,
    location_id bigint,
    current_employee_id bigint,
    created_by bigint,
    updated_by bigint,
    asset_code character varying(255) NOT NULL,
    name character varying(255) NOT NULL,
    brand character varying(255),
    model character varying(255),
    serial_number character varying(255),
    purchase_date date,
    purchase_cost numeric(12,2),
    warranty_expiry_date date,
    condition character varying(255) DEFAULT 'good'::character varying NOT NULL,
    status character varying(255) DEFAULT 'available'::character varying NOT NULL,
    description text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    purchase_record_id bigint
);

CREATE SEQUENCE public.assets_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.assets_id_seq OWNED BY public.assets.id;

CREATE TABLE public.branches (
    id bigint NOT NULL,
    code character varying(255) NOT NULL,
    name character varying(255) NOT NULL,
    address character varying(255),
    phone character varying(255),
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

CREATE SEQUENCE public.branches_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.branches_id_seq OWNED BY public.branches.id;

CREATE TABLE public.cache (
    key character varying(255) NOT NULL,
    value text NOT NULL,
    expiration bigint NOT NULL
);

CREATE TABLE public.cache_locks (
    key character varying(255) NOT NULL,
    owner character varying(255) NOT NULL,
    expiration bigint NOT NULL
);

CREATE TABLE public.categories (
    id bigint NOT NULL,
    parent_id bigint,
    code character varying(255) NOT NULL,
    name character varying(255) NOT NULL,
    description text,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

CREATE SEQUENCE public.categories_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.categories_id_seq OWNED BY public.categories.id;

CREATE TABLE public.company_settings (
    id bigint NOT NULL,
    company_name character varying(255) DEFAULT 'Axora'::character varying NOT NULL,
    contact_email character varying(255),
    phone character varying(255),
    timezone character varying(255) DEFAULT 'UTC'::character varying NOT NULL,
    currency character varying(3) DEFAULT 'USD'::character varying NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

CREATE SEQUENCE public.company_settings_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.company_settings_id_seq OWNED BY public.company_settings.id;

CREATE TABLE public.departments (
    id bigint NOT NULL,
    code character varying(255) NOT NULL,
    name character varying(255) NOT NULL,
    description text,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

CREATE SEQUENCE public.departments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.departments_id_seq OWNED BY public.departments.id;

CREATE TABLE public.employees (
    id bigint NOT NULL,
    user_id bigint,
    department_id bigint,
    branch_id bigint,
    location_id bigint,
    employee_code character varying(255) NOT NULL,
    first_name character varying(255) NOT NULL,
    last_name character varying(255) NOT NULL,
    email character varying(255),
    phone character varying(255),
    job_title character varying(255),
    employment_status character varying(255) DEFAULT 'active'::character varying NOT NULL,
    hire_date date,
    termination_date date,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

CREATE SEQUENCE public.employees_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.employees_id_seq OWNED BY public.employees.id;

CREATE TABLE public.failed_jobs (
    id bigint NOT NULL,
    uuid character varying(255) NOT NULL,
    connection character varying(255) NOT NULL,
    queue character varying(255) NOT NULL,
    payload text NOT NULL,
    exception text NOT NULL,
    failed_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);

CREATE SEQUENCE public.failed_jobs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.failed_jobs_id_seq OWNED BY public.failed_jobs.id;

CREATE TABLE public.job_batches (
    id character varying(255) NOT NULL,
    name character varying(255) NOT NULL,
    total_jobs integer NOT NULL,
    pending_jobs integer NOT NULL,
    failed_jobs integer NOT NULL,
    failed_job_ids text NOT NULL,
    options text,
    cancelled_at integer,
    created_at integer NOT NULL,
    finished_at integer
);

CREATE TABLE public.jobs (
    id bigint NOT NULL,
    queue character varying(255) NOT NULL,
    payload text NOT NULL,
    attempts smallint NOT NULL,
    reserved_at integer,
    available_at integer NOT NULL,
    created_at integer NOT NULL
);

CREATE SEQUENCE public.jobs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.jobs_id_seq OWNED BY public.jobs.id;

CREATE TABLE public.locations (
    id bigint NOT NULL,
    branch_id bigint,
    parent_id bigint,
    code character varying(255),
    name character varying(255) NOT NULL,
    location_type character varying(255) DEFAULT 'office'::character varying NOT NULL,
    description text,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

CREATE SEQUENCE public.locations_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.locations_id_seq OWNED BY public.locations.id;

CREATE TABLE public.maintenance_histories (
    id bigint NOT NULL,
    maintenance_record_id bigint NOT NULL,
    asset_id bigint NOT NULL,
    action character varying(255) NOT NULL,
    previous_status character varying(255),
    new_status character varying(255) NOT NULL,
    performed_by_user_id bigint,
    occurred_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    remarks text
);

CREATE SEQUENCE public.maintenance_histories_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.maintenance_histories_id_seq OWNED BY public.maintenance_histories.id;

CREATE TABLE public.maintenance_records (
    id bigint NOT NULL,
    asset_id bigint NOT NULL,
    assigned_to_user_id bigint,
    created_by_user_id bigint,
    description text NOT NULL,
    status character varying(255) DEFAULT 'requested'::character varying NOT NULL,
    reported_at timestamp(0) without time zone NOT NULL,
    completed_at timestamp(0) without time zone,
    cost numeric(12,2),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    attachment_path character varying(255),
    deleted_at timestamp(0) without time zone,
    outcome character varying(255),
    sent_to_it_at timestamp(0) without time zone,
    sent_by_user_id bigint,
    rejection_reason text,
    approved_by_user_id bigint,
    approved_at timestamp(0) without time zone,
    problem_type character varying(255),
    repair_description text,
    technical_notes text,
    replaced_parts text,
    final_condition character varying(255),
    returned_at timestamp(0) without time zone,
    received_by_user_id bigint,
    received_at timestamp(0) without time zone,
    handover_remarks text
);

CREATE SEQUENCE public.maintenance_records_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.maintenance_records_id_seq OWNED BY public.maintenance_records.id;

CREATE TABLE public.migrations (
    id integer NOT NULL,
    migration character varying(255) NOT NULL,
    batch integer NOT NULL
);

CREATE SEQUENCE public.migrations_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.migrations_id_seq OWNED BY public.migrations.id;

CREATE TABLE public.notifications (
    id uuid NOT NULL,
    type character varying(255) NOT NULL,
    notifiable_type character varying(255) NOT NULL,
    notifiable_id bigint NOT NULL,
    data text NOT NULL,
    read_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

CREATE TABLE public.password_reset_tokens (
    email character varying(255) NOT NULL,
    token character varying(255) NOT NULL,
    created_at timestamp(0) without time zone
);

CREATE TABLE public.roles (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    slug character varying(255) NOT NULL,
    description text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

CREATE SEQUENCE public.roles_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.roles_id_seq OWNED BY public.roles.id;

CREATE TABLE public.sessions (
    id character varying(255) NOT NULL,
    user_id bigint,
    ip_address character varying(45),
    user_agent text,
    payload text NOT NULL,
    last_activity integer NOT NULL
);

CREATE TABLE public.users (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    email character varying(255) NOT NULL,
    email_verified_at timestamp(0) without time zone,
    password character varying(255) NOT NULL,
    remember_token character varying(100),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    role_id bigint,
    is_active boolean DEFAULT true NOT NULL,
    phone character varying(13),
    profile_photo_path character varying(255)
);

CREATE SEQUENCE public.users_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.users_id_seq OWNED BY public.users.id;

CREATE TABLE public.warranty_claims (
    id bigint NOT NULL,
    asset_warranty_id bigint NOT NULL,
    created_by_user_id bigint,
    claim_reference character varying(255),
    description text NOT NULL,
    submitted_at date NOT NULL,
    status character varying(255) DEFAULT 'submitted'::character varying NOT NULL,
    resolution text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

CREATE SEQUENCE public.warranty_claims_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.warranty_claims_id_seq OWNED BY public.warranty_claims.id;

ALTER TABLE ONLY public.asset_activities ALTER COLUMN id SET DEFAULT nextval('public.asset_activities_id_seq'::regclass);

ALTER TABLE ONLY public.asset_assignments ALTER COLUMN id SET DEFAULT nextval('public.asset_assignments_id_seq'::regclass);

ALTER TABLE ONLY public.asset_disposals ALTER COLUMN id SET DEFAULT nextval('public.asset_disposals_id_seq'::regclass);

ALTER TABLE ONLY public.asset_purchase_records ALTER COLUMN id SET DEFAULT nextval('public.asset_purchase_records_id_seq'::regclass);

ALTER TABLE ONLY public.asset_request_histories ALTER COLUMN id SET DEFAULT nextval('public.asset_request_histories_id_seq'::regclass);

ALTER TABLE ONLY public.asset_requests ALTER COLUMN id SET DEFAULT nextval('public.asset_requests_id_seq'::regclass);

ALTER TABLE ONLY public.asset_return_requests ALTER COLUMN id SET DEFAULT nextval('public.asset_return_requests_id_seq'::regclass);

ALTER TABLE ONLY public.asset_returns ALTER COLUMN id SET DEFAULT nextval('public.asset_returns_id_seq'::regclass);

ALTER TABLE ONLY public.asset_status_histories ALTER COLUMN id SET DEFAULT nextval('public.asset_status_histories_id_seq'::regclass);

ALTER TABLE ONLY public.asset_transfers ALTER COLUMN id SET DEFAULT nextval('public.asset_transfers_id_seq'::regclass);

ALTER TABLE ONLY public.asset_verification_items ALTER COLUMN id SET DEFAULT nextval('public.asset_verification_items_id_seq'::regclass);

ALTER TABLE ONLY public.asset_verification_sessions ALTER COLUMN id SET DEFAULT nextval('public.asset_verification_sessions_id_seq'::regclass);

ALTER TABLE ONLY public.asset_warranties ALTER COLUMN id SET DEFAULT nextval('public.asset_warranties_id_seq'::regclass);

ALTER TABLE ONLY public.assets ALTER COLUMN id SET DEFAULT nextval('public.assets_id_seq'::regclass);

ALTER TABLE ONLY public.branches ALTER COLUMN id SET DEFAULT nextval('public.branches_id_seq'::regclass);

ALTER TABLE ONLY public.categories ALTER COLUMN id SET DEFAULT nextval('public.categories_id_seq'::regclass);

ALTER TABLE ONLY public.company_settings ALTER COLUMN id SET DEFAULT nextval('public.company_settings_id_seq'::regclass);

ALTER TABLE ONLY public.departments ALTER COLUMN id SET DEFAULT nextval('public.departments_id_seq'::regclass);

ALTER TABLE ONLY public.employees ALTER COLUMN id SET DEFAULT nextval('public.employees_id_seq'::regclass);

ALTER TABLE ONLY public.failed_jobs ALTER COLUMN id SET DEFAULT nextval('public.failed_jobs_id_seq'::regclass);

ALTER TABLE ONLY public.jobs ALTER COLUMN id SET DEFAULT nextval('public.jobs_id_seq'::regclass);

ALTER TABLE ONLY public.locations ALTER COLUMN id SET DEFAULT nextval('public.locations_id_seq'::regclass);

ALTER TABLE ONLY public.maintenance_histories ALTER COLUMN id SET DEFAULT nextval('public.maintenance_histories_id_seq'::regclass);

ALTER TABLE ONLY public.maintenance_records ALTER COLUMN id SET DEFAULT nextval('public.maintenance_records_id_seq'::regclass);

ALTER TABLE ONLY public.migrations ALTER COLUMN id SET DEFAULT nextval('public.migrations_id_seq'::regclass);

ALTER TABLE ONLY public.roles ALTER COLUMN id SET DEFAULT nextval('public.roles_id_seq'::regclass);

ALTER TABLE ONLY public.users ALTER COLUMN id SET DEFAULT nextval('public.users_id_seq'::regclass);

ALTER TABLE ONLY public.warranty_claims ALTER COLUMN id SET DEFAULT nextval('public.warranty_claims_id_seq'::regclass);

ALTER TABLE ONLY public.asset_activities
    ADD CONSTRAINT asset_activities_pkey PRIMARY KEY (id);

ALTER TABLE ONLY public.asset_assignments
    ADD CONSTRAINT asset_assignments_pkey PRIMARY KEY (id);

ALTER TABLE ONLY public.asset_disposals
    ADD CONSTRAINT asset_disposals_pkey PRIMARY KEY (id);

ALTER TABLE ONLY public.asset_purchase_records
    ADD CONSTRAINT asset_purchase_records_pkey PRIMARY KEY (id);

ALTER TABLE ONLY public.asset_request_histories
    ADD CONSTRAINT asset_request_histories_pkey PRIMARY KEY (id);

ALTER TABLE ONLY public.asset_requests
    ADD CONSTRAINT asset_requests_pkey PRIMARY KEY (id);

ALTER TABLE ONLY public.asset_return_requests
    ADD CONSTRAINT asset_return_requests_pkey PRIMARY KEY (id);

ALTER TABLE ONLY public.asset_returns
    ADD CONSTRAINT asset_returns_asset_assignment_id_unique UNIQUE (asset_assignment_id);

ALTER TABLE ONLY public.asset_returns
    ADD CONSTRAINT asset_returns_pkey PRIMARY KEY (id);

ALTER TABLE ONLY public.asset_status_histories
    ADD CONSTRAINT asset_status_histories_pkey PRIMARY KEY (id);

ALTER TABLE ONLY public.asset_transfers
    ADD CONSTRAINT asset_transfers_pkey PRIMARY KEY (id);

ALTER TABLE ONLY public.asset_verification_items
    ADD CONSTRAINT asset_verification_items_pkey PRIMARY KEY (id);

ALTER TABLE ONLY public.asset_verification_sessions
    ADD CONSTRAINT asset_verification_sessions_pkey PRIMARY KEY (id);

ALTER TABLE ONLY public.asset_warranties
    ADD CONSTRAINT asset_warranties_pkey PRIMARY KEY (id);

ALTER TABLE ONLY public.assets
    ADD CONSTRAINT assets_asset_code_unique UNIQUE (asset_code);

ALTER TABLE ONLY public.assets
    ADD CONSTRAINT assets_pkey PRIMARY KEY (id);

ALTER TABLE ONLY public.assets
    ADD CONSTRAINT assets_serial_number_unique UNIQUE (serial_number);

ALTER TABLE ONLY public.branches
    ADD CONSTRAINT branches_code_unique UNIQUE (code);

ALTER TABLE ONLY public.branches
    ADD CONSTRAINT branches_pkey PRIMARY KEY (id);

ALTER TABLE ONLY public.cache_locks
    ADD CONSTRAINT cache_locks_pkey PRIMARY KEY (key);

ALTER TABLE ONLY public.cache
    ADD CONSTRAINT cache_pkey PRIMARY KEY (key);

ALTER TABLE ONLY public.categories
    ADD CONSTRAINT categories_code_unique UNIQUE (code);

ALTER TABLE ONLY public.categories
    ADD CONSTRAINT categories_name_unique UNIQUE (name);

ALTER TABLE ONLY public.categories
    ADD CONSTRAINT categories_pkey PRIMARY KEY (id);

ALTER TABLE ONLY public.company_settings
    ADD CONSTRAINT company_settings_pkey PRIMARY KEY (id);

ALTER TABLE ONLY public.departments
    ADD CONSTRAINT departments_code_unique UNIQUE (code);

ALTER TABLE ONLY public.departments
    ADD CONSTRAINT departments_name_unique UNIQUE (name);

ALTER TABLE ONLY public.departments
    ADD CONSTRAINT departments_pkey PRIMARY KEY (id);

ALTER TABLE ONLY public.employees
    ADD CONSTRAINT employees_email_unique UNIQUE (email);

ALTER TABLE ONLY public.employees
    ADD CONSTRAINT employees_employee_code_unique UNIQUE (employee_code);

ALTER TABLE ONLY public.employees
    ADD CONSTRAINT employees_pkey PRIMARY KEY (id);

ALTER TABLE ONLY public.employees
    ADD CONSTRAINT employees_user_id_unique UNIQUE (user_id);

ALTER TABLE ONLY public.failed_jobs
    ADD CONSTRAINT failed_jobs_pkey PRIMARY KEY (id);

ALTER TABLE ONLY public.failed_jobs
    ADD CONSTRAINT failed_jobs_uuid_unique UNIQUE (uuid);

ALTER TABLE ONLY public.job_batches
    ADD CONSTRAINT job_batches_pkey PRIMARY KEY (id);

ALTER TABLE ONLY public.jobs
    ADD CONSTRAINT jobs_pkey PRIMARY KEY (id);

ALTER TABLE ONLY public.locations
    ADD CONSTRAINT locations_code_unique UNIQUE (code);

ALTER TABLE ONLY public.locations
    ADD CONSTRAINT locations_pkey PRIMARY KEY (id);

ALTER TABLE ONLY public.maintenance_histories
    ADD CONSTRAINT maintenance_histories_pkey PRIMARY KEY (id);

ALTER TABLE ONLY public.maintenance_records
    ADD CONSTRAINT maintenance_records_pkey PRIMARY KEY (id);

ALTER TABLE ONLY public.migrations
    ADD CONSTRAINT migrations_pkey PRIMARY KEY (id);

ALTER TABLE ONLY public.notifications
    ADD CONSTRAINT notifications_pkey PRIMARY KEY (id);

ALTER TABLE ONLY public.password_reset_tokens
    ADD CONSTRAINT password_reset_tokens_pkey PRIMARY KEY (email);

ALTER TABLE ONLY public.roles
    ADD CONSTRAINT roles_name_unique UNIQUE (name);

ALTER TABLE ONLY public.roles
    ADD CONSTRAINT roles_pkey PRIMARY KEY (id);

ALTER TABLE ONLY public.roles
    ADD CONSTRAINT roles_slug_unique UNIQUE (slug);

ALTER TABLE ONLY public.sessions
    ADD CONSTRAINT sessions_pkey PRIMARY KEY (id);

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_email_unique UNIQUE (email);

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_phone_unique UNIQUE (phone);

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (id);

ALTER TABLE ONLY public.warranty_claims
    ADD CONSTRAINT warranty_claims_pkey PRIMARY KEY (id);

CREATE INDEX asset_activities_action_type_index ON public.asset_activities USING btree (action_type);

CREATE INDEX asset_assignments_asset_id_closed_at_index ON public.asset_assignments USING btree (asset_id, closed_at);

CREATE INDEX asset_disposals_asset_id_status_index ON public.asset_disposals USING btree (asset_id, status);

CREATE INDEX asset_disposals_status_index ON public.asset_disposals USING btree (status);

CREATE INDEX asset_purchase_records_asset_id_received_at_index ON public.asset_purchase_records USING btree (asset_id, received_at);

CREATE INDEX asset_request_histories_asset_request_id_created_at_index ON public.asset_request_histories USING btree (asset_request_id, created_at);

CREATE INDEX asset_requests_department_id_status_index ON public.asset_requests USING btree (department_id, status);

CREATE INDEX asset_requests_requester_user_id_status_index ON public.asset_requests USING btree (requester_user_id, status);

CREATE INDEX asset_requests_status_index ON public.asset_requests USING btree (status);

CREATE INDEX asset_return_requests_status_index ON public.asset_return_requests USING btree (status);

CREATE INDEX asset_verification_items_finding_index ON public.asset_verification_items USING btree (finding);

CREATE INDEX asset_warranties_expires_at_index ON public.asset_warranties USING btree (expires_at);

CREATE INDEX assets_status_index ON public.assets USING btree (status);

CREATE INDEX cache_expiration_index ON public.cache USING btree (expiration);

CREATE INDEX cache_locks_expiration_index ON public.cache_locks USING btree (expiration);

CREATE INDEX failed_jobs_connection_queue_failed_at_index ON public.failed_jobs USING btree (connection, queue, failed_at);

CREATE INDEX jobs_queue_index ON public.jobs USING btree (queue);

CREATE INDEX maintenance_histories_maintenance_record_id_occurred_at_index ON public.maintenance_histories USING btree (maintenance_record_id, occurred_at);

CREATE INDEX maintenance_records_status_index ON public.maintenance_records USING btree (status);

CREATE INDEX notifications_notifiable_type_notifiable_id_index ON public.notifications USING btree (notifiable_type, notifiable_id);

CREATE INDEX notifications_notifiable_type_notifiable_id_read_at_index ON public.notifications USING btree (notifiable_type, notifiable_id, read_at);

CREATE INDEX sessions_last_activity_index ON public.sessions USING btree (last_activity);

CREATE INDEX sessions_user_id_index ON public.sessions USING btree (user_id);

CREATE INDEX warranty_claims_status_index ON public.warranty_claims USING btree (status);

ALTER TABLE ONLY public.asset_activities
    ADD CONSTRAINT asset_activities_asset_id_foreign FOREIGN KEY (asset_id) REFERENCES public.assets(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.asset_activities
    ADD CONSTRAINT asset_activities_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.asset_assignments
    ADD CONSTRAINT asset_assignments_asset_id_foreign FOREIGN KEY (asset_id) REFERENCES public.assets(id);

ALTER TABLE ONLY public.asset_assignments
    ADD CONSTRAINT asset_assignments_assigned_by_user_id_foreign FOREIGN KEY (assigned_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.asset_assignments
    ADD CONSTRAINT asset_assignments_department_id_foreign FOREIGN KEY (department_id) REFERENCES public.departments(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.asset_assignments
    ADD CONSTRAINT asset_assignments_employee_id_foreign FOREIGN KEY (employee_id) REFERENCES public.employees(id);

ALTER TABLE ONLY public.asset_disposals
    ADD CONSTRAINT asset_disposals_asset_id_foreign FOREIGN KEY (asset_id) REFERENCES public.assets(id) ON DELETE RESTRICT;

ALTER TABLE ONLY public.asset_disposals
    ADD CONSTRAINT asset_disposals_requested_by_user_id_foreign FOREIGN KEY (requested_by_user_id) REFERENCES public.users(id) ON DELETE RESTRICT;

ALTER TABLE ONLY public.asset_disposals
    ADD CONSTRAINT asset_disposals_reviewed_by_user_id_foreign FOREIGN KEY (reviewed_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.asset_purchase_records
    ADD CONSTRAINT asset_purchase_records_asset_id_foreign FOREIGN KEY (asset_id) REFERENCES public.assets(id) ON DELETE RESTRICT;

ALTER TABLE ONLY public.asset_purchase_records
    ADD CONSTRAINT asset_purchase_records_category_id_foreign FOREIGN KEY (category_id) REFERENCES public.categories(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.asset_purchase_records
    ADD CONSTRAINT asset_purchase_records_recorded_by_user_id_foreign FOREIGN KEY (recorded_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.asset_request_histories
    ADD CONSTRAINT asset_request_histories_asset_id_foreign FOREIGN KEY (asset_id) REFERENCES public.assets(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.asset_request_histories
    ADD CONSTRAINT asset_request_histories_asset_request_id_foreign FOREIGN KEY (asset_request_id) REFERENCES public.asset_requests(id) ON DELETE RESTRICT;

ALTER TABLE ONLY public.asset_request_histories
    ADD CONSTRAINT asset_request_histories_performed_by_user_id_foreign FOREIGN KEY (performed_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.asset_requests
    ADD CONSTRAINT asset_requests_cancelled_by_user_id_foreign FOREIGN KEY (cancelled_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.asset_requests
    ADD CONSTRAINT asset_requests_category_id_foreign FOREIGN KEY (category_id) REFERENCES public.categories(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.asset_requests
    ADD CONSTRAINT asset_requests_department_id_foreign FOREIGN KEY (department_id) REFERENCES public.departments(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.asset_requests
    ADD CONSTRAINT asset_requests_fulfilled_asset_id_foreign FOREIGN KEY (fulfilled_asset_id) REFERENCES public.assets(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.asset_requests
    ADD CONSTRAINT asset_requests_requester_user_id_foreign FOREIGN KEY (requester_user_id) REFERENCES public.users(id) ON DELETE CASCADE;

ALTER TABLE ONLY public.asset_requests
    ADD CONSTRAINT asset_requests_reviewed_by_user_id_foreign FOREIGN KEY (reviewed_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.asset_return_requests
    ADD CONSTRAINT asset_return_requests_asset_assignment_id_foreign FOREIGN KEY (asset_assignment_id) REFERENCES public.asset_assignments(id) ON DELETE CASCADE;

ALTER TABLE ONLY public.asset_return_requests
    ADD CONSTRAINT asset_return_requests_asset_id_foreign FOREIGN KEY (asset_id) REFERENCES public.assets(id);

ALTER TABLE ONLY public.asset_return_requests
    ADD CONSTRAINT asset_return_requests_asset_return_id_foreign FOREIGN KEY (asset_return_id) REFERENCES public.asset_returns(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.asset_return_requests
    ADD CONSTRAINT asset_return_requests_employee_id_foreign FOREIGN KEY (employee_id) REFERENCES public.employees(id);

ALTER TABLE ONLY public.asset_return_requests
    ADD CONSTRAINT asset_return_requests_handled_by_user_id_foreign FOREIGN KEY (handled_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.asset_return_requests
    ADD CONSTRAINT asset_return_requests_requested_by_user_id_foreign FOREIGN KEY (requested_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.asset_returns
    ADD CONSTRAINT asset_returns_asset_assignment_id_foreign FOREIGN KEY (asset_assignment_id) REFERENCES public.asset_assignments(id);

ALTER TABLE ONLY public.asset_returns
    ADD CONSTRAINT asset_returns_asset_id_foreign FOREIGN KEY (asset_id) REFERENCES public.assets(id);

ALTER TABLE ONLY public.asset_returns
    ADD CONSTRAINT asset_returns_received_by_user_id_foreign FOREIGN KEY (received_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.asset_status_histories
    ADD CONSTRAINT asset_status_histories_asset_id_foreign FOREIGN KEY (asset_id) REFERENCES public.assets(id);

ALTER TABLE ONLY public.asset_status_histories
    ADD CONSTRAINT asset_status_histories_changed_by_user_id_foreign FOREIGN KEY (changed_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.asset_transfers
    ADD CONSTRAINT asset_transfers_asset_id_foreign FOREIGN KEY (asset_id) REFERENCES public.assets(id);

ALTER TABLE ONLY public.asset_transfers
    ADD CONSTRAINT asset_transfers_authorized_by_user_id_foreign FOREIGN KEY (authorized_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.asset_transfers
    ADD CONSTRAINT asset_transfers_from_employee_id_foreign FOREIGN KEY (from_employee_id) REFERENCES public.employees(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.asset_transfers
    ADD CONSTRAINT asset_transfers_from_location_id_foreign FOREIGN KEY (from_location_id) REFERENCES public.locations(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.asset_transfers
    ADD CONSTRAINT asset_transfers_to_employee_id_foreign FOREIGN KEY (to_employee_id) REFERENCES public.employees(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.asset_transfers
    ADD CONSTRAINT asset_transfers_to_location_id_foreign FOREIGN KEY (to_location_id) REFERENCES public.locations(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.asset_verification_items
    ADD CONSTRAINT asset_verification_items_asset_id_foreign FOREIGN KEY (asset_id) REFERENCES public.assets(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.asset_verification_items
    ADD CONSTRAINT asset_verification_items_asset_verification_session_id_foreign FOREIGN KEY (asset_verification_session_id) REFERENCES public.asset_verification_sessions(id) ON DELETE CASCADE;

ALTER TABLE ONLY public.asset_verification_sessions
    ADD CONSTRAINT asset_verification_sessions_verified_by_user_id_foreign FOREIGN KEY (verified_by_user_id) REFERENCES public.users(id) ON DELETE RESTRICT;

ALTER TABLE ONLY public.asset_warranties
    ADD CONSTRAINT asset_warranties_asset_id_foreign FOREIGN KEY (asset_id) REFERENCES public.assets(id) ON DELETE RESTRICT;

ALTER TABLE ONLY public.asset_warranties
    ADD CONSTRAINT asset_warranties_recorded_by_user_id_foreign FOREIGN KEY (recorded_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.assets
    ADD CONSTRAINT assets_category_id_foreign FOREIGN KEY (category_id) REFERENCES public.categories(id);

ALTER TABLE ONLY public.assets
    ADD CONSTRAINT assets_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.assets
    ADD CONSTRAINT assets_current_employee_id_foreign FOREIGN KEY (current_employee_id) REFERENCES public.employees(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.assets
    ADD CONSTRAINT assets_location_id_foreign FOREIGN KEY (location_id) REFERENCES public.locations(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.assets
    ADD CONSTRAINT assets_purchase_record_id_foreign FOREIGN KEY (purchase_record_id) REFERENCES public.asset_purchase_records(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.assets
    ADD CONSTRAINT assets_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.categories
    ADD CONSTRAINT categories_parent_id_foreign FOREIGN KEY (parent_id) REFERENCES public.categories(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.employees
    ADD CONSTRAINT employees_branch_id_foreign FOREIGN KEY (branch_id) REFERENCES public.branches(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.employees
    ADD CONSTRAINT employees_department_id_foreign FOREIGN KEY (department_id) REFERENCES public.departments(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.employees
    ADD CONSTRAINT employees_location_id_foreign FOREIGN KEY (location_id) REFERENCES public.locations(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.employees
    ADD CONSTRAINT employees_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.locations
    ADD CONSTRAINT locations_branch_id_foreign FOREIGN KEY (branch_id) REFERENCES public.branches(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.locations
    ADD CONSTRAINT locations_parent_id_foreign FOREIGN KEY (parent_id) REFERENCES public.locations(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.maintenance_histories
    ADD CONSTRAINT maintenance_histories_asset_id_foreign FOREIGN KEY (asset_id) REFERENCES public.assets(id) ON DELETE RESTRICT;

ALTER TABLE ONLY public.maintenance_histories
    ADD CONSTRAINT maintenance_histories_maintenance_record_id_foreign FOREIGN KEY (maintenance_record_id) REFERENCES public.maintenance_records(id) ON DELETE RESTRICT;

ALTER TABLE ONLY public.maintenance_histories
    ADD CONSTRAINT maintenance_histories_performed_by_user_id_foreign FOREIGN KEY (performed_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.maintenance_records
    ADD CONSTRAINT maintenance_records_approved_by_user_id_foreign FOREIGN KEY (approved_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.maintenance_records
    ADD CONSTRAINT maintenance_records_asset_id_foreign FOREIGN KEY (asset_id) REFERENCES public.assets(id) ON DELETE RESTRICT;

ALTER TABLE ONLY public.maintenance_records
    ADD CONSTRAINT maintenance_records_assigned_to_user_id_foreign FOREIGN KEY (assigned_to_user_id) REFERENCES public.users(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.maintenance_records
    ADD CONSTRAINT maintenance_records_created_by_user_id_foreign FOREIGN KEY (created_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.maintenance_records
    ADD CONSTRAINT maintenance_records_received_by_user_id_foreign FOREIGN KEY (received_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.maintenance_records
    ADD CONSTRAINT maintenance_records_sent_by_user_id_foreign FOREIGN KEY (sent_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_role_id_foreign FOREIGN KEY (role_id) REFERENCES public.roles(id) ON DELETE SET NULL;

ALTER TABLE ONLY public.warranty_claims
    ADD CONSTRAINT warranty_claims_asset_warranty_id_foreign FOREIGN KEY (asset_warranty_id) REFERENCES public.asset_warranties(id) ON DELETE CASCADE;

ALTER TABLE ONLY public.warranty_claims
    ADD CONSTRAINT warranty_claims_created_by_user_id_foreign FOREIGN KEY (created_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;
