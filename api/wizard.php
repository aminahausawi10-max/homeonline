<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Database.php';
require_once __DIR__ . '/../app/Helpers.php';
require_once __DIR__ . '/../app/Csrf.php';
require_once __DIR__ . '/../app/Validator.php';
require_once __DIR__ . '/../app/Uploader.php';
require_once __DIR__ . '/../app/Mailer.php';
require_once __DIR__ . '/../app/Audit.php';

$pdo = Database::pdo();
$method = $_SERVER['REQUEST_METHOD'];

// GET: Fetch an existing draft by draft_token
if ($method === 'GET') {
    $token = trim((string)($_GET['draft'] ?? ''));
    if ($token === '') {
        json_response(['ok' => false, 'error' => 'Draft token is required.'], 400);
    }
    $stmt = $pdo->prepare(
        'SELECT a.*, p.title AS property_title, p.registry_code, p.neighborhood, p.annual_rent AS prop_annual_rent
         FROM tenancy_applications a
         JOIN properties p ON p.id = a.property_id
         WHERE a.draft_token = ? LIMIT 1'
    );
    $stmt->execute([$token]);
    $app = $stmt->fetch();
    if (!$app) {
        json_response(['ok' => false, 'error' => 'Application draft not found.'], 404);
    }
    json_response(['ok' => true, 'application' => $app]);
}

if ($method !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

Csrf::requireValid();

// Handle multipart passport upload separately
if (($_POST['action'] ?? '') === 'upload_passport') {
    $draftToken = Validator::cleanString($_POST['draft_token'] ?? '', 80);
    $stmt = $pdo->prepare('SELECT id FROM tenancy_applications WHERE draft_token = ? LIMIT 1');
    $stmt->execute([$draftToken]);
    $app = $stmt->fetch();
    if (!$app) {
        json_response(['ok' => false, 'error' => 'Application draft not found.'], 404);
    }
    if (empty($_FILES['passport_photo'])) {
        json_response(['ok' => false, 'error' => 'Please choose an image file.'], 422);
    }
    $upload = Uploader::storeImage($_FILES['passport_photo'], 'passports');
    if (!$upload['ok']) {
        json_response($upload, 422);
    }
    $pdo->prepare('UPDATE tenancy_applications SET tenant_photo_path = ?, updated_at = datetime("now") WHERE id = ?')
        ->execute([$upload['path'], (int)$app['id']]);

    json_response(['ok' => true, 'path' => $upload['path']]);
}

$input = get_json_input();
$action = $input['action'] ?? 'save_step';

// Create or switch property draft
if ($action === 'init_draft') {
    $propertyId = (int)($input['property_id'] ?? 0);
    $propStmt = $pdo->prepare("SELECT * FROM properties WHERE id = ? AND verification_status = 'verified' AND listing_status = 'active' LIMIT 1");
    $propStmt->execute([$propertyId]);
    $prop = $propStmt->fetch();
    if (!$prop) {
        json_response(['ok' => false, 'error' => 'Please select an active verified property.'], 422);
    }

    $trackingId = generate_code('STHR', 4);
    $draftToken = bin2hex(random_bytes(16));
    $annualRent = (int)$prop['annual_rent'];
    $totalPayable = $annualRent + STATE_REGISTRATION_FEE;

    $stmt = $pdo->prepare(
        'INSERT INTO tenancy_applications (
            tracking_id, draft_token, property_id, current_step, status,
            annual_rent, registration_fee, total_payable, tenancy_start_date
        ) VALUES (?, ?, ?, 1, "draft", ?, ?, ?, date("now"))'
    );
    $stmt->execute([$trackingId, $draftToken, $propertyId, $annualRent, STATE_REGISTRATION_FEE, $totalPayable]);
    $appId = (int)$pdo->lastInsertId();

    $fetch = $pdo->prepare('SELECT * FROM tenancy_applications WHERE id = ?');
    $fetch->execute([$appId]);

    json_response([
        'ok'          => true,
        'application' => $fetch->fetch(),
    ]);
}

