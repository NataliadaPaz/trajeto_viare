<?php
// ARQUIVO: /destino_certo/includes/header.php
// Cabeçalho HTML comum a todas as páginas
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Carregar configurações do site para uso global
require_once __DIR__ . '/../config/database.php';
$pdo_header = Database::getConnection();
$stmt_config = $pdo_header->query("SELECT chave, valor FROM configuracoes");
$configuracoes = [];
while ($row = $stmt_config->fetch()) {
    $configuracoes[$row['chave']] = $row['valor'];
}
$site_nome = $configuracoes['site_nome'] ?? 'Destino Certo Turismo';
$rodape_texto = $configuracoes['rodape_texto'] ?? '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title ?? $site_nome); ?> - <?php echo htmlspecialchars($site_nome); ?></title>
    <link rel="stylesheet" href="/destino_certo/assets/css/style.css">
</head>
<body>
<a href="#conteudo-principal" class="skip-link">Ir para o conteúdo principal</a>
