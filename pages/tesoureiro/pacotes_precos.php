<?php
// ARQUIVO: /destino_certo/pages/tesoureiro/pacotes_precos.php
// Gerenciar preços dos pacotes (apenas o tesoureiro pode alterar preço)
require_once __DIR__ . '/../../includes/auth_check_tesoureiro.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();
$erro = '';

// Processar atualização de preço
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        $erro = 'Token de segurança inválido.';
    } else {
        $pacote_id = (int)($_POST['pacote_id'] ?? 0);
        $novo_preco = (float)($_POST['novo_preco'] ?? 0);

        if ($pacote_id <= 0 || $novo_preco <= 0) {
            $erro = 'Dados inválidos. O preço deve ser maior que zero.';
        } else {
            $stmt = $pdo->prepare("UPDATE pacotes SET preco = ? WHERE id = ?");
            $stmt->execute([$novo_preco, $pacote_id]);
            $_SESSION['flash'] = 'Preço atualizado com sucesso!';
            header('Location: /destino_certo/pages/tesoureiro/pacotes_precos.php');
            exit;
        }
    }
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
} else {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Listar todos os pacotes com preço
$stmt = $pdo->query("SELECT id, destino, preco, ativo FROM pacotes ORDER BY destino ASC");
$pacotes = $stmt->fetchAll();

$page_title = 'Gerenciar Preços';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/nav_tesoureiro.php';
?>

<main id="conteudo-principal" role="main">
    <section class="precos-section">
        <h1>Gerenciar Preços dos Pacotes</h1>

        <?php if ($erro): ?>
            <div class="alert alert-erro" role="alert"><?php echo htmlspecialchars($erro); ?></div>
        <?php endif; ?>
        <?php if (isset($_SESSION['flash'])): ?>
            <div class="alert alert-sucesso" role="alert"><?php echo htmlspecialchars($_SESSION['flash']); unset($_SESSION['flash']); ?></div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="tabela-listagem">
                <caption class="sr-only">Lista de pacotes com preços editáveis</caption>
                <thead>
                    <tr>
                        <th scope="col">Destino</th>
                        <th scope="col">Preço Atual</th>
                        <th scope="col">Status</th>
                        <th scope="col">Novo Preço</th>
                        <th scope="col">Ação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pacotes as $p): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($p['destino']); ?></td>
                            <td>R$ <?php echo number_format($p['preco'], 2, ',', '.'); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $p['ativo'] ? 'ativo' : 'inativo'; ?>">
                                    <?php echo $p['ativo'] ? 'Ativo' : 'Inativo'; ?>
                                </span>
                            </td>
                            <td>
                                <form method="POST" action="" class="form-inline" id="form-preco-<?php echo (int)$p['id']; ?>">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                    <input type="hidden" name="pacote_id" value="<?php echo (int)$p['id']; ?>">
                                    <label for="preco-<?php echo (int)$p['id']; ?>" class="sr-only">Novo preço para <?php echo htmlspecialchars($p['destino']); ?></label>
                                    <input type="number" id="preco-<?php echo (int)$p['id']; ?>" name="novo_preco"
                                           min="0.01" step="0.01" required
                                           value="<?php echo number_format($p['preco'], 2, '.', ''); ?>"
                                           class="input-preco"
                                           aria-label="Novo preço para <?php echo htmlspecialchars($p['destino']); ?>">
                            </td>
                            <td>
                                    <button type="submit" class="btn btn-sm btn-primary"
                                            onclick="return confirm('Alterar preço de <?php echo htmlspecialchars($p['destino']); ?>?')"
                                            aria-label="Salvar preço de <?php echo htmlspecialchars($p['destino']); ?>">
                                        Salvar
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
