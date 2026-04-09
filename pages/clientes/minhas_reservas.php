<?php
// ARQUIVO: /destino_certo/pages/clientes/minhas_reservas.php
// Lista as reservas do cliente logado
require_once __DIR__ . '/../../includes/auth_check_cliente.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();

// Processar cancelamento de reserva
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancelar_reserva_id'])) {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        $_SESSION['flash_erro'] = 'Token de segurança inválido.';
    } else {
        $reserva_id = (int)$_POST['cancelar_reserva_id'];

        // Verificar se a reserva pertence ao cliente e está pendente ou confirmada
        $stmt = $pdo->prepare("SELECT r.id, r.pacote_id, r.status FROM reservas r WHERE r.id = ? AND r.cliente_id = ?");
        $stmt->execute([$reserva_id, $_SESSION['cliente_id']]);
        $reserva = $stmt->fetch();

        if ($reserva && in_array($reserva['status'], ['pendente', 'confirmada'])) {
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare("UPDATE reservas SET status = 'cancelada' WHERE id = ?");
                $stmt->execute([$reserva_id]);
                $stmt = $pdo->prepare("UPDATE pacotes SET vagas_disponiveis = vagas_disponiveis + 1 WHERE id = ?");
                $stmt->execute([$reserva['pacote_id']]);
                $pdo->commit();
                $_SESSION['flash'] = 'Reserva cancelada com sucesso.';
            } catch (Exception $e) {
                $pdo->rollBack();
                $_SESSION['flash_erro'] = 'Erro ao cancelar reserva. Tente novamente.';
            }
        } else {
            $_SESSION['flash_erro'] = 'Reserva não encontrada ou não pode ser cancelada.';
        }
    }
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    header('Location: /destino_certo/pages/clientes/minhas_reservas.php');
    exit;
}

$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

// Paginação
$pagina = max(1, (int)($_GET['pagina'] ?? 1));
$por_pagina = 10;
$offset = ($pagina - 1) * $por_pagina;

$stmt = $pdo->prepare("SELECT COUNT(*) FROM reservas WHERE cliente_id = ?");
$stmt->execute([$_SESSION['cliente_id']]);
$total = $stmt->fetchColumn();
$total_paginas = max(1, ceil($total / $por_pagina));

$stmt = $pdo->prepare("SELECT r.*, p.destino, p.preco, p.data_partida FROM reservas r JOIN pacotes p ON r.pacote_id = p.id WHERE r.cliente_id = ? ORDER BY r.data_reserva DESC LIMIT ? OFFSET ?");
$stmt->execute([$_SESSION['cliente_id'], $por_pagina, $offset]);
$reservas = $stmt->fetchAll();

$page_title = 'Minhas Reservas';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/nav_cliente.php';
?>

<main id="conteudo-principal" role="main">
    <section class="reservas-section">
        <h1>Minhas Reservas</h1>

        <?php if (isset($_SESSION['flash'])): ?>
            <div class="alert alert-sucesso" role="alert"><?php echo htmlspecialchars($_SESSION['flash']); unset($_SESSION['flash']); ?></div>
        <?php endif; ?>
        <?php if (isset($_SESSION['flash_erro'])): ?>
            <div class="alert alert-erro" role="alert"><?php echo htmlspecialchars($_SESSION['flash_erro']); unset($_SESSION['flash_erro']); ?></div>
        <?php endif; ?>

        <?php if (empty($reservas)): ?>
            <p class="empty-message">Você ainda não tem reservas. <a href="/destino_certo/pages/publico/pacotes_listagem.php">Veja nossos pacotes!</a></p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="tabela-listagem">
                    <caption class="sr-only">Lista de suas reservas</caption>
                    <thead>
                        <tr>
                            <th scope="col">Destino</th>
                            <th scope="col">Valor</th>
                            <th scope="col">Partida</th>
                            <th scope="col">Data da Reserva</th>
                            <th scope="col">Status</th>
                            <th scope="col">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reservas as $r): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($r['destino']); ?></td>
                                <td>R$ <?php echo number_format($r['preco'], 2, ',', '.'); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($r['data_partida'])); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($r['data_reserva'])); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $r['status']; ?>">
                                        <?php echo ucfirst($r['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (in_array($r['status'], ['pendente', 'confirmada'])): ?>
                                        <form method="POST" action="" style="display:inline;">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                            <input type="hidden" name="cancelar_reserva_id" value="<?php echo (int)$r['id']; ?>">
                                            <button type="submit" class="btn btn-danger btn-sm"
                                                    aria-label="Cancelar reserva para <?php echo htmlspecialchars($r['destino']); ?>"
                                                    onclick="return confirm('Deseja realmente cancelar esta reserva?')">
                                                Cancelar
                                            </button>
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
                <nav aria-label="Paginação das reservas" class="paginacao">
                    <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                        <?php if ($i == $pagina): ?>
                            <span class="pagina-atual" aria-current="page"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?pagina=<?php echo $i; ?>" class="pagina-link"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
