<?php

class PainelService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /* =====================================================
       QUERY BASE DE PRODUTOS AGRUPADOS
    ===================================================== */
    private function subqueryBaseProdutos(): string
    {
        return "
            SELECT 
                loja_id,
                SUM(CASE WHEN data_validade < CURDATE() THEN 1 ELSE 0 END) AS vencidas,
                SUM(CASE WHEN data_validade = CURDATE() THEN 1 ELSE 0 END) AS em_risco,
                SUM(CASE WHEN data_validade = DATE_ADD(CURDATE(), INTERVAL 1 DAY) THEN 1 ELSE 0 END) AS amanha,
                SUM(CASE WHEN data_validade = DATE_ADD(CURDATE(), INTERVAL 2 DAY) THEN 1 ELSE 0 END) AS depois_amanha,
                SUM(CASE WHEN situacao = 'confirmado' THEN 1 ELSE 0 END) AS validades_confirmadas,
                SUM(CASE WHEN situacao != 'confirmado' OR situacao IS NULL THEN 1 ELSE 0 END) AS validades_nao_confirmadas
            FROM pdv_produtos
            GROUP BY loja_id
        ";
    }

    /* =====================================================
       QUERY BASE DE AJUSTES AGRUPADOS
    ===================================================== */
    private function subqueryAjustes(): string
    {
        return "
            SELECT 
                loja_id,
                SUM(vencidas) AS vencidas,
                SUM(em_risco) AS em_risco,
                SUM(amanha) AS amanha,
                SUM(depois_amanha) AS depois_amanha,
                SUM(validades_confirmadas) AS validades_confirmadas,
                SUM(validades_nao_confirmadas) AS validades_nao_confirmadas
            FROM painel_ajustes
            GROUP BY loja_id
        ";
    }

    /* =====================================================
       RESUMO REGIONAL (SEGURO E SEM MULTIPLICAÇÃO)
    ===================================================== */
    public function carregarResumoRegional(): array
    {
        $sql = "
            SELECT
                SUM(COALESCE(p.vencidas,0) + COALESCE(a.vencidas,0)) AS vencidas,
                SUM(COALESCE(p.em_risco,0) + COALESCE(a.em_risco,0)) AS em_risco,
                SUM(COALESCE(p.amanha,0) + COALESCE(a.amanha,0)) AS amanha,
                SUM(COALESCE(p.depois_amanha,0) + COALESCE(a.depois_amanha,0)) AS depois_amanha,
                SUM(COALESCE(p.validades_confirmadas,0) + COALESCE(a.validades_confirmadas,0)) AS validades_confirmadas,
                SUM(COALESCE(p.validades_nao_confirmadas,0) + COALESCE(a.validades_nao_confirmadas,0)) AS validades_nao_confirmadas

            FROM lojas l

            LEFT JOIN (" . $this->subqueryBaseProdutos() . ") p 
                ON p.loja_id = l.id

            LEFT JOIN (" . $this->subqueryAjustes() . ") a 
                ON a.loja_id = l.id
        ";

        $stmt = $this->pdo->query($sql);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    /* =====================================================
       PAINEL POR LOJA (100% CONSISTENTE)
    ===================================================== */
    public function carregarPainelPorLoja(): array
    {
        $sql = "
            SELECT 
                l.id AS loja_id,
                l.nome AS loja,

                COALESCE(p.vencidas,0) + COALESCE(a.vencidas,0) AS vencidas,
                COALESCE(p.em_risco,0) + COALESCE(a.em_risco,0) AS em_risco,
                COALESCE(p.amanha,0) + COALESCE(a.amanha,0) AS amanha,
                COALESCE(p.depois_amanha,0) + COALESCE(a.depois_amanha,0) AS depois_amanha,
                COALESCE(p.validades_confirmadas,0) + COALESCE(a.validades_confirmadas,0) AS validades_confirmadas,
                COALESCE(p.validades_nao_confirmadas,0) + COALESCE(a.validades_nao_confirmadas,0) AS validades_nao_confirmadas

            FROM lojas l

            LEFT JOIN (" . $this->subqueryBaseProdutos() . ") p 
                ON p.loja_id = l.id

            LEFT JOIN (" . $this->subqueryAjustes() . ") a 
                ON a.loja_id = l.id

            ORDER BY l.nome
        ";

        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /* =====================================================
       BASE PURA (SEM AJUSTE)
    ===================================================== */
    public function carregarLojaBase(int $lojaId): array
    {
        $sql = "
            SELECT 
                SUM(CASE WHEN data_validade < CURDATE() THEN 1 ELSE 0 END) AS vencidas,
                SUM(CASE WHEN data_validade = CURDATE() THEN 1 ELSE 0 END) AS em_risco,
                SUM(CASE WHEN data_validade = DATE_ADD(CURDATE(), INTERVAL 1 DAY) THEN 1 ELSE 0 END) AS amanha,
                SUM(CASE WHEN data_validade = DATE_ADD(CURDATE(), INTERVAL 2 DAY) THEN 1 ELSE 0 END) AS depois_amanha,
                SUM(CASE WHEN situacao = 'confirmado' THEN 1 ELSE 0 END) AS validades_confirmadas,
                SUM(CASE WHEN situacao != 'confirmado' OR situacao IS NULL THEN 1 ELSE 0 END) AS validades_nao_confirmadas
            FROM pdv_produtos
            WHERE loja_id = ?
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$lojaId]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    public function carregarTendenciaSemanal()
{
    $semanaAtual = date('oW'); // ano + semana ISO
    $semanaAnterior = date('oW', strtotime('-1 week'));

    $sql = "
        SELECT loja_id, ano_semana, vencidas, em_risco
        FROM vw_painel_semanal
        WHERE ano_semana IN (:atual, :anterior)
    ";

    $stmt = $this->pdo->prepare($sql);
    $stmt->execute([
        'atual' => $semanaAtual,
        'anterior' => $semanaAnterior
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
}