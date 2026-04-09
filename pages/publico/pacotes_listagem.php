<?php
// ARQUIVO: /destino_certo/pages/publico/pacotes_listagem.php
// Listagem pública de pacotes ativos
session_start();
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();

// Buscar pacotes ativos
$stmt = $pdo->query("SELECT id, destino, descricao, preco, duracao_dias, vagas_disponiveis, data_partida, foto_principal FROM pacotes WHERE ativo = 1 ORDER BY data_partida ASC");
$pacotes = $stmt->fetchAll();

// Buscar banners ativos
$stmt_banners = $pdo->query("SELECT id, titulo, imagem_path, imagem_url, link FROM banners WHERE ativo = 1 ORDER BY ordem ASC");
$banners = $stmt_banners->fetchAll();

$page_title = 'Pacotes de Viagem';
require_once __DIR__ . '/../../includes/header.php';

// Exibir nav baseado no tipo de sessão
if (isset($_SESSION['cliente_id'])) {
    require_once __DIR__ . '/../../includes/nav_cliente.php';
} elseif (isset($_SESSION['usuario_id'])) {
    // Usuário interno vendo página pública
    $tipo = $_SESSION['usuario_tipo'];
    require_once __DIR__ . "/../../includes/nav_{$tipo}.php";
} else {
    require_once __DIR__ . '/../../includes/nav_publico.php';
}
?>

<main id="conteudo-principal" role="main">
    <!-- Banners / Carrossel -->
    <?php if (!empty($banners)): ?>
    <section class="banner-carousel" aria-label="Destaques" aria-roledescription="carrossel">
        <div class="carousel-container" id="carouselContainer">
            <?php foreach ($banners as $index => $banner): ?>
                <?php
                $img_src = '';
                if (!empty($banner['imagem_path'])) {
                    $img_src = '/destino_certo/' . $banner['imagem_path'];
                } elseif (!empty($banner['imagem_url'])) {
                    $img_src = $banner['imagem_url'];
                }
                ?>
                <div class="carousel-slide <?php echo $index === 0 ? 'active' : ''; ?>"
                     role="group" aria-roledescription="slide"
                     aria-label="Slide <?php echo $index + 1; ?> de <?php echo count($banners); ?>: <?php echo htmlspecialchars($banner['titulo']); ?>">
                    <?php if (!empty($banner['link'])): ?>
                        <a href="<?php echo htmlspecialchars($banner['link']); ?>">
                    <?php endif; ?>
                    <?php if ($img_src): ?>
                        <img src="<?php echo htmlspecialchars($img_src); ?>"
                             alt="<?php echo htmlspecialchars($banner['titulo']); ?>"
                             class="carousel-img">
                    <?php endif; ?>
                    <div class="carousel-caption">
                        <h2><?php echo htmlspecialchars($banner['titulo']); ?></h2>
                    </div>
                    <?php if (!empty($banner['link'])): ?>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if (count($banners) > 1): ?>
        <button class="carousel-btn carousel-prev" aria-label="Slide anterior" onclick="carouselPrev()">&laquo;</button>
        <button class="carousel-btn carousel-next" aria-label="Próximo slide" onclick="carouselNext()">&raquo;</button>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <!-- Textos da Home -->
    <section class="home-hero">
        <h1><?php echo htmlspecialchars($configuracoes['home_titulo'] ?? 'Explore o mundo com a gente'); ?></h1>
        <p class="home-subtitulo"><?php echo htmlspecialchars($configuracoes['home_subtitulo'] ?? ''); ?></p>
        <p class="home-chamada"><?php echo htmlspecialchars($configuracoes['home_texto_chamada'] ?? ''); ?></p>
    </section>

    <!-- Filtro de pacotes -->
    <section class="pacotes-section">
        <h2>Nossos Pacotes</h2>
        <div class="filtro-container">
            <label for="filtro-destino">Filtrar por destino:</label>
            <input type="text" id="filtro-destino" placeholder="Digite o destino..."
                   aria-describedby="filtro-info" oninput="filtrarPacotes()">
            <span id="filtro-info" class="sr-only">Digite para filtrar os pacotes por destino em tempo real</span>
        </div>

        <div class="pacotes-grid" id="pacotesGrid" aria-live="polite">
            <?php if (empty($pacotes)): ?>
                <p class="empty-message">Nenhum pacote disponível no momento.</p>
            <?php else: ?>
                <?php foreach ($pacotes as $pacote): ?>
                    <article class="pacote-card" data-destino="<?php echo htmlspecialchars(mb_strtolower($pacote['destino'])); ?>">
                        <?php if (!empty($pacote['foto_principal'])): ?>
                            <img src="/destino_certo/<?php echo htmlspecialchars($pacote['foto_principal']); ?>"
                                 alt="Foto de <?php echo htmlspecialchars($pacote['destino']); ?>"
                                 class="pacote-img">
                        <?php else: ?>
                            <div class="pacote-img-placeholder" aria-hidden="true">
                                <span>Sem foto</span>
                            </div>
                        <?php endif; ?>

                        <div class="pacote-info">
                            <h3><?php echo htmlspecialchars($pacote['destino']); ?></h3>
                            <p class="pacote-descricao"><?php echo htmlspecialchars(mb_substr($pacote['descricao'] ?? '', 0, 120)); ?>...</p>
                            <p class="pacote-preco">R$ <?php echo number_format($pacote['preco'], 2, ',', '.'); ?></p>
                            <p class="pacote-duracao"><?php echo (int)$pacote['duracao_dias']; ?> dias</p>
                            <p class="pacote-partida">Partida: <?php echo date('d/m/Y', strtotime($pacote['data_partida'])); ?></p>

                            <?php if ($pacote['vagas_disponiveis'] > 0): ?>
                                <p class="pacote-vagas"><?php echo (int)$pacote['vagas_disponiveis']; ?> vagas disponíveis</p>
                            <?php else: ?>
                                <p class="pacote-vagas pacote-esgotado"><span class="badge-esgotado">Esgotado</span> Sem vagas disponíveis</p>
                            <?php endif; ?>

                            <a href="/destino_certo/pages/publico/pacotes_detalhe.php?id=<?php echo (int)$pacote['id']; ?>"
                               class="btn btn-secondary">Ver Detalhes</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>
