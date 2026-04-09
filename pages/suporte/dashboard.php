<?php
// ARQUIVO: /destino_certo/pages/suporte/dashboard.php
// Dashboard do suporte
require_once __DIR__ . '/../../includes/auth_check_suporte.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();

$total_clientes = $pdo->query("SELECT COUNT(*) FROM clientes")->fetchColumn();
$total_reservas = $pdo->query("SELECT COUNT(*) FROM reservas")->fetchColumn();
$reservas_pendentes = $pdo->query("SELECT COUNT(*) FROM reservas WHERE status = 'pendente'")->fetchColumn();
$atendimentos_abertos = $pdo->query("SELECT COUNT(*) FROM atendimentos WHERE status = 'aberto'")->fetchColumn();
$atendimentos_andamento = $pdo->query("SELECT COUNT(*) FROM atendimentos WHERE status = 'em_andamento'")->fetchColumn();

$page_title = 'Dashboard Suporte';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/nav_suporte.php';
?>

<main id="conteudo-principal" role="main">
    <section class="dashboard-section">
        <h1>Dashboard do Suporte</h1>

        <?php if (isset($_SESSION['flash'])): ?>
            <div class="alert alert-sucesso" role="alert"><?php echo htmlspecialchars($_SESSION['flash']); unset($_SESSION['flash']); ?></div>
        <?php endif; ?>

        <div class="dashboard-cards" aria-live="polite">
            <div class="dashboard-card">
                <h2>Clientes</h2>
                <span class="card-numero"><?php echo (int)$total_clientes; ?></span>
                <span class="card-label">cadastrados</span>
            </div>
            <div class="dashboard-card">
                <h2>Reservas</h2>
                <span class="card-numero"><?php echo (int)$total_reservas; ?></span>
                <span class="card-label">total</span>
            </div>
            <div class="dashboard-card card-destaque">
                <h2>Reservas Pendentes</h2>
                <span class="card-numero"><?php echo (int)$reservas_pendentes; ?></span>
                <span class="card-label">aguardando ação</span>
            </div>
            <div class="dashboard-card card-destaque">
                <h2>Atendimentos Abertos</h2>
                <span class="card-numero"><?php echo (int)$atendimentos_abertos; ?></span>
                <span class="card-label">novos</span>
            </div>
            <div class="dashboard-card">
                <h2>Em Andamento</h2>
                <span class="card-numero"><?php echo (int)$atendimentos_andamento; ?></span>
                <span class="card-label">atendimentos</span>
            </div>
        </div>

        <div class="dashboard-atalhos">
            <h2>Atalhos</h2>
            <div class="atalhos-grid">
                <a href="/destino_certo/pages/suporte/clientes_listar.php" class="atalho-link">Ver Clientes</a>
                <a href="/destino_certo/pages/suporte/reservas_listar.php" class="atalho-link">Gerenciar Reservas</a>
                <a href="/destino_certo/pages/suporte/atendimentos.php" class="atalho-link">Atendimentos</a>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
