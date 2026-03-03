<?php
require_once __DIR__ . '/../app/Config/database.php';
require_once __DIR__ . '/../app/Services/PainelService.php';

$painelService = new PainelService($pdo);

$resumo = $painelService->carregarResumoRegional();
$lojas  = $painelService->carregarPainelPorLoja();
$listaLojas = $pdo->query("SELECT id, nome FROM lojas ORDER BY nome")
                   ->fetchAll(PDO::FETCH_ASSOC);

/* =========================================================
   TENDÊNCIA SEMANAL (VIEW)
========================================================= */

$tendencias = $painelService->carregarTendenciaSemanal();
$tendIndex = [];

foreach ($tendencias as $t) {
    $tendIndex[$t['loja_id']][$t['ano_semana']] =
        $t['vencidas'] + $t['em_risco'];
}

/* =========================================================
   PROCESSAMENTO DAS LOJAS
========================================================= */

foreach ($lojas as &$loja) {

    $totalProdutos = max(
        1,
        $loja['vencidas'] +
        $loja['em_risco'] +
        $loja['amanha'] +
        $loja['depois_amanha'] +
        $loja['validades_confirmadas'] +
        $loja['validades_nao_confirmadas']
    );

    $loja['score'] = round(
        (
            ($loja['vencidas'] * 5) +
            ($loja['em_risco'] * 3) +
            ($loja['validades_nao_confirmadas'] * 2)
        ) / $totalProdutos,
        3
    );

    $loja['percentual'] = round(
        (($loja['vencidas'] + $loja['em_risco']) / $totalProdutos) * 100,
        1
    );

    if ($loja['percentual'] >= 40) {
        $loja['status'] = 'critica';
    } elseif ($loja['percentual'] >= 20) {
        $loja['status'] = 'intermediaria';
    } else {
        $loja['status'] = 'ok';
    }

    // Tendência semanal
    $semanaAtual = date('oW');
    $semanaAnterior = date('oW', strtotime('-1 week'));

    $atual = $tendIndex[$loja['loja_id']][$semanaAtual] ?? 0;
    $anterior = $tendIndex[$loja['loja_id']][$semanaAnterior] ?? 0;

    $variacao = $atual - $anterior;

    $loja['tendencia'] = $anterior > 0
        ? round(($variacao / $anterior) * 100, 1)
        : 0;
}

unset($loja);

usort($lojas, function($a,$b){
    return $b['score'] <=> $a['score'];
});

/* =========================================================
   KPIs
========================================================= */

$mediaRegional = round(
    array_sum(array_column($lojas, 'percentual')) / max(1, count($lojas)),
    1
);

$maisCritica = $lojas[0]['loja'] ?? '-';
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<title>Painel Geral Consolidado</title>
<link rel="stylesheet" href="../public/assets/css/painel.css">
</head>
<body>

<header class="topbar">
    <nav class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="painel.php">Painel</a>
    </nav>
</header>

<div class="container">

<h1>Painel Geral Consolidado</h1>

<div class="cards">
    <div class="card danger">
        Loja mais crítica
        <strong><?= htmlspecialchars($maisCritica) ?></strong>
    </div>

    <div class="card warning">
        Média Regional de Risco
        <strong><?= $mediaRegional ?>%</strong>
    </div>
</div>

<hr>

<h2>Resumo Regional</h2>
<div class="cards">

<div class="card danger">
Vencidas
<strong><?= (int)$resumo['vencidas'] ?></strong>
</div>

<div class="card warning">
Em Risco
<strong><?= (int)$resumo['em_risco'] ?></strong>
</div>

<div class="card info">
Amanhã
<strong><?= (int)$resumo['amanha'] ?></strong>
</div>

<div class="card secondary">
Depois de Amanhã
<strong><?= (int)$resumo['depois_amanha'] ?></strong>
</div>

<div class="card success">
Confirmadas
<strong><?= (int)$resumo['validades_confirmadas'] ?></strong>
</div>

<div class="card neutral">
Não Confirmadas
<strong><?= (int)$resumo['validades_nao_confirmadas'] ?></strong>
</div>

