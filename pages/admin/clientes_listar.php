<?php
// ARQUIVO: /destino_certo/pages/admin/clientes_listar.php
// Lista de clientes (somente leitura para admin)
require_once __DIR__ . '/../../includes/auth_check_admin.php';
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

$page_title = 'Clientes';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/nav_admin.php';
?>

<main id="conteudo-principal" role="main">
    <section class="listagem-section">
        <h1>Clientes Cadastrados</h1>

        <form method="GET" action="" class="form-busca">
            <label for="busca">Buscar cliente:</label>
            <input type="text" id="busca" name="busca" value="<?php echo htmlspecialchars($busca); ?>"
                   placeholder="Nome, e-mail ou CPF">
            <button type="submit" class="btn btn-secondary">Buscar</button>
        </form>

        <div class="table-responsive">
            <table class="tabela-listagem">
                <caption class="sr-only">Lista de clientes cadastrados</caption>
                <thead>
                    <tr>
                        <th scope="col">Nome</th>
                        <th scope="col">E-mail</th>
                        <th scope="col">Telefone</th>
                        <th scope="col">CPF</th>
                        <th scope="col">Status</th>
                        <th scope="col">Desde</th>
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
