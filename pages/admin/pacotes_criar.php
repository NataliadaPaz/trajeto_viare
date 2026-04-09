<?php
// ARQUIVO: /destino_certo/pages/admin/pacotes_criar.php
// Criar novo pacote de viagem
require_once __DIR__ . '/../../includes/auth_check_admin.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        $erro = 'Token de segurança inválido.';
    } else {
        $destino = trim($_POST['destino'] ?? '');
        $descricao = trim($_POST['descricao'] ?? '');
        $preco = (float)($_POST['preco'] ?? 0);
        $duracao_dias = (int)($_POST['duracao_dias'] ?? 0);
        $vagas_total = (int)($_POST['vagas_total'] ?? 0);
        $data_partida = $_POST['data_partida'] ?? '';
        $data_retorno = $_POST['data_retorno'] ?? '';

        if (empty($destino) || $preco <= 0 || $duracao_dias <= 0 || $vagas_total <= 0 || empty($data_partida) || empty($data_retorno)) {
            $erro = 'Preencha todos os campos obrigatórios corretamente.';
        } else {
            $foto_principal = null;

            // Processar upload de foto principal
            if (isset($_FILES['foto_principal']) && $_FILES['foto_principal']['error'] === UPLOAD_ERR_OK) {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($_FILES['foto_principal']['tmp_name']);
                $permitidos = ['image/jpeg', 'image/png', 'image/webp'];

                if (!in_array($mime, $permitidos)) {
                    $erro = 'Tipo de imagem não permitido. Use JPG, PNG ou WebP.';
                } elseif ($_FILES['foto_principal']['size'] > 2 * 1024 * 1024) {
                    $erro = 'A imagem deve ter no máximo 2MB.';
                } else {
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
                $stmt = $pdo->prepare("INSERT INTO pacotes (destino, descricao, preco, duracao_dias, vagas_total, vagas_disponiveis, data_partida, data_retorno, foto_principal) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$destino, $descricao, $preco, $duracao_dias, $vagas_total, $vagas_total, $data_partida, $data_retorno, $foto_principal]);

                $_SESSION['flash'] = 'Pacote criado com sucesso!';
                header('Location: /destino_certo/pages/admin/pacotes_listar.php');
                exit;
            }
        }
    }
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
} else {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$page_title = 'Criar Pacote';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/nav_admin.php';
?>

<main id="conteudo-principal" role="main">
    <section class="form-section">
        <h1>Novo Pacote de Viagem</h1>

        <?php if ($erro): ?>
            <div class="alert alert-erro" role="alert"><?php echo htmlspecialchars($erro); ?></div>
        <?php endif; ?>

        <form method="POST" action="" class="form-padrao" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

            <div class="form-group">
                <label for="destino">Destino <span class="obrigatorio">*</span></label>
                <input type="text" id="destino" name="destino" required
                       value="<?php echo htmlspecialchars($_POST['destino'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label for="descricao">Descrição</label>
                <textarea id="descricao" name="descricao" rows="4"><?php echo htmlspecialchars($_POST['descricao'] ?? ''); ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="preco">Preço (R$) <span class="obrigatorio">*</span></label>
                    <input type="number" id="preco" name="preco" required min="0.01" step="0.01"
                           value="<?php echo htmlspecialchars($_POST['preco'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="duracao_dias">Duração (dias) <span class="obrigatorio">*</span></label>
                    <input type="number" id="duracao_dias" name="duracao_dias" required min="1"
                           value="<?php echo htmlspecialchars($_POST['duracao_dias'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="vagas_total">Vagas Totais <span class="obrigatorio">*</span></label>
                    <input type="number" id="vagas_total" name="vagas_total" required min="1"
                           value="<?php echo htmlspecialchars($_POST['vagas_total'] ?? ''); ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="data_partida">Data de Partida <span class="obrigatorio">*</span></label>
                    <input type="date" id="data_partida" name="data_partida" required
                           value="<?php echo htmlspecialchars($_POST['data_partida'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="data_retorno">Data de Retorno <span class="obrigatorio">*</span></label>
                    <input type="date" id="data_retorno" name="data_retorno" required
                           value="<?php echo htmlspecialchars($_POST['data_retorno'] ?? ''); ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="foto_principal">Foto Principal (opcional)</label>
                <input type="file" id="foto_principal" name="foto_principal" accept=".jpg,.jpeg,.png,.webp">
                <small>Formatos: JPG, PNG, WebP. Tamanho máximo: 2MB.</small>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Criar Pacote</button>
                <a href="/destino_certo/pages/admin/pacotes_listar.php" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </section>
</main>

<script src="/destino_certo/assets/js/validacoes.js"></script>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
