<?php
// procesarLogin.php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/database.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Método no permitido');
    }

    // IMPORTANTE: en tu formulario usa name="correo" y name="contrasena" (sin tilde)
    $correo = trim($_POST['correo'] ?? '');
    $clave  = $_POST['contrasena'] ?? '';

    if ($correo === '' || $clave === '') {
        $_SESSION['flash'] = 'Completa correo y contraseña.';
        header('Location: /login.html');
        exit;
    }

    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['flash'] = 'El correo no es válido.';
        header('Location: /login.html');
        exit;
    }

    $db  = new Database();
    $pdo = $db->connect(); // Debe devolver un PDO

    // Alias para evitar usar la ñ en PHP: `contraseña` AS pass_hash
    $sql = "SELECT id_usuario, nombre, correo, `contraseña` AS pass_hash, tipo_usuario
            FROM usuarios
            WHERE correo = :correo
            LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':correo', $correo);
    $stmt->execute();

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Verificación de credenciales
    if (!$user || !password_verify($clave, $user['pass_hash'])) {
        $_SESSION['flash'] = 'Correo o contraseña incorrectos.';
        header('Location: /login.html');
        exit;
    }

    // Opcional: rehash si cambió el coste/algoritmo
    if (password_needs_rehash($user['pass_hash'], PASSWORD_BCRYPT)) {
        $nuevo = password_hash($clave, PASSWORD_BCRYPT);
        $up = $pdo->prepare("UPDATE usuarios SET `contraseña` = :h WHERE id_usuario = :id");
        $up->execute([':h' => $nuevo, ':id' => $user['id_usuario']]);
    }

    // Login OK
    session_regenerate_id(true);
    $_SESSION['usuario'] = [
        'id'      => (int)$user['id_usuario'],
        'nombre'  => $user['nombre'],
        'correo'  => $user['correo'],
        'rol'     => $user['tipo_usuario'], // 'estandar' / 'admin'
        'login_at'=> time(),
    ];

    header('Location: /inicio.php'); // <-- Cambia por tu página interna
    exit;

} catch (Throwable $e) {
    // No expongas detalles técnicos al usuario
    $_SESSION['flash'] = 'Ocurrió un error. Intenta de nuevo.';
    header('Location: /login.html');
    exit;
}
