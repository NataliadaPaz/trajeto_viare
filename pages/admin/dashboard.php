<?php
// ARQUIVO: /destino_certo/pages/admin/dashboard.php
// Dashboard do administrador com métricas gerais
require_once __DIR__ . '/../../includes/auth_check_admin.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();

// Métricas
$usuarios_ativos = $pdo->query("SELECT COUNT(*) FROM usuarios WHERE ativo = 1")->fetchColumn();
$total_clientes = $pdo->query("SELECT COUNT(*) FROM clientes")->fetchColumn();
$pacotes_ativos = $pdo->query("SELECT COUNT(*) FROM pacotes WHERE ativo = 1")->fetchColumn();
$total_reservas = $pdo->query("SELECT COUNT(*) FROM reservas")->fetchColumn();
$reservas_pendentes = $pdo->query("SELECT COUNT(*) FROM reservas WHERE status = 'pendente'")->fetchColumn();

$page_title = 'Dashboard Admin';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/nav_admin.php';
?>

<main id="conteudo-principal" role="main">
    <section class="dashboard-section">
        <h1>Dashboard do Administrador</h1>

        <?php if (isset($_SESSION['flash'])): ?>
            <div class="alert alert-sucesso" role="alert"><?php echo htmlspecialchars($_SESSION['flash']); unset($_SESSION['flash']); ?></div>
        <?php endif; ?>

        <div class="dashboard-cards" aria-live="polite">
            <div class="dashboard-card">
                <h2>Usuários Internos</h2>
                <span class="card-numero"><?php echo (int)$usuarios_ativos; ?></span>
                <span class="card-label">ativos</span>
            </div>
            <div class="dashboard-card">
                <h2>Clientes</h2>
                <span class="card-numero"><?php echo (int)$total_clientes; ?></span>
                <span class="card-label">cadastrados</span>
            </div>
            <div class="dashboard-card">
                <h2>Pacotes</h2>
                <span class="card-numero"><?php echo (int)$pacotes_ativos; ?></span>
                <span class="card-label">ativos</span>
            </div>
            <div class="dashboard-card">
                <h2>Reservas</h2>
                <span class="card-numero"><?php echo (int)$total_reservas; ?></span>
                <span class="card-label">total</span>
            </div>
            <div class="dashboard-card card-destaque">
                <h2>Pendentes</h2>
                <span class="card-numero"><?php echo (int)$reservas_pendentes; ?></span>
                <span class="card-label">reservas pendentes</span>
            </div>
        </div>

        <div class="dashboard-atalhos">
            <h2>Atalhos Rápidos</h2>
            <div class="atalhos-grid">
                <a href="/destino_certo/pages/admin/banners_listar.php" class="atalho-link">Gerenciar Banners</a>
                <a href="/destino_certo/pages/admin/site_configuracoes.php" class="atalho-link">Configurações do Site</a>
                <a href="/destino_certo/pages/admin/pacotes_listar.php" class="atalho-link">Gerenciar Pacotes</a>
                <a href="/destino_certo/pages/admin/usuarios_listar.php" class="atalho-link">Gerenciar Usuários</a>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
