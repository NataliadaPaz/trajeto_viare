<?php
// ARQUIVO: /destino_certo/pages/admin/usuarios_listar.php
// Lista de usuários internos
require_once __DIR__ . '/../../includes/auth_check_admin.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();

// Paginação
$pagina = max(1, (int)($_GET['pagina'] ?? 1));
$por_pagina = 10;
$offset = ($pagina - 1) * $por_pagina;

$total = $pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
$total_paginas = max(1, ceil($total / $por_pagina));

$stmt = $pdo->prepare("SELECT id, nome, email, tipo, ativo, criado_em FROM usuarios ORDER BY criado_em DESC LIMIT ? OFFSET ?");
$stmt->execute([$por_pagina, $offset]);
$usuarios = $stmt->fetchAll();

$page_title = 'Gerenciar Usuários';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/nav_admin.php';
?>

<main id="conteudo-principal" role="main">
    <section class="listagem-section">
        <h1>Usuários Internos</h1>

        <?php if (isset($_SESSION['flash'])): ?>
            <div class="alert alert-sucesso" role="alert"><?php echo htmlspecialchars($_SESSION['flash']); unset($_SESSION['flash']); ?></div>
        <?php endif; ?>
        <?php if (isset($_SESSION['flash_erro'])): ?>
            <div class="alert alert-erro" role="alert"><?php echo htmlspecialchars($_SESSION['flash_erro']); unset($_SESSION['flash_erro']); ?></div>
        <?php endif; ?>

        <a href="/destino_certo/pages/admin/usuarios_criar.php" class="btn btn-primary">Novo Usuário</a>

        <div class="table-responsive">
            <table class="tabela-listagem">
                <caption class="sr-only">Lista de usuários internos</caption>
                <thead>
                    <tr>
                        <th scope="col">Nome</th>
                        <th scope="col">E-mail</th>
                        <th scope="col">Tipo</th>
                        <th scope="col">Status</th>
                        <th scope="col">Criado em</th>
                        <th scope="col">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usuarios as $u): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($u['nome']); ?></td>
                            <td><?php echo htmlspecialchars($u['email']); ?></td>
                            <td><span class="badge badge-<?php echo $u['tipo']; ?>"><?php echo ucfirst($u['tipo']); ?></span></td>
                            <td>
                                <span class="status-badge status-<?php echo $u['ativo'] ? 'ativo' : 'inativo'; ?>">
                                    <?php echo $u['ativo'] ? 'Ativo' : 'Inativo'; ?>
                                </span>
                            </td>
                            <td><?php echo date('d/m/Y', strtotime($u['criado_em'])); ?></td>
                            <td class="acoes">
                                <a href="/destino_certo/pages/admin/usuarios_editar.php?id=<?php echo (int)$u['id']; ?>"
                                   class="btn btn-sm btn-secondary"
                                   aria-label="Editar usuário <?php echo htmlspecialchars($u['nome']); ?>">Editar</a>

                                <?php if ($u['id'] != $_SESSION['usuario_id']): ?>
                                    <form method="POST" action="/destino_certo/pages/admin/usuarios_desativar.php" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? bin2hex(random_bytes(32))); ?>">
                                        <?php $_SESSION['csrf_token'] = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32)); ?>
                                        <input type="hidden" name="usuario_id" value="<?php echo (int)$u['id']; ?>">
                                        <input type="hidden" name="acao" value="<?php echo $u['ativo'] ? 'desativar' : 'reativar'; ?>">
                                        <button type="submit"
                                                class="btn btn-sm <?php echo $u['ativo'] ? 'btn-danger' : 'btn-success'; ?>"
                                                aria-label="<?php echo $u['ativo'] ? 'Desativar' : 'Reativar'; ?> usuário <?php echo htmlspecialchars($u['nome']); ?>"
                                                onclick="return confirm('<?php echo $u['ativo'] ? 'Deseja desativar' : 'Deseja reativar'; ?> o usuário <?php echo htmlspecialchars($u['nome']); ?>?')">
                                            <?php echo $u['ativo'] ? 'Desativar' : 'Reativar'; ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($total_paginas > 1): ?>
            <nav aria-label="Paginação de usuários" class="paginacao">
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
