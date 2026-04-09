<?php
// ARQUIVO: /destino_certo/pages/suporte/reservas_listar.php
// Lista e gerência de reservas pelo suporte (confirmar/cancelar)
require_once __DIR__ . '/../../includes/auth_check_suporte.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();

// Processar ações de confirmar/cancelar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        $_SESSION['flash_erro'] = 'Token de segurança inválido.';
    } else {
        $reserva_id = (int)($_POST['reserva_id'] ?? 0);
        $acao = $_POST['acao'] ?? '';

        $stmt = $pdo->prepare("SELECT r.id, r.status, r.pacote_id FROM reservas r WHERE r.id = ?");
        $stmt->execute([$reserva_id]);
        $reserva = $stmt->fetch();

        if (!$reserva) {
            $_SESSION['flash_erro'] = 'Reserva não encontrada.';
        } elseif ($acao === 'confirmar' && $reserva['status'] === 'pendente') {
            $stmt = $pdo->prepare("UPDATE reservas SET status = 'confirmada' WHERE id = ?");
            $stmt->execute([$reserva_id]);
            $_SESSION['flash'] = 'Reserva confirmada com sucesso!';
        } elseif ($acao === 'cancelar' && in_array($reserva['status'], ['pendente', 'confirmada'])) {
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare("UPDATE reservas SET status = 'cancelada' WHERE id = ?");
                $stmt->execute([$reserva_id]);
                $stmt = $pdo->prepare("UPDATE pacotes SET vagas_disponiveis = vagas_disponiveis + 1 WHERE id = ?");
                $stmt->execute([$reserva['pacote_id']]);
                $pdo->commit();
                $_SESSION['flash'] = 'Reserva cancelada. Vaga liberada.';
            } catch (Exception $e) {
                $pdo->rollBack();
                $_SESSION['flash_erro'] = 'Erro ao cancelar reserva.';
            }
        } else {
            $_SESSION['flash_erro'] = 'Ação inválida ou reserva não pode ser alterada.';
        }
    }
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    header('Location: /destino_certo/pages/suporte/reservas_listar.php');
    exit;
}

$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

// Filtros
$status_filtro = $_GET['status'] ?? '';
$where = '';
$params = [];

if ($status_filtro && in_array($status_filtro, ['pendente', 'confirmada', 'cancelada'])) {
    $where = "WHERE r.status = ?";
    $params[] = $status_filtro;
}

$pagina = max(1, (int)($_GET['pagina'] ?? 1));
$por_pagina = 15;
$offset = ($pagina - 1) * $por_pagina;

$stmt = $pdo->prepare("SELECT COUNT(*) FROM reservas r $where");
$stmt->execute($params);
$total = $stmt->fetchColumn();
$total_paginas = max(1, ceil($total / $por_pagina));

$stmt = $pdo->prepare("SELECT r.id, r.data_reserva, r.status, r.observacoes, c.nome AS cliente_nome, c.email AS cliente_email, p.destino, p.preco FROM reservas r JOIN clientes c ON r.cliente_id = c.id JOIN pacotes p ON r.pacote_id = p.id $where ORDER BY r.data_reserva DESC LIMIT ? OFFSET ?");
$stmt->execute(array_merge($params, [$por_pagina, $offset]));
$reservas = $stmt->fetchAll();

$page_title = 'Reservas';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/nav_suporte.php';
?>

<main id="conteudo-principal" role="main">
    <section class="listagem-section">
        <h1>Gerenciar Reservas</h1>

        <?php if (isset($_SESSION['flash'])): ?>
            <div class="alert alert-sucesso" role="alert"><?php echo htmlspecialchars($_SESSION['flash']); unset($_SESSION['flash']); ?></div>
        <?php endif; ?>
        <?php if (isset($_SESSION['flash_erro'])): ?>
            <div class="alert alert-erro" role="alert"><?php echo htmlspecialchars($_SESSION['flash_erro']); unset($_SESSION['flash_erro']); ?></div>
        <?php endif; ?>

        <form method="GET" action="" class="form-filtros">
            <label for="status">Filtrar por status:</label>
            <select id="status" name="status">
                <option value="">Todos</option>
                <option value="pendente" <?php echo $status_filtro === 'pendente' ? 'selected' : ''; ?>>Pendente</option>
                <option value="confirmada" <?php echo $status_filtro === 'confirmada' ? 'selected' : ''; ?>>Confirmada</option>
                <option value="cancelada" <?php echo $status_filtro === 'cancelada' ? 'selected' : ''; ?>>Cancelada</option>
            </select>
            <button type="submit" class="btn btn-secondary">Filtrar</button>
        </form>

        <div class="table-responsive">
            <table class="tabela-listagem">
                <caption class="sr-only">Lista de reservas</caption>
                <thead>
                    <tr>
                        <th scope="col">#</th>
                        <th scope="col">Cliente</th>
                        <th scope="col">Destino</th>
                        <th scope="col">Valor</th>
                        <th scope="col">Data</th>
                        <th scope="col">Status</th>
                        <th scope="col">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reservas as $r): ?>
                        <tr>
                            <td><?php echo (int)$r['id']; ?></td>
                            <td>
                                <?php echo htmlspecialchars($r['cliente_nome']); ?>
                                <br><small><?php echo htmlspecialchars($r['cliente_email']); ?></small>
                            </td>
                            <td><?php echo htmlspecialchars($r['destino']); ?></td>
                            <td>R$ <?php echo number_format($r['preco'], 2, ',', '.'); ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($r['data_reserva'])); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $r['status']; ?>">
                                    <?php echo ucfirst($r['status']); ?>
                                </span>
                            </td>
                            <td class="acoes">
                                <?php if ($r['status'] === 'pendente'): ?>
                                    <form method="POST" action="" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                        <input type="hidden" name="reserva_id" value="<?php echo (int)$r['id']; ?>">
                                        <input type="hidden" name="acao" value="confirmar">
                                        <button type="submit" class="btn btn-sm btn-success"
                                                aria-label="Confirmar reserva #<?php echo (int)$r['id']; ?>"
                                                onclick="return confirm('Confirmar esta reserva?')">Confirmar</button>
                                    </form>
                                <?php endif; ?>
                                <?php if (in_array($r['status'], ['pendente', 'confirmada'])): ?>
                                    <form method="POST" action="" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                        <input type="hidden" name="reserva_id" value="<?php echo (int)$r['id']; ?>">
                                        <input type="hidden" name="acao" value="cancelar">
                                        <button type="submit" class="btn btn-sm btn-danger"
                                                aria-label="Cancelar reserva #<?php echo (int)$r['id']; ?>"
                                                onclick="return confirm('Cancelar esta reserva?')">Cancelar</button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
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
                        <a href="?pagina=<?php echo $i; ?>&status=<?php echo urlencode($status_filtro); ?>" class="pagina-link"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    </section>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
