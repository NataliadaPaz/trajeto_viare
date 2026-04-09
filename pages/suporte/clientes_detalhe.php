<?php
// ARQUIVO: /destino_certo/pages/suporte/clientes_detalhe.php
// Detalhe de um cliente com histórico de reservas
require_once __DIR__ . '/../../includes/auth_check_suporte.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header('Location: /destino_certo/pages/suporte/clientes_listar.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM clientes WHERE id = ?");
$stmt->execute([$id]);
$cliente = $stmt->fetch();

if (!$cliente) {
    $_SESSION['flash_erro'] = 'Cliente não encontrado.';
    header('Location: /destino_certo/pages/suporte/clientes_listar.php');
    exit;
}

// Buscar reservas do cliente
$stmt = $pdo->prepare("SELECT r.*, p.destino, p.preco FROM reservas r JOIN pacotes p ON r.pacote_id = p.id WHERE r.cliente_id = ? ORDER BY r.data_reserva DESC");
$stmt->execute([$id]);
$reservas = $stmt->fetchAll();

// Buscar atendimentos do cliente
$stmt = $pdo->prepare("SELECT a.*, u.nome AS atendente_nome FROM atendimentos a LEFT JOIN usuarios u ON a.usuario_id = u.id WHERE a.cliente_id = ? ORDER BY a.criado_em DESC");
$stmt->execute([$id]);
$atendimentos = $stmt->fetchAll();

$page_title = 'Detalhes do Cliente';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/nav_suporte.php';
?>

<main id="conteudo-principal" role="main">
    <section class="detalhe-section">
        <h1>Detalhes: <?php echo htmlspecialchars($cliente['nome']); ?></h1>

        <div class="dados-pessoais">
            <h2>Dados Cadastrais</h2>
            <table class="tabela-dados">
                <caption class="sr-only">Dados cadastrais do cliente</caption>
                <tbody>
                    <tr><th scope="row">Nome</th><td><?php echo htmlspecialchars($cliente['nome']); ?></td></tr>
                    <tr><th scope="row">E-mail</th><td><?php echo htmlspecialchars($cliente['email']); ?></td></tr>
                    <tr><th scope="row">CPF</th><td><?php echo htmlspecialchars($cliente['cpf']); ?></td></tr>
                    <tr><th scope="row">Telefone</th><td><?php echo htmlspecialchars($cliente['telefone'] ?? 'Não informado'); ?></td></tr>
                    <tr><th scope="row">Nascimento</th><td><?php echo $cliente['data_nascimento'] ? date('d/m/Y', strtotime($cliente['data_nascimento'])) : 'Não informado'; ?></td></tr>
                    <tr><th scope="row">Status</th><td>
                        <span class="status-badge status-<?php echo $cliente['ativo'] ? 'ativo' : 'inativo'; ?>">
                            <?php echo $cliente['ativo'] ? 'Ativo' : 'Inativo'; ?>
                        </span>
                    </td></tr>
                    <tr><th scope="row">Desde</th><td><?php echo date('d/m/Y H:i', strtotime($cliente['criado_em'])); ?></td></tr>
                </tbody>
            </table>
        </div>

        <!-- Histórico de reservas -->
        <div class="historico-reservas">
            <h2>Histórico de Reservas</h2>
            <?php if (empty($reservas)): ?>
                <p>Nenhuma reserva registrada.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="tabela-listagem">
                        <caption class="sr-only">Reservas do cliente</caption>
                        <thead>
                            <tr>
                                <th scope="col">Destino</th>
                                <th scope="col">Valor</th>
                                <th scope="col">Data</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reservas as $r): ?>
                                <tr>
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
            <?php endif; ?>
        </div>

        <!-- Histórico de atendimentos -->
        <div class="historico-atendimentos">
            <h2>Atendimentos</h2>
            <?php if (empty($atendimentos)): ?>
                <p>Nenhum atendimento registrado.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="tabela-listagem">
                        <caption class="sr-only">Atendimentos do cliente</caption>
                        <thead>
                            <tr>
                                <th scope="col">Assunto</th>
                                <th scope="col">Status</th>
                                <th scope="col">Atendente</th>
                                <th scope="col">Data</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($atendimentos as $a): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($a['assunto']); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $a['status']; ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $a['status'])); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($a['atendente_nome'] ?? 'Não atribuído'); ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($a['criado_em'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <a href="/destino_certo/pages/suporte/clientes_listar.php" class="btn btn-secondary">Voltar</a>
    </section>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
