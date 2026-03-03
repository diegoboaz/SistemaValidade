<?php
require_once __DIR__ . '/../app/Config/database.php';
require_once __DIR__ . '/../app/Services/ProdutoService.php';

$service = new ProdutoService($pdo);

$filtroSituacao = $_GET['situacao'] ?? '';
$filtroFornecedor = $_GET['fornecedor'] ?? '';
$busca = $_GET['busca'] ?? '';

$produtos = $service->listar($filtroSituacao, $filtroFornecedor, $busca);

$baseUrl = '/Sistema_de_validade/public/';
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Painel de Produtos</title>
    <link rel="stylesheet" href="<?= $baseUrl ?>assets/scss/produtos.sass">
</head>

<body>

<!-- SIDEBAR -->
<aside class="sidebar">
    <div class="logo">ValidadePro</div>
    <nav>
        <a href="index.php">Dashboard</a>
        <a href="produtos.php">Produtos</a>
        <a href="importar.php">Importar</a>
    </nav>
</aside>

<!-- MAIN CONTENT -->
<div class="main-content">

    <!-- TOPBAR -->
    <div class="topbar">
        <h1>Painel de Produtos</h1>
    </div>

    <div class="container">

        <!-- FILTROS SaaS -->
        <div class="card" style="margin-bottom:25px;">
            <form method="GET" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px,1fr)); gap:15px;">

                <input 
                    type="text" 
                    name="busca" 
                    placeholder="Código ou Nome"
                    value="<?= htmlspecialchars($busca) ?>"
                    class="input"
                >

                <select name="situacao" class="input">
                    <option value="">Todas Situações</option>
                    <option value="Vinculado" <?= $filtroSituacao == 'Vinculado' ? 'selected' : '' ?>>Vinculado</option>
                    <option value="Não vinculado" <?= $filtroSituacao == 'Não vinculado' ? 'selected' : '' ?>>Não vinculado</option>
                    <option value="Ruptura de exposição" <?= $filtroSituacao == 'Ruptura de exposição' ? 'selected' : '' ?>>Ruptura de exposição</option>
                </select>

                <input 
                    type="text" 
                    name="fornecedor" 
                    placeholder="Fornecedor"
                    value="<?= htmlspecialchars($filtroFornecedor) ?>"
                    class="input"
                >

                <button type="submit" class="btn btn-primary">
                    Filtrar
                </button>

            </form>
        </div>

        <!-- TABELA SaaS -->
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Nome</th>
                        <th>Estoque</th>
                        <th>Dias s/ Venda</th>
                        <th>Fornecedor</th>
                        <th>Situação</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (empty($produtos)): ?>
                        <tr>
                            <td colspan="6">Nenhum produto encontrado</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($produtos as $p): ?>
                        <tr>
                            <td><?= htmlspecialchars($p['codigo']) ?></td>
                            <td><?= htmlspecialchars($p['nome']) ?></td>
                            <td><?= (int)$p['estoque_disponivel'] ?></td>
                            <td><?= (int)$p['dias_sem_venda'] ?></td>
                            <td><?= htmlspecialchars($p['fornecedor']) ?></td>
                            <td>
                                <?php
                                if ($p['situacao'] === 'Vinculado') {
                                    echo "<span class='success'>Vinculado</span>";
                                } elseif ($p['situacao'] === 'Não vinculado') {
                                    echo "<span class='warning'>Não vinculado</span>";
                                } else {
                                    echo "<span class='danger'>Ruptura</span>";
                                }
                                ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>

            </table>
        </div>

    </div>
</div>

</body>
</html>
