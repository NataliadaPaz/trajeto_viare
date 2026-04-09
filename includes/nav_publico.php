<?php
// ARQUIVO: /destino_certo/includes/nav_publico.php
// Navegação pública (visitantes não autenticados)
?>
<header role="banner" class="site-header">
    <div class="header-container">
        <div class="logo">
            <a href="/destino_certo/index.php"><?php echo htmlspecialchars($site_nome); ?></a>
        </div>
        <button type="button" class="menu-toggle" aria-expanded="false" aria-label="Abrir menu">&#9776;</button>
        <nav role="navigation" aria-label="Menu principal">
            <ul class="nav-list" role="menubar">
                <li role="none"><a role="menuitem" href="/destino_certo/pages/publico/pacotes_listagem.php">Pacotes</a></li>
                <li role="none"><a role="menuitem" href="/destino_certo/auth/login_cliente.php">Login Cliente</a></li>
                <li role="none"><a role="menuitem" href="/destino_certo/pages/clientes/cadastro.php">Cadastre-se</a></li>
                <li role="none"><a role="menuitem" href="/destino_certo/auth/login_interno.php">Área Interna</a></li>
            </ul>
        </nav>
    </div>
</header>
