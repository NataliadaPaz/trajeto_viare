<?php
// ARQUIVO: /destino_certo/pages/tesoureiro/relatorios.php
// Relatórios financeiros consolidados
require_once __DIR__ . '/../../includes/auth_check_tesoureiro.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();

// Relatório por pacote
$stmt = $pdo->query("
    SELECT p.destino, p.preco,
           COUNT(CASE WHEN r.status = 'confirmada' THEN 1 END) AS confirmadas,
           COUNT(CASE WHEN r.status = 'pendente' THEN 1 END) AS pendentes,
           COUNT(CASE WHEN r.status = 'cancelada' THEN 1 END) AS canceladas,
           COALESCE(SUM(CASE WHEN r.status = 'confirmada' THEN p.preco ELSE 0 END), 0) AS faturamento
    FROM pacotes p
    LEFT JOIN reservas r ON p.id = r.pacote_id
    GROUP BY p.id
    ORDER BY faturamento DESC
");
$relatorio_pacotes = $stmt->fetchAll();

// Relatório mensal (últimos 12 meses)
$stmt = $pdo->query("
    SELECT DATE_FORMAT(r.data_reserva, '%Y-%m') AS mes,
           COUNT(*) AS total_reservas,
           COUNT(CASE WHEN r.status = 'confirmada' THEN 1 END) AS confirmadas,
           COALESCE(SUM(CASE WHEN r.status = 'confirmada' THEN p.preco ELSE 0 END), 0) AS faturamento
    FROM reservas r
    JOIN pacotes p ON r.pacote_id = p.id
    WHERE r.data_reserva >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(r.data_reserva, '%Y-%m')
    ORDER BY mes DESC
");
$relatorio_mensal = $stmt->fetchAll();

// Totais gerais
$totais = $pdo->query("
    SELECT
        COUNT(*) AS total_reservas,
        COUNT(CASE WHEN status = 'confirmada' THEN 1 END) AS confirmadas,
        COUNT(CASE WHEN status = 'pendente' THEN 1 END) AS pendentes,
        COUNT(CASE WHEN status = 'cancelada' THEN 1 END) AS canceladas
    FROM reservas
")->fetch();

$faturamento_geral = $pdo->query("SELECT COALESCE(SUM(p.preco), 0) FROM reservas r JOIN pacotes p ON r.pacote_id = p.id WHERE r.status = 'confirmada'")->fetchColumn();

$page_title = 'Relatórios Financeiros';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/nav_tesoureiro.php';
?>

<main id="conteudo-principal" role="main">
    <section class="relatorios-section">
        <h1>Relatórios Financeiros</h1>

        <!-- Resumo geral -->
        <div class="relatorio-resumo">
            <h2>Resumo Geral</h2>
            <div class="dashboard-cards">
                <div class="dashboard-card card-destaque">
                    <h3>Faturamento Total</h3>
                    <span class="card-numero">R$ <?php echo number_format($faturamento_geral, 2, ',', '.'); ?></span>
                </div>
                <div class="dashboard-card">
                    <h3>Total de Reservas</h3>
                    <span class="card-numero"><?php echo (int)$totais['total_reservas']; ?></span>
                </div>
                <div class="dashboard-card">
                    <h3>Confirmadas</h3>
                    <span class="card-numero"><?php echo (int)$totais['confirmadas']; ?></span>
                </div>
                <div class="dashboard-card">
                    <h3>Pendentes</h3>
                    <span class="card-numero"><?php echo (int)$totais['pendentes']; ?></span>
                </div>
                <div class="dashboard-card">
                    <h3>Canceladas</h3>
                    <span class="card-numero"><?php echo (int)$totais['canceladas']; ?></span>
                </div>
            </div>
        </div>

        <!-- Relatório por pacote -->
        <div class="relatorio-pacotes">
            <h2>Faturamento por Pacote</h2>
            <div class="table-responsive">
                <table class="tabela-listagem">
                    <caption class="sr-only">Faturamento detalhado por pacote</caption>
                    <thead>
                        <tr>
                            <th scope="col">Destino</th>
                            <th scope="col">Preço Unit.</th>
                            <th scope="col">Confirmadas</th>
                            <th scope="col">Pendentes</th>
                            <th scope="col">Canceladas</th>
                            <th scope="col">Faturamento</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($relatorio_pacotes as $rp): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($rp['destino']); ?></td>
                                <td>R$ <?php echo number_format($rp['preco'], 2, ',', '.'); ?></td>
                                <td><?php echo (int)$rp['confirmadas']; ?></td>
                                <td><?php echo (int)$rp['pendentes']; ?></td>
                                <td><?php echo (int)$rp['canceladas']; ?></td>
                                <td><strong>R$ <?php echo number_format($rp['faturamento'], 2, ',', '.'); ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Relatório mensal -->
        <div class="relatorio-mensal">
            <h2>Faturamento Mensal (Últimos 12 meses)</h2>
            <?php if (!empty($relatorio_mensal)): ?>
                <div class="table-responsive">
                    <table class="tabela-listagem">
                        <caption class="sr-only">Faturamento mensal</caption>
                        <thead>
                            <tr>
                                <th scope="col">Mês/Ano</th>
                                <th scope="col">Total Reservas</th>
                                <th scope="col">Confirmadas</th>
                                <th scope="col">Faturamento</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($relatorio_mensal as $rm): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($rm['mes']); ?></td>
                                    <td><?php echo (int)$rm['total_reservas']; ?></td>
                                    <td><?php echo (int)$rm['confirmadas']; ?></td>
                                    <td><strong>R$ <?php echo number_format($rm['faturamento'], 2, ',', '.'); ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p>Sem dados para o período selecionado.</p>
            <?php endif; ?>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
