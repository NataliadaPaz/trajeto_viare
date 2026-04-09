<?php
// ARQUIVO: /destino_certo/pages/admin/banners_criar.php
// Criar novo banner
require_once __DIR__ . '/../../includes/auth_check_admin.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        $erro = 'Token de segurança inválido.';
    } else {
        $titulo = trim($_POST['titulo'] ?? '');
        $link = trim($_POST['link'] ?? '');
        $ordem = (int)($_POST['ordem'] ?? 0);
        $imagem_url_input = trim($_POST['imagem_url'] ?? '');

        if (empty($titulo)) {
            $erro = 'O título é obrigatório.';
        } else {
            $imagem_path = null;
            $imagem_url = null;

            // Upload tem precedência sobre URL
            if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] === UPLOAD_ERR_OK) {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($_FILES['imagem']['tmp_name']);
                $permitidos = ['image/jpeg', 'image/png', 'image/webp'];

                if (!in_array($mime, $permitidos)) {
                    $erro = 'Tipo de imagem não permitido. Use JPG, PNG ou WebP.';
                } elseif ($_FILES['imagem']['size'] > 2 * 1024 * 1024) {
                    $erro = 'A imagem deve ter no máximo 2MB.';
                } else {
                    $ext_map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                    $ext = $ext_map[$mime];
                    $nome_arquivo = uniqid('', true) . '.' . $ext;
                    $destino_arquivo = __DIR__ . '/../../uploads/banners/' . $nome_arquivo;

                    if (move_uploaded_file($_FILES['imagem']['tmp_name'], $destino_arquivo)) {
                        $imagem_path = 'uploads/banners/' . $nome_arquivo;
                    } else {
                        $erro = 'Erro ao salvar a imagem.';
                    }
                }
            } elseif (!empty($imagem_url_input)) {
                $imagem_url = $imagem_url_input;
            }

            if (empty($erro)) {
                $stmt = $pdo->prepare("INSERT INTO banners (titulo, imagem_path, imagem_url, link, ordem) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$titulo, $imagem_path, $imagem_url, $link ?: null, $ordem]);

                $_SESSION['flash'] = 'Banner criado com sucesso!';
                header('Location: /destino_certo/pages/admin/banners_listar.php');
                exit;
            }
        }
    }
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
} else {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$page_title = 'Novo Banner';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/nav_admin.php';
?>

<main id="conteudo-principal" role="main">
    <section class="form-section">
        <h1>Novo Banner</h1>

        <?php if ($erro): ?>
            <div class="alert alert-erro" role="alert"><?php echo htmlspecialchars($erro); ?></div>
        <?php endif; ?>

        <form method="POST" action="" class="form-padrao" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

            <div class="form-group">
                <label for="titulo">Título <span class="obrigatorio">*</span></label>
                <input type="text" id="titulo" name="titulo" required
                       value="<?php echo htmlspecialchars($_POST['titulo'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label for="imagem">Imagem (upload)</label>
                <input type="file" id="imagem" name="imagem" accept=".jpg,.jpeg,.png,.webp">
                <small>Formatos: JPG, PNG, WebP. Máx: 2MB. Upload tem precedência sobre URL.</small>
            </div>

            <div class="form-group">
                <label for="imagem_url">Ou URL da Imagem</label>
                <input type="url" id="imagem_url" name="imagem_url"
                       value="<?php echo htmlspecialchars($_POST['imagem_url'] ?? ''); ?>"
                       placeholder="https://exemplo.com/imagem.jpg">
            </div>

            <div class="form-group">
                <label for="link">Link de destino (opcional)</label>
                <input type="url" id="link" name="link"
                       value="<?php echo htmlspecialchars($_POST['link'] ?? ''); ?>"
                       placeholder="https://exemplo.com">
            </div>

            <div class="form-group">
                <label for="ordem">Ordem de exibição</label>
                <input type="number" id="ordem" name="ordem" min="0"
                       value="<?php echo htmlspecialchars($_POST['ordem'] ?? '0'); ?>">
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Criar Banner</button>
                <a href="/destino_certo/pages/admin/banners_listar.php" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </section>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
