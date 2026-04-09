<?php
// ARQUIVO: /destino_certo/pages/admin/pacotes_editar.php
// Editar pacote de viagem (admin pode editar tudo exceto preço)
require_once __DIR__ . '/../../includes/auth_check_admin.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header('Location: /destino_certo/pages/admin/pacotes_listar.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM pacotes WHERE id = ?");
$stmt->execute([$id]);
$pacote = $stmt->fetch();

if (!$pacote) {
    $_SESSION['flash_erro'] = 'Pacote não encontrado.';
    header('Location: /destino_certo/pages/admin/pacotes_listar.php');
    exit;
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        $erro = 'Token de segurança inválido.';
    } else {
        $destino = trim($_POST['destino'] ?? '');
        $descricao = trim($_POST['descricao'] ?? '');
        $duracao_dias = (int)($_POST['duracao_dias'] ?? 0);
        $vagas_total = (int)($_POST['vagas_total'] ?? 0);
        $data_partida = $_POST['data_partida'] ?? '';
        $data_retorno = $_POST['data_retorno'] ?? '';

        if (empty($destino) || $duracao_dias <= 0 || $vagas_total <= 0 || empty($data_partida) || empty($data_retorno)) {
            $erro = 'Preencha todos os campos obrigatórios.';
        } else {
            // Calcular diferença de vagas
            $diff_vagas = $vagas_total - $pacote['vagas_total'];
            $novas_vagas_disponiveis = max(0, $pacote['vagas_disponiveis'] + $diff_vagas);

            $foto_principal = $pacote['foto_principal'];

            // Processar upload de nova foto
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
                    if ($foto_principal && file_exists(__DIR__ . '/../../' . $foto_principal)) {
                        unlink(__DIR__ . '/../../' . $foto_principal);
                    }

                    $ext_map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                    $ext = $ext_map[$mime];
                    $nome_arquivo = uniqid('', true) . '.' . $ext;
                    $destino_arquivo = __DIR__ . '/../../uploads/pacotes/' . $nome_arquivo;

                    if (move_uploaded_file($_FILES['foto_principal']['tmp_name'], $destino_arquivo)) {
                        $foto_principal = 'uploads/pacotes/' . $nome_arquivo;
                    } else {
                        $erro = 'Erro ao salvar a imagem.';
                    }
                }
            }

            if (empty($erro)) {
                $stmt = $pdo->prepare("UPDATE pacotes SET destino = ?, descricao = ?, duracao_dias = ?, vagas_total = ?, vagas_disponiveis = ?, data_partida = ?, data_retorno = ?, foto_principal = ? WHERE id = ?");
                $stmt->execute([$destino, $descricao, $duracao_dias, $vagas_total, $novas_vagas_disponiveis, $data_partida, $data_retorno, $foto_principal, $id]);

                $_SESSION['flash'] = 'Pacote atualizado com sucesso!';
                header('Location: /destino_certo/pages/admin/pacotes_listar.php');
                exit;
            }
        }
    }
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
} else {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$page_title = 'Editar Pacote';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/nav_admin.php';
?>

<main id="conteudo-principal" role="main">
    <section class="form-section">
        <h1>Editar Pacote</h1>

        <?php if ($erro): ?>
            <div class="alert alert-erro" role="alert"><?php echo htmlspecialchars($erro); ?></div>
        <?php endif; ?>

        <form method="POST" action="" class="form-padrao" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

            <div class="form-group">
                <label for="destino">Destino <span class="obrigatorio">*</span></label>
                <input type="text" id="destino" name="destino" required
                       value="<?php echo htmlspecialchars($_POST['destino'] ?? $pacote['destino']); ?>">
            </div>

            <div class="form-group">
                <label for="descricao">Descrição</label>
                <textarea id="descricao" name="descricao" rows="4"><?php echo htmlspecialchars($_POST['descricao'] ?? $pacote['descricao']); ?></textarea>
            </div>

            <div class="form-group">
                <p><strong>Preço atual:</strong> R$ <?php echo number_format($pacote['preco'], 2, ',', '.'); ?></p>
                <small>O preço só pode ser alterado pelo Tesoureiro.</small>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="duracao_dias">Duração (dias) <span class="obrigatorio">*</span></label>
                    <input type="number" id="duracao_dias" name="duracao_dias" required min="1"
                           value="<?php echo htmlspecialchars($_POST['duracao_dias'] ?? $pacote['duracao_dias']); ?>">
                </div>
                <div class="form-group">
                    <label for="vagas_total">Vagas Totais <span class="obrigatorio">*</span></label>
                    <input type="number" id="vagas_total" name="vagas_total" required min="1"
                           value="<?php echo htmlspecialchars($_POST['vagas_total'] ?? $pacote['vagas_total']); ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="data_partida">Data de Partida <span class="obrigatorio">*</span></label>
                    <input type="date" id="data_partida" name="data_partida" required
                           value="<?php echo htmlspecialchars($_POST['data_partida'] ?? $pacote['data_partida']); ?>">
                </div>
                <div class="form-group">
                    <label for="data_retorno">Data de Retorno <span class="obrigatorio">*</span></label>
                    <input type="date" id="data_retorno" name="data_retorno" required
                           value="<?php echo htmlspecialchars($_POST['data_retorno'] ?? $pacote['data_retorno']); ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="foto_principal">Foto Principal</label>
                <?php if (!empty($pacote['foto_principal'])): ?>
                    <div class="foto-preview">
                        <img src="/destino_certo/<?php echo htmlspecialchars($pacote['foto_principal']); ?>"
                             alt="Foto atual do pacote" class="preview-img">
                    </div>
                <?php endif; ?>
                <input type="file" id="foto_principal" name="foto_principal" accept=".jpg,.jpeg,.png,.webp">
                <small>Envie uma nova imagem para substituir a atual. Máx: 2MB.</small>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Salvar Alterações</button>
                <a href="/destino_certo/pages/admin/pacotes_listar.php" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </section>
</main>

<script src="/destino_certo/assets/js/validacoes.js"></script>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
