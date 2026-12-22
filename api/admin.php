<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Database.php';
require_once __DIR__ . '/../app/Auth.php';
require_once __DIR__ . '/../app/Csrf.php';
require_once __DIR__ . '/../app/Validator.php';
require_once __DIR__ . '/../app/Helpers.php';
require_once __DIR__ . '/../app/Audit.php';
require_once __DIR__ . '/../app/Mailer.php';
require_once __DIR__ . '/../app/Uploader.php';

$officer = Auth::requireOfficer();
$pdo = Database::pdo();
$role = $officer['role'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $data = ['ok' => true, 'officer' => $officer, 'permissions' => Auth::ROLE_PERMISSIONS[$role] ?? []];

    // 1. Overview & Reports
    $data['kpis'] = [
        'total_properties'     => (int)$pdo->query("SELECT COUNT(*) FROM properties")->fetchColumn(),
        'verified_properties'  => (int)$pdo->query("SELECT COUNT(*) FROM properties WHERE verification_status = 'verified'")->fetchColumn(),
        'pending_properties'   => (int)$pdo->query("SELECT COUNT(*) FROM properties WHERE verification_status = 'pending'")->fetchColumn(),
        'total_landlords'      => (int)$pdo->query("SELECT COUNT(*) FROM landlords")->fetchColumn(),
        'pending_landlords'    => (int)$pdo->query("SELECT COUNT(*) FROM landlords WHERE verification_status = 'pending'")->fetchColumn(),
        'approved_tenancies'   => (int)$pdo->query("SELECT COUNT(*) FROM tenancy_applications WHERE status = 'approved'")->fetchColumn(),
        'pending_applications' => (int)$pdo->query("SELECT COUNT(*) FROM tenancy_applications WHERE status IN ('pending_review', 'pending_payment_verification')")->fetchColumn(),
        'flagged_cases'        => (int)$pdo->query("SELECT COUNT(*) FROM tenancy_applications WHERE status = 'flagged' OR watchlist_flag = 1")->fetchColumn(),
        'verified_revenue'     => (int)$pdo->query("SELECT COALESCE(SUM(total_payable), 0) FROM tenancy_applications WHERE payment_status = 'verified'")->fetchColumn(),
        'open_complaints'      => (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status IN ('open', 'under_mediation')")->fetchColumn(),
        'active_certificates'  => (int)$pdo->query("SELECT COUNT(*) FROM certificates WHERE status = 'active'")->fetchColumn(),
    ];

    $data['neighborhood_stats'] = $pdo->query(
        "SELECT p.neighborhood,
                COUNT(DISTINCT p.id) AS property_count,
                COUNT(DISTINCT CASE WHEN a.status = 'approved' THEN a.id END) AS tenancy_count,
                COALESCE(SUM(CASE WHEN a.payment_status = 'verified' THEN a.total_payable ELSE 0 END), 0) AS revenue
         FROM properties p
         LEFT JOIN tenancy_applications a ON a.property_id = p.id
         GROUP BY p.neighborhood
         ORDER BY property_count DESC"
    )->fetchAll();

    if (Auth::officerCan($role, 'properties')) {
        $props = $pdo->query(
            "SELECT p.*, l.full_name AS landlord_name, l.verification_status AS landlord_status
             FROM properties p JOIN landlords l ON l.id = p.landlord_id
             ORDER BY p.created_at DESC"
        )->fetchAll();
        $photoStmt = $pdo->prepare('SELECT id, file_path, caption, sort_order, is_primary FROM property_photos WHERE property_id = ? ORDER BY is_primary DESC, sort_order ASC, id ASC');
        foreach ($props as &$p) {
            $photoStmt->execute([(int)$p['id']]);
            $p['photos'] = $photoStmt->fetchAll();
            $p['photo_count'] = count($p['photos']);
        }
        unset($p);
        $data['properties'] = $props;
    }

    if (Auth::officerCan($role, 'landlords') || Auth::officerCan($role, 'properties')) {
        $data['landlords'] = $pdo->query(
            "SELECT id, full_name, email, phone, nin, residential_address, verification_status, verification_notes, verified_at, created_at
             FROM landlords ORDER BY full_name ASC"
        )->fetchAll();
        $data['enquiries'] = $pdo->query(
            "SELECT e.*, p.registry_code, p.title AS property_title, l.full_name AS landlord_name
             FROM property_enquiries e
             JOIN properties p ON p.id = e.property_id
             JOIN landlords l ON l.id = e.landlord_id
             ORDER BY e.created_at DESC"
        )->fetchAll();
    }

    if (Auth::officerCan($role, 'applications') || Auth::officerCan($role, 'payments') || Auth::officerCan($role, 'approvals')) {
        $data['applications'] = $pdo->query(
            "SELECT a.*, p.registry_code, p.title AS property_title, p.neighborhood, l.full_name AS landlord_name,
                    c.certificate_number, c.status AS cert_status
             FROM tenancy_applications a
             JOIN properties p ON p.id = a.property_id
             JOIN landlords l ON l.id = p.landlord_id
             LEFT JOIN certificates c ON c.application_id = a.id
             WHERE a.status != 'draft'
             ORDER BY a.updated_at DESC"
        )->fetchAll();
    }

    if (Auth::officerCan($role, 'certificates')) {
        $data['certificates'] = $pdo->query(
            "SELECT c.*, a.tenant_full_name, a.status AS app_status, p.title AS property_title, p.neighborhood, o.full_name AS officer_name
             FROM certificates c
             JOIN tenancy_applications a ON a.id = c.application_id
             JOIN properties p ON p.id = a.property_id
             LEFT JOIN officers o ON o.id = c.issued_by_officer_id
             ORDER BY c.created_at DESC"
        )->fetchAll();
    }

    if (Auth::officerCan($role, 'complaints')) {
        $data['complaints'] = $pdo->query(
            "SELECT c.*, p.registry_code, p.title AS property_title, o.full_name AS assigned_officer_name
             FROM complaints c
             LEFT JOIN properties p ON p.id = c.property_id
             LEFT JOIN officers o ON o.id = c.assigned_officer_id
             ORDER BY c.created_at DESC"
        )->fetchAll();
    }

    if (Auth::officerCan($role, 'audit_logs')) {
        $data['audit_logs'] = $pdo->query("SELECT * FROM audit_logs ORDER BY id DESC LIMIT 100")->fetchAll();
    }

    if (Auth::officerCan($role, 'officers')) {
        $data['officers'] = $pdo->query("SELECT id, staff_id, full_name, email, phone, role, designation, status, last_login_at, created_at FROM officers ORDER BY id ASC")->fetchAll();
    }

    $data['users'] = $pdo->query("SELECT id, user_code, full_name, phone, email, residential_address, state, lga, nin, guarantor1_name, guarantor1_phone, guarantor1_relationship, guarantor2_name, guarantor2_phone, guarantor2_relationship, status, created_at FROM users ORDER BY id DESC")->fetchAll();
    $data['tax_rules'] = $pdo->query("SELECT * FROM tax_rules ORDER BY id ASC")->fetchAll();
    $data['user_transactions'] = $pdo->query(
        "SELECT t.*, u.user_code, u.full_name AS user_name, u.phone AS user_phone, p.registry_code, p.title AS property_title
         FROM user_transactions t
         JOIN users u ON u.id = t.user_id
         JOIN properties p ON p.id = t.property_id
         ORDER BY t.created_at DESC"
    )->fetchAll();

    json_response($data);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

Csrf::requireValid();
if (!empty($_POST['action'])) {
    $input = $_POST;
} else {
    $input = get_json_input();
}
$action = (string)($input['action'] ?? '');

/**
 * Helper: save categorized uploaded house photos from $_FILES
 */
function save_categorized_property_photos(PDO $pdo, int $propertyId, string $propertyTitle, bool $allowPrimary): int
{
    $categories = [
        'photo_exterior' => 'Exterior / Front View',
        'photo_interior' => 'Interior / Living Room',
        'photo_bedroom'  => 'Bedroom',
        'photo_kitchen'  => 'Kitchen & Dining',
        'photo_bathroom' => 'Bathroom & Sanitary',
        'photo_compound' => 'Compound, Gate & Utilities',
        'photo_extra'    => Validator::cleanString($_POST['photo_extra_caption'] ?? 'Additional Room / Feature', 100),
    ];

    $existingPrimary = (int)$pdo->query("SELECT COUNT(*) FROM property_photos WHERE property_id = {$propertyId} AND is_primary = 1")->fetchColumn();
    $maxSort = (int)$pdo->query("SELECT COALESCE(MAX(sort_order), 0) FROM property_photos WHERE property_id = {$propertyId}")->fetchColumn();
    $photoStmt = $pdo->prepare('INSERT INTO property_photos (property_id, file_path, caption, sort_order, is_primary) VALUES (?, ?, ?, ?, ?)');

    $saved = 0;
    foreach ($categories as $field => $label) {
        if (empty($_FILES[$field]['name'])) {
            continue;
        }
        $names = is_array($_FILES[$field]['name']) ? $_FILES[$field]['name'] : [$_FILES[$field]['name']];
        $types = is_array($_FILES[$field]['type']) ? $_FILES[$field]['type'] : [$_FILES[$field]['type']];
        $tmps = is_array($_FILES[$field]['tmp_name']) ? $_FILES[$field]['tmp_name'] : [$_FILES[$field]['tmp_name']];
        $errs = is_array($_FILES[$field]['error']) ? $_FILES[$field]['error'] : [$_FILES[$field]['error']];
        $sizes = is_array($_FILES[$field]['size']) ? $_FILES[$field]['size'] : [$_FILES[$field]['size']];

        for ($i = 0; $i < count($names); $i++) {
            if ((int)$errs[$i] === UPLOAD_ERR_NO_FILE || $names[$i] === '') {
                continue;
            }
            $fileItem = [
                'name'     => $names[$i],
                'type'     => $types[$i],
                'tmp_name' => $tmps[$i],
                'error'    => $errs[$i],
                'size'     => $sizes[$i],
            ];
            $up = Uploader::storeImage($fileItem, 'properties');
            if ($up['ok']) {
                $maxSort++;
                $isPrimary = ($allowPrimary && $existingPrimary === 0 && $saved === 0) ? 1 : 0;
                $caption = $propertyTitle . ' — ' . ($label ?: 'House Photo');
                $photoStmt->execute([$propertyId, $up['path'], $caption, $maxSort, $isPrimary]);
                $saved++;
            }
        }
    }
    return $saved;
}

if ($action === 'admin_create_property' || $action === 'admin_update_property') {
    Auth::requireOfficer('properties');
    $propId = (int)($input['property_id'] ?? 0);
    $landlordChoice = (string)($input['landlord_id'] ?? '');
    $title = Validator::cleanString($input['title'] ?? '', 180);
    $neighborhood = Validator::cleanString($input['neighborhood'] ?? '', 80);
    $street = Validator::cleanString($input['street_address'] ?? '', 250);
    $type = Validator::cleanString($input['property_type'] ?? '', 60);
    $bedrooms = Validator::positiveInt($input['bedrooms'] ?? 1, 1, 30);
    $bathrooms = Validator::positiveInt($input['bathrooms'] ?? 1, 1, 30);
    $condition = Validator::cleanString($input['condition_type'] ?? 'Standard', 40);
    $rent = Validator::positiveInt($input['annual_rent'] ?? 0, 10000, 100000000);
    $caution = Validator::positiveInt($input['caution_deposit'] ?? 0, 0, 50000000);
    $service = Validator::positiveInt($input['service_charge'] ?? 0, 0, 50000000);
    $desc = Validator::cleanString($input['description'] ?? '', 3000);
    $amenitiesRaw = Validator::cleanString($input['amenities'] ?? '', 600);
    $amenities = array_values(array_filter(array_map('trim', explode(',', $amenitiesRaw))));
    $verStatus = Validator::cleanString($input['verification_status'] ?? 'verified', 20);
    $listStatus = Validator::cleanString($input['listing_status'] ?? 'active', 20);
    $isFeatured = !empty($input['is_featured']) ? 1 : 0;

    $coordsMap = kano_neighborhoods();
    $defaultCoords = $coordsMap[$neighborhood] ?? ['lat' => 11.9972, 'lng' => 8.5495];
    $lat = is_numeric($input['latitude'] ?? null) ? (float)$input['latitude'] : (float)$defaultCoords['lat'];
    $lng = is_numeric($input['longitude'] ?? null) ? (float)$input['longitude'] : (float)$defaultCoords['lng'];

    if ($title === '' || $neighborhood === '' || $street === '' || $type === '' || $rent < 10000 || $desc === '') {
        json_response(['ok' => false, 'error' => 'Please fill in Property Title, Neighborhood, Street Address, Property Type, Annual Rent (min ₦10,000), and Description.'], 422);
    }
    if (!in_array($verStatus, ['verified', 'pending', 'rejected', 'suspended'], true)) {
        $verStatus = 'verified';
    }
    if (!in_array($listStatus, ['active', 'inactive', 'rented'], true)) {
        $listStatus = 'active';
    }

    // Resolve or inline-create landlord
    $landlordId = 0;
    if ($landlordChoice === 'new') {
        $llName = Validator::cleanString($input['new_landlord_name'] ?? '', 140);
        $llPhone = Validator::cleanString($input['new_landlord_phone'] ?? '', 30);
        $llEmail = Validator::cleanString($input['new_landlord_email'] ?? '', 160);
        $llNin = Validator::normalizeNin((string)($input['new_landlord_nin'] ?? ''));
        $llAddr = Validator::cleanString($input['new_landlord_address'] ?? $street, 250);
        if ($llName === '' || !Validator::isValidNigerianPhone($llPhone) || !Validator::isValidEmail($llEmail) || !Validator::isValidNin($llNin)) {
            json_response(['ok' => false, 'error' => 'For a new property owner, enter Full Name, valid Phone, valid Email, and 11-digit NIN.'], 422);
        }
        $existingLl = $pdo->prepare('SELECT id FROM landlords WHERE LOWER(email) = LOWER(?) LIMIT 1');
        $existingLl->execute([$llEmail]);
        $foundLl = $existingLl->fetch();
        if ($foundLl) {
            $landlordId = (int)$foundLl['id'];
        } else {
            $llPass = password_hash('Landlord@2026', PASSWORD_DEFAULT);
            $pdo->prepare(
                'INSERT INTO landlords (full_name, email, phone, nin, residential_address, verification_status, verification_notes, verified_by_officer_id, verified_at, password_hash)
                 VALUES (?, ?, ?, ?, ?, "verified", "Registered & verified via KSHRA Admin Portal.", ?, datetime("now"), ?)'
            )->execute([$llName, $llEmail, $llPhone, $llNin, $llAddr, (int)$officer['id'], $llPass]);
            $landlordId = (int)$pdo->lastInsertId();
        }
    } else {
        $landlordId = (int)$landlordChoice;
        if ($landlordId <= 0) {
            json_response(['ok' => false, 'error' => 'Please select a property owner / landlord or choose "Register New Owner".'], 422);
        }
    }

    if ($action === 'admin_create_property') {
        $regCode = generate_code('KSHRA-PROP', 4);
        $stmt = $pdo->prepare(
            'INSERT INTO properties (
                registry_code, landlord_id, title, neighborhood, street_address, property_type,
                bedrooms, bathrooms, condition_type, annual_rent, caution_deposit, service_charge,
                description, amenities_json, latitude, longitude, verification_status, listing_status,
                verified_by_officer_id, verified_at, is_featured
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, datetime("now"), ?)'
        );
        $stmt->execute([
            $regCode, $landlordId, $title, $neighborhood, $street, $type,
            $bedrooms, $bathrooms, $condition, $rent, $caution, $service,
            $desc, json_encode($amenities), $lat, $lng, $verStatus, $listStatus,
            (int)$officer['id'], $isFeatured
        ]);
        $newPropId = (int)$pdo->lastInsertId();

        $savedPhotos = save_categorized_property_photos($pdo, $newPropId, $title, true);
        if ($savedPhotos === 0) {
            $pdo->prepare('INSERT INTO property_photos (property_id, file_path, caption, sort_order, is_primary) VALUES (?, ?, ?, 1, 1)')
                ->execute([$newPropId, '/assets/images/properties/prop-101.jpg', $title . ' — Default Exterior']);
        }

        Audit::log('officer', (int)$officer['id'], $officer['full_name'], 'admin_property_created', 'property', $regCode, [
            'photos_uploaded' => $savedPhotos,
            'annual_rent' => $rent,
        ]);
        json_response([
            'ok'          => true,
            'message'     => "House {$regCode} registered with {$savedPhotos} uploaded photo(s) and synchronized to the portal.",
            'property_id' => $newPropId,
        ]);
    }

    // Update existing property
    $existingStmt = $pdo->prepare('SELECT id, registry_code FROM properties WHERE id = ?');
    $existingStmt->execute([$propId]);
    $existing = $existingStmt->fetch();
    if (!$existing) {
        json_response(['ok' => false, 'error' => 'Property not found.'], 404);
    }

    $pdo->prepare(
        'UPDATE properties SET
            landlord_id = ?, title = ?, neighborhood = ?, street_address = ?, property_type = ?,
            bedrooms = ?, bathrooms = ?, condition_type = ?, annual_rent = ?, caution_deposit = ?, service_charge = ?,
            description = ?, amenities_json = ?, latitude = ?, longitude = ?, verification_status = ?, listing_status = ?,
            is_featured = ?, verified_by_officer_id = ?, updated_at = datetime("now")
         WHERE id = ?'
    )->execute([
        $landlordId, $title, $neighborhood, $street, $type,
        $bedrooms, $bathrooms, $condition, $rent, $caution, $service,
        $desc, json_encode($amenities), $lat, $lng, $verStatus, $listStatus,
        $isFeatured, (int)$officer['id'], $propId
    ]);

    $savedPhotos = save_categorized_property_photos($pdo, $propId, $title, true);

    Audit::log('officer', (int)$officer['id'], $officer['full_name'], 'admin_property_updated', 'property', $existing['registry_code'], [
        'photos_added' => $savedPhotos,
        'annual_rent'  => $rent,
    ]);
    json_response([
        'ok'      => true,
        'message' => "House {$existing['registry_code']} updated" . ($savedPhotos > 0 ? " with {$savedPhotos} new photo(s)." : '.'),
    ]);
}

if ($action === 'admin_upload_property_photos') {
    Auth::requireOfficer('properties');
    $propId = (int)($input['property_id'] ?? 0);
    $stmt = $pdo->prepare('SELECT id, title, registry_code FROM properties WHERE id = ?');
    $stmt->execute([$propId]);
    $prop = $stmt->fetch();
    if (!$prop) {
        json_response(['ok' => false, 'error' => 'Property not found.'], 404);
    }
    $savedPhotos = save_categorized_property_photos($pdo, $propId, $prop['title'], true);
    if ($savedPhotos === 0) {
        json_response(['ok' => false, 'error' => 'Please select at least one valid JPEG, PNG, or WebP photo to upload.'], 422);
    }
    Audit::log('officer', (int)$officer['id'], $officer['full_name'], 'admin_photos_uploaded', 'property', $prop['registry_code'], ['count' => $savedPhotos]);
    json_response(['ok' => true, 'message' => "{$savedPhotos} photo(s) uploaded to {$prop['registry_code']}."]);
}

if ($action === 'admin_set_primary_photo') {
    Auth::requireOfficer('properties');
    $photoId = (int)($input['photo_id'] ?? 0);
    $propId = (int)($input['property_id'] ?? 0);
    $pdo->prepare('UPDATE property_photos SET is_primary = 0 WHERE property_id = ?')->execute([$propId]);
    $pdo->prepare('UPDATE property_photos SET is_primary = 1 WHERE id = ? AND property_id = ?')->execute([$photoId, $propId]);
    json_response(['ok' => true, 'message' => 'Primary cover photo updated.']);
}

if ($action === 'admin_delete_photo') {
    Auth::requireOfficer('properties');
    $photoId = (int)($input['photo_id'] ?? 0);
    $propId = (int)($input['property_id'] ?? 0);
    $count = (int)$pdo->query("SELECT COUNT(*) FROM property_photos WHERE property_id = {$propId}")->fetchColumn();
    if ($count <= 1) {
        json_response(['ok' => false, 'error' => 'A property must retain at least 1 photograph. Upload another before deleting this one.'], 422);
    }
    $pdo->prepare('DELETE FROM property_photos WHERE id = ? AND property_id = ?')->execute([$photoId, $propId]);
    $hasPrimary = (int)$pdo->query("SELECT COUNT(*) FROM property_photos WHERE property_id = {$propId} AND is_primary = 1")->fetchColumn();
    if ($hasPrimary === 0) {
        $pdo->prepare('UPDATE property_photos SET is_primary = 1 WHERE id = (SELECT id FROM property_photos WHERE property_id = ? ORDER BY sort_order ASC LIMIT 1)')->execute([$propId]);
    }
    json_response(['ok' => true, 'message' => 'Photo removed from property gallery.']);
}

if ($action === 'verify_property') {
    Auth::requireOfficer('properties');
    $propId = (int)($input['property_id'] ?? 0);
    $status = Validator::cleanString($input['verification_status'] ?? '', 20);
    if (!in_array($status, ['verified', 'rejected', 'suspended', 'pending'], true)) {
        json_response(['ok' => false, 'error' => 'Invalid property status.'], 422);
    }
    $pdo->prepare('UPDATE properties SET verification_status = ?, verified_by_officer_id = ?, verified_at = datetime("now"), updated_at = datetime("now") WHERE id = ?')
        ->execute([$status, (int)$officer['id'], $propId]);
    Audit::log('officer', (int)$officer['id'], $officer['full_name'], 'property_' . $status, 'property', $propId);
    json_response(['ok' => true, 'message' => 'Property verification status updated to ' . $status . '.']);
}

if ($action === 'verify_landlord') {
    Auth::requireOfficer('landlords');
    $landlordId = (int)($input['landlord_id'] ?? 0);
    $status = Validator::cleanString($input['verification_status'] ?? '', 20);
    $notes = Validator::cleanString($input['verification_notes'] ?? '', 500);
    if (!in_array($status, ['verified', 'rejected', 'suspended', 'pending'], true)) {
        json_response(['ok' => false, 'error' => 'Invalid landlord status.'], 422);
    }
    $pdo->prepare('UPDATE landlords SET verification_status = ?, verification_notes = ?, verified_by_officer_id = ?, verified_at = datetime("now") WHERE id = ?')
        ->execute([$status, $notes, (int)$officer['id'], $landlordId]);
    Audit::log('officer', (int)$officer['id'], $officer['full_name'], 'landlord_' . $status, 'landlord', $landlordId, ['notes' => $notes]);
    json_response(['ok' => true, 'message' => 'Landlord status updated to ' . $status . '.']);
}

if ($action === 'admin_create_landlord') {
    Auth::requireOfficer('landlords');
    $fullName = Validator::cleanString($input['full_name'] ?? '', 140);
    $email = Validator::cleanString($input['email'] ?? '', 160);
    $phone = Validator::cleanString($input['phone'] ?? '', 30);
    $nin = Validator::normalizeNin((string)($input['nin'] ?? ''));
    $address = Validator::cleanString($input['residential_address'] ?? '', 250);
    $verStatus = Validator::cleanString($input['verification_status'] ?? 'verified', 20);
    $notes = Validator::cleanString($input['verification_notes'] ?? 'Registered via KSHRA Admin Portal.', 400);

    if ($fullName === '' || !Validator::isValidEmail($email) || !Validator::isValidNigerianPhone($phone) || !Validator::isValidNin($nin) || $address === '') {
        json_response(['ok' => false, 'error' => 'Please enter Full Name, valid Email, valid Phone, 11-digit NIN, and Residential Address.'], 422);
    }
    if (!in_array($verStatus, ['verified', 'pending', 'rejected', 'suspended'], true)) {
        $verStatus = 'verified';
    }
    $exists = $pdo->prepare('SELECT id FROM landlords WHERE LOWER(email) = LOWER(?) LIMIT 1');
    $exists->execute([$email]);
    if ($exists->fetch()) {
        json_response(['ok' => false, 'error' => 'A landlord with this email address is already registered.'], 409);
    }

    $hash = password_hash(bin2hex(random_bytes(12)), PASSWORD_DEFAULT);
    $pdo->prepare(
        'INSERT INTO landlords (full_name, email, phone, nin, residential_address, verification_status, verification_notes, verified_by_officer_id, verified_at, password_hash)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, datetime("now"), ?)'
    )->execute([$fullName, $email, $phone, $nin, $address, $verStatus, $notes, (int)$officer['id'], $hash]);
    $newLlId = (int)$pdo->lastInsertId();

    Audit::log('officer', (int)$officer['id'], $officer['full_name'], 'admin_landlord_created', 'landlord', $newLlId);
    json_response(['ok' => true, 'message' => "Landlord {$fullName} registered and {$verStatus}."]);
}

if ($action === 'admin_toggle_listing_status') {
    Auth::requireOfficer('properties');
    $propId = (int)($input['property_id'] ?? 0);
    $listStatus = Validator::cleanString($input['listing_status'] ?? 'active', 20);
    if (!in_array($listStatus, ['active', 'inactive', 'rented'], true)) {
        json_response(['ok' => false, 'error' => 'Invalid listing status.'], 422);
    }
    $pdo->prepare('UPDATE properties SET listing_status = ?, updated_at = datetime("now") WHERE id = ?')
        ->execute([$listStatus, $propId]);
    Audit::log('officer', (int)$officer['id'], $officer['full_name'], 'property_listing_' . $listStatus, 'property', $propId);
    json_response(['ok' => true, 'message' => 'Listing availability updated to ' . $listStatus . '.']);
}

if ($action === 'admin_reply_enquiry') {
    Auth::requireOfficer('landlords');
    $enqId = (int)($input['enquiry_id'] ?? 0);
    $reply = Validator::cleanString($input['reply'] ?? '', 1500);
    if ($reply === '') {
        json_response(['ok' => false, 'error' => 'Please enter a response message.'], 422);
    }
    $stmt = $pdo->prepare('SELECT * FROM property_enquiries WHERE id = ?');
    $stmt->execute([$enqId]);
    $enq = $stmt->fetch();
    if (!$enq) {
        json_response(['ok' => false, 'error' => 'Enquiry not found.'], 404);
    }
    $pdo->prepare('UPDATE property_enquiries SET landlord_reply = ?, status = "replied", replied_at = datetime("now") WHERE id = ?')
        ->execute([$reply, $enqId]);
    Mailer::notify('tenant', null, $enq['sender_email'], 'email', 'Property Enquiry Response — GidaOnline KSHRA', $reply);
    Audit::log('officer', (int)$officer['id'], $officer['full_name'], 'enquiry_replied', 'property_enquiry', $enqId);
    json_response(['ok' => true, 'message' => 'Reply sent to prospective tenant and recorded.']);
}

if ($action === 'verify_payment') {
    Auth::requireOfficer('payments');
    $appId = (int)($input['application_id'] ?? 0);
    $paymentStatus = Validator::cleanString($input['payment_status'] ?? '', 30);
    $note = Validator::cleanString($input['note'] ?? 'Treasury payment verified by Finance Officer.', 400);
    if (!in_array($paymentStatus, ['verified', 'failed'], true)) {
        json_response(['ok' => false, 'error' => 'Invalid payment status.'], 422);
    }
    $stmt = $pdo->prepare('SELECT id, tracking_id, status, tenant_email, tenant_full_name FROM tenancy_applications WHERE id = ?');
    $stmt->execute([$appId]);
    $app = $stmt->fetch();
    if (!$app) {
        json_response(['ok' => false, 'error' => 'Application not found.'], 404);
    }
    $nextAppStatus = ($paymentStatus === 'verified' && $app['status'] === 'pending_payment_verification')
        ? 'pending_review'
        : $app['status'];

    $pdo->prepare(
        'UPDATE tenancy_applications
         SET payment_status = ?, payment_verified_at = datetime("now"), payment_verified_by_officer_id = ?,
             payment_receipt_note = ?, status = ?, updated_at = datetime("now")
         WHERE id = ?'
    )->execute([$paymentStatus, (int)$officer['id'], $note, $nextAppStatus, $appId]);

    if (!empty($app['tenant_email'])) {
        Mailer::notify('tenant', $appId, $app['tenant_email'], 'email', 'Payment Status Updated: ' . $app['tracking_id'], "Your payment status is now '{$paymentStatus}'. Note: {$note}");
    }
    Audit::log('officer', (int)$officer['id'], $officer['full_name'], 'payment_' . $paymentStatus, 'tenancy_application', $app['tracking_id'], ['note' => $note]);
    json_response(['ok' => true, 'message' => 'Payment marked as ' . $paymentStatus . '.']);
}

if ($action === 'review_application') {
    Auth::requireOfficer('approvals');
    $appId = (int)($input['application_id'] ?? 0);
    $decision = Validator::cleanString($input['decision'] ?? '', 20);
    $notes = Validator::cleanString($input['review_notes'] ?? '', 500);
    if (!in_array($decision, ['approved', 'rejected', 'flagged', 'revoked'], true)) {
        json_response(['ok' => false, 'error' => 'Invalid review decision.'], 422);
    }

    $stmt = $pdo->prepare('SELECT * FROM tenancy_applications WHERE id = ?');
    $stmt->execute([$appId]);
    $app = $stmt->fetch();
    if (!$app) {
        json_response(['ok' => false, 'error' => 'Application not found.'], 404);
    }

    if ($decision === 'approved' && $app['payment_status'] !== 'verified') {
        json_response(['ok' => false, 'error' => 'Cannot officially approve registration before payment is verified! Verify payment first.'], 422);
    }

    $watchlist = ($decision === 'flagged') ? 1 : ($decision === 'approved' ? 0 : (int)$app['watchlist_flag']);
    $pdo->prepare(
        'UPDATE tenancy_applications
         SET status = ?, watchlist_flag = ?, reviewed_by_officer_id = ?, reviewed_at = datetime("now"), review_notes = ?, updated_at = datetime("now")
         WHERE id = ?'
    )->execute([$decision, $watchlist, (int)$officer['id'], $notes, $appId]);

    $certNumber = 'KSHRA-CERT-' . date('Y') . '-' . substr($app['tracking_id'], -4);
    $qrHash = hash('sha256', $app['tracking_id'] . '|KSHRA');
    $pdo->prepare(
        'INSERT OR IGNORE INTO certificates (application_id, tracking_id, certificate_number, status, qr_verification_hash)
         VALUES (?, ?, ?, "pending", ?)'
    )->execute([$appId, $app['tracking_id'], $certNumber, $qrHash]);

    if ($decision === 'approved') {
        $pdo->prepare('UPDATE certificates SET status = "active", issued_by_officer_id = ?, issued_at = datetime("now") WHERE application_id = ?')
            ->execute([(int)$officer['id'], $appId]);
    } elseif ($decision === 'revoked' || $decision === 'rejected') {
        $pdo->prepare('UPDATE certificates SET status = "revoked", revoked_by_officer_id = ?, revoked_at = datetime("now"), revocation_reason = ? WHERE application_id = ?')
            ->execute([(int)$officer['id'], $notes ?: 'Application ' . $decision, $appId]);
    }

    if (!empty($app['tenant_email'])) {
        Mailer::notify('tenant', $appId, $app['tenant_email'], 'email', 'Registration Status: ' . strtoupper($decision), "Your tenancy registration {$app['tracking_id']} is now '{$decision}'. {$notes}");
    }
    Audit::log('officer', (int)$officer['id'], $officer['full_name'], 'application_' . $decision, 'tenancy_application', $app['tracking_id'], ['notes' => $notes]);
    json_response(['ok' => true, 'message' => 'Application status updated to ' . $decision . '.']);
}

if ($action === 'certificate_action') {
    Auth::requireOfficer('certificates');
    $certId = (int)($input['certificate_id'] ?? 0);
    $certStatus = Validator::cleanString($input['status'] ?? '', 20);
    $reason = Validator::cleanString($input['reason'] ?? '', 400);
    if (!in_array($certStatus, ['active', 'revoked'], true)) {
        json_response(['ok' => false, 'error' => 'Invalid certificate status.'], 422);
    }

    $stmt = $pdo->prepare(
        'SELECT c.*, a.status AS app_status, a.payment_status
         FROM certificates c JOIN tenancy_applications a ON a.id = c.application_id WHERE c.id = ?'
    );
    $stmt->execute([$certId]);
    $cert = $stmt->fetch();
    if (!$cert) {
        json_response(['ok' => false, 'error' => 'Certificate not found.'], 404);
    }

    if ($certStatus === 'active') {
        if ($cert['app_status'] !== 'approved' || $cert['payment_status'] !== 'verified') {
            json_response(['ok' => false, 'error' => 'Certificate can only be activated when payment is verified and application is approved.'], 422);
        }
        $pdo->prepare('UPDATE certificates SET status = "active", issued_by_officer_id = ?, issued_at = datetime("now"), revocation_reason = NULL WHERE id = ?')
            ->execute([(int)$officer['id'], $certId]);
    } else {
        $pdo->prepare('UPDATE certificates SET status = "revoked", revoked_by_officer_id = ?, revoked_at = datetime("now"), revocation_reason = ? WHERE id = ?')
            ->execute([(int)$officer['id'], $reason ?: 'Revoked by KSHRA Registrar', $certId]);
    }

    Audit::log('officer', (int)$officer['id'], $officer['full_name'], 'certificate_' . $certStatus, 'certificate', $cert['tracking_id'], ['reason' => $reason]);
    json_response(['ok' => true, 'message' => 'Certificate status updated to ' . $certStatus . '.']);
}

if ($action === 'update_complaint') {
    Auth::requireOfficer('complaints');
    $cmpId = (int)($input['complaint_id'] ?? 0);
    $status = Validator::cleanString($input['status'] ?? '', 30);
    $notes = Validator::cleanString($input['resolution_notes'] ?? '', 1000);
    if (!in_array($status, ['open', 'under_mediation', 'resolved', 'dismissed'], true)) {
        json_response(['ok' => false, 'error' => 'Invalid complaint status.'], 422);
    }
    $pdo->prepare('UPDATE complaints SET status = ?, resolution_notes = ?, assigned_officer_id = ?, updated_at = datetime("now") WHERE id = ?')
        ->execute([$status, $notes, (int)$officer['id'], $cmpId]);
    Audit::log('officer', (int)$officer['id'], $officer['full_name'], 'complaint_' . $status, 'complaint', $cmpId);
    json_response(['ok' => true, 'message' => 'Complaint updated to ' . $status . '.']);
}

if ($action === 'create_officer') {
    Auth::requireOfficer('officers');
    $staffId = Validator::cleanString($input['staff_id'] ?? '', 40);
    $fullName = Validator::cleanString($input['full_name'] ?? '', 140);
    $email = Validator::cleanString($input['email'] ?? '', 160);
    $phone = Validator::cleanString($input['phone'] ?? '', 30);
    $newRole = Validator::cleanString($input['role'] ?? 'registrar', 30);
    $designation = Validator::cleanString($input['designation'] ?? '', 120);
    $password = (string)($input['password'] ?? '');

    if ($staffId === '' || $fullName === '' || !Validator::isValidEmail($email) || !isset(Auth::ROLE_PERMISSIONS[$newRole]) || strlen($password) < 8) {
        json_response(['ok' => false, 'error' => 'Complete Staff ID, Name, Valid Email, Role, and Password (min 8 chars).'], 422);
    }
    $hash = password_hash($password, PASSWORD_DEFAULT);
    try {
        $pdo->prepare('INSERT INTO officers (staff_id, full_name, email, phone, role, designation, password_hash) VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([$staffId, $fullName, $email, $phone, $newRole, $designation ?: ucfirst($newRole), $hash]);
    } catch (Throwable $e) {
        json_response(['ok' => false, 'error' => 'Staff ID or Email already exists.'], 409);
    }
    Audit::log('officer', (int)$officer['id'], $officer['full_name'], 'officer_created', 'officer', $staffId, ['role' => $newRole]);
    json_response(['ok' => true, 'message' => 'Officer account created for ' . $fullName . '.']);
}

if ($action === 'toggle_officer_status') {
    Auth::requireOfficer('officers');
    $targetId = (int)($input['officer_id'] ?? 0);
    $status = Validator::cleanString($input['status'] ?? 'active', 20);
    if ($targetId === (int)$officer['id']) {
        json_response(['ok' => false, 'error' => 'You cannot suspend your own active session account.'], 422);
    }
    if (!in_array($status, ['active', 'suspended'], true)) {
        json_response(['ok' => false, 'error' => 'Invalid status.'], 422);
    }
    $pdo->prepare('UPDATE officers SET status = ? WHERE id = ?')->execute([$status, $targetId]);
    Audit::log('officer', (int)$officer['id'], $officer['full_name'], 'officer_' . $status, 'officer', $targetId);
    json_response(['ok' => true, 'message' => 'Officer account updated to ' . $status . '.']);
}

if ($action === 'admin_toggle_user_status') {
    Auth::requireOfficer('landlords');
    $uid = (int)($input['user_id'] ?? 0);
    $status = Validator::cleanString($input['status'] ?? 'active', 20);
    if (!in_array($status, ['active', 'suspended'], true)) {
        json_response(['ok' => false, 'error' => 'Invalid status.'], 422);
    }
    $pdo->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$status, $uid]);
    Audit::log('officer', (int)$officer['id'], $officer['full_name'], 'user_' . $status, 'user', $uid);
    json_response(['ok' => true, 'message' => 'User account updated to ' . $status . '.']);
}

