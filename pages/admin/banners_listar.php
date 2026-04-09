<?php
// ARQUIVO: /destino_certo/pages/admin/banners_listar.php
// Listagem de banners do CMS
require_once __DIR__ . '/../../includes/auth_check_admin.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();

$pagina = max(1, (int)($_GET['pagina'] ?? 1));
$por_pagina = 10;
$offset = ($pagina - 1) * $por_pagina;

$total = $pdo->query("SELECT COUNT(*) FROM banners")->fetchColumn();
$total_paginas = max(1, ceil($total / $por_pagina));

$stmt = $pdo->prepare("SELECT * FROM banners ORDER BY ordem ASC LIMIT ? OFFSET ?");
$stmt->execute([$por_pagina, $offset]);
$banners = $stmt->fetchAll();

$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$page_title = 'Gerenciar Banners';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/nav_admin.php';
?>

<main id="conteudo-principal" role="main">
    <section class="listagem-section">
        <h1>Banners do Site</h1>

        <?php if (isset($_SESSION['flash'])): ?>
            <div class="alert alert-sucesso" role="alert"><?php echo htmlspecialchars($_SESSION['flash']); unset($_SESSION['flash']); ?></div>
        <?php endif; ?>
        <?php if (isset($_SESSION['flash_erro'])): ?>
            <div class="alert alert-erro" role="alert"><?php echo htmlspecialchars($_SESSION['flash_erro']); unset($_SESSION['flash_erro']); ?></div>
        <?php endif; ?>

        <a href="/destino_certo/pages/admin/banners_criar.php" class="btn btn-primary">Novo Banner</a>

        <div class="table-responsive">
            <table class="tabela-listagem">
                <caption class="sr-only">Lista de banners do site</caption>
                <thead>
                    <tr>
                        <th scope="col">Miniatura</th>
                        <th scope="col">Título</th>
                        <th scope="col">Ordem</th>
                        <th scope="col">Status</th>
                        <th scope="col">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($banners as $b): ?>
                        <?php
                        $img_src = '';
                        if (!empty($b['imagem_path'])) {
                            $img_src = '/destino_certo/' . $b['imagem_path'];
                        } elseif (!empty($b['imagem_url'])) {
                            $img_src = $b['imagem_url'];
                        }
                        ?>
                        <tr>
                            <td>
                                <?php if ($img_src): ?>
                                    <img src="<?php echo htmlspecialchars($img_src); ?>"
                                         alt="Banner: <?php echo htmlspecialchars($b['titulo']); ?>"
                                         class="thumb-img">
                                <?php else: ?>
                                    <span>Sem imagem</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($b['titulo']); ?></td>
                            <td><?php echo (int)$b['ordem']; ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $b['ativo'] ? 'ativo' : 'inativo'; ?>">
                                    <?php echo $b['ativo'] ? 'Ativo' : 'Inativo'; ?>
                                </span>
                            </td>
                            <td class="acoes">
                                <a href="/destino_certo/pages/admin/banners_editar.php?id=<?php echo (int)$b['id']; ?>"
                                   class="btn btn-sm btn-secondary"
                                   aria-label="Editar banner <?php echo htmlspecialchars($b['titulo']); ?>">Editar</a>
                                <form method="POST" action="/destino_certo/pages/admin/banners_toggle.php" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                    <input type="hidden" name="banner_id" value="<?php echo (int)$b['id']; ?>">
                                    <button type="submit"
                                            class="btn btn-sm <?php echo $b['ativo'] ? 'btn-danger' : 'btn-success'; ?>"
                                            aria-label="<?php echo $b['ativo'] ? 'Desativar' : 'Ativar'; ?> banner <?php echo htmlspecialchars($b['titulo']); ?>"
                                            onclick="return confirm('<?php echo $b['ativo'] ? 'Desativar' : 'Ativar'; ?> este banner?')">
                                        <?php echo $b['ativo'] ? 'Desativar' : 'Ativar'; ?>
                                    </button>
                                </form>
                                <form method="POST" action="/destino_certo/pages/admin/banners_excluir.php" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                    <input type="hidden" name="banner_id" value="<?php echo (int)$b['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger"
                                            aria-label="Excluir banner <?php echo htmlspecialchars($b['titulo']); ?>"
                                            onclick="return confirm('Excluir permanentemente este banner?')">Excluir</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($total_paginas > 1): ?>
            <nav aria-label="Paginação de banners" class="paginacao">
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