</div>

<hr>

<h2>Ranking de Criticidade por Loja</h2>

<table class="tabela">
<thead>
<tr>
<th>Loja</th>
<th>Status</th>
<th>Vencidas</th>
<th>Em Risco</th>
<th>Amanhã</th>
<th>Depois de Amanhã</th>
<th>Confirmadas</th>
<th>Não Confirmadas</th>
<th>Score</th>
<th>% Risco</th>
<th>Tendência</th>
</tr>
</thead>
<tbody>

<?php foreach ($lojas as $loja): ?>
<tr class="<?= $loja['status'] ?>">

<td><?= htmlspecialchars($loja['loja']) ?></td>

<td>
<span class="badge <?= $loja['status'] ?>">
<?= strtoupper($loja['status']) ?>
</span>
</td>

<td><?= $loja['vencidas'] ?></td>
<td><?= $loja['em_risco'] ?></td>
<td><?= $loja['amanha'] ?></td>
<td><?= $loja['depois_amanha'] ?></td>
<td><?= $loja['validades_confirmadas'] ?></td>
<td><?= $loja['validades_nao_confirmadas'] ?></td>
<td><?= $loja['score'] ?></td>

<td style="
background: linear-gradient(
    to right,
    rgba(255,0,0,0.5) <?= $loja['percentual'] ?>%,
    transparent <?= $loja['percentual'] ?>%
);">
<?= $loja['percentual'] ?>%
</td>

<td>
<?php if ($loja['tendencia'] > 0): ?>
<span style="color:red">↑ <?= $loja['tendencia'] ?>%</span>
<?php elseif ($loja['tendencia'] < 0): ?>
<span style="color:green">↓ <?= abs($loja['tendencia']) ?>%</span>
<?php else: ?>
0%
<?php endif; ?>
</td>

</tr>
<?php endforeach; ?>

</tbody>
</table>

<hr>

<h2>Importação de Produtos</h2>
<form action="processar_importacao.php" method="POST" enctype="multipart/form-data" class="form-box">
<label>Loja:</label>
<select name="loja_id" required>
<option value="">Selecione</option>
<?php foreach ($listaLojas as $l): ?>
<option value="<?= $l['id'] ?>"><?= htmlspecialchars($l['nome']) ?></option>
<?php endforeach; ?>
</select>
<input type="file" name="arquivo_csv" required>
<button type="submit">Importar</button>
</form>

<hr>

<h2>Ajuste Manual de Indicadores</h2>

<?php foreach ($listaLojas as $l): ?>
<?php $base = $painelService->carregarLojaBase($l['id']); ?>

<div class="ajuste-box">
<h3><?= htmlspecialchars($l['nome']) ?></h3>

<table class="tabela">
<tr>
<th>Indicador</th>
<th>Base Atual</th>
<th>Ajuste</th>
<th>Ação</th>
</tr>

<?php
$indicadores = [
    'vencidas',
    'em_risco',
    'amanha',
    'depois_amanha',
    'validades_confirmadas',
    'validades_nao_confirmadas'
];
foreach ($indicadores as $tipo):
?>
<tr>
<td><?= $tipo ?></td>
<td><?= (int)($base[$tipo] ?? 0) ?></td>
<td>
<input type="number" id="<?= $tipo ?>_<?= $l['id'] ?>" value="0">
</td>
<td>
<button type="button" onclick="salvarAjuste(<?= $l['id'] ?>,'<?= $tipo ?>')">
Salvar
</button>
</td>
</tr>
<?php endforeach; ?>

</table>
</div>
<?php endforeach; ?>

</div>

<script>
function salvarAjuste(lojaId, tipo) {
    const valor = document.getElementById(tipo + "_" + lojaId).value;

    fetch('atualizar_painel.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'loja_id=' + lojaId + '&tipo=' + tipo + '&valor=' + valor
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('Erro: ' + data.error);
        }
    })
    .catch(() => alert('Erro de conexão'));
}
</script>

</body>
</html>