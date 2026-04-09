<?php
// ARQUIVO: /destino_certo/pages/clientes/minha_conta.php
// Exibe dados cadastrais do cliente logado
require_once __DIR__ . '/../../includes/auth_check_cliente.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();
$stmt = $pdo->prepare("SELECT nome, email, telefone, cpf, data_nascimento, criado_em FROM clientes WHERE id = ?");
$stmt->execute([$_SESSION['cliente_id']]);
$cliente = $stmt->fetch();

$page_title = 'Minha Conta';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/nav_cliente.php';
?>

<main id="conteudo-principal" role="main">
    <section class="conta-section">
        <h1>Minha Conta</h1>

        <div class="dados-pessoais">
            <table class="tabela-dados">
                <caption class="sr-only">Seus dados cadastrais</caption>
                <tbody>
                    <tr>
                        <th scope="row">Nome</th>
                        <td><?php echo htmlspecialchars($cliente['nome']); ?></td>
                    </tr>
                    <tr>
                        <th scope="row">E-mail</th>
                        <td><?php echo htmlspecialchars($cliente['email']); ?></td>
                    </tr>
                    <tr>
                        <th scope="row">Telefone</th>
                        <td><?php echo htmlspecialchars($cliente['telefone'] ?? 'Não informado'); ?></td>
                    </tr>
                    <tr>
                        <th scope="row">CPF</th>
                        <td><?php echo htmlspecialchars($cliente['cpf']); ?></td>
                    </tr>
                    <tr>
                        <th scope="row">Data de Nascimento</th>
                        <td><?php echo $cliente['data_nascimento'] ? date('d/m/Y', strtotime($cliente['data_nascimento'])) : 'Não informado'; ?></td>
                    </tr>
                    <tr>
                        <th scope="row">Cliente desde</th>
                        <td><?php echo date('d/m/Y', strtotime($cliente['criado_em'])); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
