<?php
// ARQUIVO: /destino_certo/pages/admin/banners_editar.php
// Editar banner existente
require_once __DIR__ . '/../../includes/auth_check_admin.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header('Location: /destino_certo/pages/admin/banners_listar.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM banners WHERE id = ?");
$stmt->execute([$id]);
$banner = $stmt->fetch();

if (!$banner) {
    $_SESSION['flash_erro'] = 'Banner não encontrado.';
    header('Location: /destino_certo/pages/admin/banners_listar.php');
    exit;
}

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
            $imagem_path = $banner['imagem_path'];
            $imagem_url = $banner['imagem_url'];

            // Upload tem precedência
            if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] === UPLOAD_ERR_OK) {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($_FILES['imagem']['tmp_name']);
                $permitidos = ['image/jpeg', 'image/png', 'image/webp'];

                if (!in_array($mime, $permitidos)) {
                    $erro = 'Tipo de imagem não permitido.';
                } elseif ($_FILES['imagem']['size'] > 2 * 1024 * 1024) {
                    $erro = 'A imagem deve ter no máximo 2MB.';
                } else {
                    // Excluir arquivo anterior
                    if ($imagem_path && file_exists(__DIR__ . '/../../' . $imagem_path)) {
                        unlink(__DIR__ . '/../../' . $imagem_path);
                    }

                    $ext_map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                    $ext = $ext_map[$mime];
                    $nome_arquivo = uniqid('', true) . '.' . $ext;
                    $destino_arquivo = __DIR__ . '/../../uploads/banners/' . $nome_arquivo;

                    if (move_uploaded_file($_FILES['imagem']['tmp_name'], $destino_arquivo)) {
                        $imagem_path = 'uploads/banners/' . $nome_arquivo;
                        $imagem_url = null;
                    } else {
                        $erro = 'Erro ao salvar a imagem.';
                    }
                }
            } elseif (!empty($imagem_url_input) && $imagem_url_input !== $banner['imagem_url']) {
                // Trocar para URL: excluir arquivo anterior se existir
                if ($imagem_path && file_exists(__DIR__ . '/../../' . $imagem_path)) {
                    unlink(__DIR__ . '/../../' . $imagem_path);
                }
                $imagem_path = null;
                $imagem_url = $imagem_url_input;
            }

            if (empty($erro)) {
                $stmt = $pdo->prepare("UPDATE banners SET titulo = ?, imagem_path = ?, imagem_url = ?, link = ?, ordem = ? WHERE id = ?");
                $stmt->execute([$titulo, $imagem_path, $imagem_url, $link ?: null, $ordem, $id]);

                $_SESSION['flash'] = 'Banner atualizado com sucesso!';
                header('Location: /destino_certo/pages/admin/banners_listar.php');
                exit;
            }
        }
    }
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
} else {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$page_title = 'Editar Banner';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/nav_admin.php';
?>

<main id="conteudo-principal" role="main">
    <section class="form-section">
        <h1>Editar Banner</h1>

        <?php if ($erro): ?>
            <div class="alert alert-erro" role="alert"><?php echo htmlspecialchars($erro); ?></div>
        <?php endif; ?>

        <?php
        $img_src = '';
        if (!empty($banner['imagem_path'])) {
            $img_src = '/destino_certo/' . $banner['imagem_path'];
        } elseif (!empty($banner['imagem_url'])) {
            $img_src = $banner['imagem_url'];
        }
        ?>
        <?php if ($img_src): ?>
            <div class="foto-preview">
                <img src="<?php echo htmlspecialchars($img_src); ?>"
                     alt="Imagem atual do banner" class="preview-img">
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="form-padrao" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

            <div class="form-group">
                <label for="titulo">Título <span class="obrigatorio">*</span></label>
                <input type="text" id="titulo" name="titulo" required
                       value="<?php echo htmlspecialchars($_POST['titulo'] ?? $banner['titulo']); ?>">
            </div>

            <div class="form-group">
                <label for="imagem">Nova Imagem (upload)</label>
                <input type="file" id="imagem" name="imagem" accept=".jpg,.jpeg,.png,.webp">
                <small>Envie para substituir a atual. Máx: 2MB.</small>
            </div>

            <div class="form-group">
                <label for="imagem_url">Ou URL da Imagem</label>
                <input type="url" id="imagem_url" name="imagem_url"
                       value="<?php echo htmlspecialchars($_POST['imagem_url'] ?? $banner['imagem_url'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label for="link">Link de destino</label>
                <input type="url" id="link" name="link"
                       value="<?php echo htmlspecialchars($_POST['link'] ?? $banner['link'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label for="ordem">Ordem</label>
                <input type="number" id="ordem" name="ordem" min="0"
                       value="<?php echo htmlspecialchars($_POST['ordem'] ?? $banner['ordem']); ?>">
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Salvar Alterações</button>
                <a href="/destino_certo/pages/admin/banners_listar.php" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </section>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
