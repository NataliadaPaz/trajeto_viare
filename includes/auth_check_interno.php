<?php
// ARQUIVO: /destino_certo/includes/auth_check_interno.php
// Protege qualquer página interna (verifica sessão de usuário interno)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar se existe sessão de usuário interno
if (!isset($_SESSION['usuario_id'])) {
    header('Location: /destino_certo/auth/login_interno.php');
    exit;
}

// Verificar isolamento: se há sessão de cliente ativa, negar acesso
if (isset($_SESSION['cliente_id'])) {
    header('Location: /destino_certo/auth/login_interno.php');
    exit;
}

// Verificar se usuário ainda está ativo no banco
require_once __DIR__ . '/../config/database.php';
$pdo_auth = Database::getConnection();
$stmt_auth = $pdo_auth->prepare("SELECT ativo FROM usuarios WHERE id = ?");
$stmt_auth->execute([$_SESSION['usuario_id']]);
$usuario_auth = $stmt_auth->fetch();

if (!$usuario_auth || $usuario_auth['ativo'] != 1) {
    session_destroy();
    header('Location: /destino_certo/auth/login_interno.php');
    exit;
}
