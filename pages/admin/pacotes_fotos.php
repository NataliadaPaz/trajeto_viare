<?php
// ARQUIVO: /destino_certo/pages/admin/pacotes_fotos.php
// Gerenciar galeria de fotos de um pacote
require_once __DIR__ . '/../../includes/auth_check_admin.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();

$pacote_id = filter_input(INPUT_GET, 'pacote_id', FILTER_VALIDATE_INT);
if (!$pacote_id) {
    header('Location: /destino_certo/pages/admin/pacotes_listar.php');
    exit;
}

$stmt = $pdo->prepare("SELECT id, destino, foto_principal FROM pacotes WHERE id = ?");
$stmt->execute([$pacote_id]);
$pacote = $stmt->fetch();

if (!$pacote) {
    $_SESSION['flash_erro'] = 'Pacote não encontrado.';
    header('Location: /destino_certo/pages/admin/pacotes_listar.php');
    exit;
}

$erro = '';

// Processar adição de foto
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'adicionar') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        $erro = 'Token de segurança inválido.';
    } else {
        $legenda = trim($_POST['legenda'] ?? '');
        $ordem = (int)($_POST['ordem'] ?? 0);
        $foto_url_input = trim($_POST['foto_url'] ?? '');

        $foto_path = null;
        $foto_url = null;

        // Upload tem precedência
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($_FILES['foto']['tmp_name']);
            $permitidos = ['image/jpeg', 'image/png', 'image/webp'];

            if (!in_array($mime, $permitidos)) {
                $erro = 'Tipo de imagem não permitido. Use JPG, PNG ou WebP.';
            } elseif ($_FILES['foto']['size'] > 2 * 1024 * 1024) {
                $erro = 'A imagem deve ter no máximo 2MB.';
            } else {
                $ext_map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                $ext = $ext_map[$mime];
                $nome_arquivo = uniqid('', true) . '.' . $ext;
                $destino_arquivo = __DIR__ . '/../../uploads/pacotes/' . $nome_arquivo;

                if (move_uploaded_file($_FILES['foto']['tmp_name'], $destino_arquivo)) {
                    $foto_path = 'uploads/pacotes/' . $nome_arquivo;
                } else {
                    $erro = 'Erro ao salvar a imagem.';
                }
            }
        } elseif (!empty($foto_url_input)) {
            $foto_url = $foto_url_input;
        } else {
            $erro = 'Envie uma imagem ou informe uma URL.';
        }

        if (empty($erro)) {
            $stmt = $pdo->prepare("INSERT INTO pacote_fotos (pacote_id, foto_path, foto_url, legenda, ordem) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$pacote_id, $foto_path, $foto_url, $legenda ?: null, $ordem]);
            $_SESSION['flash'] = 'Foto adicionada com sucesso!';
            header("Location: /destino_certo/pages/admin/pacotes_fotos.php?pacote_id=$pacote_id");
            exit;
        }
    }
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'trocar_principal') {
    // Trocar foto principal do pacote
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        $erro = 'Token de segurança inválido.';
    } else {
        if (isset($_FILES['foto_principal']) && $_FILES['foto_principal']['error'] === UPLOAD_ERR_OK) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($_FILES['foto_principal']['tmp_name']);
            $permitidos = ['image/jpeg', 'image/png', 'image/webp'];

            if (!in_array($mime, $permitidos)) {
                $erro = 'Tipo de imagem não permitido.';
            } elseif ($_FILES['foto_principal']['size'] > 2 * 1024 * 1024) {
                $erro = 'A imagem deve ter no máximo 2MB.';
            } else {
                // Excluir foto anterior
                if (!empty($pacote['foto_principal']) && file_exists(__DIR__ . '/../../' . $pacote['foto_principal'])) {
                    unlink(__DIR__ . '/../../' . $pacote['foto_principal']);
                }

                $ext_map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                $ext = $ext_map[$mime];
                $nome_arquivo = uniqid('', true) . '.' . $ext;
                $destino_arquivo = __DIR__ . '/../../uploads/pacotes/' . $nome_arquivo;

                if (move_uploaded_file($_FILES['foto_principal']['tmp_name'], $destino_arquivo)) {
                    $stmt = $pdo->prepare("UPDATE pacotes SET foto_principal = ? WHERE id = ?");
                    $stmt->execute(['uploads/pacotes/' . $nome_arquivo, $pacote_id]);
                    $_SESSION['flash'] = 'Foto principal atualizada!';
                    header("Location: /destino_certo/pages/admin/pacotes_fotos.php?pacote_id=$pacote_id");
                    exit;
                }
            }
        }
    }
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
} else {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Buscar fotos da galeria
$stmt = $pdo->prepare("SELECT * FROM pacote_fotos WHERE pacote_id = ? ORDER BY ordem ASC");
$stmt->execute([$pacote_id]);
$fotos = $stmt->fetchAll();

// Recarregar dados do pacote (foto principal pode ter mudado)
$stmt = $pdo->prepare("SELECT id, destino, foto_principal FROM pacotes WHERE id = ?");
$stmt->execute([$pacote_id]);
$pacote = $stmt->fetch();

$page_title = 'Fotos - ' . $pacote['destino'];
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/nav_admin.php';
?>

<main id="conteudo-principal" role="main">
    <section class="fotos-section">
        <h1>Fotos: <?php echo htmlspecialchars($pacote['destino']); ?></h1>

        <?php if ($erro): ?>
            <div class="alert alert-erro" role="alert"><?php echo htmlspecialchars($erro); ?></div>
        <?php endif; ?>
        <?php if (isset($_SESSION['flash'])): ?>
            <div class="alert alert-sucesso" role="alert"><?php echo htmlspecialchars($_SESSION['flash']); unset($_SESSION['flash']); ?></div>
        <?php endif; ?>

        <!-- Foto principal -->
        <div class="foto-principal-section">
            <h2>Foto Principal</h2>
            <?php if (!empty($pacote['foto_principal'])): ?>
                <div class="foto-preview">
                    <img src="/destino_certo/<?php echo htmlspecialchars($pacote['foto_principal']); ?>"
                         alt="Foto principal de <?php echo htmlspecialchars($pacote['destino']); ?>"
                         class="preview-img">
                </div>
            <?php else: ?>
                <p>Nenhuma foto principal definida.</p>
            <?php endif; ?>
            <form method="POST" action="" enctype="multipart/form-data" class="form-inline">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="acao" value="trocar_principal">
                <label for="foto_principal">Trocar foto principal:</label>
                <input type="file" id="foto_principal" name="foto_principal" accept=".jpg,.jpeg,.png,.webp">
                <button type="submit" class="btn btn-secondary btn-sm">Enviar</button>
            </form>
        </div>

        <!-- Galeria -->
        <div class="galeria-admin">
            <h2>Galeria de Fotos</h2>

            <?php if (!empty($fotos)): ?>
                <div class="galeria-grid-admin">
                    <?php foreach ($fotos as $f): ?>
                        <?php
                        $foto_src = '';
                        if (!empty($f['foto_path'])) {
                            $foto_src = '/destino_certo/' . $f['foto_path'];
                        } elseif (!empty($f['foto_url'])) {
                            $foto_src = $f['foto_url'];
                        }
                        ?>
                        <div class="galeria-item">
                            <?php if ($foto_src): ?>
                                <img src="<?php echo htmlspecialchars($foto_src); ?>"
                                     alt="<?php echo htmlspecialchars($f['legenda'] ?? 'Foto do pacote'); ?>"
                                     class="galeria-thumb-admin">
                            <?php endif; ?>
                            <p class="galeria-legenda"><?php echo htmlspecialchars($f['legenda'] ?? 'Sem legenda'); ?></p>
                            <p class="galeria-ordem">Ordem: <?php echo (int)$f['ordem']; ?></p>
                            <form method="POST" action="/destino_certo/pages/admin/pacotes_fotos_excluir.php">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="foto_id" value="<?php echo (int)$f['id']; ?>">
                                <input type="hidden" name="pacote_id" value="<?php echo (int)$pacote_id; ?>">
                                <button type="submit" class="btn btn-danger btn-sm"
                                        aria-label="Excluir foto <?php echo htmlspecialchars($f['legenda'] ?? ''); ?>"
                                        onclick="return confirm('Excluir esta foto?')">Excluir</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p>Nenhuma foto na galeria.</p>
            <?php endif; ?>

            <!-- Adicionar foto -->
            <h3>Adicionar Foto à Galeria</h3>
            <form method="POST" action="" class="form-padrao" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="acao" value="adicionar">

                <div class="form-group">
                    <label for="foto">Imagem (upload)</label>
                    <input type="file" id="foto" name="foto" accept=".jpg,.jpeg,.png,.webp">
                    <small>Upload tem precedência sobre URL. Máx: 2MB.</small>
                </div>

                <div class="form-group">
                    <label for="foto_url">Ou URL da Imagem</label>
                    <input type="url" id="foto_url" name="foto_url" placeholder="https://exemplo.com/foto.jpg">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="legenda">Legenda (opcional)</label>
                        <input type="text" id="legenda" name="legenda">
                    </div>
                    <div class="form-group">
                        <label for="ordem">Ordem</label>
                        <input type="number" id="ordem" name="ordem" min="0" value="0">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">Adicionar Foto</button>
            </form>
        </div>

        <a href="/destino_certo/pages/admin/pacotes_listar.php" class="btn btn-secondary">Voltar para Pacotes</a>
    </section>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