if ($action === 'admin_save_tax_rule') {
    Auth::requireOfficer('payments');
    $taxId = (int)($input['tax_id'] ?? 0);
    $name = Validator::cleanString($input['name'] ?? '', 140);
    $authority = Validator::cleanString($input['authority_name'] ?? '', 160);
    $desc = Validator::cleanString($input['description'] ?? '', 500);
    $chargeType = Validator::cleanString($input['charge_type'] ?? 'flat', 20);
    $amountOrRate = (float)($input['amount_or_rate'] ?? 0);
    $appliesTo = Validator::cleanString($input['applies_to'] ?? 'both', 20);
    $portalUrl = Validator::cleanString($input['payment_portal_url'] ?? '', 300);
    $isActive = !empty($input['is_active']) ? 1 : 0;

    if ($name === '' || $authority === '' || $desc === '' || $amountOrRate < 0) {
        json_response(['ok' => false, 'error' => 'Please enter Tax/Charge Name, Receiving Authority, Description, and a non-negative Amount/Rate.'], 422);
    }
    if (!in_array($chargeType, ['flat', 'percentage'], true)) $chargeType = 'flat';
    if (!in_array($appliesTo, ['rent', 'purchase', 'both'], true)) $appliesTo = 'both';

    if ($taxId > 0) {
        $pdo->prepare(
            'UPDATE tax_rules SET name = ?, authority_name = ?, description = ?, charge_type = ?, amount_or_rate = ?, applies_to = ?, payment_portal_url = ?, is_active = ?, updated_at = datetime("now") WHERE id = ?'
        )->execute([$name, $authority, $desc, $chargeType, $amountOrRate, $appliesTo, $portalUrl, $isActive, $taxId]);
        json_response(['ok' => true, 'message' => 'Government tax/charge updated.']);
    } else {
        $pdo->prepare(
            'INSERT INTO tax_rules (name, authority_name, description, charge_type, amount_or_rate, applies_to, payment_portal_url, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([$name, $authority, $desc, $chargeType, $amountOrRate, $appliesTo, $portalUrl, $isActive]);
        json_response(['ok' => true, 'message' => 'Government tax/charge added.']);
    }
}

if ($action === 'admin_delete_tax_rule') {
    Auth::requireOfficer('payments');
    $taxId = (int)($input['tax_id'] ?? 0);
    $pdo->prepare('DELETE FROM tax_rules WHERE id = ?')->execute([$taxId]);
    json_response(['ok' => true, 'message' => 'Tax rule deleted.']);
}

if ($action === 'admin_verify_user_transaction') {
    Auth::requireOfficer('payments');
    $txId = (int)($input['transaction_id'] ?? 0);
    $status = Validator::cleanString($input['payment_status'] ?? 'verified', 30);
    if (!in_array($status, ['verified', 'failed'], true)) {
        json_response(['ok' => false, 'error' => 'Invalid status.'], 422);
    }
    $pdo->prepare('UPDATE user_transactions SET payment_status = ?, verified_by_officer_id = ?, verified_at = datetime("now") WHERE id = ?')
        ->execute([$status, (int)$officer['id'], $txId]);
    Audit::log('officer', (int)$officer['id'], $officer['full_name'], 'user_txn_' . $status, 'user_transaction', $txId);
    json_response(['ok' => true, 'message' => 'User transaction marked as ' . $status . '.']);
}

json_response(['ok' => false, 'error' => 'Unsupported admin action.'], 400);
