<?php
// Configuración principal
session_start();

// Detecta automaticamente la ruta base de la aplicación respecto al DOCUMENT_ROOT.
// Usa la ubicación real de este archivo (`config.php`) para no depender de la ruta
// del script solicitado (evita que includes cambien la base cuando se cargan desde
// subcarpetas como `/pages`).
$docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
$appDir = str_replace('\\', '/', realpath(__DIR__));
$base = str_replace($docRoot, '', $appDir);
$base = str_replace('\\', '/', $base);
$base = rtrim($base, '/');
if ($base === '') {
    $base = '';
} else {
    $base = '/' . ltrim($base, '/');
}
define('BASE_URL', $base);

// PDO database connection
function get_db() {
    static $pdo = null;
    if ($pdo === null) {
        $host = '127.0.0.1';
        $db   = 'grocery_pos';
        $user = 'root';
        $pass = '';
        $charset = 'utf8mb4';

        $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, $user, $pass, $options);
        } catch (PDOException $e) {
            echo "DB connection failed: " . htmlspecialchars($e->getMessage());
            exit;
        }
    }
    return $pdo;
}

// Helper para escapar
function h($s) {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

?>