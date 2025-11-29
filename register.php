<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

$errors = [];
$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $master = $_POST['master_key'] ?? '';

    if ($username === '' || $password === '' || $master === '') {
        $errors[] = 'Todos los campos son obligatorios.';
    } else {
        // validar clave maestra
        $db = get_db();
        $stmt = $db->prepare('SELECT value FROM settings WHERE `key` = ? LIMIT 1');
        $stmt->execute(['master_key']);
        $row = $stmt->fetch();
        if (!$row || !hash_equals($row['value'], $master)) {
            $errors[] = 'Clave maestra inválida.';
        } else {
            // crear usuario
            if (find_user_by_username($username)) {
                $errors[] = 'El usuario ya existe.';
            } else {
                create_user($username, $password);
                $success = true;
            }
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registrar - Grocery POS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container d-flex align-items-center justify-content-center" style="min-height:100vh;">
    <div class="card rounded-xl shadow-lg p-4" style="max-width:520px; width:100%;">
        <h3 class="mb-3 text-center">Registrar usuario</h3>
        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $e) echo '<div>' . h($e) . '</div>'; ?>
            </div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success">Usuario creado. <a href="login.php">Iniciar sesión</a></div>
        <?php else: ?>
        <form method="post" novalidate>
            <div class="mb-3">
                <label class="form-label">Clave maestra</label>
                <input type="password" name="master_key" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Usuario</label>
                <input type="text" name="username" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Contraseña</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="d-flex justify-content-end">
                <button class="btn btn-primary">Registrar</button>
            </div>
        </form>
        <?php endif; ?>
    </div>
</div>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>