// Auto-save or validate+save step or final submit
$draftToken = Validator::cleanString($input['draft_token'] ?? '', 80);
$stmt = $pdo->prepare('SELECT * FROM tenancy_applications WHERE draft_token = ? LIMIT 1');
$stmt->execute([$draftToken]);
$app = $stmt->fetch();

if (!$app) {
    json_response(['ok' => false, 'error' => 'Draft application not found. Please start a new registration.'], 404);
}
if (!in_array($app['status'], ['draft', 'pending_payment_verification'], true) && $action === 'submit_final') {
    json_response(['ok' => false, 'error' => 'This application has already been submitted (' . $app['status'] . ').'], 409);
}

$step = max(1, min(8, (int)($input['step'] ?? $app['current_step'])));
$validate = !empty($input['validate']);
$errors = [];

// Extract updatable fields safely
$propertyId = !empty($input['property_id']) ? (int)$input['property_id'] : (int)$app['property_id'];
if ($propertyId !== (int)$app['property_id'] && $app['status'] === 'draft' && $app['payment_status'] === 'unpaid') {
    $propStmt = $pdo->prepare("SELECT annual_rent FROM properties WHERE id = ? AND verification_status = 'verified' AND listing_status = 'active'");
    $propStmt->execute([$propertyId]);
    $newProp = $propStmt->fetch();
    if ($newProp) {
        $app['property_id'] = $propertyId;
        $app['annual_rent'] = (int)$newProp['annual_rent'];
        $app['total_payable'] = (int)$newProp['annual_rent'] + STATE_REGISTRATION_FEE;
    }
}

$fields = [
    'property_id'              => (int)$app['property_id'],
    'annual_rent'              => (int)$app['annual_rent'],
    'total_payable'            => (int)$app['total_payable'],
    'current_step'             => max((int)$app['current_step'], $step),
    'payment_method'           => Validator::cleanString($input['payment_method'] ?? $app['payment_method'], 40),
    'laws_agreed'              => isset($input['laws_agreed']) ? ((int)(bool)$input['laws_agreed']) : (int)$app['laws_agreed'],
    'tenancy_start_date'       => Validator::cleanString($input['tenancy_start_date'] ?? $app['tenancy_start_date'], 20),
    'tenancy_duration_months'  => Validator::positiveInt($input['tenancy_duration_months'] ?? $app['tenancy_duration_months'], 6, 60),
    'tenant_full_name'         => Validator::cleanString($input['tenant_full_name'] ?? $app['tenant_full_name'], 140),
    'tenant_phone'             => Validator::cleanString($input['tenant_phone'] ?? $app['tenant_phone'], 30),
    'tenant_email'             => Validator::cleanString($input['tenant_email'] ?? $app['tenant_email'], 160),
    'tenant_nin'               => Validator::normalizeNin((string)($input['tenant_nin'] ?? $app['tenant_nin'])),
    'tenant_occupation'        => Validator::cleanString($input['tenant_occupation'] ?? $app['tenant_occupation'], 120),
    'tenant_current_address'   => Validator::cleanString($input['tenant_current_address'] ?? $app['tenant_current_address'], 250),
    'tenant_workplace_address' => Validator::cleanString($input['tenant_workplace_address'] ?? $app['tenant_workplace_address'], 250),
    'employer_name'            => Validator::cleanString($input['employer_name'] ?? $app['employer_name'], 160),
    'workplace_department'     => Validator::cleanString($input['workplace_department'] ?? $app['workplace_department'], 120),
    'supervisor_name'          => Validator::cleanString($input['supervisor_name'] ?? $app['supervisor_name'], 140),
    'supervisor_phone'         => Validator::cleanString($input['supervisor_phone'] ?? $app['supervisor_phone'], 30),
    'marital_status'           => Validator::cleanString($input['marital_status'] ?? $app['marital_status'], 40),
    'spouse_name'              => Validator::cleanString($input['spouse_name'] ?? $app['spouse_name'], 140),
    'spouse_phone'             => Validator::cleanString($input['spouse_phone'] ?? $app['spouse_phone'], 30),
    'dependents_count'         => Validator::positiveInt($input['dependents_count'] ?? $app['dependents_count'], 0, 30),
    'nok1_name'                => Validator::cleanString($input['nok1_name'] ?? $app['nok1_name'], 140),
    'nok1_relationship'        => Validator::cleanString($input['nok1_relationship'] ?? $app['nok1_relationship'], 60),
    'nok1_phone'               => Validator::cleanString($input['nok1_phone'] ?? $app['nok1_phone'], 30),
    'nok1_address'             => Validator::cleanString($input['nok1_address'] ?? $app['nok1_address'], 250),
    'nok2_name'                => Validator::cleanString($input['nok2_name'] ?? $app['nok2_name'], 140),
    'nok2_relationship'        => Validator::cleanString($input['nok2_relationship'] ?? $app['nok2_relationship'], 60),
    'nok2_phone'               => Validator::cleanString($input['nok2_phone'] ?? $app['nok2_phone'], 30),
    'nok2_address'             => Validator::cleanString($input['nok2_address'] ?? $app['nok2_address'], 250),
    'guarantor_name'           => Validator::cleanString($input['guarantor_name'] ?? $app['guarantor_name'], 140),
    'guarantor_relationship'   => Validator::cleanString($input['guarantor_relationship'] ?? $app['guarantor_relationship'], 80),
    'guarantor_phone'          => Validator::cleanString($input['guarantor_phone'] ?? $app['guarantor_phone'], 30),
    'guarantor_nin'            => Validator::normalizeNin((string)($input['guarantor_nin'] ?? $app['guarantor_nin'])),
    'guarantor_workplace'      => Validator::cleanString($input['guarantor_workplace'] ?? $app['guarantor_workplace'], 250),
    'guarantor_address'        => Validator::cleanString($input['guarantor_address'] ?? $app['guarantor_address'], 250),
    'consent_confirmed'        => isset($input['consent_confirmed']) ? ((int)(bool)$input['consent_confirmed']) : (int)$app['consent_confirmed'],
    'digital_signature'        => Validator::cleanString($input['digital_signature'] ?? $app['digital_signature'], 140),
];

