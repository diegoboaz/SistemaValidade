<?php

class ProdutoService {

    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function listar($situacao, $fornecedor, $busca) {

        $sql = "SELECT 
                    codigo,
                    nome,
                    estoque_disponivel,
                    dias_sem_venda,
                    fornecedor,
                    situacao
                FROM produtos
                WHERE ativo = 'Ativo'
                AND estoque_disponivel > 0";

        $params = [];

        if (!empty($situacao)) {
            $sql .= " AND situacao = :situacao";
            $params[':situacao'] = $situacao;
        }

        if (!empty($fornecedor)) {
            $sql .= " AND fornecedor LIKE :fornecedor";
            $params[':fornecedor'] = "%$fornecedor%";
        }

        if (!empty($busca)) {
            $sql .= " AND (codigo LIKE :busca OR nome LIKE :busca)";
            $params[':busca'] = "%$busca%";
        }

        $sql .= " ORDER BY nome ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
