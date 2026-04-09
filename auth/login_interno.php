<?php
// ARQUIVO: /destino_certo/auth/login_interno.php
// Login único para Admin, Tesoureiro e Suporte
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
            $stmt = $pdo->prepare("SELECT id, nome, email, senha_hash, tipo, ativo FROM usuarios WHERE email = ?");
            $stmt->execute([$email]);
            $usuario = $stmt->fetch();

            if (!$usuario) {
                $erro = 'E-mail ou senha incorretos.';
            } elseif ($usuario['ativo'] != 1) {
                $erro = 'Sua conta está desativada. Contate o administrador.';
            } elseif (!password_verify($senha, $usuario['senha_hash'])) {
                $erro = 'E-mail ou senha incorretos.';
            } else {
                // Destruir sessão de cliente se existir (isolamento)
                if (isset($_SESSION['cliente_id'])) {
                    session_destroy();
                    session_start();
                }

                // Salvar dados na sessão
                $_SESSION['usuario_id'] = $usuario['id'];
                $_SESSION['usuario_nome'] = $usuario['nome'];
                $_SESSION['usuario_tipo'] = $usuario['tipo'];

                // Regenerar token
                unset($_SESSION['csrf_token']);

                // Redirecionar conforme tipo
                switch ($usuario['tipo']) {
                    case 'admin':
                        header('Location: /destino_certo/pages/admin/dashboard.php');
                        break;
                    case 'tesoureiro':
                        header('Location: /destino_certo/pages/tesoureiro/dashboard.php');
                        break;
                    case 'suporte':
                        header('Location: /destino_certo/pages/suporte/dashboard.php');
                        break;
                }
                exit;
            }
        }
    }
    // Regenerar CSRF após tentativa
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
} else {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$page_title = 'Login Interno';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav_publico.php';
?>

<main id="conteudo-principal" role="main">
    <section class="auth-section">
        <h1>Acesso Interno</h1>
        <p class="auth-subtitle">Área restrita para colaboradores</p>

        <?php if ($erro): ?>
            <div class="alert alert-erro" role="alert"><?php echo htmlspecialchars($erro); ?></div>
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

        <p class="auth-link">É cliente? <a href="/destino_certo/auth/login_cliente.php">Acesse aqui</a></p>
    </section>
</main>

<script src="/destino_certo/assets/js/validacoes.js"></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
