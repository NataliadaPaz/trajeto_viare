<?php
// ARQUIVO: /destino_certo/pages/publico/pacotes_detalhe.php
// Detalhe público de um pacote
session_start();
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header('Location: /destino_certo/pages/publico/pacotes_listagem.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM pacotes WHERE id = ? AND ativo = 1");
$stmt->execute([$id]);
$pacote = $stmt->fetch();

if (!$pacote) {
    header('Location: /destino_certo/pages/publico/pacotes_listagem.php');
    exit;
}

// Buscar fotos da galeria
$stmt_fotos = $pdo->prepare("SELECT * FROM pacote_fotos WHERE pacote_id = ? ORDER BY ordem ASC");
$stmt_fotos->execute([$id]);
$fotos = $stmt_fotos->fetchAll();

$page_title = $pacote['destino'];
require_once __DIR__ . '/../../includes/header.php';

if (isset($_SESSION['cliente_id'])) {
    require_once __DIR__ . '/../../includes/nav_cliente.php';
} elseif (isset($_SESSION['usuario_id'])) {
    $tipo = $_SESSION['usuario_tipo'];
    require_once __DIR__ . "/../../includes/nav_{$tipo}.php";
} else {
    require_once __DIR__ . '/../../includes/nav_publico.php';
}
?>

<main id="conteudo-principal" role="main">
    <section class="pacote-detalhe">
        <h1><?php echo htmlspecialchars($pacote['destino']); ?></h1>

        <!-- Foto principal -->
        <?php if (!empty($pacote['foto_principal'])): ?>
            <div class="pacote-detalhe-foto">
                <img src="/destino_certo/<?php echo htmlspecialchars($pacote['foto_principal']); ?>"
                     alt="Foto principal de <?php echo htmlspecialchars($pacote['destino']); ?>">
            </div>
        <?php endif; ?>

        <!-- Galeria de fotos -->
        <?php if (!empty($fotos)): ?>
        <div class="galeria-fotos" aria-label="Galeria de fotos de <?php echo htmlspecialchars($pacote['destino']); ?>">
            <h2>Galeria de Fotos</h2>
            <div class="galeria-grid">
                <?php foreach ($fotos as $i => $foto): ?>
                    <?php
                    $foto_src = '';
                    if (!empty($foto['foto_path'])) {
                        $foto_src = '/destino_certo/' . $foto['foto_path'];
                    } elseif (!empty($foto['foto_url'])) {
                        $foto_src = $foto['foto_url'];
                    }
                    ?>
                    <?php if ($foto_src): ?>
                        <button class="galeria-thumb" onclick="abrirLightbox(<?php echo $i; ?>)"
                                aria-label="Abrir foto <?php echo $i + 1; ?> de <?php echo htmlspecialchars($pacote['destino']); ?><?php echo !empty($foto['legenda']) ? ': ' . htmlspecialchars($foto['legenda']) : ''; ?>">
                            <img src="<?php echo htmlspecialchars($foto_src); ?>"
                                 alt="Foto <?php echo $i + 1; ?> de <?php echo htmlspecialchars($pacote['destino']); ?><?php echo !empty($foto['legenda']) ? ' - ' . htmlspecialchars($foto['legenda']) : ''; ?>">
                        </button>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Lightbox -->
        <div class="lightbox" id="lightbox" role="dialog" aria-label="Visualização ampliada de foto" aria-hidden="true">
            <div class="lightbox-overlay" onclick="fecharLightbox()"></div>
            <div class="lightbox-content">
                <button class="lightbox-close" onclick="fecharLightbox()" aria-label="Fechar">&times;</button>
                <button class="lightbox-prev" onclick="lightboxPrev()" aria-label="Foto anterior">&laquo;</button>
                <img id="lightboxImg" src="" alt="" class="lightbox-img">
                <p id="lightboxLegenda" class="lightbox-legenda"></p>
                <button class="lightbox-next" onclick="lightboxNext()" aria-label="Próxima foto">&raquo;</button>
            </div>
        </div>
        <?php endif; ?>

        <!-- Informações do pacote -->
        <div class="pacote-detalhe-info">
            <div class="info-grid">
                <div class="info-item">
                    <strong>Preço:</strong>
                    <span class="preco-destaque">R$ <?php echo number_format($pacote['preco'], 2, ',', '.'); ?></span>
                </div>
                <div class="info-item">
                    <strong>Duração:</strong>
                    <span><?php echo (int)$pacote['duracao_dias']; ?> dias</span>
                </div>
                <div class="info-item">
                    <strong>Data de Partida:</strong>
                    <span><?php echo date('d/m/Y', strtotime($pacote['data_partida'])); ?></span>
                </div>
                <div class="info-item">
                    <strong>Data de Retorno:</strong>
                    <span><?php echo date('d/m/Y', strtotime($pacote['data_retorno'])); ?></span>
                </div>
                <div class="info-item">
                    <strong>Vagas Totais:</strong>
                    <span><?php echo (int)$pacote['vagas_total']; ?></span>
                </div>
                <div class="info-item">
                    <strong>Vagas Disponíveis:</strong>
                    <?php if ($pacote['vagas_disponiveis'] > 0): ?>
                        <span><?php echo (int)$pacote['vagas_disponiveis']; ?></span>
                    <?php else: ?>
                        <span class="badge-esgotado">Esgotado - Sem vagas disponíveis</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="pacote-descricao-completa">
                <h2>Descrição</h2>
                <p><?php echo nl2br(htmlspecialchars($pacote['descricao'] ?? '')); ?></p>
            </div>

            <!-- Botão Reservar -->
            <?php if ($pacote['vagas_disponiveis'] > 0): ?>
                <?php if (isset($_SESSION['cliente_id'])): ?>
                    <a href="/destino_certo/pages/clientes/nova_reserva.php?pacote_id=<?php echo (int)$pacote['id']; ?>"
                       class="btn btn-primary btn-lg">Reservar Agora</a>
                <?php else: ?>
                    <a href="/destino_certo/auth/login_cliente.php" class="btn btn-primary btn-lg">Faça login para reservar</a>
                <?php endif; ?>
            <?php else: ?>
                <button class="btn btn-disabled" disabled>Pacote Esgotado</button>
            <?php endif; ?>
        </div>
    </section>
</main>

<?php if (!empty($fotos)): ?>
<script>
// Lightbox JS simples
var lightboxFotos = <?php
    $fotos_js = [];
    foreach ($fotos as $f) {
        $src = '';
        if (!empty($f['foto_path'])) $src = '/destino_certo/' . $f['foto_path'];
        elseif (!empty($f['foto_url'])) $src = $f['foto_url'];
        $fotos_js[] = ['src' => $src, 'legenda' => $f['legenda'] ?? ''];
    }
    echo json_encode($fotos_js, JSON_HEX_TAG | JSON_HEX_AMP);
?>;
var lightboxIndex = 0;
var lightboxTrigger = null;

function abrirLightbox(index) {
    lightboxTrigger = document.activeElement;
    lightboxIndex = index;
    var lb = document.getElementById('lightbox');
    lb.setAttribute('aria-hidden', 'false');
    lb.style.display = 'flex';
    atualizarLightbox();
    document.querySelector('.lightbox-close').focus();
    document.addEventListener('keydown', lightboxKeyHandler);
}

function fecharLightbox() {
    var lb = document.getElementById('lightbox');
    lb.setAttribute('aria-hidden', 'true');
    lb.style.display = 'none';
    document.removeEventListener('keydown', lightboxKeyHandler);
    if (lightboxTrigger) lightboxTrigger.focus();
}

function atualizarLightbox() {
    var foto = lightboxFotos[lightboxIndex];
    document.getElementById('lightboxImg').src = foto.src;
    document.getElementById('lightboxImg').alt = foto.legenda || 'Foto ' + (lightboxIndex + 1);
    document.getElementById('lightboxLegenda').textContent = foto.legenda || '';
}

function lightboxNext() {
    lightboxIndex = (lightboxIndex + 1) % lightboxFotos.length;
    atualizarLightbox();
}

function lightboxPrev() {
    lightboxIndex = (lightboxIndex - 1 + lightboxFotos.length) % lightboxFotos.length;
    atualizarLightbox();
}

function lightboxKeyHandler(e) {
    if (e.key === 'Escape') fecharLightbox();
    else if (e.key === 'ArrowRight') lightboxNext();
    else if (e.key === 'ArrowLeft') lightboxPrev();
}
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
