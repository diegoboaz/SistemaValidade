<?php

class ImportacaoService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function importar(string $arquivo, int $lojaFixa): void
    {
        if (!file_exists($arquivo)) {
            throw new Exception('Arquivo não encontrado');
        }

        $handle = fopen($arquivo, 'r');
        if (!$handle) {
            throw new Exception('Não foi possível abrir o arquivo');
        }

        // pula cabeçalho
        fgetcsv($handle, 0, ';');

        while (($linha = fgetcsv($handle, 0, ';')) !== false) {

            $stmt = $this->pdo->prepare("
            INSERT INTO pdv_produtos (
                loja_id,
                situacao,
                data_validade,
                codigo,
                produto,
                classe_produto_raiz,
                fornecedor,
                locais,
                usuario,
                data_revalidacao,
                estoque_atual,
                ultima_compra_data,
                ultima_compra_valor,
                qtd_ultima_compra,
                data_cadastro
            )
            VALUES (
                :loja_id,
                :situacao,
                :data_validade,
                :codigo,
                :produto,
                :classe,
                :fornecedor,
                :locais,
                :usuario,
                :data_revalidacao,
                :estoque_atual,
                :ultima_compra,
                :ultima_valor,
                :qtd_ultima,
                NOW()
            )
            ON DUPLICATE KEY UPDATE
                situacao = VALUES(situacao),
                estoque_atual = VALUES(estoque_atual),
                data_revalidacao = VALUES(data_revalidacao)
            ");
            

          $stmt->execute([
    ':loja_id'          => $lojaFixa,
    ':situacao'         => $linha[0],
    ':data_validade'    => $this->formatarData($linha[1]),
    ':codigo'           => $linha[2],
    ':produto'          => $linha[3],
    ':classe'           => $linha[4],
    ':fornecedor'       => $linha[5],
    ':locais'           => $linha[6] ?? null,
    ':usuario'          => $linha[7] ?? null,
    ':data_revalidacao' => $this->formatarData($linha[8]),
    ':estoque_atual'    => (int) $linha[9],
    ':ultima_compra'    => $this->formatarData($linha[10]),
    ':ultima_valor'     => (float) $linha[11],
    ':qtd_ultima'       => (int) $linha[12],
]);


        }

        fclose($handle);
    } // ✅ FECHAMENTO CORRETO DO MÉTODO importar

    private function formatarData(?string $data): ?string
    {
        if (!$data) {
            return null;
        }

        $data = str_replace('/', '-', $data);
        $dt = DateTime::createFromFormat('d-m-Y', $data);

        return $dt ? $dt->format('Y-m-d') : null;
    }
}
