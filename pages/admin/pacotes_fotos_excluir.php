<?php
// ARQUIVO: /destino_certo/pages/admin/pacotes_fotos_excluir.php
// Excluir foto da galeria de pacote (POST)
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

$foto_id = (int)($_POST['foto_id'] ?? 0);
$pacote_id = (int)($_POST['pacote_id'] ?? 0);

$pdo = Database::getConnection();

$stmt = $pdo->prepare("SELECT id, foto_path FROM pacote_fotos WHERE id = ?");
$stmt->execute([$foto_id]);
$foto = $stmt->fetch();

if (!$foto) {
    $_SESSION['flash_erro'] = 'Foto não encontrada.';
} else {
    // Excluir arquivo físico se existir
    if (!empty($foto['foto_path']) && file_exists(__DIR__ . '/../../' . $foto['foto_path'])) {
        unlink(__DIR__ . '/../../' . $foto['foto_path']);
    }

    $stmt = $pdo->prepare("DELETE FROM pacote_fotos WHERE id = ?");
    $stmt->execute([$foto_id]);
    $_SESSION['flash'] = 'Foto excluída com sucesso.';
}

$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
header("Location: /destino_certo/pages/admin/pacotes_fotos.php?pacote_id=$pacote_id");
exit;
