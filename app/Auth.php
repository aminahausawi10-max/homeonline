<?php
declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Audit.php';

final class Auth
{
    public const ROLE_PERMISSIONS = [
        'super_admin' => [
            'overview', 'properties', 'landlords', 'applications', 'payments',
            'approvals', 'certificates', 'qr_verify', 'complaints', 'reports',
            'audit_logs', 'officers', 'backup',
        ],
        'registrar' => [
            'overview', 'properties', 'landlords', 'applications',
            'approvals', 'certificates', 'qr_verify', 'complaints', 'reports',
        ],
        'compliance_officer' => [
            'overview', 'properties', 'landlords', 'applications',
            'qr_verify', 'complaints', 'audit_logs',
        ],
        'finance_officer' => [
            'overview', 'payments', 'qr_verify', 'reports',
        ],
    ];

    public static function officer(): ?array
    {
        if (empty($_SESSION['officer_id'])) {
            return null;
        }
        $stmt = Database::pdo()->prepare(
            'SELECT id, staff_id, full_name, email, phone, role, designation, status, last_login_at
             FROM officers WHERE id = ? AND status = "active"'
        );
        $stmt->execute([(int)$_SESSION['officer_id']]);
        $officer = $stmt->fetch();
        if (!$officer) {
            unset($_SESSION['officer_id']);
            return null;
        }
        return $officer;
    }

    public static function requireOfficer(?string $permission = null): array
    {
        $officer = self::officer();
        if (!$officer) {
            if (str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
                json_response(['ok' => false, 'error' => 'Officer authentication required.'], 401);
            }
            header('Location: /admin/login.php');
            exit;
        }
        if ($permission !== null && !self::officerCan($officer['role'], $permission)) {
            if (str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
                json_response(['ok' => false, 'error' => 'Insufficient officer role permissions for this action.'], 403);
            }
            http_response_code(403);
            exit('Access denied: your officer role does not permit this operation.');
        }
        return $officer;
    }

    public static function officerCan(string $role, string $permission): bool
    {
        $perms = self::ROLE_PERMISSIONS[$role] ?? [];
        return in_array($permission, $perms, true);
    }

    public static function loginOfficer(string $email, string $password): array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM officers WHERE LOWER(email) = LOWER(?) LIMIT 1');
        $stmt->execute([trim($email)]);
        $officer = $stmt->fetch();

        if (!$officer || !password_verify($password, $officer['password_hash'])) {
            return ['ok' => false, 'error' => 'Invalid staff email or password.'];
        }
        if ($officer['status'] !== 'active') {
            return ['ok' => false, 'error' => 'This officer account is currently suspended. Contact Super Admin.'];
        }

        session_regenerate_id(true);
        $_SESSION['officer_id'] = (int)$officer['id'];
        Database::pdo()->prepare('UPDATE officers SET last_login_at = datetime("now") WHERE id = ?')
            ->execute([(int)$officer['id']]);

        Audit::log('officer', (int)$officer['id'], $officer['full_name'], 'officer_login', 'officer', $officer['id'], [
            'role' => $officer['role'],
        ]);

