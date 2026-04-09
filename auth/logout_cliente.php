<?php
// ARQUIVO: /destino_certo/auth/logout_cliente.php
// Logout de clientes
session_start();

// Destruir sessão
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();

header('Location: /destino_certo/auth/login_cliente.php');
exit;
