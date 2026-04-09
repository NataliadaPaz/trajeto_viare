<?php
// ARQUIVO: /destino_certo/pages/admin/usuarios_desativar.php
// Desativar ou reativar usuário interno (POST)
require_once __DIR__ . '/../../includes/auth_check_admin.php';
require_once __DIR__ . '/../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /destino_certo/pages/admin/usuarios_listar.php');
    exit;
}

if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
    $_SESSION['flash_erro'] = 'Token de segurança inválido.';
    header('Location: /destino_certo/pages/admin/usuarios_listar.php');
    exit;
}

$usuario_id = (int)($_POST['usuario_id'] ?? 0);
$acao = $_POST['acao'] ?? '';

// Não pode desativar a si mesmo
if ($usuario_id == $_SESSION['usuario_id']) {
    $_SESSION['flash_erro'] = 'Você não pode desativar a si mesmo.';
    header('Location: /destino_certo/pages/admin/usuarios_listar.php');
    exit;
}

$pdo = Database::getConnection();

if ($acao === 'desativar') {
    $stmt = $pdo->prepare("UPDATE usuarios SET ativo = 0 WHERE id = ?");
    $stmt->execute([$usuario_id]);
    $_SESSION['flash'] = 'Usuário desativado com sucesso.';
} elseif ($acao === 'reativar') {
    $stmt = $pdo->prepare("UPDATE usuarios SET ativo = 1 WHERE id = ?");
    $stmt->execute([$usuario_id]);
    $_SESSION['flash'] = 'Usuário reativado com sucesso.';
} else {
    $_SESSION['flash_erro'] = 'Ação inválida.';
}

$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
header('Location: /destino_certo/pages/admin/usuarios_listar.php');
exit;
