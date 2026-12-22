<?php
declare(strict_types=1);

function seed_gidaonline_database(PDO $pdo): void
{
    // 1. Seed Government Officers
    $adminHash = password_hash('123456', PASSWORD_DEFAULT);
    $officerHash = password_hash('Password@2026', PASSWORD_DEFAULT);
    $officers = [
        ['KSHRA-OFF-001', 'Dr. Ibrahim Bello Kazaure', 'admina123@gmail.com', '08030001001', 'super_admin', 'Director General, KSHRA', $adminHash],
        ['KSHRA-OFF-002', 'Barr. Fatima Abdullahi', 'registrar@gidaonline.kano.gov.ng', '08030001002', 'registrar', 'State Tenancy Registrar', $officerHash],
        ['KSHRA-OFF-003', 'Insp. Mahmud Sani', 'compliance@gidaonline.kano.gov.ng', '08030001003', 'compliance_officer', 'Chief Compliance & Tribunal Officer', $officerHash],
        ['KSHRA-OFF-004', 'Amina Yusuf Daneji', 'finance@gidaonline.kano.gov.ng', '08030001004', 'finance_officer', 'Treasury & Revenue Verification Officer', $officerHash],
    ];
    $stmtOfficer = $pdo->prepare(
        'INSERT INTO officers (staff_id, full_name, email, phone, role, designation, status, password_hash)
         VALUES (?, ?, ?, ?, ?, ?, "active", ?)'
    );
    foreach ($officers as $o) {
        $stmtOfficer->execute([$o[0], $o[1], $o[2], $o[3], $o[4], $o[5], $o[6]]);
    }

    // 2. Seed Verified Landlords (Demo password: Landlord@2026)
    $landlordHash = password_hash('Landlord@2026', PASSWORD_DEFAULT);
    $landlords = [
        ['Alhaji Musa Danladi', 'musa.danladi@example.ng', '08035550101', '12345678901', 'Plot 14 Race Course Road, Nassarawa GRA, Kano', 'verified', 'Title deed and C-of-O verified at KSHRA Registry.'],
        ['Hajiya Zainab Umar', 'zainab.umar@example.ng', '08035550102', '23456789012', 'No. 22 Maiduguri Road, Tarauni, Kano', 'verified', 'Landlord identity and property tax clearance verified.'],
        ['Malam Abdullahi Sani', 'abdullahi.sani@example.ng', '08035550103', '34567890123', 'No. 8 Panshekara Quarters, Kumbotso, Kano', 'verified', 'Verified via Kano State Land Registry.'],
        ['Engr. Kabiru Suleiman', 'kabiru.suleiman@example.ng', '08035550104', '45678901234', 'No. 41 Lamido Crescent, Nassarawa GRA, Kano', 'verified', 'Verified corporate & residential property owner.'],
        ['Alhaji Garba Mai Katako', 'garba.katako@example.ng', '08035550105', '56789012345', 'No. 19 Dorayi Karama, Gwale, Kano', 'verified', 'NIN and property title verified.'],
        ['Alhaji Aminu Lawal', 'aminu.lawal@example.ng', '08035550106', '67890123456', 'No. 7 Sharada Phase II, Kano', 'verified', 'Verified residential estate landlord.'],
    ];
    $stmtLandlord = $pdo->prepare(
        'INSERT INTO landlords (full_name, email, phone, nin, residential_address, verification_status, verification_notes, verified_by_officer_id, verified_at, password_hash)
         VALUES (?, ?, ?, ?, ?, ?, ?, 1, datetime("now", "-14 days"), ?)'
    );
    foreach ($landlords as $l) {
        $stmtLandlord->execute([$l[0], $l[1], $l[2], $l[3], $l[4], $l[5], $l[6], $landlordHash]);
    }

    // 3. Seed 6 Verified Properties across Kano neighborhoods
    $properties = [
        [
            'KSHRA-PROP-101', 1, 'Executive 3 Bedroom Flat with Borehole & Paved Compound', 'Nassarawa GRA',
            'Plot 18 Lodge Road, Nassarawa GRA, Kano', '3 Bedroom Flat', 3, 3, 'Newly Built',
            850000, 85000, 25000,
            'Newly constructed executive 3-bedroom apartment featuring an all-en-suite layout, dedicated motorized borehole, paved interlocking compound, covered carport, and 24-hour perimeter security in Nassarawa GRA.',
            ['Motorized Borehole', 'Paved Compound', 'All En-Suite', 'Prepaid Meter', 'Perimeter Gate', 'Carport'],
            11.9972, 8.5495, 1, '/assets/images/properties/prop-101.jpg',
        ],
        [
            'KSHRA-PROP-102', 2, 'Renovated 2 Bedroom Flat Near Tarauni Market Road', 'Tarauni',
            'No. 45 Unguwa Uku Junction, Tarauni, Kano', '2 Bedroom Flat', 2, 2, 'Renovated',
            450000, 45000, 15000,
            'Cleanly renovated 2-bedroom family flat with tiled floors, spacious dining area, reliable municipal water supply, and secure gated compound minutes from Tarauni Market Road.',
            ['Tiled Floors', 'Municipal Water', 'Gated Compound', 'Separate Meter', 'Cross Ventilation'],
            11.9735, 8.5562, 1, '/assets/images/properties/prop-102.jpg',
        ],
        [
            'KSHRA-PROP-103', 3, 'Modern Self-Contain Studio Apartment (Tiled & En-Suite)', 'Kumbotso',
            'No. 12 Panshekara Layout, Kumbotso, Kano', 'Self-Contain', 1, 1, 'Newly Built',
            180000, 18000, 10000,
            'Purpose-built modern self-contain studio apartment ideal for young professionals and researchers. Features porcelain tiles, kitchenette counter, modern sanitary fittings, and reliable security.',
            ['En-Suite Bath', 'Kitchenette', 'Porcelain Tiles', 'Security Gate', 'Water Tank'],
            11.9125, 8.5048, 1, '/assets/images/properties/prop-103.jpg',
        ],
        [
            'KSHRA-PROP-104', 4, 'Detached 4 Bedroom Duplex with Solar Backup & BQ', 'Nassarawa GRA',
            'No. 9 Ahmadu Bello Way Close, Nassarawa GRA, Kano', 'Duplex', 4, 4, 'Newly Built',
            1650000, 150000, 50000,
            'Prestigious detached 4-bedroom duplex with hybrid solar inverter installation, 1-room boys quarters, fitted kitchen cabinetry, landscaped courtyard, and dedicated dual parking.',
            ['Solar Backup', 'Boys Quarters', 'Fitted Kitchen', 'Security House', 'Borehole', 'Dual Parking'],
            12.0018, 8.5540, 1, '/assets/images/properties/prop-104.jpg',
        ],
        [
            'KSHRA-PROP-105', 5, 'Standard 1 Bedroom Flat with Separate Kitchen & Balcony', 'Gwale',
            'No. 33 Dorayi Babba Road, Gwale, Kano', '1 Bedroom Flat', 1, 1, 'Standard',
            240000, 20000, 10000,
            'Well-maintained 1-bedroom apartment with a separate enclosed kitchen, private front balcony, steady electricity feeder access, and peaceful neighborhood surroundings in Gwale.',
            ['Separate Kitchen', 'Private Balcony', 'Prepaid Meter', 'Walled Compound'],
            11.9818, 8.4882, 0, '/assets/images/properties/prop-105.jpg',
        ],
        [
            'KSHRA-PROP-106', 6, 'Spacious 3 Bedroom Flat in Sharada Phase II', 'Sharada',
            'Plot 24 Sharada Phase II Estate, Kano', '3 Bedroom Flat', 3, 2, 'Renovated',
            550000, 50000, 20000,
            'Spacious renovated 3-bedroom residence in Sharada Phase II with wide aluminum-casement windows, generous living room, dedicated water reservoir, and easy access to industrial & commercial hubs.',
            ['Water Reservoir', 'Wide Windows', 'Paved Access', 'Security Gate', '2 Bathrooms'],
            11.9652, 8.4975, 0, '/assets/images/properties/prop-106.jpg',
        ],
    ];

    $stmtProp = $pdo->prepare(
        'INSERT INTO properties (
            registry_code, landlord_id, title, neighborhood, street_address, property_type,
            bedrooms, bathrooms, condition_type, annual_rent, caution_deposit, service_charge,
            description, amenities_json, latitude, longitude, verification_status, listing_status,
            verified_by_officer_id, verified_at, is_featured
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "verified", "active", 1, datetime("now", "-10 days"), ?)'
    );
    $stmtPhoto = $pdo->prepare(
        'INSERT INTO property_photos (property_id, file_path, caption, sort_order, is_primary) VALUES (?, ?, ?, ?, ?)'
    );

    foreach ($properties as $idx => $p) {
        $stmtProp->execute([
            $p[0], $p[1], $p[2], $p[3], $p[4], $p[5],
            $p[6], $p[7], $p[8], $p[9], $p[10], $p[11],
            $p[12], json_encode($p[13]), $p[14], $p[15], $p[16]
        ]);
        $propId = (int)$pdo->lastInsertId();
        $stmtPhoto->execute([$propId, $p[17], $p[2] . ' — Exterior View', 1, 1]);
        // Add secondary gallery view using complementary architecture image for rich gallery testing
        $secondaryIdx = (($idx + 2) % 6) + 1;
        $stmtPhoto->execute([$propId, '/assets/images/properties/prop-10' . $secondaryIdx . '.jpg', $p[3] . ' — Compound & Surroundings', 2, 0]);
    }

    // 4. Seed 2 Approved Tenancy Registrations (matching STHR-2026-4410 and STHR-2026-5892)
    $stmtApp = $pdo->prepare(
        'INSERT INTO tenancy_applications (
            tracking_id, draft_token, property_id, current_step, status,
            annual_rent, registration_fee, total_payable, payment_method, payment_provider,
            payment_reference, payment_status, payment_verified_at, payment_verified_by_officer_id, payment_receipt_note,
            laws_agreed, laws_agreed_at, tenancy_start_date, tenancy_duration_months,
            tenant_photo_path, tenant_full_name, tenant_phone, tenant_email, tenant_nin,
            tenant_occupation, tenant_current_address, tenant_workplace_address,
            employer_name, workplace_department, supervisor_name, supervisor_phone,
            marital_status, spouse_name, spouse_phone, dependents_count,
            nok1_name, nok1_relationship, nok1_phone, nok1_address,
            nok2_name, nok2_relationship, nok2_phone, nok2_address,
            guarantor_name, guarantor_relationship, guarantor_phone, guarantor_nin,
            guarantor_workplace, guarantor_address,
            consent_confirmed, digital_signature, submitted_at, reviewed_by_officer_id, reviewed_at, review_notes
        ) VALUES (
            ?, ?, ?, 8, "approved",
            ?, 10000, ?, ?, "paystack",
            ?, "verified", datetime("now", "-2 days"), 4, "Verified treasury receipt reconciled by Finance Officer.",
            1, datetime("now", "-2 days"), date("now"), 12,
            "", ?, ?, ?, ?,
            ?, ?, ?,
            ?, ?, ?, ?,
            ?, ?, ?, ?,
            ?, ?, ?, ?,
            ?, ?, ?, ?,
            ?, ?, ?, ?,
            ?, ?,
            1, ?, datetime("now", "-2 days"), 2, datetime("now", "-1 days"), "All NIN, workplace, and guarantor records verified by KSHRA Registrar."
        )'
    );

    $stmtApp->execute([
        'STHR-2026-4410', bin2hex(random_bytes(16)), 2,
        450000, 460000, 'Bank Transfer', 'PAY-2026-39104',
        'Usman Bala Mohammed', '0803 441 9920', 'usman.bala@kanotrade.ng', '33920194821',
        'Textile Merchant', 'No. 18 Jakara Quarters, Kano Municipal', 'Shop 42, Line B, Sabon Gari Main Market, Kano',
        'Bala & Sons Textile Enterprises', 'Wholesale Fabrics Line B', 'Alhaji Tijjani Rabiu', '0802 331 4455',
        'Married', 'Hauwa Usman Bala', '0806 221 9988', 4,
        'Auwal Bala Mohammed', 'Younger Brother', '0806 112 3344', 'No. 22 Unguwar Jakara, Kano',
        'Mariya Bala', 'Elder Sister', '0809 554 2211', 'Plot 9 Hotoro GRA, Kano',
        'Alhaji Sani Abdullahi', 'Business Patron & Uncle', '0803 778 9900', '77889900112',
        'No. 14 Zoo Road Plaza, Kano', 'No. 55 Gandun Albasa, Kano',
        'Usman Bala Mohammed'
    ]);
    $app1Id = (int)$pdo->lastInsertId();

    $stmtApp->execute([
        'STHR-2026-5892', bin2hex(random_bytes(16)), 3,
        180000, 190000, 'Debit Card', 'PAY-2026-51049',
        'Sadiq Abubakar Lawal', '0814 229 0011', 'sadiq.lawal@techhubkano.ng', '88492011234',
        'Systems Administrator', 'Panshekara Layout, Kumbotso LGA', 'Suite 12, Innovation Hub, Zaria Road, Kano',
        'Kano Digital Innovation Hub', 'IT Infrastructure Unit', 'Engr. Faruk Musa', '0805 667 8899',
        'Single', '', '', 0,
        'Abubakar Lawal', 'Father', '0803 221 8877', 'No. 10 Panshekara Town, Kumbotso',
        'Bashir Lawal', 'Brother', '0802 990 1122', 'Chiranchi Quarters, Gwale',
        'Malam Habibu Isa', 'Family Guardian', '0806 443 2211', '55443322110',
        'Government Secondary School Dorayi, Kano', 'No. 88 Dorayi Babba, Gwale LGA, Kano',
        'Sadiq Abubakar Lawal'
    ]);
    $app2Id = (int)$pdo->lastInsertId();

    // 5. Issue Official Certificates for the 2 approved records
    $stmtCert = $pdo->prepare(
        'INSERT INTO certificates (application_id, tracking_id, certificate_number, status, issued_by_officer_id, issued_at, qr_verification_hash)
         VALUES (?, ?, ?, "active", 2, datetime("now", "-1 days"), ?)'
    );
    $stmtCert->execute([$app1Id, 'STHR-2026-4410', 'KSHRA-CERT-2026-4410', hash('sha256', 'STHR-2026-4410|KSHRA')]);
    $stmtCert->execute([$app2Id, 'STHR-2026-5892', 'KSHRA-CERT-2026-5892', hash('sha256', 'STHR-2026-5892|KSHRA')]);

    // 6. Seed Sample Enquiry & Complaint
    $pdo->prepare(
        'INSERT INTO property_enquiries (property_id, landlord_id, sender_name, sender_email, sender_phone, message, status)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    )->execute([
        1, 1, 'Dr. Mansur Shehu', 'mansur.shehu@example.ng', '08091234567',
        'Good day, is the borehole solar-powered or grid-connected? Would like to inspect this Friday.', 'new'
    ]);

    $pdo->prepare(
        'INSERT INTO complaints (reference_code, tracking_id, property_id, complainant_name, complainant_phone, complainant_email, complainant_role, category, subject, description, status, assigned_officer_id)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    )->execute([
        'CMP-2026-1042', 'STHR-2026-4410', 2, 'Usman Bala Mohammed', '0803 441 9920',
        'usman.bala@kanotrade.ng', 'tenant', 'deposit_dispute',
        'Clarification on annual drainage maintenance fee',
        'Requesting mediation confirmation on whether exterior compound drainage desilting falls under landlord structural maintenance.',
        'under_mediation', 3
    ]);

    // 7. Seed Initial Audit Log
    $pdo->prepare(
        'INSERT INTO audit_logs (actor_type, actor_id, actor_name, action, entity_type, entity_id, details_json)
         VALUES (?, NULL, ?, ?, ?, ?, ?)'
    )->execute([
        'system', 'KSHRA Registry Seeder', 'database_initialized', 'system', '1',
        json_encode(['properties' => 6, 'applications' => 2, 'officers' => 4])
    ]);
}
