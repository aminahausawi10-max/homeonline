<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function format_naira(int|float|string $amount): string
{
    return '₦' . number_format((float)$amount, 0, '.', ',');
}

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, max-age=0');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function get_json_input(): array
{
    $raw = file_get_contents('php://input');
    if (!$raw) {
        return $_POST;
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : $_POST;
}

function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'), 0, 64);
}

function generate_code(string $prefix, int $digits = 4): string
{
    $min = (int)pow(10, $digits - 1);
    $max = (int)pow(10, $digits) - 1;
    return sprintf('%s-%s-%d', $prefix, date('Y'), random_int($min, $max));
}

function kano_neighborhoods(): array
{
    return [
        'Nassarawa GRA' => ['lat' => 11.9972, 'lng' => 8.5495, 'zone' => 'Metropolitan Core'],
        'Tarauni'       => ['lat' => 11.9735, 'lng' => 8.5562, 'zone' => 'Tarauni LGA'],
        'Kumbotso'      => ['lat' => 11.9125, 'lng' => 8.5048, 'zone' => 'Kumbotso LGA'],
        'Gwale'         => ['lat' => 11.9818, 'lng' => 8.4882, 'zone' => 'Gwale LGA'],
        'Sharada'       => ['lat' => 11.9652, 'lng' => 8.4975, 'zone' => 'Industrial / Residential'],
        'Sabon Gari'    => ['lat' => 12.0110, 'lng' => 8.5320, 'zone' => 'Fagge LGA'],
        'Hotoro GRA'    => ['lat' => 11.9840, 'lng' => 8.5875, 'zone' => 'Tarauni / Nassarawa'],
        'Bompai'        => ['lat' => 12.0082, 'lng' => 8.5622, 'zone' => 'Nassarawa LGA'],
    ];
}

function property_types_list(): array
{
    return [
        'Self-Contain',
        '1 Bedroom Flat',
        '2 Bedroom Flat',
        '3 Bedroom Flat',
        'Duplex',
    ];
}

function building_conditions_list(): array
{
    return [
        'Newly Built',
        'Renovated',
        'Standard',
    ];
}

function status_badge_meta(string $status): array
{
    return match ($status) {
        'approved', 'active', 'verified', 'resolved' => [
            'label' => ucwords(str_replace('_', ' ', $status)),
            'class' => 'badge-success',
        ],
        'pending', 'pending_review', 'pending_payment_verification', 'under_mediation', 'open', 'new' => [
            'label' => ucwords(str_replace('_', ' ', $status)),
            'class' => 'badge-warning',
        ],
        'flagged', 'rejected', 'revoked', 'suspended', 'failed' => [
            'label' => ucwords(str_replace('_', ' ', $status)),
            'class' => 'badge-danger',
        ],
        default => [
            'label' => ucwords(str_replace('_', ' ', $status)),
            'class' => 'badge-neutral',
        ],
    };
}

function mask_name(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    if (!$parts) {
        return 'Verified Resident';
    }
    $masked = [];
    foreach ($parts as $i => $part) {
        if ($i === 0) {
            $masked[] = $part;
        } else {
            $masked[] = mb_substr($part, 0, 1) . str_repeat('*', max(2, mb_strlen($part) - 1));
        }
    }
    return implode(' ', $masked);
}

function nigerian_states_lgas(): array
{
    return [
        'Kano' => [
            'Ajingi', 'Albasu', 'Bagwai', 'Bebeji', 'Bichi', 'Bunkure', 'Dala', 'Dambatta',
            'Dawakin Kudu', 'Dawakin Tofa', 'Doguwa', 'Fagge', 'Gabasawa', 'Garko', 'Garun Mallam',
            'Gaya', 'Gezawa', 'Gwale', 'Gwarzo', 'Kabo', 'Kano Municipal', 'Karaye', 'Kibiya',
            'Kiru', 'Kumbotso', 'Kunchi', 'Kura', 'Madobi', 'Makoda', 'Minjibir', 'Nassarawa',
            'Rano', 'Rimin Gado', 'Rogo', 'Shanono', 'Sumaila', 'Takai', 'Tarauni', 'Tofa',
            'Tsanyawa', 'Tudun Wada', 'Ungogo', 'Warawa', 'Wudil',
        ],
        'Abuja FCT' => ['Abuja Municipal (AMAC)', 'Bwari', 'Gwagwalada', 'Kuje', 'Kwali', 'Abaji'],
        'Kaduna' => ['Kaduna North', 'Kaduna South', 'Chikun', 'Igabi', 'Zaria', 'Sabon Gari'],
        'Lagos' => ['Ikeja', 'Lagos Island', 'Eti-Osa', 'Surulere', 'Alimosho', 'Lekki / Ibeju-Lekki'],
        'Katsina' => ['Katsina', 'Daura', 'Funtua', 'Malumfashi'],
        'Jigawa' => ['Dutse', 'Hadejia', 'Gumel', 'Kazaure'],
    ];
}

function compute_property_taxes(PDO $pdo, int $basePrice, string $option = 'rent'): array
{
    $stmt = $pdo->prepare(
        'SELECT * FROM tax_rules WHERE is_active = 1 AND (applies_to = "both" OR applies_to = ?) ORDER BY id ASC'
    );
    $stmt->execute([$option]);
    $rules = $stmt->fetchAll();

    $items = [];
    $totalTaxes = 0;
    foreach ($rules as $r) {
        $amt = ($r['charge_type'] === 'percentage')
            ? (int)round(($basePrice * (float)$r['amount_or_rate']) / 100)
            : (int)round((float)$r['amount_or_rate']);
        $totalTaxes += $amt;
        $items[] = [
            'id'                 => (int)$r['id'],
            'name'               => $r['name'],
            'authority_name'     => $r['authority_name'],
            'description'        => $r['description'],
            'charge_type'        => $r['charge_type'],
            'amount_or_rate'     => (float)$r['amount_or_rate'],
            'calculated_amount'  => $amt,
            'payment_portal_url' => (string)$r['payment_portal_url'],
        ];
    }

    $adminFee = (int)round($basePrice * 0.05);

    return [
        'items'         => $items,
        'admin_fee'     => $adminFee,
        'total_taxes'   => $totalTaxes,
        'total_payable' => $basePrice + $adminFee + $totalTaxes,
    ];
}
