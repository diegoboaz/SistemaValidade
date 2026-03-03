<?php

require_once __DIR__ . '/../app/Config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit('Método inválido.');
}

$lojaId = (int) ($_POST['loja_id'] ?? 0);

if (!$lojaId) {
    exit('Loja inválida.');
}

if (!isset($_FILES['arquivo_csv']) || $_FILES['arquivo_csv']['error'] !== 0) {
    exit('Erro no upload do arquivo.');
}

$arquivo = $_FILES['arquivo_csv']['tmp_name'];

$pdo->beginTransaction();

try {

    $handle = fopen($arquivo, 'r');

    if (!$handle) {
        throw new Exception("Não foi possível abrir o arquivo.");
    }

    // Detecta delimitador automaticamente
    $primeiraLinha = fgets($handle);
    rewind($handle);

    $delimitador = (substr_count($primeiraLinha, ';') > substr_count($primeiraLinha, ',')) ? ';' : ',';

    // Ignora cabeçalho
    fgetcsv($handle, 2000, $delimitador);

    $inseridos = 0;
    $atualizados = 0;
    $ignorados = 0;

    while (($linha = fgetcsv($handle, 5000, $delimitador)) !== false) {

        if (count($linha) < 13) {
            $ignorados++;
            continue;
        }

        $situacao   = strtolower(trim($linha[0]));
        $dataRaw    = trim($linha[1]);
        $codigo     = trim($linha[2]);
        $produto    = trim($linha[3]);
        $classe     = trim($linha[4]);
        $fornecedor = trim($linha[5]);
        $locais     = trim($linha[6]);
        $usuario    = trim($linha[7]);
        $dataReval  = trim($linha[8]);
        $estoque    = str_replace(',', '.', trim($linha[9]));
        $ultCompraData  = trim($linha[10]);
        $ultCompraValor = str_replace(',', '.', trim($linha[11]));
        $qtdUltCompra   = str_replace(',', '.', trim($linha[12]));

        if (!$codigo || !$dataRaw) {
            $ignorados++;
            continue;
        }

        // ========= DATA VALIDADE =========
        $data_validade = null;

        if (preg_match('/\d{2}\/\d{2}\/\d{4}/', $dataRaw)) {
            [$dia, $mes, $ano] = explode('/', $dataRaw);
            if (checkdate($mes, $dia, $ano)) {
                $data_validade = "$ano-$mes-$dia";
            }
        }

        if (!$data_validade) {
            $ignorados++;
            continue;
        }

        // ========= DATA REVALIDAÇÃO =========
        $data_revalidacao = null;
        if (preg_match('/\d{2}\/\d{2}\/\d{4}/', $dataReval)) {
            [$dia, $mes, $ano] = explode('/', $dataReval);
            if (checkdate($mes, $dia, $ano)) {
                $data_revalidacao = "$ano-$mes-$dia";
            }
        }

        // ========= ÚLTIMA COMPRA DATA =========
        $ultima_compra_data = null;
        if (preg_match('/\d{2}\/\d{2}\/\d{4}/', $ultCompraData)) {
            [$dia, $mes, $ano] = explode('/', $ultCompraData);
            if (checkdate($mes, $dia, $ano)) {
                $ultima_compra_data = "$ano-$mes-$dia";
            }
        }

        $stmt = $pdo->prepare("
            INSERT INTO pdv_produtos 
            (loja_id, situacao, data_validade, codigo, produto,
             classe_produto_raiz, fornecedor, locais, usuario,
             data_revalidacao, estoque_atual,
             ultima_compra_data, ultima_compra_valor, qtd_ultima_compra)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                situacao = VALUES(situacao),
                produto = VALUES(produto),
                classe_produto_raiz = VALUES(classe_produto_raiz),
                fornecedor = VALUES(fornecedor),
                locais = VALUES(locais),
                usuario = VALUES(usuario),
                data_revalidacao = VALUES(data_revalidacao),
                estoque_atual = VALUES(estoque_atual),
                ultima_compra_data = VALUES(ultima_compra_data),
                ultima_compra_valor = VALUES(ultima_compra_valor),
                qtd_ultima_compra = VALUES(qtd_ultima_compra)
        ");

        $executado = $stmt->execute([
            $lojaId,
            $situacao,
            $data_validade,
            $codigo,
            $produto,
            $classe,
            $fornecedor,
            $locais,
            $usuario,
            $data_revalidacao,
            $estoque ?: 0,
            $ultima_compra_data,
            $ultCompraValor ?: null,
            $qtdUltCompra ?: null
        ]);

        if ($stmt->rowCount() == 1) {
            $inseridos++;
        } else {
            $atualizados++;
        }
    }

    fclose($handle);

    $pdo->commit();

    header("Location: painel.php?import=ok&ins=$inseridos&upd=$atualizados&ign=$ignorados");
    exit;

} catch (Exception $e) {

    $pdo->rollBack();
    echo "Erro na importação: " . $e->getMessage();
}