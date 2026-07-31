<?php
// ============================================
// PROFIT GYM - Conexión a base de datos + Seguridad
// ============================================

require_once __DIR__ . '/config.php';

// ============================================
// Cargar variables de entorno desde .env
// ============================================
function loadEnv($path) {
    if (!file_exists($path)) return;
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, '=') === false) continue;
        list($key, $value) = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if (!array_key_exists($key, $_ENV)) {
            $_ENV[$key] = $value;
        }
    }
}
loadEnv(__DIR__ . '/../.env');

// ============================================
// Cookies de sesión seguras
// ============================================
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 1 : 0);
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.use_strict_mode', 1);
ini_set('session.use_only_cookies', 1);

session_start();

// ============================================
// Headers de seguridad
// ============================================
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');

// ============================================
// Database
// ============================================
class Database {
    private $host;
    private $db_name;
    private $username;
    private $password;
    private $unix_socket;
    private $conn;

    public function __construct() {
        $this->host = $_ENV['DB_HOST'] ?? 'localhost';
        $this->db_name = $_ENV['DB_NAME'] ?? 'profit_gym';
        $this->username = $_ENV['DB_USER'] ?? 'profit';
        $this->password = $_ENV['DB_PASS'] ?? '';
        $this->unix_socket = $_ENV['DB_SOCKET'] ?? '/home/linuxbrew/.linuxbrew/var/mysql/mysql.sock';
    }

    public function getConnection() {
        $this->conn = null;
        try {
            $dsn = "mysql:host={$this->host};dbname={$this->db_name};charset=utf8mb4";
            if ($this->unix_socket) {
                $dsn = "mysql:unix_socket={$this->unix_socket};dbname={$this->db_name};charset=utf8mb4";
            }
            $this->conn = new PDO(
                $dsn,
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch (PDOException $e) {
            if (DEBUG) {
                die("Error de conexión.");
            } else {
                die("Error de conexión a la base de datos.");
            }
        }
        return $this->conn;
    }
}

// ============================================
// Helpers
// ============================================
function db() {
    static $db = null;
    if ($db === null) {
        $db = new Database();
    }
    return $db->getConnection();
}

function redirect($url) {
    header("Location: $url");
    exit;
}

function isLoggedIn() {
    return isset($_SESSION['usuario_id']);
}

function getRol() {
    return $_SESSION['rol'] ?? null;
}

function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

// ============================================
// CSRF Token
// ============================================
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . generateCSRFToken() . '">';
}

function verifyCSRFToken() {
    $token = $_POST['csrf_token'] ?? '';
    if (empty($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        die('Token CSRF inválido. Acción denegada.');
    }
}

// ============================================
// Rate Limiting (login)
// ============================================
function checkRateLimit($key, $max_attempts = 5, $window = 300) {
    $file = sys_get_temp_dir() . '/profit_rate_' . md5($key);
    $now = time();
    $attempts = [];

    if (file_exists($file)) {
        $data = json_decode(file_get_contents($file), true);
        if ($data) {
            $attempts = array_filter($data, function($t) use ($now, $window) {
                return ($now - $t) < $window;
            });
        }
    }

    if (count($attempts) >= $max_attempts) {
        return false;
    }

    $attempts[] = $now;
    file_put_contents($file, json_encode(array_values($attempts)));
    return true;
}

function resetRateLimit($key) {
    $file = sys_get_temp_dir() . '/profit_rate_' . md5($key);
    if (file_exists($file)) {
        unlink($file);
    }
}

// ============================================
// Validación de entrada
// ============================================
function validarDNI($dni) {
    return preg_match('/^\d{7,10}$/', $dni);
}

function validarTipoSocio($tipo) {
    return in_array($tipo, ['regular', 'universitario']);
}

function sanitizar($str) {
    return trim(strip_tags($str));
}

// ============================================
// Auditoría
// ============================================
function logAccion($accion, $tabla = '', $registro_id = 0, $detalles = '') {
    try {
        $db = db();
        $stmt = $db->prepare("INSERT INTO audit_log (usuario_id, usuario_nombre, accion, tabla, registro_id, detalles) VALUES (:uid, :uname, :accion, :tabla, :rid, :detalles)");
        $stmt->execute([
            'uid' => $_SESSION['usuario_id'] ?? 0,
            'uname' => $_SESSION['usuario_nombre'] ?? 'Sistema',
            'accion' => $accion,
            'tabla' => $tabla,
            'rid' => $registro_id,
            'detalles' => $detalles
        ]);
    } catch (Exception $e) {
        // Silently fail - audit log should never break the app
    }
}
