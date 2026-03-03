<?php

class AlertaService
{
    /**
     * Registra alerta simples (log)
     * Futuramente pode virar envio de e-mail
     */
    public function enviar($loja, $qtdVencidas)
    {
        // Se não tiver vencidos, não faz nada
        if ($qtdVencidas <= 0) {
            return;
        }

        $mensagem = sprintf(
            "[%s] ALERTA: Loja %s possui %d itens vencidos.\n",
            date('Y-m-d H:i:s'),
            $loja,
            $qtdVencidas
        );

        // Diretório de log
        $diretorio = __DIR__ . '/../../storage/logs';

        // Cria diretório se não existir
        if (!is_dir($diretorio)) {
            mkdir($diretorio, 0777, true);
        }

        // Arquivo de log
        $arquivo = $diretorio . '/alertas.log';

        // Grava log
        file_put_contents($arquivo, $mensagem, FILE_APPEND);
    }
}
