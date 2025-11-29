<?php
// Configuración principal
session_start();

// Cambia BASE_URL si tu carpeta es diferente
define('BASE_URL', '/choris/grocery_pos');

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