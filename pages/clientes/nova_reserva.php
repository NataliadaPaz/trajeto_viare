<?php
// ARQUIVO: /destino_certo/pages/clientes/nova_reserva.php
// Criar nova reserva de pacote
require_once __DIR__ . '/../../includes/auth_check_cliente.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();

$pacote_id = filter_input(INPUT_GET, 'pacote_id', FILTER_VALIDATE_INT);
if (!$pacote_id) {
    header('Location: /destino_certo/pages/publico/pacotes_listagem.php');
    exit;
}

// Buscar pacote
$stmt = $pdo->prepare("SELECT * FROM pacotes WHERE id = ? AND ativo = 1");
$stmt->execute([$pacote_id]);
$pacote = $stmt->fetch();

if (!$pacote) {
    $_SESSION['flash_erro'] = 'Pacote não encontrado ou indisponível.';
    header('Location: /destino_certo/pages/publico/pacotes_listagem.php');
    exit;
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        $erro = 'Token de segurança inválido.';
    } else {
        // Verificar vagas disponíveis
        $stmt = $pdo->prepare("SELECT vagas_disponiveis FROM pacotes WHERE id = ? FOR UPDATE");

        try {
            $pdo->beginTransaction();

            $stmt->execute([$pacote_id]);
            $pacote_atual = $stmt->fetch();

            if ($pacote_atual['vagas_disponiveis'] <= 0) {
                $pdo->rollBack();
                $erro = 'Não há vagas disponíveis para este pacote.';
            } else {
                // Verificar se já tem reserva ativa para este pacote
                $stmt = $pdo->prepare("SELECT id FROM reservas WHERE cliente_id = ? AND pacote_id = ? AND status IN ('pendente', 'confirmada')");
                $stmt->execute([$_SESSION['cliente_id'], $pacote_id]);
                if ($stmt->fetch()) {
                    $pdo->rollBack();
                    $erro = 'Você já possui uma reserva ativa para este pacote.';
                } else {
                    $observacoes = trim($_POST['observacoes'] ?? '');

                    // Inserir reserva
                    $stmt = $pdo->prepare("INSERT INTO reservas (cliente_id, pacote_id, status, observacoes) VALUES (?, ?, 'pendente', ?)");
                    $stmt->execute([$_SESSION['cliente_id'], $pacote_id, $observacoes ?: null]);

                    // Decrementar vagas
                    $stmt = $pdo->prepare("UPDATE pacotes SET vagas_disponiveis = vagas_disponiveis - 1 WHERE id = ?");
                    $stmt->execute([$pacote_id]);

                    $pdo->commit();

                    $_SESSION['flash'] = 'Reserva realizada com sucesso! Status: Pendente.';
                    header('Location: /destino_certo/pages/clientes/minhas_reservas.php');
                    exit;
                }
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $erro = 'Erro ao processar reserva. Tente novamente.';
        }
    }
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
} else {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$page_title = 'Nova Reserva';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/nav_cliente.php';
?>

<main id="conteudo-principal" role="main">
    <section class="reserva-section">
        <h1>Confirmar Reserva</h1>

        <?php if ($erro): ?>
            <div class="alert alert-erro" role="alert"><?php echo htmlspecialchars($erro); ?></div>
        <?php endif; ?>

        <div class="reserva-resumo">
            <h2>Resumo do Pacote</h2>
            <div class="info-grid">
                <div class="info-item">
                    <strong>Destino:</strong>
                    <span><?php echo htmlspecialchars($pacote['destino']); ?></span>
                </div>
                <div class="info-item">
                    <strong>Preço:</strong>
                    <span class="preco-destaque">R$ <?php echo number_format($pacote['preco'], 2, ',', '.'); ?></span>
                </div>
                <div class="info-item">
                    <strong>Duração:</strong>
                    <span><?php echo (int)$pacote['duracao_dias']; ?> dias</span>
                </div>
                <div class="info-item">
                    <strong>Partida:</strong>
                    <span><?php echo date('d/m/Y', strtotime($pacote['data_partida'])); ?></span>
                </div>
                <div class="info-item">
                    <strong>Retorno:</strong>
                    <span><?php echo date('d/m/Y', strtotime($pacote['data_retorno'])); ?></span>
                </div>
                <div class="info-item">
                    <strong>Vagas disponíveis:</strong>
                    <span><?php echo (int)$pacote['vagas_disponiveis']; ?></span>
                </div>
            </div>
        </div>

        <?php if ($pacote['vagas_disponiveis'] > 0): ?>
            <form method="POST" action="" class="form-reserva">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                <div class="form-group">
                    <label for="observacoes">Observações (opcional)</label>
                    <textarea id="observacoes" name="observacoes" rows="4"
                              placeholder="Alguma observação especial para sua reserva?"><?php echo htmlspecialchars($_POST['observacoes'] ?? ''); ?></textarea>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"
                            onclick="return confirm('Confirma a reserva para <?php echo htmlspecialchars($pacote['destino']); ?>?')">
                        Confirmar Reserva
                    </button>
                    <a href="/destino_certo/pages/publico/pacotes_detalhe.php?id=<?php echo (int)$pacote['id']; ?>"
                       class="btn btn-secondary">Voltar</a>
                </div>
            </form>
        <?php else: ?>
            <div class="alert alert-aviso" role="alert">
                Este pacote está esgotado. Não é possível fazer reserva.
            </div>
            <a href="/destino_certo/pages/publico/pacotes_listagem.php" class="btn btn-secondary">Ver outros pacotes</a>
        <?php endif; ?>
    </section>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
