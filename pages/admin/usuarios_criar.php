<?php
// ARQUIVO: /destino_certo/pages/admin/usuarios_criar.php
// Criar novo usuário interno (apenas tesoureiro ou suporte)
require_once __DIR__ . '/../../includes/auth_check_admin.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        $erro = 'Token de segurança inválido.';
    } else {
        $nome = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $senha = $_POST['senha'] ?? '';
        $tipo = $_POST['tipo'] ?? '';

        if (empty($nome) || empty($email) || empty($senha) || empty($tipo)) {
            $erro = 'Preencha todos os campos.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erro = 'E-mail inválido.';
        } elseif (mb_strlen($senha) < 8) {
            $erro = 'A senha deve ter no mínimo 8 caracteres.';
        } elseif (!in_array($tipo, ['tesoureiro', 'suporte'])) {
            $erro = 'Tipo de usuário inválido. Apenas Tesoureiro ou Suporte.';
        } else {
            $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $erro = 'Este e-mail já está cadastrado.';
            } else {
                $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO usuarios (nome, email, senha_hash, tipo) VALUES (?, ?, ?, ?)");
                $stmt->execute([$nome, $email, $senha_hash, $tipo]);

                $_SESSION['flash'] = 'Usuário criado com sucesso!';
                header('Location: /destino_certo/pages/admin/usuarios_listar.php');
                exit;
            }
        }
    }
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
} else {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$page_title = 'Criar Usuário';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/nav_admin.php';
?>

<main id="conteudo-principal" role="main">
    <section class="form-section">
        <h1>Novo Usuário Interno</h1>

        <?php if ($erro): ?>
            <div class="alert alert-erro" role="alert"><?php echo htmlspecialchars($erro); ?></div>
        <?php endif; ?>

        <form method="POST" action="" class="form-padrao" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

            <div class="form-group">
                <label for="nome">Nome <span class="obrigatorio">*</span></label>
                <input type="text" id="nome" name="nome" required
                       value="<?php echo htmlspecialchars($_POST['nome'] ?? ''); ?>"
                       aria-describedby="nome-erro">
                <span id="nome-erro" class="field-error" role="alert"></span>
            </div>

            <div class="form-group">
                <label for="email">E-mail <span class="obrigatorio">*</span></label>
                <input type="email" id="email" name="email" required
                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                       aria-describedby="email-erro">
                <span id="email-erro" class="field-error" role="alert"></span>
            </div>

            <div class="form-group">
                <label for="senha">Senha Temporária <span class="obrigatorio">*</span></label>
                <div class="password-wrapper">
                    <input type="password" id="senha" name="senha" required minlength="8"
                           aria-describedby="senha-erro" placeholder="Mínimo 8 caracteres">
                    <button type="button" class="btn-toggle-senha" aria-label="Mostrar senha" aria-pressed="false"
                            onclick="toggleSenha(this, 'senha')">Mostrar</button>
                </div>
                <span id="senha-erro" class="field-error" role="alert"></span>
            </div>

            <div class="form-group">
                <label for="tipo">Tipo <span class="obrigatorio">*</span></label>
                <select id="tipo" name="tipo" required aria-describedby="tipo-erro">
                    <option value="">Selecione...</option>
                    <option value="tesoureiro" <?php echo ($_POST['tipo'] ?? '') === 'tesoureiro' ? 'selected' : ''; ?>>Tesoureiro</option>
                    <option value="suporte" <?php echo ($_POST['tipo'] ?? '') === 'suporte' ? 'selected' : ''; ?>>Suporte</option>
                </select>
                <span id="tipo-erro" class="field-error" role="alert"></span>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Criar Usuário</button>
                <a href="/destino_certo/pages/admin/usuarios_listar.php" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </section>
</main>

<script src="/destino_certo/assets/js/validacoes.js"></script>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
