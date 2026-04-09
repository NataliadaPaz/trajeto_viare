<?php
// ARQUIVO: /destino_certo/pages/admin/banners_excluir.php
// Excluir banner permanentemente (POST)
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

$stmt = $pdo->prepare("SELECT id, imagem_path FROM banners WHERE id = ?");
$stmt->execute([$banner_id]);
$banner = $stmt->fetch();

if (!$banner) {
    $_SESSION['flash_erro'] = 'Banner não encontrado.';
} else {
    // Excluir arquivo físico se existir
    if (!empty($banner['imagem_path']) && file_exists(__DIR__ . '/../../' . $banner['imagem_path'])) {
        unlink(__DIR__ . '/../../' . $banner['imagem_path']);
    }

    $stmt = $pdo->prepare("DELETE FROM banners WHERE id = ?");
    $stmt->execute([$banner_id]);
    $_SESSION['flash'] = 'Banner excluído com sucesso.';
}

$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
header('Location: /destino_certo/pages/admin/banners_listar.php');
exit;
