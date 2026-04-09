<?php
// ARQUIVO: /destino_certo/pages/clientes/cadastro.php
// Cadastro público de clientes
session_start();
require_once __DIR__ . '/../../config/database.php';

$erro = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        $erro = 'Token de segurança inválido. Tente novamente.';
    } else {
        $nome = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $senha = $_POST['senha'] ?? '';
        $senha_confirma = $_POST['senha_confirma'] ?? '';
        $telefone = trim($_POST['telefone'] ?? '');
        $cpf = trim($_POST['cpf'] ?? '');
        $data_nascimento = $_POST['data_nascimento'] ?? '';

        // Validações PHP
        if (empty($nome) || empty($email) || empty($senha) || empty($cpf)) {
            $erro = 'Preencha todos os campos obrigatórios.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erro = 'E-mail inválido.';
        } elseif (mb_strlen($senha) < 8) {
            $erro = 'A senha deve ter no mínimo 8 caracteres.';
        } elseif ($senha !== $senha_confirma) {
            $erro = 'As senhas não coincidem.';
        } else {
            $pdo = Database::getConnection();

            // Verificar duplicidade de email
            $stmt = $pdo->prepare("SELECT id FROM clientes WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $erro = 'Este e-mail já está cadastrado.';
            } else {
                // Verificar duplicidade de CPF
                $stmt = $pdo->prepare("SELECT id FROM clientes WHERE cpf = ?");
                $stmt->execute([$cpf]);
                if ($stmt->fetch()) {
                    $erro = 'Este CPF já está cadastrado.';
                } else {
                    $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("INSERT INTO clientes (nome, email, senha_hash, telefone, cpf, data_nascimento) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$nome, $email, $senha_hash, $telefone, $cpf, $data_nascimento ?: null]);

                    $_SESSION['flash'] = 'Cadastro realizado com sucesso! Faça login para continuar.';
                    header('Location: /destino_certo/auth/login_cliente.php');
                    exit;
                }
            }
        }
    }
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
} else {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$page_title = 'Cadastro de Cliente';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/nav_publico.php';
?>

<main id="conteudo-principal" role="main">
    <section class="auth-section">
        <h1>Cadastre-se</h1>
        <p class="auth-subtitle">Crie sua conta e comece a planejar sua viagem</p>

        <?php if ($erro): ?>
            <div class="alert alert-erro" role="alert"><?php echo htmlspecialchars($erro); ?></div>
        <?php endif; ?>

        <form method="POST" action="" class="form-cadastro" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

            <div class="form-group">
                <label for="nome">Nome completo <span class="obrigatorio" aria-hidden="true">*</span></label>
                <input type="text" id="nome" name="nome" required
                       value="<?php echo htmlspecialchars($_POST['nome'] ?? ''); ?>"
                       aria-describedby="nome-erro" placeholder="Seu nome completo">
                <span id="nome-erro" class="field-error" role="alert"></span>
            </div>

            <div class="form-group">
                <label for="email">E-mail <span class="obrigatorio" aria-hidden="true">*</span></label>
                <input type="email" id="email" name="email" required
                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                       aria-describedby="email-erro" placeholder="seu@email.com">
                <span id="email-erro" class="field-error" role="alert"></span>
            </div>

            <div class="form-group">
                <label for="cpf">CPF <span class="obrigatorio" aria-hidden="true">*</span></label>
                <input type="text" id="cpf" name="cpf" required maxlength="14"
                       value="<?php echo htmlspecialchars($_POST['cpf'] ?? ''); ?>"
                       aria-describedby="cpf-erro" placeholder="000.000.000-00">
                <span id="cpf-erro" class="field-error" role="alert"></span>
            </div>

            <div class="form-group">
                <label for="telefone">Telefone</label>
                <input type="tel" id="telefone" name="telefone"
                       value="<?php echo htmlspecialchars($_POST['telefone'] ?? ''); ?>"
                       placeholder="(00) 00000-0000">
            </div>

            <div class="form-group">
                <label for="data_nascimento">Data de Nascimento</label>
                <input type="date" id="data_nascimento" name="data_nascimento"
                       value="<?php echo htmlspecialchars($_POST['data_nascimento'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label for="senha">Senha <span class="obrigatorio" aria-hidden="true">*</span></label>
                <div class="password-wrapper">
                    <input type="password" id="senha" name="senha" required minlength="8"
                           aria-describedby="senha-erro" placeholder="Mínimo 8 caracteres">
                    <button type="button" class="btn-toggle-senha" aria-label="Mostrar senha" aria-pressed="false"
                            onclick="toggleSenha(this, 'senha')">Mostrar</button>
                </div>
                <span id="senha-erro" class="field-error" role="alert"></span>
            </div>

            <div class="form-group">
                <label for="senha_confirma">Confirmar Senha <span class="obrigatorio" aria-hidden="true">*</span></label>
                <div class="password-wrapper">
                    <input type="password" id="senha_confirma" name="senha_confirma" required
                           aria-describedby="senha-confirma-erro" placeholder="Repita a senha">
                    <button type="button" class="btn-toggle-senha" aria-label="Mostrar confirmação de senha" aria-pressed="false"
                            onclick="toggleSenha(this, 'senha_confirma')">Mostrar</button>
                </div>
                <span id="senha-confirma-erro" class="field-error" role="alert"></span>
            </div>

            <p class="campos-obrigatorios"><span class="obrigatorio">*</span> Campos obrigatórios</p>

            <button type="submit" class="btn btn-primary">Cadastrar</button>
        </form>

        <p class="auth-link">Já tem conta? <a href="/destino_certo/auth/login_cliente.php">Faça login</a></p>
    </section>
</main>

<script src="/destino_certo/assets/js/validacoes.js"></script>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
