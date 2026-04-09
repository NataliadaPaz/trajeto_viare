<?php
// ARQUIVO: /destino_certo/includes/nav_cliente.php
// Navegação para clientes autenticados
?>
<header role="banner" class="site-header">
    <div class="header-container">
        <div class="logo">
            <a href="/destino_certo/index.php"><?php echo htmlspecialchars($site_nome); ?></a>
        </div>
        <button type="button" class="menu-toggle" aria-expanded="false" aria-label="Abrir menu">&#9776;</button>
        <nav role="navigation" aria-label="Menu do cliente">
            <ul class="nav-list" role="menubar">
                <li role="none"><a role="menuitem" href="/destino_certo/pages/publico/pacotes_listagem.php">Pacotes</a></li>
                <li role="none"><a role="menuitem" href="/destino_certo/pages/clientes/minhas_reservas.php">Minhas Reservas</a></li>
                <li role="none"><a role="menuitem" href="/destino_certo/pages/clientes/minha_conta.php">Minha Conta</a></li>
                <li role="none"><a role="menuitem" href="/destino_certo/auth/logout_cliente.php">Sair</a></li>
            </ul>
        </nav>
        <div class="user-info">
            <span class="user-badge badge-cliente">CLIENTE</span>
            <span class="user-name"><?php echo htmlspecialchars($_SESSION['cliente_nome'] ?? ''); ?></span>
        </div>
    </div>
</header>