// Step-specific validation when advancing or submitting
if ($validate || $action === 'submit_final') {
    $stepsToCheck = ($action === 'submit_final') ? [1, 2, 3, 4, 5, 6, 7, 8] : [$step];

    foreach ($stepsToCheck as $checkStep) {
        if ($checkStep === 1) {
            if (empty($app['payment_reference']) && $app['payment_status'] === 'unpaid') {
                $errors['payment'] = 'Please initialize payment to generate a verified payment or treasury invoice reference before continuing.';
            }
        }
        if ($checkStep === 2) {
            if ((int)$fields['laws_agreed'] !== 1) {
                $errors['laws_agreed'] = 'You must read and agree to the State Government Tenancy Laws.';
            }
            if ($fields['tenancy_start_date'] === '') {
                $errors['tenancy_start_date'] = 'Proposed tenancy start date is required.';
            }
        }
        if ($checkStep === 3) {
            if ($fields['tenant_full_name'] === '') $errors['tenant_full_name'] = 'Full name is required.';
            if (!Validator::isValidNigerianPhone($fields['tenant_phone'])) $errors['tenant_phone'] = 'Valid phone number is required.';
            if (!Validator::isValidEmail($fields['tenant_email'])) $errors['tenant_email'] = 'Valid email address is required.';
            if (!Validator::isValidNin($fields['tenant_nin'])) $errors['tenant_nin'] = 'Valid 11-digit NIN is required.';
            if ($fields['tenant_occupation'] === '') $errors['tenant_occupation'] = 'Occupation is required.';
            if ($fields['tenant_current_address'] === '') $errors['tenant_current_address'] = 'Current residential address is required.';
            if ($fields['tenant_workplace_address'] === '') $errors['tenant_workplace_address'] = 'Business/workplace address is required.';
        }
        if ($checkStep === 4) {
            if ($fields['employer_name'] === '') $errors['employer_name'] = 'Employer or business name is required.';
            if ($fields['workplace_department'] === '') $errors['workplace_department'] = 'Department or shop number is required.';
            if ($fields['supervisor_name'] === '') $errors['supervisor_name'] = 'Supervisor or colleague full name is required.';
            if (!Validator::isValidNigerianPhone($fields['supervisor_phone'])) $errors['supervisor_phone'] = 'Valid supervisor/colleague phone number is required.';
        }
        if ($checkStep === 5) {
            if (!in_array($fields['marital_status'], ['Married', 'Single', 'Divorced / Widowed'], true)) {
                $errors['marital_status'] = 'Please select your marital status.';
            }
            if ($fields['marital_status'] === 'Married' && $fields['spouse_name'] === '') {
                $errors['spouse_name'] = 'Spouse full name is required when Married is selected.';
            }
        }
        if ($checkStep === 6) {
            if ($fields['nok1_name'] === '') $errors['nok1_name'] = 'Primary next-of-kin name is required.';
            if ($fields['nok1_relationship'] === '') $errors['nok1_relationship'] = 'Primary next-of-kin relationship is required.';
            if (!Validator::isValidNigerianPhone($fields['nok1_phone'])) $errors['nok1_phone'] = 'Valid primary next-of-kin phone is required.';
            if ($fields['nok1_address'] === '') $errors['nok1_address'] = 'Primary next-of-kin address is required.';

            if ($fields['nok2_name'] === '') $errors['nok2_name'] = 'Secondary next-of-kin name is required.';
            if ($fields['nok2_relationship'] === '') $errors['nok2_relationship'] = 'Secondary next-of-kin relationship is required.';
            if (!Validator::isValidNigerianPhone($fields['nok2_phone'])) $errors['nok2_phone'] = 'Valid secondary next-of-kin phone is required.';
            if ($fields['nok2_address'] === '') $errors['nok2_address'] = 'Secondary next-of-kin address is required.';
        }
        if ($checkStep === 7) {
            if ($fields['guarantor_name'] === '') $errors['guarantor_name'] = 'Legal guarantor full name is required.';
            if ($fields['guarantor_relationship'] === '') $errors['guarantor_relationship'] = 'Guarantor relationship is required.';
            if (!Validator::isValidNigerianPhone($fields['guarantor_phone'])) $errors['guarantor_phone'] = 'Valid guarantor phone number is required.';
            if (!Validator::isValidNin($fields['guarantor_nin'])) $errors['guarantor_nin'] = 'Valid 11-digit guarantor NIN is required.';
            if ($fields['guarantor_workplace'] === '') $errors['guarantor_workplace'] = 'Guarantor occupation and workplace address are required.';
            if ($fields['guarantor_address'] === '') $errors['guarantor_address'] = 'Guarantor residential address is required.';
        }
        if ($checkStep === 8 && $action === 'submit_final') {
            if ((int)$fields['consent_confirmed'] !== 1) {
                $errors['consent_confirmed'] = 'Final legal declaration and consent confirmation is required.';
            }
            if ($fields['digital_signature'] === '') {
                $errors['digital_signature'] = 'Please type your full legal name as digital signature.';
            }
        }
    }
}

