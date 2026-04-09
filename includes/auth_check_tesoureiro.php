<?php
// ARQUIVO: /destino_certo/includes/auth_check_tesoureiro.php
// Protege páginas exclusivas de tesoureiro
require_once __DIR__ . '/auth_check_interno.php';

if ($_SESSION['usuario_tipo'] !== 'tesoureiro') {
    // Redirecionar para o dashboard do tipo correto
    $tipo = $_SESSION['usuario_tipo'];
    header("Location: /destino_certo/pages/{$tipo}/dashboard.php");
    exit;
}
