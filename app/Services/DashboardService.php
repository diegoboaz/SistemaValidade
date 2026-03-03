<?php

class DashboardService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /*
    |--------------------------------------------------------------------------
    | KPIs GERAIS
    |--------------------------------------------------------------------------
    */
    public function getIndicadoresGerais(?int $lojaId = null): array
    {
        $where = '';
        $params = [];

        if ($lojaId) {
            $where = 'WHERE loja_id = :loja_id';
            $params[':loja_id'] = $lojaId;
        }

        $sql = "
            SELECT
                COUNT(*) AS total_produtos,
                
                COALESCE(SUM(CASE 
                    WHEN data_validade < CURDATE() THEN 1 
                    ELSE 0 
                END),0) AS vencidos,

                COALESCE(SUM(CASE 
                    WHEN data_validade BETWEEN CURDATE() 
                    AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) 
                    THEN 1 
                    ELSE 0 
                END),0) AS vencendo_30,

                COALESCE(SUM(estoque_atual),0) AS estoque_total
            FROM pdv_produtos
            $where
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    /*
    |--------------------------------------------------------------------------
    | PRODUTOS POR LOJA (GRÁFICO)
    |--------------------------------------------------------------------------
    */
    public function getProdutosPorLoja(?int $lojaId = null): array
    {
        $where = '';
        $params = [];

        if ($lojaId) {
            $where = 'WHERE l.id = :loja_id';
            $params[':loja_id'] = $lojaId;
        }

        $sql = "
            SELECT 
                l.id,
                l.nome,
                COUNT(p.id) AS total
            FROM pdv_produtos p
            JOIN lojas l ON l.id = p.loja_id
            $where
            GROUP BY l.id, l.nome
            ORDER BY total DESC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /*
    |--------------------------------------------------------------------------
    | PRODUTOS POR CLASSE (GRÁFICO PIZZA)
    |--------------------------------------------------------------------------
    */
    public function getProdutosPorClasse(?int $lojaId = null): array
    {
        $where = '';
        $params = [];

        if ($lojaId) {
            $where = 'WHERE loja_id = :loja_id';
            $params[':loja_id'] = $lojaId;
        }

        $sql = "
            SELECT 
                classe_produto_raiz,
                COUNT(*) AS total
            FROM pdv_produtos
            $where
            GROUP BY classe_produto_raiz
            ORDER BY total DESC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /*
    |--------------------------------------------------------------------------
    | PRODUTOS POR SETOR (NOVO - BI OPERACIONAL)
    |--------------------------------------------------------------------------
    */
    public function getProdutosPorSetor(?int $lojaId = null): array
    {
        $where = '';
        $params = [];

        if ($lojaId) {
            $where = 'WHERE loja_id = :loja_id';
            $params[':loja_id'] = $lojaId;
        }

        $sql = "
            SELECT 
                setor_loja,
                COUNT(*) AS total,
                COALESCE(SUM(CASE 
                    WHEN data_validade < CURDATE() THEN 1 
                    ELSE 0 
                END),0) AS vencidos
            FROM pdv_produtos
            $where
            GROUP BY setor_loja
            ORDER BY total DESC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /*
    |--------------------------------------------------------------------------
    | EVOLUÇÃO MENSAL DE CADASTROS
    |--------------------------------------------------------------------------
    */
    public function getEvolucaoMensal(?int $lojaId = null): array
    {
        $where = '';
        $params = [];

        if ($lojaId) {
            $where = 'WHERE loja_id = :loja_id';
            $params[':loja_id'] = $lojaId;
        }

        $sql = "
            SELECT 
                DATE_FORMAT(data_cadastro, '%Y-%m') AS mes,
                COUNT(*) AS total
            FROM pdv_produtos
            $where
            GROUP BY mes
            ORDER BY mes ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}