        return ['ok' => true, 'officer' => $officer];
    }

    public static function logoutOfficer(): void
    {
        $officer = self::officer();
        if ($officer) {
            Audit::log('officer', (int)$officer['id'], $officer['full_name'], 'officer_logout', 'officer', $officer['id']);
        }
        unset($_SESSION['officer_id']);
    }

    public static function landlord(): ?array
    {
        if (empty($_SESSION['landlord_id'])) {
            return null;
        }
        $stmt = Database::pdo()->prepare(
            'SELECT id, full_name, email, phone, nin, residential_address, verification_status, verification_notes, verified_at, created_at
             FROM landlords WHERE id = ?'
        );
        $stmt->execute([(int)$_SESSION['landlord_id']]);
        $landlord = $stmt->fetch();
        if (!$landlord) {
            unset($_SESSION['landlord_id']);
            return null;
        }
        return $landlord;
    }

    public static function requireLandlord(): array
    {
        $landlord = self::landlord();
        if (!$landlord) {
            if (str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
                json_response(['ok' => false, 'error' => 'Landlord authentication required.'], 401);
            }
            header('Location: /landlord/login.php');
            exit;
        }
        if ($landlord['verification_status'] === 'suspended') {
            if (str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
                json_response(['ok' => false, 'error' => 'Your landlord account is suspended. Contact KSHRA Compliance.'], 403);
            }
            http_response_code(403);
            exit('Your landlord account is currently suspended. Please contact KSHRA Compliance.');
        }
        return $landlord;
    }

    public static function loginLandlord(string $email, string $password): array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM landlords WHERE LOWER(email) = LOWER(?) LIMIT 1');
        $stmt->execute([trim($email)]);
        $landlord = $stmt->fetch();

        if (!$landlord || !password_verify($password, $landlord['password_hash'])) {
            return ['ok' => false, 'error' => 'Invalid email or password.'];
        }
        if ($landlord['verification_status'] === 'suspended') {
            return ['ok' => false, 'error' => 'This landlord account has been suspended by KSHRA.'];
        }

        session_regenerate_id(true);
        $_SESSION['landlord_id'] = (int)$landlord['id'];

        Audit::log('landlord', (int)$landlord['id'], $landlord['full_name'], 'landlord_login', 'landlord', $landlord['id']);

        return ['ok' => true, 'landlord' => $landlord];
    }

    public static function logoutLandlord(): void
    {
        $landlord = self::landlord();
        if ($landlord) {
            Audit::log('landlord', (int)$landlord['id'], $landlord['full_name'], 'landlord_logout', 'landlord', $landlord['id']);
        }
        unset($_SESSION['landlord_id']);
    }

    // ==================== CITIZEN / PUBLIC USER AUTH ====================
    public static function user(): ?array
    {
        if (empty($_SESSION['user_id'])) {
            return null;
        }
        $stmt = Database::pdo()->prepare(
            'SELECT id, user_code, full_name, phone, email, residential_address, state, lga, nin, photo_path,
                    guarantor1_name, guarantor1_phone, guarantor1_relationship,
                    guarantor2_name, guarantor2_phone, guarantor2_relationship,
                    status, last_login_at, created_at
             FROM users WHERE id = ? AND status = "active"'
        );
        $stmt->execute([(int)$_SESSION['user_id']]);
        $user = $stmt->fetch();
        if (!$user) {
            unset($_SESSION['user_id']);
            return null;
        }
        return $user;
    }

    public static function requireUser(): array
    {
        $user = self::user();
        if (!$user) {
            if (str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
                json_response(['ok' => false, 'error' => 'Please register or sign in to continue.'], 401);
            }
            header('Location: /index.php');
            exit;
        }
        return $user;
    }

    public static function registerUser(array $data): array
    {
        $pdo = Database::pdo();
        $email = trim((string)($data['email'] ?? ''));
        $exists = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1');
        $exists->execute([$email]);
        if ($exists->fetch()) {
            return ['ok' => false, 'error' => 'An account with this email address already exists. Please sign in instead.'];
        }

        $nextSeq = (int)$pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM users')->fetchColumn();
        $userCode = sprintf('GDO-%s-%06d', date('Y'), $nextSeq);

        $hash = password_hash((string)$data['password'], PASSWORD_DEFAULT);
        $stmt = $pdo->prepare(
            'INSERT INTO users (
                user_code, full_name, phone, email, residential_address, state, lga, nin, photo_path,
                guarantor1_name, guarantor1_phone, guarantor1_relationship, guarantor1_address,
                guarantor2_name, guarantor2_phone, guarantor2_relationship, guarantor2_address,
                status, password_hash, last_login_at
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "active", ?, datetime("now"))'
        );
        $stmt->execute([
            $userCode,
            $data['full_name'],
            $data['phone'],
            $email,
            $data['residential_address'],
            $data['state'],
            $data['lga'],
            $data['nin'],
            $data['photo_path'] ?? '',
            $data['guarantor1_name'] ?? '',
            $data['guarantor1_phone'] ?? '',
            $data['guarantor1_relationship'] ?? '',
            $data['guarantor1_address'] ?? '',
            $data['guarantor2_name'] ?? '',
            $data['guarantor2_phone'] ?? '',
            $data['guarantor2_relationship'] ?? '',
            $data['guarantor2_address'] ?? '',
            $hash,
        ]);
        $userId = (int)$pdo->lastInsertId();

        session_regenerate_id(true);
        $_SESSION['user_id'] = $userId;

        Audit::log('tenant', $userId, $data['full_name'], 'user_registered', 'user', $userCode, [
            'state' => $data['state'],
            'lga'   => $data['lga'],
        ]);

        return ['ok' => true, 'user_id' => $userId, 'user_code' => $userCode];
    }

    public static function loginUser(string $identifier, string $password): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT * FROM users WHERE LOWER(email) = LOWER(?) OR UPPER(user_code) = UPPER(?) LIMIT 1'
        );
        $stmt->execute([trim($identifier), trim($identifier)]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return ['ok' => false, 'error' => 'Invalid email / User ID or password.'];
        }
        if ($user['status'] !== 'active') {
            return ['ok' => false, 'error' => 'Your account is currently suspended. Contact KSHRA Support.'];
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        Database::pdo()->prepare('UPDATE users SET last_login_at = datetime("now") WHERE id = ?')->execute([(int)$user['id']]);

        Audit::log('tenant', (int)$user['id'], $user['full_name'], 'user_login', 'user', $user['user_code']);

        return ['ok' => true, 'user' => $user];
    }

    public static function logoutUser(): void
    {
        $user = self::user();
        if ($user) {
            Audit::log('tenant', (int)$user['id'], $user['full_name'], 'user_logout', 'user', $user['user_code']);
        }
        unset($_SESSION['user_id']);
    }
}
