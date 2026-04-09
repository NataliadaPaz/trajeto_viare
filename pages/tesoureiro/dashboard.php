<?php
// ARQUIVO: /destino_certo/pages/tesoureiro/dashboard.php
// Dashboard do tesoureiro com métricas financeiras
require_once __DIR__ . '/../../includes/auth_check_tesoureiro.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();

// Métricas financeiras
$faturamento_total = $pdo->query("SELECT COALESCE(SUM(p.preco), 0) FROM reservas r JOIN pacotes p ON r.pacote_id = p.id WHERE r.status = 'confirmada'")->fetchColumn();
$faturamento_pendente = $pdo->query("SELECT COALESCE(SUM(p.preco), 0) FROM reservas r JOIN pacotes p ON r.pacote_id = p.id WHERE r.status = 'pendente'")->fetchColumn();
$reservas_confirmadas = $pdo->query("SELECT COUNT(*) FROM reservas WHERE status = 'confirmada'")->fetchColumn();
$reservas_pendentes = $pdo->query("SELECT COUNT(*) FROM reservas WHERE status = 'pendente'")->fetchColumn();
$pacotes_ativos = $pdo->query("SELECT COUNT(*) FROM pacotes WHERE ativo = 1")->fetchColumn();

$page_title = 'Dashboard Financeiro';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/nav_tesoureiro.php';
?>

<main id="conteudo-principal" role="main">
    <section class="dashboard-section">
        <h1>Dashboard Financeiro</h1>

        <?php if (isset($_SESSION['flash'])): ?>
            <div class="alert alert-sucesso" role="alert"><?php echo htmlspecialchars($_SESSION['flash']); unset($_SESSION['flash']); ?></div>
        <?php endif; ?>

        <div class="dashboard-cards" aria-live="polite">
            <div class="dashboard-card card-destaque">
                <h2>Faturamento Confirmado</h2>
                <span class="card-numero">R$ <?php echo number_format($faturamento_total, 2, ',', '.'); ?></span>
                <span class="card-label">reservas confirmadas</span>
            </div>
            <div class="dashboard-card">
                <h2>Faturamento Pendente</h2>
                <span class="card-numero">R$ <?php echo number_format($faturamento_pendente, 2, ',', '.'); ?></span>
                <span class="card-label">reservas pendentes</span>
            </div>
            <div class="dashboard-card">
                <h2>Reservas Confirmadas</h2>
                <span class="card-numero"><?php echo (int)$reservas_confirmadas; ?></span>
                <span class="card-label">total</span>
            </div>
            <div class="dashboard-card">
                <h2>Reservas Pendentes</h2>
                <span class="card-numero"><?php echo (int)$reservas_pendentes; ?></span>
                <span class="card-label">aguardando</span>
            </div>
            <div class="dashboard-card">
                <h2>Pacotes Ativos</h2>
                <span class="card-numero"><?php echo (int)$pacotes_ativos; ?></span>
                <span class="card-label">disponíveis</span>
            </div>
        </div>

        <div class="dashboard-atalhos">
            <h2>Atalhos</h2>
            <div class="atalhos-grid">
                <a href="/destino_certo/pages/tesoureiro/faturamento.php" class="atalho-link">Ver Faturamento</a>
                <a href="/destino_certo/pages/tesoureiro/relatorios.php" class="atalho-link">Relatórios</a>
                <a href="/destino_certo/pages/tesoureiro/pacotes_precos.php" class="atalho-link">Gerenciar Preços</a>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
