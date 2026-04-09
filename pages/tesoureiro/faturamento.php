<?php
// ARQUIVO: /destino_certo/pages/tesoureiro/faturamento.php
// Tela de faturamento - lista reservas com filtros
require_once __DIR__ . '/../../includes/auth_check_tesoureiro.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();

// Filtros
$status_filtro = $_GET['status'] ?? '';
$mes_filtro = $_GET['mes'] ?? '';
$ano_filtro = $_GET['ano'] ?? date('Y');

$where = "WHERE 1=1";
$params = [];

if ($status_filtro && in_array($status_filtro, ['pendente', 'confirmada', 'cancelada'])) {
    $where .= " AND r.status = ?";
    $params[] = $status_filtro;
}

if ($mes_filtro && $mes_filtro >= 1 && $mes_filtro <= 12) {
    $where .= " AND MONTH(r.data_reserva) = ?";
    $params[] = (int)$mes_filtro;
}

if ($ano_filtro) {
    $where .= " AND YEAR(r.data_reserva) = ?";
    $params[] = (int)$ano_filtro;
}

// Paginação
$pagina = max(1, (int)($_GET['pagina'] ?? 1));
$por_pagina = 15;
$offset = ($pagina - 1) * $por_pagina;

$stmt = $pdo->prepare("SELECT COUNT(*) FROM reservas r $where");
$stmt->execute($params);
$total = $stmt->fetchColumn();
$total_paginas = max(1, ceil($total / $por_pagina));

$stmt = $pdo->prepare("SELECT r.id, r.data_reserva, r.status, c.nome AS cliente_nome, p.destino, p.preco FROM reservas r JOIN clientes c ON r.cliente_id = c.id JOIN pacotes p ON r.pacote_id = p.id $where ORDER BY r.data_reserva DESC LIMIT ? OFFSET ?");
$stmt->execute(array_merge($params, [$por_pagina, $offset]));
$reservas = $stmt->fetchAll();

// Totais por status
$stmt = $pdo->prepare("SELECT COALESCE(SUM(p.preco), 0) FROM reservas r JOIN pacotes p ON r.pacote_id = p.id $where");
$stmt->execute($params);
$total_valor = $stmt->fetchColumn();

$page_title = 'Faturamento';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/nav_tesoureiro.php';
?>

<main id="conteudo-principal" role="main">
    <section class="faturamento-section">
        <h1>Faturamento</h1>

        <!-- Filtros -->
        <form method="GET" action="" class="form-filtros">
            <div class="filtros-row">
                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="">Todos</option>
                        <option value="pendente" <?php echo $status_filtro === 'pendente' ? 'selected' : ''; ?>>Pendente</option>
                        <option value="confirmada" <?php echo $status_filtro === 'confirmada' ? 'selected' : ''; ?>>Confirmada</option>
                        <option value="cancelada" <?php echo $status_filtro === 'cancelada' ? 'selected' : ''; ?>>Cancelada</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="mes">Mês</label>
                    <select id="mes" name="mes">
                        <option value="">Todos</option>
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?php echo $m; ?>" <?php echo (int)$mes_filtro === $m ? 'selected' : ''; ?>>
                                <?php echo str_pad($m, 2, '0', STR_PAD_LEFT); ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="ano">Ano</label>
                    <select id="ano" name="ano">
                        <?php for ($a = date('Y'); $a >= date('Y') - 5; $a--): ?>
                            <option value="<?php echo $a; ?>" <?php echo (int)$ano_filtro === $a ? 'selected' : ''; ?>><?php echo $a; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-secondary">Filtrar</button>
            </div>
        </form>

        <div class="faturamento-resumo">
            <p class="total-valor">Total filtrado: <strong>R$ <?php echo number_format($total_valor, 2, ',', '.'); ?></strong> (<?php echo (int)$total; ?> reservas)</p>
        </div>

        <div class="table-responsive">
            <table class="tabela-listagem">
                <caption class="sr-only">Lista de reservas para faturamento</caption>
                <thead>
                    <tr>
                        <th scope="col">#</th>
                        <th scope="col">Cliente</th>
                        <th scope="col">Destino</th>
                        <th scope="col">Valor</th>
                        <th scope="col">Data</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reservas as $r): ?>
                        <tr>
                            <td><?php echo (int)$r['id']; ?></td>
                            <td><?php echo htmlspecialchars($r['cliente_nome']); ?></td>
                            <td><?php echo htmlspecialchars($r['destino']); ?></td>
                            <td>R$ <?php echo number_format($r['preco'], 2, ',', '.'); ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($r['data_reserva'])); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $r['status']; ?>">
                                    <?php echo ucfirst($r['status']); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($total_paginas > 1): ?>
            <nav aria-label="Paginação de faturamento" class="paginacao">
                <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                    <?php if ($i == $pagina): ?>
                        <span class="pagina-atual" aria-current="page"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="?pagina=<?php echo $i; ?>&status=<?php echo urlencode($status_filtro); ?>&mes=<?php echo urlencode($mes_filtro); ?>&ano=<?php echo urlencode($ano_filtro); ?>" class="pagina-link"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    </section>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
