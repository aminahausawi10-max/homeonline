PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS officers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    staff_id TEXT NOT NULL UNIQUE,
    full_name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    phone TEXT NOT NULL,
    role TEXT NOT NULL CHECK (role IN ('super_admin', 'registrar', 'compliance_officer', 'finance_officer')),
    designation TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'suspended')),
    password_hash TEXT NOT NULL,
    last_login_at TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS landlords (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    phone TEXT NOT NULL,
    nin TEXT NOT NULL,
    residential_address TEXT NOT NULL,
    verification_status TEXT NOT NULL DEFAULT 'pending' CHECK (verification_status IN ('pending', 'verified', 'rejected', 'suspended')),
    verification_notes TEXT,
    verified_by_officer_id INTEGER REFERENCES officers(id) ON DELETE SET NULL,
    verified_at TEXT,
    password_hash TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS properties (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    registry_code TEXT NOT NULL UNIQUE,
    landlord_id INTEGER NOT NULL REFERENCES landlords(id) ON DELETE CASCADE,
    title TEXT NOT NULL,
    neighborhood TEXT NOT NULL,
    street_address TEXT NOT NULL,
    property_type TEXT NOT NULL,
    bedrooms INTEGER NOT NULL DEFAULT 1,
    bathrooms INTEGER NOT NULL DEFAULT 1,
    condition_type TEXT NOT NULL CHECK (condition_type IN ('Newly Built', 'Renovated', 'Standard')),
    annual_rent INTEGER NOT NULL,
    caution_deposit INTEGER NOT NULL DEFAULT 0,
    service_charge INTEGER NOT NULL DEFAULT 0,
    description TEXT NOT NULL,
    amenities_json TEXT NOT NULL DEFAULT '[]',
    latitude REAL NOT NULL DEFAULT 12.0022,
    longitude REAL NOT NULL DEFAULT 8.5920,
    verification_status TEXT NOT NULL DEFAULT 'pending' CHECK (verification_status IN ('pending', 'verified', 'rejected', 'suspended')),
    listing_status TEXT NOT NULL DEFAULT 'active' CHECK (listing_status IN ('active', 'inactive', 'rented')),
    verified_by_officer_id INTEGER REFERENCES officers(id) ON DELETE SET NULL,
    verified_at TEXT,
    is_featured INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS property_photos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    property_id INTEGER NOT NULL REFERENCES properties(id) ON DELETE CASCADE,
    file_path TEXT NOT NULL,
    caption TEXT NOT NULL DEFAULT '',
    sort_order INTEGER NOT NULL DEFAULT 0,
    is_primary INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS property_enquiries (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    property_id INTEGER NOT NULL REFERENCES properties(id) ON DELETE CASCADE,
    landlord_id INTEGER NOT NULL REFERENCES landlords(id) ON DELETE CASCADE,
    sender_name TEXT NOT NULL,
    sender_email TEXT NOT NULL,
    sender_phone TEXT NOT NULL,
    message TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'new' CHECK (status IN ('new', 'replied', 'closed')),
    landlord_reply TEXT,
    replied_at TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS tenancy_applications (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    tracking_id TEXT NOT NULL UNIQUE,
    draft_token TEXT NOT NULL UNIQUE,
    property_id INTEGER NOT NULL REFERENCES properties(id) ON DELETE RESTRICT,
    current_step INTEGER NOT NULL DEFAULT 1,
    status TEXT NOT NULL DEFAULT 'draft' CHECK (status IN ('draft', 'pending_payment_verification', 'pending_review', 'approved', 'rejected', 'flagged', 'revoked')),

    -- Step 1: Property & Payment
    annual_rent INTEGER NOT NULL DEFAULT 0,
    registration_fee INTEGER NOT NULL DEFAULT 10000,
    total_payable INTEGER NOT NULL DEFAULT 0,
    payment_method TEXT NOT NULL DEFAULT 'Bank Transfer',
    payment_provider TEXT NOT NULL DEFAULT 'sandbox_treasury',
    payment_reference TEXT,
    payment_status TEXT NOT NULL DEFAULT 'unpaid' CHECK (payment_status IN ('unpaid', 'pending_verification', 'verified', 'failed')),
    payment_verified_at TEXT,
    payment_verified_by_officer_id INTEGER REFERENCES officers(id) ON DELETE SET NULL,
    payment_receipt_note TEXT,

    -- Step 2: Government Tenancy Laws & Agreement
    laws_agreed INTEGER NOT NULL DEFAULT 0,
    laws_agreed_at TEXT,
    tenancy_start_date TEXT,
    tenancy_duration_months INTEGER NOT NULL DEFAULT 12,

    -- Step 3: Primary Tenant Information
    tenant_photo_path TEXT,
    tenant_full_name TEXT,
    tenant_phone TEXT,
    tenant_email TEXT,
    tenant_nin TEXT,
    tenant_occupation TEXT,
    tenant_current_address TEXT,
    tenant_workplace_address TEXT,

    -- Step 4: Employment & Workplace Information
    employer_name TEXT,
    workplace_department TEXT,
    supervisor_name TEXT,
    supervisor_phone TEXT,

    -- Step 5: Family & Dependents
    marital_status TEXT,
    spouse_name TEXT,
    spouse_phone TEXT,
    dependents_count INTEGER NOT NULL DEFAULT 0,

    -- Step 6: Two Next-of-Kin Records
    nok1_name TEXT,
    nok1_relationship TEXT,
    nok1_phone TEXT,
    nok1_address TEXT,
    nok2_name TEXT,
    nok2_relationship TEXT,
    nok2_phone TEXT,
    nok2_address TEXT,

    -- Step 7: Legal Guarantor Information
    guarantor_name TEXT,
    guarantor_relationship TEXT,
    guarantor_phone TEXT,
    guarantor_nin TEXT,
    guarantor_workplace TEXT,
    guarantor_address TEXT,

    -- Step 8: Review, Consent & Submission
    consent_confirmed INTEGER NOT NULL DEFAULT 0,
    digital_signature TEXT,
    submitted_at TEXT,
    reviewed_by_officer_id INTEGER REFERENCES officers(id) ON DELETE SET NULL,
    reviewed_at TEXT,
    review_notes TEXT,
    watchlist_flag INTEGER NOT NULL DEFAULT 0,

    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS certificates (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    application_id INTEGER NOT NULL UNIQUE REFERENCES tenancy_applications(id) ON DELETE CASCADE,
    tracking_id TEXT NOT NULL UNIQUE,
    certificate_number TEXT NOT NULL UNIQUE,
    status TEXT NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'active', 'revoked')),
    issued_by_officer_id INTEGER REFERENCES officers(id) ON DELETE SET NULL,
    issued_at TEXT,
    revoked_by_officer_id INTEGER REFERENCES officers(id) ON DELETE SET NULL,
    revoked_at TEXT,
    revocation_reason TEXT,
    qr_verification_hash TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS complaints (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    reference_code TEXT NOT NULL UNIQUE,
    tracking_id TEXT,
    property_id INTEGER REFERENCES properties(id) ON DELETE SET NULL,
    complainant_name TEXT NOT NULL,
    complainant_phone TEXT NOT NULL,
    complainant_email TEXT,
    complainant_role TEXT NOT NULL CHECK (complainant_role IN ('tenant', 'landlord', 'neighbor', 'other')),
    category TEXT NOT NULL CHECK (category IN ('illegal_eviction', 'unapproved_rent_hike', 'deposit_dispute', 'property_damage', 'fraud_suspected', 'other')),
    subject TEXT NOT NULL,
    description TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'open' CHECK (status IN ('open', 'under_mediation', 'resolved', 'dismissed')),
    assigned_officer_id INTEGER REFERENCES officers(id) ON DELETE SET NULL,
    resolution_notes TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS notifications (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    recipient_type TEXT NOT NULL CHECK (recipient_type IN ('tenant', 'landlord', 'officer')),
    recipient_id INTEGER,
    recipient_contact TEXT NOT NULL,
    channel TEXT NOT NULL CHECK (channel IN ('email', 'sms', 'in_app')),
    subject TEXT NOT NULL,
    message TEXT NOT NULL,
    delivery_status TEXT NOT NULL DEFAULT 'logged_sandbox' CHECK (delivery_status IN ('queued', 'sent', 'logged_sandbox')),
    is_read INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS audit_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    actor_type TEXT NOT NULL CHECK (actor_type IN ('officer', 'landlord', 'tenant', 'system')),
    actor_id INTEGER,
    actor_name TEXT NOT NULL,
    action TEXT NOT NULL,
    entity_type TEXT NOT NULL,
    entity_id TEXT,
    details_json TEXT NOT NULL DEFAULT '{}',
    ip_address TEXT NOT NULL DEFAULT '127.0.0.1',
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX IF NOT EXISTS idx_properties_filter ON properties(verification_status, listing_status, neighborhood, property_type);
CREATE INDEX IF NOT EXISTS idx_applications_tracking ON tenancy_applications(tracking_id);
CREATE INDEX IF NOT EXISTS idx_applications_draft ON tenancy_applications(draft_token);
CREATE INDEX IF NOT EXISTS idx_applications_status ON tenancy_applications(status);
CREATE INDEX IF NOT EXISTS idx_certificates_tracking ON certificates(tracking_id);
CREATE INDEX IF NOT EXISTS idx_audit_created ON audit_logs(created_at DESC);