if (!empty($errors)) {
    json_response(['ok' => false, 'error' => 'Please correct the highlighted fields.', 'errors' => $errors], 422);
}

$lawsAgreedAt = ((int)$fields['laws_agreed'] === 1 && empty($app['laws_agreed_at']))
    ? date('Y-m-d H:i:s')
    : $app['laws_agreed_at'];

$newStatus = $app['status'];
$submittedAt = $app['submitted_at'];
if ($action === 'submit_final') {
    $newStatus = ($app['payment_status'] === 'verified') ? 'pending_review' : 'pending_payment_verification';
    $submittedAt = date('Y-m-d H:i:s');
}

$sql = 'UPDATE tenancy_applications SET
    property_id = :property_id,
    annual_rent = :annual_rent,
    total_payable = :total_payable,
    current_step = :current_step,
    payment_method = :payment_method,
    laws_agreed = :laws_agreed,
    laws_agreed_at = :laws_agreed_at,
    tenancy_start_date = :tenancy_start_date,
    tenancy_duration_months = :tenancy_duration_months,
    tenant_full_name = :tenant_full_name,
    tenant_phone = :tenant_phone,
    tenant_email = :tenant_email,
    tenant_nin = :tenant_nin,
    tenant_occupation = :tenant_occupation,
    tenant_current_address = :tenant_current_address,
    tenant_workplace_address = :tenant_workplace_address,
    employer_name = :employer_name,
    workplace_department = :workplace_department,
    supervisor_name = :supervisor_name,
    supervisor_phone = :supervisor_phone,
    marital_status = :marital_status,
    spouse_name = :spouse_name,
    spouse_phone = :spouse_phone,
    dependents_count = :dependents_count,
    nok1_name = :nok1_name,
    nok1_relationship = :nok1_relationship,
    nok1_phone = :nok1_phone,
    nok1_address = :nok1_address,
    nok2_name = :nok2_name,
    nok2_relationship = :nok2_relationship,
    nok2_phone = :nok2_phone,
    nok2_address = :nok2_address,
    guarantor_name = :guarantor_name,
    guarantor_relationship = :guarantor_relationship,
    guarantor_phone = :guarantor_phone,
    guarantor_nin = :guarantor_nin,
    guarantor_workplace = :guarantor_workplace,
    guarantor_address = :guarantor_address,
    consent_confirmed = :consent_confirmed,
    digital_signature = :digital_signature,
    status = :status,
    submitted_at = :submitted_at,
    updated_at = datetime("now")
    WHERE id = :id';

