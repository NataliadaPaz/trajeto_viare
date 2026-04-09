<?php
// ARQUIVO: /destino_certo/pages/suporte/atendimentos.php
// Gerenciar atendimentos / tickets de suporte
require_once __DIR__ . '/../../includes/auth_check_suporte.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();

// Processar criação ou atualização de atendimento
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        $_SESSION['flash_erro'] = 'Token de segurança inválido.';
    } else {
        $acao = $_POST['acao'] ?? '';

        if ($acao === 'criar') {
            $cliente_id = (int)($_POST['cliente_id'] ?? 0);
            $assunto = trim($_POST['assunto'] ?? '');
            $mensagem = trim($_POST['mensagem'] ?? '');

            if ($cliente_id <= 0 || empty($assunto) || empty($mensagem)) {
                $_SESSION['flash_erro'] = 'Preencha todos os campos obrigatórios.';
            } else {
                $stmt = $pdo->prepare("INSERT INTO atendimentos (cliente_id, usuario_id, assunto, mensagem, status) VALUES (?, ?, ?, ?, 'aberto')");
                $stmt->execute([$cliente_id, $_SESSION['usuario_id'], $assunto, $mensagem]);
                $_SESSION['flash'] = 'Atendimento criado com sucesso!';
            }
        } elseif ($acao === 'atualizar_status') {
            $atendimento_id = (int)($_POST['atendimento_id'] ?? 0);
            $novo_status = $_POST['novo_status'] ?? '';

            if (in_array($novo_status, ['aberto', 'em_andamento', 'fechado'])) {
                $stmt = $pdo->prepare("UPDATE atendimentos SET status = ?, usuario_id = ? WHERE id = ?");
                $stmt->execute([$novo_status, $_SESSION['usuario_id'], $atendimento_id]);
                $_SESSION['flash'] = 'Status atualizado!';
            }
        } elseif ($acao === 'responder') {
            $atendimento_id = (int)($_POST['atendimento_id'] ?? 0);
            $resposta = trim($_POST['resposta'] ?? '');

            if (!empty($resposta) && $atendimento_id > 0) {
                $stmt = $pdo->prepare("UPDATE atendimentos SET resposta = ?, usuario_id = ?, status = 'em_andamento' WHERE id = ?");
                $stmt->execute([$resposta, $_SESSION['usuario_id'], $atendimento_id]);
                $_SESSION['flash'] = 'Resposta enviada!';
            }
        }
    }
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    header('Location: /destino_certo/pages/suporte/atendimentos.php');
    exit;
}

$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

// Filtro
$status_filtro = $_GET['status'] ?? '';
$where = '';
$params = [];

if ($status_filtro && in_array($status_filtro, ['aberto', 'em_andamento', 'fechado'])) {
    $where = "WHERE a.status = ?";
    $params[] = $status_filtro;
}

$pagina = max(1, (int)($_GET['pagina'] ?? 1));
$por_pagina = 10;
$offset = ($pagina - 1) * $por_pagina;

$stmt = $pdo->prepare("SELECT COUNT(*) FROM atendimentos a $where");
$stmt->execute($params);
$total = $stmt->fetchColumn();
$total_paginas = max(1, ceil($total / $por_pagina));

