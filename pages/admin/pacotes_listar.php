<?php
// ARQUIVO: /destino_certo/pages/admin/pacotes_listar.php
// Lista de pacotes para o admin
require_once __DIR__ . '/../../includes/auth_check_admin.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();

$pagina = max(1, (int)($_GET['pagina'] ?? 1));
$por_pagina = 10;
$offset = ($pagina - 1) * $por_pagina;

$total = $pdo->query("SELECT COUNT(*) FROM pacotes")->fetchColumn();
$total_paginas = max(1, ceil($total / $por_pagina));

$stmt = $pdo->prepare("SELECT id, destino, preco, duracao_dias, vagas_disponiveis, vagas_total, data_partida, ativo FROM pacotes ORDER BY criado_em DESC LIMIT ? OFFSET ?");
$stmt->execute([$por_pagina, $offset]);
$pacotes = $stmt->fetchAll();

$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$page_title = 'Gerenciar Pacotes';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/nav_admin.php';
?>

<main id="conteudo-principal" role="main">
    <section class="listagem-section">
        <h1>Pacotes de Viagem</h1>

        <?php if (isset($_SESSION['flash'])): ?>
            <div class="alert alert-sucesso" role="alert"><?php echo htmlspecialchars($_SESSION['flash']); unset($_SESSION['flash']); ?></div>
        <?php endif; ?>
        <?php if (isset($_SESSION['flash_erro'])): ?>
            <div class="alert alert-erro" role="alert"><?php echo htmlspecialchars($_SESSION['flash_erro']); unset($_SESSION['flash_erro']); ?></div>
        <?php endif; ?>

        <a href="/destino_certo/pages/admin/pacotes_criar.php" class="btn btn-primary">Novo Pacote</a>

        <div class="table-responsive">
            <table class="tabela-listagem">
                <caption class="sr-only">Lista de pacotes de viagem</caption>
                <thead>
                    <tr>
                        <th scope="col">Destino</th>
                        <th scope="col">Preço</th>
                        <th scope="col">Dias</th>
                        <th scope="col">Vagas</th>
                        <th scope="col">Partida</th>
                        <th scope="col">Status</th>
                        <th scope="col">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pacotes as $p): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($p['destino']); ?></td>
                            <td>R$ <?php echo number_format($p['preco'], 2, ',', '.'); ?></td>
                            <td><?php echo (int)$p['duracao_dias']; ?></td>
                            <td><?php echo (int)$p['vagas_disponiveis']; ?>/<?php echo (int)$p['vagas_total']; ?></td>
                            <td><?php echo date('d/m/Y', strtotime($p['data_partida'])); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $p['ativo'] ? 'ativo' : 'inativo'; ?>">
                                    <?php echo $p['ativo'] ? 'Ativo' : 'Inativo'; ?>
                                </span>
                            </td>
                            <td class="acoes">
                                <a href="/destino_certo/pages/admin/pacotes_editar.php?id=<?php echo (int)$p['id']; ?>"
                                   class="btn btn-sm btn-secondary"
                                   aria-label="Editar pacote <?php echo htmlspecialchars($p['destino']); ?>">Editar</a>
                                <a href="/destino_certo/pages/admin/pacotes_fotos.php?pacote_id=<?php echo (int)$p['id']; ?>"
                                   class="btn btn-sm btn-secondary"
                                   aria-label="Gerenciar fotos de <?php echo htmlspecialchars($p['destino']); ?>">Fotos</a>
                                <form method="POST" action="/destino_certo/pages/admin/pacotes_toggle.php" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                    <input type="hidden" name="pacote_id" value="<?php echo (int)$p['id']; ?>">
                                    <button type="submit"
                                            class="btn btn-sm <?php echo $p['ativo'] ? 'btn-danger' : 'btn-success'; ?>"
                                            aria-label="<?php echo $p['ativo'] ? 'Desativar' : 'Ativar'; ?> pacote <?php echo htmlspecialchars($p['destino']); ?>"
                                            onclick="return confirm('<?php echo $p['ativo'] ? 'Desativar' : 'Ativar'; ?> o pacote <?php echo htmlspecialchars($p['destino']); ?>?')">
                                        <?php echo $p['ativo'] ? 'Desativar' : 'Ativar'; ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($total_paginas > 1): ?>
            <nav aria-label="Paginação de pacotes" class="paginacao">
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
