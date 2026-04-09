<?php
// ARQUIVO: /destino_certo/pages/admin/banners_toggle.php
// Ativar/desativar banner (POST)
require_once __DIR__ . '/../../includes/auth_check_admin.php';
require_once __DIR__ . '/../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /destino_certo/pages/admin/banners_listar.php');
    exit;
}

if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
    $_SESSION['flash_erro'] = 'Token de segurança inválido.';
    header('Location: /destino_certo/pages/admin/banners_listar.php');
    exit;
}

$banner_id = (int)($_POST['banner_id'] ?? 0);
$pdo = Database::getConnection();

$stmt = $pdo->prepare("SELECT id, ativo FROM banners WHERE id = ?");
$stmt->execute([$banner_id]);
$banner = $stmt->fetch();

if (!$banner) {
    $_SESSION['flash_erro'] = 'Banner não encontrado.';
} else {
    $novo_status = $banner['ativo'] ? 0 : 1;
    $stmt = $pdo->prepare("UPDATE banners SET ativo = ? WHERE id = ?");
    $stmt->execute([$novo_status, $banner_id]);
    $_SESSION['flash'] = $novo_status ? 'Banner ativado.' : 'Banner desativado.';
}

$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
header('Location: /destino_certo/pages/admin/banners_listar.php');
exit;