$stmt = $pdo->prepare("
    SELECT a.*, c.nome AS cliente_nome, c.email AS cliente_email, u.nome AS atendente_nome
    FROM atendimentos a
    JOIN clientes c ON a.cliente_id = c.id
    LEFT JOIN usuarios u ON a.usuario_id = u.id
    $where
    ORDER BY a.criado_em DESC
    LIMIT ? OFFSET ?
");
$stmt->execute(array_merge($params, [$por_pagina, $offset]));
$atendimentos = $stmt->fetchAll();

// Lista de clientes para o form de criar
$clientes = $pdo->query("SELECT id, nome, email FROM clientes WHERE ativo = 1 ORDER BY nome ASC")->fetchAll();

$page_title = 'Atendimentos';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/nav_suporte.php';
?>

<main id="conteudo-principal" role="main">
    <section class="atendimentos-section">
        <h1>Atendimentos</h1>

        <?php if (isset($_SESSION['flash'])): ?>
            <div class="alert alert-sucesso" role="alert"><?php echo htmlspecialchars($_SESSION['flash']); unset($_SESSION['flash']); ?></div>
        <?php endif; ?>
        <?php if (isset($_SESSION['flash_erro'])): ?>
            <div class="alert alert-erro" role="alert"><?php echo htmlspecialchars($_SESSION['flash_erro']); unset($_SESSION['flash_erro']); ?></div>
        <?php endif; ?>

        <!-- Criar novo atendimento -->
        <details class="form-toggle">
            <summary class="btn btn-primary">Novo Atendimento</summary>
            <form method="POST" action="" class="form-padrao">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="acao" value="criar">

                <div class="form-group">
                    <label for="cliente_id">Cliente <span class="obrigatorio">*</span></label>
                    <select id="cliente_id" name="cliente_id" required>
                        <option value="">Selecione um cliente...</option>
                        <?php foreach ($clientes as $c): ?>
                            <option value="<?php echo (int)$c['id']; ?>"><?php echo htmlspecialchars($c['nome'] . ' (' . $c['email'] . ')'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="assunto">Assunto <span class="obrigatorio">*</span></label>
                    <input type="text" id="assunto" name="assunto" required>
                </div>

                <div class="form-group">
                    <label for="mensagem">Mensagem <span class="obrigatorio">*</span></label>
                    <textarea id="mensagem" name="mensagem" rows="4" required></textarea>
                </div>

                <button type="submit" class="btn btn-primary">Criar Atendimento</button>
            </form>
        </details>

        <!-- Filtro -->
        <form method="GET" action="" class="form-filtros">
            <label for="status">Filtrar:</label>
            <select id="status" name="status">
                <option value="">Todos</option>
                <option value="aberto" <?php echo $status_filtro === 'aberto' ? 'selected' : ''; ?>>Aberto</option>
                <option value="em_andamento" <?php echo $status_filtro === 'em_andamento' ? 'selected' : ''; ?>>Em Andamento</option>
                <option value="fechado" <?php echo $status_filtro === 'fechado' ? 'selected' : ''; ?>>Fechado</option>
            </select>
            <button type="submit" class="btn btn-secondary">Filtrar</button>
        </form>

        <!-- Lista de atendimentos -->
        <?php if (empty($atendimentos)): ?>
            <p class="empty-message">Nenhum atendimento encontrado.</p>
        <?php else: ?>
            <?php foreach ($atendimentos as $a): ?>
                <article class="atendimento-card">
                    <div class="atendimento-header">
                        <h2>#<?php echo (int)$a['id']; ?> — <?php echo htmlspecialchars($a['assunto']); ?></h2>
                        <span class="status-badge status-<?php echo $a['status']; ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $a['status'])); ?>
                        </span>
                    </div>
                    <div class="atendimento-meta">
                        <span>Cliente: <?php echo htmlspecialchars($a['cliente_nome']); ?> (<?php echo htmlspecialchars($a['cliente_email']); ?>)</span>
                        <span>Atendente: <?php echo htmlspecialchars($a['atendente_nome'] ?? 'Não atribuído'); ?></span>
                        <span>Data: <?php echo date('d/m/Y H:i', strtotime($a['criado_em'])); ?></span>
                    </div>
                    <div class="atendimento-mensagem">
                        <strong>Mensagem:</strong>
                        <p><?php echo nl2br(htmlspecialchars($a['mensagem'])); ?></p>
                    </div>
                    <?php if (!empty($a['resposta'])): ?>
                        <div class="atendimento-resposta">
                            <strong>Resposta:</strong>
                            <p><?php echo nl2br(htmlspecialchars($a['resposta'])); ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if ($a['status'] !== 'fechado'): ?>
                        <div class="atendimento-acoes">
                            <!-- Responder -->
                            <?php if (empty($a['resposta'])): ?>
                                <details class="form-toggle">
                                    <summary class="btn btn-sm btn-secondary">Responder</summary>
                                    <form method="POST" action="" class="form-padrao form-compacto">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                        <input type="hidden" name="acao" value="responder">
                                        <input type="hidden" name="atendimento_id" value="<?php echo (int)$a['id']; ?>">
                                        <div class="form-group">
                                            <label for="resposta-<?php echo (int)$a['id']; ?>">Resposta</label>
                                            <textarea id="resposta-<?php echo (int)$a['id']; ?>" name="resposta" rows="3" required></textarea>
                                        </div>
                                        <button type="submit" class="btn btn-sm btn-primary">Enviar Resposta</button>
                                    </form>
                                </details>
                            <?php endif; ?>

                            <!-- Alterar status -->
                            <form method="POST" action="" class="form-inline">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="acao" value="atualizar_status">
                                <input type="hidden" name="atendimento_id" value="<?php echo (int)$a['id']; ?>">
                                <label for="novo-status-<?php echo (int)$a['id']; ?>" class="sr-only">Alterar status</label>
                                <select id="novo-status-<?php echo (int)$a['id']; ?>" name="novo_status">
                                    <option value="aberto" <?php echo $a['status'] === 'aberto' ? 'selected' : ''; ?>>Aberto</option>
                                    <option value="em_andamento" <?php echo $a['status'] === 'em_andamento' ? 'selected' : ''; ?>>Em Andamento</option>
                                    <option value="fechado">Fechado</option>
                                </select>
                                <button type="submit" class="btn btn-sm btn-secondary">Alterar</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>

            <?php if ($total_paginas > 1): ?>
                <nav aria-label="Paginação de atendimentos" class="paginacao">
                    <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                        <?php if ($i == $pagina): ?>
                            <span class="pagina-atual" aria-current="page"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?pagina=<?php echo $i; ?>&status=<?php echo urlencode($status_filtro); ?>" class="pagina-link"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
