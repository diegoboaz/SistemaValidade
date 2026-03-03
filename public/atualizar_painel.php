<?php
require_once __DIR__ . '/../app/Config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Método inválido']);
    exit;
}

$lojaId = isset($_POST['loja_id']) ? (int) $_POST['loja_id'] : 0;
$tipo   = $_POST['tipo'] ?? null;
$valor  = isset($_POST['valor']) ? (int) $_POST['valor'] : null;

if (!$lojaId || !$tipo || $valor === null) {
    echo json_encode(['success' => false, 'error' => 'Dados inválidos']);
    exit;
}

/* VALIDAÇÃO DOS CAMPOS PERMITIDOS */
$permitidos = [
    'vencidas',
    'em_risco',
    'amanha',
    'depois_amanha',
    'validades_confirmadas',
    'validades_nao_confirmadas'
];

if (!in_array($tipo, $permitidos)) {
    echo json_encode(['success' => false, 'error' => 'Campo inválido']);
    exit;
}

try {

    /* Verifica se já existe ajuste */
    $stmt = $pdo->prepare("SELECT id FROM painel_ajustes WHERE loja_id = ?");
    $stmt->execute([$lojaId]);
    $existe = $stmt->fetch();

    if ($existe) {

        $sql = "UPDATE painel_ajustes SET $tipo = ? WHERE loja_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$valor, $lojaId]);

    } else {

        $sql = "INSERT INTO painel_ajustes (loja_id, $tipo) VALUES (?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$lojaId, $valor]);
    }

    echo json_encode(['success' => true]);

} catch (Exception $e) {

    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}