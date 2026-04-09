<?php
// ARQUIVO: /destino_certo/pages/suporte/clientes_toggle.php
// Ativar/desativar cliente (POST)
require_once __DIR__ . '/../../includes/auth_check_suporte.php';
require_once __DIR__ . '/../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /destino_certo/pages/suporte/clientes_listar.php');
    exit;
}

if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
    $_SESSION['flash_erro'] = 'Token de segurança inválido.';
    header('Location: /destino_certo/pages/suporte/clientes_listar.php');
    exit;
}

$cliente_id = (int)($_POST['cliente_id'] ?? 0);
$pdo = Database::getConnection();

$stmt = $pdo->prepare("SELECT id, ativo FROM clientes WHERE id = ?");
$stmt->execute([$cliente_id]);
$cliente = $stmt->fetch();

if (!$cliente) {
    $_SESSION['flash_erro'] = 'Cliente não encontrado.';
} else {
    $novo_status = $cliente['ativo'] ? 0 : 1;
    $stmt = $pdo->prepare("UPDATE clientes SET ativo = ? WHERE id = ?");
    $stmt->execute([$novo_status, $cliente_id]);
    $_SESSION['flash'] = $novo_status ? 'Cliente reativado.' : 'Cliente desativado.';
}

$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
header('Location: /destino_certo/pages/suporte/clientes_listar.php');
exit;
