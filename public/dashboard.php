<?php
/*****************************************************************
 * DASHBOARD ANALÍTICO
 * Estrutura Expandida e Organizada
 *****************************************************************/

declare(strict_types=1);

require_once __DIR__ . '/../app/Config/database.php';

date_default_timezone_set('America/Sao_Paulo');

/* ==============================================================
   CONFIGURAÇÕES
============================================================== */

define('APP_TITLE', 'Dashboard BI');
define('DATE_NOW', date('d/m/Y H:i'));

/* ==============================================================
   FUNÇÕES UTILITÁRIAS
============================================================== */

function e(string $value = null): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function number($value): string
{
    return number_format((float)($value ?? 0), 0, ',', '.');
}

function getIntFromGet(string $key): ?int
{
    $value = filter_input(INPUT_GET, $key, FILTER_VALIDATE_INT);
    return $value ?: null;
}

/* ==============================================================
   FILTROS
============================================================== */

$lojaFiltro = getIntFromGet('loja');

/* ==============================================================
   REPOSITÓRIO DE DADOS
============================================================== */

function listarLojas(PDO $pdo): array
{
    return $pdo->query("
        SELECT id, nome
        FROM lojas
        ORDER BY nome
    ")->fetchAll(PDO::FETCH_ASSOC);
}

function buscarIndicadores(PDO $pdo, ?int $loja): array
{
    $sql = "
        SELECT 
            COUNT(*) AS total_produtos,
            SUM(CASE WHEN data_validade < CURDATE() THEN 1 ELSE 0 END) AS vencidos,
            SUM(CASE 
                WHEN data_validade BETWEEN CURDATE() 
                AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                THEN 1 ELSE 0 END
            ) AS vencer_30
        FROM pdv_produtos
    ";

    if ($loja) {
        $sql .= " WHERE loja_id = :loja_id";
    }

    $stmt = $pdo->prepare($sql);

    if ($loja) {
        $stmt->bindValue(':loja_id', $loja, PDO::PARAM_INT);
    }

    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
}

function produtosPorLoja(PDO $pdo, ?int $loja): array
{
    $sql = "
        SELECT l.nome, COUNT(p.id) AS total
        FROM pdv_produtos p
        JOIN lojas l ON l.id = p.loja_id
    ";

    if ($loja) {
        $sql .= " WHERE l.id = :loja_id";
    }

    $sql .= " GROUP BY l.id, l.nome ORDER BY total DESC";

    $stmt = $pdo->prepare($sql);

    if ($loja) {
        $stmt->bindValue(':loja_id', $loja, PDO::PARAM_INT);
    }

    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function produtosPorClasse(PDO $pdo, ?int $loja): array
{
    $sql = "
        SELECT classe_produto_raiz AS classe, COUNT(*) AS total
        FROM pdv_produtos
    ";

    if ($loja) {
        $sql .= " WHERE loja_id = :loja_id";
    }

    $sql .= " GROUP BY classe_produto_raiz ORDER BY total DESC";

    $stmt = $pdo->prepare($sql);

    if ($loja) {
        $stmt->bindValue(':loja_id', $loja, PDO::PARAM_INT);
    }

    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function produtosPorSetor(PDO $pdo, ?int $loja): array
{
    $sql = "
        SELECT classe_produto_raiz AS setor, COUNT(*) AS total
        FROM pdv_produtos
    ";

    if ($loja) {
        $sql .= " WHERE loja_id = :loja_id";
    }

    $sql .= " GROUP BY classe_produto_raiz ORDER BY total DESC";

    $stmt = $pdo->prepare($sql);

    if ($loja) {
        $stmt->bindValue(':loja_id', $loja, PDO::PARAM_INT);
    }

    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/* ==============================================================
   EXECUÇÃO
============================================================== */

try {

    $lojas       = listarLojas($pdo);
    $indicadores = buscarIndicadores($pdo, $lojaFiltro);
    $porLoja     = produtosPorLoja($pdo, $lojaFiltro);
    $porClasse   = produtosPorClasse($pdo, $lojaFiltro);
    $porSetor    = produtosPorSetor($pdo, $lojaFiltro);

} catch (Throwable $e) {

    die("Erro ao carregar dashboard: " . $e->getMessage());
}

/* ==============================================================
   NORMALIZAÇÃO
============================================================== */

$indicadores = array_merge([
    'total_produtos' => 0,
    'vencidos'       => 0,
    'vencer_30'      => 0
], $indicadores);

?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<title><?= APP_TITLE ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="assets/css/dashboard.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<div class="layout">

    <aside class="sidebar">
        <h2 class="logo"><?= APP_TITLE ?></h2>
        <nav>
            <a href="dashboard.php">Dashboard</a>
            <a href="painel.php">Painel</a>
        </nav>
    </aside>

    <div class="main">

        <header class="topbar">
            <div>
                <h1>Dashboard Analítico</h1>
                <small>Atualizado em <?= DATE_NOW ?></small>
            </div>

            <form method="GET">
                <select name="loja" onchange="this.form.submit()">
                    <option value="">Todas as Lojas</option>
                    <?php foreach ($lojas as $loja): ?>
                        <option value="<?= (int)$loja['id'] ?>"
                            <?= ($lojaFiltro === (int)$loja['id']) ? 'selected' : '' ?>>
                            <?= e($loja['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>

            <button id="toggleTheme">🌙</button>
        </header>

        <div class="content">

            <div class="cards">
                <div class="card">
                    <h3>Total Produtos</h3>
                    <p><?= number($indicadores['total_produtos']) ?></p>
                </div>

                <div class="card danger">
                    <h3>Vencidos</h3>
                    <p><?= number($indicadores['vencidos']) ?></p>
                </div>

                <div class="card warning">
                    <h3>Vencem em 30 dias</h3>
                    <p><?= number($indicadores['vencer_30']) ?></p>
                </div>
            </div>

            <div class="graficos">

                <div class="grafico-box">
                    <h2>Produtos por Loja</h2>
                    <canvas id="graficoLoja"></canvas>
                </div>

                <div class="grafico-box">
                    <h2>Produtos por Classe</h2>
                    <canvas id="graficoClasse"></canvas>
                </div>

        </div>
    </div>
</div>

<script>
window.dadosLoja   = <?= json_encode($porLoja, JSON_UNESCAPED_UNICODE) ?>;
window.dadosClasse = <?= json_encode($porClasse, JSON_UNESCAPED_UNICODE) ?>;
window.dadosSetor  = <?= json_encode($porSetor, JSON_UNESCAPED_UNICODE) ?>;
</script>

<script src="assets/js/dashboard.js"></script>

</body>
</html>