</main>

<script>
// Filtro de pacotes por destino em tempo real
function filtrarPacotes() {
    var filtro = document.getElementById('filtro-destino').value.toLowerCase();
    var cards = document.querySelectorAll('.pacote-card');
    var visivel = 0;
    cards.forEach(function(card) {
        var destino = card.getAttribute('data-destino');
        if (destino.indexOf(filtro) !== -1) {
            card.style.display = '';
            visivel++;
        } else {
            card.style.display = 'none';
        }
    });
}

// Carrossel simples
var currentSlide = 0;
var slides = document.querySelectorAll('.carousel-slide');
var carouselTimer = null;

function showSlide(n) {
    if (slides.length === 0) return;
    slides.forEach(function(s) { s.classList.remove('active'); });
    currentSlide = ((n % slides.length) + slides.length) % slides.length;
    slides[currentSlide].classList.add('active');
}

function carouselNext() {
    showSlide(currentSlide + 1);
    resetCarouselTimer();
}

function carouselPrev() {
    showSlide(currentSlide - 1);
    resetCarouselTimer();
}

function resetCarouselTimer() {
    if (carouselTimer) clearInterval(carouselTimer);
    carouselTimer = setInterval(function() { carouselNext(); }, 5000);
}

// Pausar carrossel ao receber foco (WCAG 2.2.2)
var carouselEl = document.querySelector('.banner-carousel');
if (carouselEl) {
    carouselEl.addEventListener('focusin', function() {
        if (carouselTimer) clearInterval(carouselTimer);
    });
    carouselEl.addEventListener('focusout', function() {
        resetCarouselTimer();
    });
    resetCarouselTimer();
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
