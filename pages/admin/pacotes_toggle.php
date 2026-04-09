<?php
// ARQUIVO: /destino_certo/pages/admin/pacotes_toggle.php
// Ativar/desativar pacote (POST)
require_once __DIR__ . '/../../includes/auth_check_admin.php';
require_once __DIR__ . '/../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /destino_certo/pages/admin/pacotes_listar.php');
    exit;
}

if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
    $_SESSION['flash_erro'] = 'Token de segurança inválido.';
    header('Location: /destino_certo/pages/admin/pacotes_listar.php');
    exit;
}

$pacote_id = (int)($_POST['pacote_id'] ?? 0);
$pdo = Database::getConnection();

$stmt = $pdo->prepare("SELECT id, ativo FROM pacotes WHERE id = ?");
$stmt->execute([$pacote_id]);
$pacote = $stmt->fetch();

if (!$pacote) {
    $_SESSION['flash_erro'] = 'Pacote não encontrado.';
} else {
    $novo_status = $pacote['ativo'] ? 0 : 1;
    $stmt = $pdo->prepare("UPDATE pacotes SET ativo = ? WHERE id = ?");
    $stmt->execute([$novo_status, $pacote_id]);
    $_SESSION['flash'] = $novo_status ? 'Pacote ativado com sucesso.' : 'Pacote desativado com sucesso.';
}

$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
header('Location: /destino_certo/pages/admin/pacotes_listar.php');
exit;
