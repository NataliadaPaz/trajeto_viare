<?php
// ARQUIVO: /destino_certo/auth/login_cliente.php
// Login exclusivo para clientes
session_start();

require_once __DIR__ . '/../config/database.php';

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validar CSRF
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        $erro = 'Token de segurança inválido. Tente novamente.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $senha = $_POST['senha'] ?? '';

        if (empty($email) || empty($senha)) {
            $erro = 'Preencha todos os campos.';
        } else {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare("SELECT id, nome, email, senha_hash, ativo FROM clientes WHERE email = ?");
            $stmt->execute([$email]);
            $cliente = $stmt->fetch();

            if (!$cliente) {
                $erro = 'E-mail ou senha incorretos.';
            } elseif ($cliente['ativo'] != 1) {
                $erro = 'Sua conta está desativada. Contate o suporte.';
            } elseif (!password_verify($senha, $cliente['senha_hash'])) {
                $erro = 'E-mail ou senha incorretos.';
            } else {
                // Destruir sessão interna se existir (isolamento)
                if (isset($_SESSION['usuario_id'])) {
                    session_destroy();
                    session_start();
                }

                // Salvar dados na sessão
                $_SESSION['cliente_id'] = $cliente['id'];
                $_SESSION['cliente_nome'] = $cliente['nome'];

                // Regenerar token
                unset($_SESSION['csrf_token']);

                header('Location: /destino_certo/pages/clientes/minhas_reservas.php');
                exit;
            }
        }
    }
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
} else {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$page_title = 'Login Cliente';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav_publico.php';
?>

<main id="conteudo-principal" role="main">
    <section class="auth-section">
        <h1>Login do Cliente</h1>
        <p class="auth-subtitle">Acesse sua conta para gerenciar suas reservas</p>

        <?php if ($erro): ?>
            <div class="alert alert-erro" role="alert"><?php echo htmlspecialchars($erro); ?></div>
        <?php endif; ?>

        <?php if (isset($_SESSION['flash'])): ?>
            <div class="alert alert-sucesso" role="alert"><?php echo htmlspecialchars($_SESSION['flash']); unset($_SESSION['flash']); ?></div>
        <?php endif; ?>

        <form method="POST" action="" class="form-auth" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

            <div class="form-group">
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" required placeholder="seu@email.com"
                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                       aria-describedby="email-erro">
                <span id="email-erro" class="field-error" role="alert"></span>
            </div>

            <div class="form-group">
                <label for="senha">Senha</label>
                <div class="password-wrapper">
                    <input type="password" id="senha" name="senha" required placeholder="Sua senha"
                           aria-describedby="senha-erro">
                    <button type="button" class="btn-toggle-senha" aria-label="Mostrar senha" aria-pressed="false"
                            onclick="toggleSenha(this, 'senha')">Mostrar</button>
                </div>
                <span id="senha-erro" class="field-error" role="alert"></span>
            </div>

            <button type="submit" class="btn btn-primary">Entrar</button>
        </form>

        <p class="auth-link">Não tem conta? <a href="/destino_certo/pages/clientes/cadastro.php">Cadastre-se</a></p>
        <p class="auth-link">É colaborador? <a href="/destino_certo/auth/login_interno.php">Acesso Interno</a></p>
    </section>
</main>

<script src="/destino_certo/assets/js/validacoes.js"></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
