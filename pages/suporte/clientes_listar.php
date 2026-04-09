<?php
// ARQUIVO: /destino_certo/pages/suporte/clientes_listar.php
// Lista de clientes para o suporte (com ações de ativar/desativar)
require_once __DIR__ . '/../../includes/auth_check_suporte.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();

$pagina = max(1, (int)($_GET['pagina'] ?? 1));
$por_pagina = 10;
$offset = ($pagina - 1) * $por_pagina;

$busca = trim($_GET['busca'] ?? '');
$where = '';
$params = [];
if ($busca !== '') {
    $where = "WHERE nome LIKE ? OR email LIKE ? OR cpf LIKE ?";
    $params = ["%$busca%", "%$busca%", "%$busca%"];
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM clientes $where");
$stmt->execute($params);
$total = $stmt->fetchColumn();
$total_paginas = max(1, ceil($total / $por_pagina));

$stmt = $pdo->prepare("SELECT id, nome, email, telefone, cpf, ativo, criado_em FROM clientes $where ORDER BY criado_em DESC LIMIT ? OFFSET ?");
$stmt->execute(array_merge($params, [$por_pagina, $offset]));
$clientes = $stmt->fetchAll();

$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$page_title = 'Clientes';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/nav_suporte.php';
?>

<main id="conteudo-principal" role="main">
    <section class="listagem-section">
        <h1>Clientes</h1>

        <?php if (isset($_SESSION['flash'])): ?>
            <div class="alert alert-sucesso" role="alert"><?php echo htmlspecialchars($_SESSION['flash']); unset($_SESSION['flash']); ?></div>
        <?php endif; ?>
        <?php if (isset($_SESSION['flash_erro'])): ?>
            <div class="alert alert-erro" role="alert"><?php echo htmlspecialchars($_SESSION['flash_erro']); unset($_SESSION['flash_erro']); ?></div>
        <?php endif; ?>

        <form method="GET" action="" class="form-busca">
            <label for="busca">Buscar cliente:</label>
            <input type="text" id="busca" name="busca" value="<?php echo htmlspecialchars($busca); ?>"
                   placeholder="Nome, e-mail ou CPF">
            <button type="submit" class="btn btn-secondary">Buscar</button>
        </form>

        <div class="table-responsive">
            <table class="tabela-listagem">
                <caption class="sr-only">Lista de clientes</caption>
                <thead>
                    <tr>
                        <th scope="col">Nome</th>
                        <th scope="col">E-mail</th>
                        <th scope="col">Telefone</th>
                        <th scope="col">CPF</th>
                        <th scope="col">Status</th>
                        <th scope="col">Desde</th>
                        <th scope="col">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($clientes as $c): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($c['nome']); ?></td>
                            <td><?php echo htmlspecialchars($c['email']); ?></td>
                            <td><?php echo htmlspecialchars($c['telefone'] ?? '—'); ?></td>
                            <td><?php echo htmlspecialchars($c['cpf']); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $c['ativo'] ? 'ativo' : 'inativo'; ?>">
                                    <?php echo $c['ativo'] ? 'Ativo' : 'Inativo'; ?>
                                </span>
                            </td>
                            <td><?php echo date('d/m/Y', strtotime($c['criado_em'])); ?></td>
                            <td class="acoes">
                                <a href="/destino_certo/pages/suporte/clientes_detalhe.php?id=<?php echo (int)$c['id']; ?>"
                                   class="btn btn-sm btn-secondary"
                                   aria-label="Ver detalhes de <?php echo htmlspecialchars($c['nome']); ?>">Detalhes</a>
                                <form method="POST" action="/destino_certo/pages/suporte/clientes_toggle.php" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                    <input type="hidden" name="cliente_id" value="<?php echo (int)$c['id']; ?>">
                                    <button type="submit"
                                            class="btn btn-sm <?php echo $c['ativo'] ? 'btn-danger' : 'btn-success'; ?>"
                                            aria-label="<?php echo $c['ativo'] ? 'Desativar' : 'Reativar'; ?> <?php echo htmlspecialchars($c['nome']); ?>"
                                            onclick="return confirm('<?php echo $c['ativo'] ? 'Desativar' : 'Reativar'; ?> cliente <?php echo htmlspecialchars($c['nome']); ?>?')">
                                        <?php echo $c['ativo'] ? 'Desativar' : 'Reativar'; ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($total_paginas > 1): ?>
            <nav aria-label="Paginação de clientes" class="paginacao">
                <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                    <?php if ($i == $pagina): ?>
                        <span class="pagina-atual" aria-current="page"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="?pagina=<?php echo $i; ?>&busca=<?php echo urlencode($busca); ?>" class="pagina-link"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    </section>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
