<?php
/**
 * Idempotent migration script to add new tables & columns to existing gidaonline.sqlite
 */
require_once __DIR__ . '/../app/Database.php';

$pdo = Database::pdo();

$pdo->exec("
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_code TEXT NOT NULL UNIQUE,
    full_name TEXT NOT NULL,
    phone TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    residential_address TEXT NOT NULL,
    state TEXT NOT NULL DEFAULT 'Kano',
    lga TEXT NOT NULL DEFAULT 'Nassarawa',
    nin TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'suspended')),
    password_hash TEXT NOT NULL,
    last_login_at TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS tax_rules (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    authority_name TEXT NOT NULL,
    description TEXT NOT NULL,
    charge_type TEXT NOT NULL CHECK (charge_type IN ('flat', 'percentage')),
    amount_or_rate REAL NOT NULL DEFAULT 0,
    applies_to TEXT NOT NULL DEFAULT 'both' CHECK (applies_to IN ('rent', 'purchase', 'both')),
    payment_portal_url TEXT DEFAULT '',
    is_active INTEGER NOT NULL DEFAULT 1,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS user_searches (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    filters_json TEXT NOT NULL,
    results_count INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS user_transactions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    transaction_ref TEXT NOT NULL UNIQUE,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    property_id INTEGER NOT NULL REFERENCES properties(id) ON DELETE RESTRICT,
    listing_option TEXT NOT NULL DEFAULT 'rent',
    base_price INTEGER NOT NULL DEFAULT 0,
    taxes_json TEXT NOT NULL DEFAULT '[]',
    total_taxes INTEGER NOT NULL DEFAULT 0,
    total_payable INTEGER NOT NULL DEFAULT 0,
    payment_method TEXT NOT NULL DEFAULT 'Bank Transfer',
    payment_provider TEXT NOT NULL DEFAULT 'sandbox_treasury',
    payment_status TEXT NOT NULL DEFAULT 'pending_verification' CHECK (payment_status IN ('pending_verification', 'verified', 'failed')),
    verified_by_officer_id INTEGER REFERENCES officers(id) ON DELETE SET NULL,
    verified_at TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);
");

// Safely add new columns to properties if they don't exist
$cols = $pdo->query("PRAGMA table_info(properties)")->fetchAll(PDO::FETCH_COLUMN, 1);
if (!in_array('state', $cols, true)) {
    $pdo->exec("ALTER TABLE properties ADD COLUMN state TEXT NOT NULL DEFAULT 'Kano'");
}
if (!in_array('lga', $cols, true)) {
    $pdo->exec("ALTER TABLE properties ADD COLUMN lga TEXT NOT NULL DEFAULT 'Nassarawa'");
}
if (!in_array('town', $cols, true)) {
    $pdo->exec("ALTER TABLE properties ADD COLUMN town TEXT NOT NULL DEFAULT ''");
}
if (!in_array('listing_option', $cols, true)) {
    $pdo->exec("ALTER TABLE properties ADD COLUMN listing_option TEXT NOT NULL DEFAULT 'rent'");
}

// Backfill town/lga from neighborhood for existing records
$pdo->exec("UPDATE properties SET town = neighborhood WHERE town = '' OR town IS NULL");

// Seed default configurable KSHRA statutory fee if tax_rules is empty
$taxCount = (int)$pdo->query("SELECT COUNT(*) FROM tax_rules")->fetchColumn();
if ($taxCount === 0) {
    $pdo->prepare(
        'INSERT INTO tax_rules (name, authority_name, description, charge_type, amount_or_rate, applies_to, payment_portal_url, is_active)
         VALUES (?, ?, ?, ?, ?, ?, ?, 1)'
    )->execute([
        'State Tenancy Registration & Filing Fee',
        'Kano State Housing & Tenancy Regulatory Authority (KSHRA)',
        'Statutory filing fee for tenancy dossier indexing, agreement registration, and QR-verifiable certificate issuance.',
        'flat',
        10000,
        'rent',
        ''
    ]);
}

echo "Migration complete.\n";
