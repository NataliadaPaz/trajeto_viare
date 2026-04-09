<?php
// ARQUIVO: /destino_certo/pages/admin/reservas_listar.php
// Lista de reservas (somente leitura para admin)
require_once __DIR__ . '/../../includes/auth_check_admin.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();

$pagina = max(1, (int)($_GET['pagina'] ?? 1));
$por_pagina = 10;
$offset = ($pagina - 1) * $por_pagina;

$total = $pdo->query("SELECT COUNT(*) FROM reservas")->fetchColumn();
$total_paginas = max(1, ceil($total / $por_pagina));

$stmt = $pdo->prepare("SELECT r.id, r.data_reserva, r.status, r.observacoes, c.nome AS cliente_nome, p.destino, p.preco FROM reservas r JOIN clientes c ON r.cliente_id = c.id JOIN pacotes p ON r.pacote_id = p.id ORDER BY r.data_reserva DESC LIMIT ? OFFSET ?");
$stmt->execute([$por_pagina, $offset]);
$reservas = $stmt->fetchAll();

$page_title = 'Reservas';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/nav_admin.php';
?>

<main id="conteudo-principal" role="main">
    <section class="listagem-section">
        <h1>Todas as Reservas</h1>

        <div class="table-responsive">
            <table class="tabela-listagem">
                <caption class="sr-only">Lista de todas as reservas</caption>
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
            <nav aria-label="Paginação de reservas" class="paginacao">
                <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                    <?php if ($i == $pagina): ?>
                        <span class="pagina-atual" aria-current="page"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="?pagina=<?php echo $i; ?>" class="pagina-link"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    </section>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
