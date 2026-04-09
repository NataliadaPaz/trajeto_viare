<?php
// ARQUIVO: /destino_certo/includes/nav_suporte.php
// Navegação para suporte
?>
<header role="banner" class="site-header header-suporte">
    <div class="header-container">
        <div class="logo">
            <a href="/destino_certo/pages/suporte/dashboard.php"><?php echo htmlspecialchars($site_nome); ?></a>
        </div>
        <button type="button" class="menu-toggle" aria-expanded="false" aria-label="Abrir menu">&#9776;</button>
        <nav role="navigation" aria-label="Menu do suporte">
            <ul class="nav-list" role="menubar">
                <li role="none"><a role="menuitem" href="/destino_certo/pages/suporte/dashboard.php">Dashboard</a></li>
                <li role="none"><a role="menuitem" href="/destino_certo/pages/suporte/clientes_listar.php">Clientes</a></li>
                <li role="none"><a role="menuitem" href="/destino_certo/pages/suporte/reservas_listar.php">Reservas</a></li>
                <li role="none"><a role="menuitem" href="/destino_certo/pages/suporte/atendimentos.php">Atendimentos</a></li>
                <li role="none"><a role="menuitem" href="/destino_certo/auth/logout_interno.php">Sair</a></li>
            </ul>
        </nav>
        <div class="user-info">
            <span class="user-badge badge-suporte">SUPORTE</span>
            <span class="user-name"><?php echo htmlspecialchars($_SESSION['usuario_nome'] ?? ''); ?></span>
        </div>
    </div>
</header>
