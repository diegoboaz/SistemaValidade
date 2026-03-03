<?php
require_once __DIR__ . '/../app/Config/database.php';

$lojas = $pdo->query("SELECT id, nome FROM lojas ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
?>

<h2>Importação de Produtos</h2>

<form action="processar_importacao.php" method="POST" enctype="multipart/form-data">

    <label>Selecione a Loja</label>
    <select name="loja_id" required>
        <option value="">Selecione...</option>
        <?php foreach ($lojas as $loja): ?>
            <option value="<?= $loja['id'] ?>">
                <?= htmlspecialchars($loja['nome']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label>Arquivo CSV</label>
    <input type="file" name="arquivo_csv" required>

    <button type="submit">Importar</button>

</form>