<?php
// ARQUIVO: /destino_certo/includes/auth_check_cliente.php
// Protege páginas exclusivas de clientes
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar se existe sessão de cliente
if (!isset($_SESSION['cliente_id'])) {
    header('Location: /destino_certo/auth/login_cliente.php');
    exit;
}

// Verificar isolamento: se há sessão interna ativa, negar acesso
if (isset($_SESSION['usuario_id'])) {
    header('Location: /destino_certo/auth/login_cliente.php');
    exit;
}

// Verificar se cliente ainda está ativo no banco
require_once __DIR__ . '/../config/database.php';
$pdo_auth = Database::getConnection();
$stmt_auth = $pdo_auth->prepare("SELECT ativo FROM clientes WHERE id = ?");
$stmt_auth->execute([$_SESSION['cliente_id']]);
$cliente_auth = $stmt_auth->fetch();

if (!$cliente_auth || $cliente_auth['ativo'] != 1) {
    session_destroy();
    header('Location: /destino_certo/auth/login_cliente.php');
    exit;
}
