<?php
/**
 * Migración única: cifra los números de documento que aún estén en texto plano.
 * Uso (solo línea de comandos):  php sql/cifrar_documentos.php
 * Requisito previo (como root):  ALTER TABLE modelos MODIFY document VARCHAR(255) NOT NULL;
 * Es seguro ejecutarlo varias veces: ignora los que ya están cifrados.
 */
if (PHP_SAPI !== 'cli') {
  http_response_code(404);
  exit();
}
require __DIR__ . '/../config/app.php';

$db = db();
$filas = $db->query("SELECT idModel, document FROM modelos WHERE document <> '' AND document NOT LIKE 'enc1:%'")->fetch_all(MYSQLI_ASSOC);
$stmt = $db->prepare('UPDATE modelos SET document = ? WHERE idModel = ?');

$db->begin_transaction();
foreach ($filas as $f) {
  $cifrado = encrypt_field($f['document']);
  if (decrypt_field($cifrado) !== $f['document']) { // comprobación antes de sobrescribir
    $db->rollback();
    exit("Error de verificación en idModel {$f['idModel']}. No se cambió nada.\n");
  }
  $id = (int) $f['idModel'];
  $stmt->bind_param('si', $cifrado, $id);
  $stmt->execute();
}
$db->commit();
echo 'Documentos cifrados: ' . count($filas) . PHP_EOL;
