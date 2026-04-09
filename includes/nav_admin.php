<?php
// ARQUIVO: /destino_certo/includes/nav_admin.php
// Navegação para administradores
?>
<header role="banner" class="site-header header-admin">
    <div class="header-container">
        <div class="logo">
            <a href="/destino_certo/pages/admin/dashboard.php"><?php echo htmlspecialchars($site_nome); ?></a>
        </div>
        <button type="button" class="menu-toggle" aria-expanded="false" aria-label="Abrir menu">&#9776;</button>
        <nav role="navigation" aria-label="Menu do administrador">
            <ul class="nav-list" role="menubar">
                <li role="none"><a role="menuitem" href="/destino_certo/pages/admin/dashboard.php">Dashboard</a></li>
                <li role="none"><a role="menuitem" href="/destino_certo/pages/admin/pacotes_listar.php">Pacotes</a></li>
                <li role="none"><a role="menuitem" href="/destino_certo/pages/admin/usuarios_listar.php">Usuários</a></li>
                <li role="none"><a role="menuitem" href="/destino_certo/pages/admin/clientes_listar.php">Clientes</a></li>
                <li role="none"><a role="menuitem" href="/destino_certo/pages/admin/reservas_listar.php">Reservas</a></li>
                <li role="none" class="nav-dropdown">
                    <a role="menuitem" href="#" aria-haspopup="true" aria-expanded="false">CMS</a>
                    <ul class="dropdown-menu" role="menu">
                        <li role="none"><a role="menuitem" href="/destino_certo/pages/admin/banners_listar.php">Banners</a></li>
                        <li role="none"><a role="menuitem" href="/destino_certo/pages/admin/site_configuracoes.php">Configurações do Site</a></li>
                    </ul>
                </li>
                <li role="none"><a role="menuitem" href="/destino_certo/auth/logout_interno.php">Sair</a></li>
            </ul>
        </nav>
        <div class="user-info">
            <span class="user-badge badge-admin">ADMIN</span>
            <span class="user-name"><?php echo htmlspecialchars($_SESSION['usuario_nome'] ?? ''); ?></span>
        </div>
    </div>
</header>