$params = $fields;
$params['laws_agreed_at'] = $lawsAgreedAt;
$params['status'] = $newStatus;
$params['submitted_at'] = $submittedAt;
$params['id'] = (int)$app['id'];

$pdo->prepare($sql)->execute($params);

if ($action === 'submit_final') {
    // Create a pending certificate placeholder (status = pending until Registrar approves!)
    $certNumber = 'KSHRA-CERT-' . date('Y') . '-' . substr($app['tracking_id'], -4);
    $qrHash = hash('sha256', $app['tracking_id'] . '|KSHRA');
    $pdo->prepare(
        'INSERT OR IGNORE INTO certificates (application_id, tracking_id, certificate_number, status, qr_verification_hash)
         VALUES (?, ?, ?, "pending", ?)'
    )->execute([(int)$app['id'], $app['tracking_id'], $certNumber, $qrHash]);

    if ($fields['tenant_email'] !== '') {
        Mailer::notify(
            'tenant',
            (int)$app['id'],
            $fields['tenant_email'],
            'email',
            'Tenancy Application Submitted: ' . $app['tracking_id'],
            "Your tenancy application ({$app['tracking_id']}) has been submitted and is currently '{$newStatus}'. Track progress at /track.php?tracking_id={$app['tracking_id']}."
        );
    }
    if ($fields['tenant_phone'] !== '') {
        Mailer::notify(
            'tenant',
            (int)$app['id'],
            $fields['tenant_phone'],
            'sms',
            'KSHRA Application Submitted',
            "GidaOnline: Application {$app['tracking_id']} received ({$newStatus})."
        );
    }

    Audit::log('tenant', (int)$app['id'], $fields['tenant_full_name'] ?: 'Applicant', 'application_submitted', 'tenancy_application', $app['tracking_id'], [
        'status' => $newStatus,
        'payment_status' => $app['payment_status'],
    ]);
}

$updated = $pdo->prepare('SELECT * FROM tenancy_applications WHERE id = ?');
$updated->execute([(int)$app['id']]);

json_response([
    'ok'          => true,
    'application' => $updated->fetch(),
    'submitted'   => ($action === 'submit_final'),
]);
