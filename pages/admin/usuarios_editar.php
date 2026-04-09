<?php
// ARQUIVO: /destino_certo/pages/admin/usuarios_editar.php
// Editar dados de usuário interno (nome, email, tipo — não senha)
require_once __DIR__ . '/../../includes/auth_check_admin.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header('Location: /destino_certo/pages/admin/usuarios_listar.php');
    exit;
}

$stmt = $pdo->prepare("SELECT id, nome, email, tipo FROM usuarios WHERE id = ?");
$stmt->execute([$id]);
$usuario = $stmt->fetch();

if (!$usuario) {
    $_SESSION['flash_erro'] = 'Usuário não encontrado.';
    header('Location: /destino_certo/pages/admin/usuarios_listar.php');
    exit;
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        $erro = 'Token de segurança inválido.';
    } else {
        $nome = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $tipo = $_POST['tipo'] ?? '';

        if (empty($nome) || empty($email) || empty($tipo)) {
            $erro = 'Preencha todos os campos.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erro = 'E-mail inválido.';
        } elseif (!in_array($tipo, ['admin', 'tesoureiro', 'suporte'])) {
            $erro = 'Tipo de usuário inválido.';
        } else {
            // Verificar duplicidade de email (excluindo o próprio)
            $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ? AND id != ?");
            $stmt->execute([$email, $id]);
            if ($stmt->fetch()) {
                $erro = 'Este e-mail já está em uso por outro usuário.';
            } else {
                $stmt = $pdo->prepare("UPDATE usuarios SET nome = ?, email = ?, tipo = ? WHERE id = ?");
                $stmt->execute([$nome, $email, $tipo, $id]);

                $_SESSION['flash'] = 'Usuário atualizado com sucesso!';
                header('Location: /destino_certo/pages/admin/usuarios_listar.php');
                exit;
            }
        }
    }
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
} else {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$page_title = 'Editar Usuário';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/nav_admin.php';
?>

<main id="conteudo-principal" role="main">
    <section class="form-section">
        <h1>Editar Usuário</h1>

        <?php if ($erro): ?>
            <div class="alert alert-erro" role="alert"><?php echo htmlspecialchars($erro); ?></div>
        <?php endif; ?>

        <form method="POST" action="" class="form-padrao" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

            <div class="form-group">
                <label for="nome">Nome <span class="obrigatorio">*</span></label>
                <input type="text" id="nome" name="nome" required
                       value="<?php echo htmlspecialchars($_POST['nome'] ?? $usuario['nome']); ?>">
            </div>

            <div class="form-group">
                <label for="email">E-mail <span class="obrigatorio">*</span></label>
                <input type="email" id="email" name="email" required
                       value="<?php echo htmlspecialchars($_POST['email'] ?? $usuario['email']); ?>">
            </div>

            <div class="form-group">
                <label for="tipo">Tipo <span class="obrigatorio">*</span></label>
                <select id="tipo" name="tipo" required>
                    <option value="admin" <?php echo ($_POST['tipo'] ?? $usuario['tipo']) === 'admin' ? 'selected' : ''; ?>>Admin</option>
                    <option value="tesoureiro" <?php echo ($_POST['tipo'] ?? $usuario['tipo']) === 'tesoureiro' ? 'selected' : ''; ?>>Tesoureiro</option>
                    <option value="suporte" <?php echo ($_POST['tipo'] ?? $usuario['tipo']) === 'suporte' ? 'selected' : ''; ?>>Suporte</option>
                </select>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Salvar Alterações</button>
                <a href="/destino_certo/pages/admin/usuarios_listar.php" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </section>
</main>

<script src="/destino_certo/assets/js/validacoes.js"></script>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
