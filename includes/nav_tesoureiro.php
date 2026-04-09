<?php
// ARQUIVO: /destino_certo/includes/nav_tesoureiro.php
// Navegação para tesoureiros
?>
<header role="banner" class="site-header header-tesoureiro">
    <div class="header-container">
        <div class="logo">
            <a href="/destino_certo/pages/tesoureiro/dashboard.php"><?php echo htmlspecialchars($site_nome); ?></a>
        </div>
        <button type="button" class="menu-toggle" aria-expanded="false" aria-label="Abrir menu">&#9776;</button>
        <nav role="navigation" aria-label="Menu do tesoureiro">
            <ul class="nav-list" role="menubar">
                <li role="none"><a role="menuitem" href="/destino_certo/pages/tesoureiro/dashboard.php">Dashboard</a></li>
                <li role="none"><a role="menuitem" href="/destino_certo/pages/tesoureiro/faturamento.php">Faturamento</a></li>
                <li role="none"><a role="menuitem" href="/destino_certo/pages/tesoureiro/relatorios.php">Relatórios</a></li>
                <li role="none"><a role="menuitem" href="/destino_certo/pages/tesoureiro/pacotes_precos.php">Preços</a></li>
                <li role="none"><a role="menuitem" href="/destino_certo/auth/logout_interno.php">Sair</a></li>
            </ul>
        </nav>
        <div class="user-info">
            <span class="user-badge badge-tesoureiro">TESOUREIRO</span>
            <span class="user-name"><?php echo htmlspecialchars($_SESSION['usuario_nome'] ?? ''); ?></span>
        </div>
    </div>
</header>
