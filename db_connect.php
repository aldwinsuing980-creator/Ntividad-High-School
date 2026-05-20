<?php
// ============================================================
// DATABASE CONNECTION — Natividad High School Dashboard
// ============================================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'natividad_hs_db');

define('APP_NAME',    'Natividad High School');
define('APP_TITLE',   'Performance Analytics Dashboard');
define('APP_VERSION', '1.0.0');

// Feature Flags
define('FEATURE_DATA_ENTRY', true);

// DepEd Standards
define('DEPED_AREA_PER_STUDENT',     1.4);   // sqm per student
define('DEPED_JHS_CLASS_SIZE',       45);
define('DEPED_SHS_CLASS_SIZE',       40);
define('DEPED_JHS_TEACHER_RATIO',    35);
define('DEPED_SHS_TEACHER_RATIO',    35);
define('DROPOUT_ALERT_THRESHOLD',    10);    // %
define('SEAT_OVERCROWD_THRESHOLD',   90);    // %

$pdo = null;
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
}

// ── Helpers ──────────────────────────────────────────────────

/**
 * Log an activity into the audit table.
 */
function log_activity(PDO $pdo, ?int $user_id, string $description, string $module = ''): void {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $stmt = $pdo->prepare("
        INSERT INTO activity_logs (user_id, action_description, module, ip_address)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$user_id, $description, $module, $ip]);
}

/**
 * Return a JSON response and exit.
 */
function json_response(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Sanitize string input.
 */
function clean(string $val): string {
    return htmlspecialchars(strip_tags(trim($val)), ENT_QUOTES, 'UTF-8');
}

/**
 * Get current logged-in user id from session.
 */
function current_user_id(): ?int {
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

/**
 * Require login – redirect if not authenticated.
 */
function require_login(): void {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Check if user has required role.
 */
function has_role(string ...$roles): bool {
    return in_array($_SESSION['user_role'] ?? '', $roles, true);
}
?>
