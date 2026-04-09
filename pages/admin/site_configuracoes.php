<?php
// ARQUIVO: /destino_certo/pages/admin/site_configuracoes.php
// Editar configurações e textos do site
require_once __DIR__ . '/../../includes/auth_check_admin.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        $erro = 'Token de segurança inválido.';
    } else {
        $campos = [
            'site_nome', 'site_slogan', 'home_titulo', 'home_subtitulo',
            'home_texto_chamada', 'contato_email', 'contato_telefone',
            'contato_whatsapp', 'redes_instagram', 'redes_facebook', 'rodape_texto'
        ];

        // Validações
        $site_nome = trim($_POST['site_nome'] ?? '');
        $contato_email = trim($_POST['contato_email'] ?? '');

        if (empty($site_nome)) {
            $erro = 'O nome do site é obrigatório.';
        } elseif (!empty($contato_email) && !filter_var($contato_email, FILTER_VALIDATE_EMAIL)) {
            $erro = 'E-mail de contato inválido.';
        } else {
            $stmt = $pdo->prepare("UPDATE configuracoes SET valor = ? WHERE chave = ?");
            foreach ($campos as $campo) {
                $valor = trim($_POST[$campo] ?? '');
                $stmt->execute([$valor, $campo]);
            }

            $_SESSION['flash'] = 'Configurações salvas com sucesso!';
            header('Location: /destino_certo/pages/admin/site_configuracoes.php');
            exit;
        }
    }
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
} else {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Carregar configurações atuais
$stmt = $pdo->query("SELECT chave, valor FROM configuracoes");
$configs = [];
while ($row = $stmt->fetch()) {
    $configs[$row['chave']] = $row['valor'];
}

$page_title = 'Configurações do Site';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/nav_admin.php';
?>

<main id="conteudo-principal" role="main">
    <section class="form-section">
        <h1>Configurações do Site</h1>

        <?php if ($erro): ?>
            <div class="alert alert-erro" role="alert"><?php echo htmlspecialchars($erro); ?></div>
        <?php endif; ?>
        <?php if (isset($_SESSION['flash'])): ?>
            <div class="alert alert-sucesso" role="alert"><?php echo htmlspecialchars($_SESSION['flash']); unset($_SESSION['flash']); ?></div>
        <?php endif; ?>

        <form method="POST" action="" class="form-padrao" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

            <fieldset>
                <legend>Identidade</legend>
                <div class="form-group">
                    <label for="site_nome">Nome do Site <span class="obrigatorio">*</span></label>
                    <input type="text" id="site_nome" name="site_nome" required
                           value="<?php echo htmlspecialchars($_POST['site_nome'] ?? $configs['site_nome'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="site_slogan">Slogan</label>
                    <input type="text" id="site_slogan" name="site_slogan"
                           value="<?php echo htmlspecialchars($_POST['site_slogan'] ?? $configs['site_slogan'] ?? ''); ?>">
                </div>
            </fieldset>

            <fieldset>
                <legend>Textos da Home</legend>
                <div class="form-group">
                    <label for="home_titulo">Título</label>
                    <input type="text" id="home_titulo" name="home_titulo"
                           value="<?php echo htmlspecialchars($_POST['home_titulo'] ?? $configs['home_titulo'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="home_subtitulo">Subtítulo</label>
                    <input type="text" id="home_subtitulo" name="home_subtitulo"
                           value="<?php echo htmlspecialchars($_POST['home_subtitulo'] ?? $configs['home_subtitulo'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="home_texto_chamada">Texto de Chamada</label>
                    <textarea id="home_texto_chamada" name="home_texto_chamada" rows="3"><?php echo htmlspecialchars($_POST['home_texto_chamada'] ?? $configs['home_texto_chamada'] ?? ''); ?></textarea>
                </div>
            </fieldset>

            <fieldset>
                <legend>Contato</legend>
                <div class="form-group">
                    <label for="contato_email">E-mail</label>
                    <input type="email" id="contato_email" name="contato_email"
                           value="<?php echo htmlspecialchars($_POST['contato_email'] ?? $configs['contato_email'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="contato_telefone">Telefone</label>
                    <input type="text" id="contato_telefone" name="contato_telefone"
                           value="<?php echo htmlspecialchars($_POST['contato_telefone'] ?? $configs['contato_telefone'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="contato_whatsapp">WhatsApp (só números)</label>
                    <input type="text" id="contato_whatsapp" name="contato_whatsapp"
                           value="<?php echo htmlspecialchars($_POST['contato_whatsapp'] ?? $configs['contato_whatsapp'] ?? ''); ?>">
                </div>
            </fieldset>

            <fieldset>
                <legend>Redes Sociais</legend>
                <div class="form-group">
                    <label for="redes_instagram">Instagram (URL)</label>
                    <input type="url" id="redes_instagram" name="redes_instagram"
                           value="<?php echo htmlspecialchars($_POST['redes_instagram'] ?? $configs['redes_instagram'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="redes_facebook">Facebook (URL)</label>
                    <input type="url" id="redes_facebook" name="redes_facebook"
                           value="<?php echo htmlspecialchars($_POST['redes_facebook'] ?? $configs['redes_facebook'] ?? ''); ?>">
                </div>
            </fieldset>

            <fieldset>
                <legend>Rodapé</legend>
                <div class="form-group">
                    <label for="rodape_texto">Texto do Rodapé</label>
                    <textarea id="rodape_texto" name="rodape_texto" rows="2"><?php echo htmlspecialchars($_POST['rodape_texto'] ?? $configs['rodape_texto'] ?? ''); ?></textarea>
                </div>
            </fieldset>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Salvar Configurações</button>
            </div>
        </form>
    </section>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
