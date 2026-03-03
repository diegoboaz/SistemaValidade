<?php
require_once __DIR__ . '/../app/Config/database.php';

if (isset($_FILES['arquivo'])) {

    $arquivo = $_FILES['arquivo']['tmp_name'];
    $handle = fopen($arquivo, "r");

    while (($data = fgetcsv($handle, 1000, ";")) !== FALSE) {

        $stmt = $pdo->prepare("
            INSERT INTO produtos (loja, produto, data_validade)
            VALUES (?, ?, ?)
        ");

        $stmt->execute([
            $data[0],
            $data[1],
            date('Y-m-d', strtotime($data[2]))
        ]);
    }

    fclose($handle);
}

header("Location: painel.php");
exit;