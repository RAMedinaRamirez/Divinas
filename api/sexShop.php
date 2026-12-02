<?php
require_once __DIR__ . '/conectApi.php';

// Las imágenes se guardan en view/assets/images/sexShop y en la BD solo el nombre del archivo

if (isset($_GET['consultar'])) {
  $id = (int) $_GET['consultar'];
  $stmt = $conexionBD->prepare('SELECT * FROM sexshop WHERE idProducto = ?');
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $row = $stmt->get_result()->fetch_assoc();
  $row ? json_out($row) : json_out(['success' => 0, 'error' => t('Producto no encontrado')], 404);
}

function read_product()
{
  $d = [
    'producto'    => str_field($_POST, 'producto', 120),
    'precio'      => (int) round((float) str_replace(',', '.', str_field($_POST, 'precio', 20))), // pesos enteros (columna INT)
    'descripcion' => str_field($_POST, 'descripcion', 2000),
    'inventario'  => max(0, (int) str_field($_POST, 'inventario', 10)),
    'categoria'   => str_field($_POST, 'categoria', 60),
    'etiquetas'   => str_field($_POST, 'etiquetas', 255),
    // Versión en inglés (opcional)
    'producto_en'    => str_field($_POST, 'producto_en', 120),
    'descripcion_en' => str_field($_POST, 'descripcion_en', 2000),
  ];
  if ($d['producto'] === '' || $d['precio'] <= 0) {
    json_out(['success' => 0, 'error' => t('Nombre y precio mayor que cero son obligatorios')], 422);
  }
  return $d;
}

function read_product_image($required)
{
  if (empty($_FILES['imagen']) || $_FILES['imagen']['error'] === UPLOAD_ERR_NO_FILE) {
    if ($required) {
      json_out(['success' => 0, 'error' => t('La imagen es obligatoria')], 422);
    }
    return null;
  }
  try {
    return save_uploaded_image($_FILES['imagen'], 'sexShop');
  } catch (RuntimeException $e) {
    json_out(['success' => 0, 'error' => $e->getMessage()], 422);
  }
}

if (isset($_GET['insertar'])) {
  require_post();
  require_admin_api();
  $d = read_product();
  $img = read_product_image(true);
  $stmt = $conexionBD->prepare('INSERT INTO sexshop (producto, precio, descripcion, inventario, imagenProducto, categoria, etiquetas, producto_en, descripcion_en) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
  $stmt->bind_param('sisisssss', $d['producto'], $d['precio'], $d['descripcion'], $d['inventario'], $img, $d['categoria'], $d['etiquetas'], $d['producto_en'], $d['descripcion_en']);
  $stmt->execute();
  json_out(['success' => 1]);
}

if (isset($_GET['actualizar'])) {
  require_post();
  require_admin_api();
  $id = (int) $_GET['actualizar'];
  $d = read_product();
  $img = read_product_image(false);
  if ($img !== null) {
    $stmt = $conexionBD->prepare('UPDATE sexshop SET producto = ?, precio = ?, descripcion = ?, inventario = ?, imagenProducto = ?, categoria = ?, etiquetas = ?, producto_en = ?, descripcion_en = ? WHERE idProducto = ?');
    $stmt->bind_param('sisisssssi', $d['producto'], $d['precio'], $d['descripcion'], $d['inventario'], $img, $d['categoria'], $d['etiquetas'], $d['producto_en'], $d['descripcion_en'], $id);
  } else {
    $stmt = $conexionBD->prepare('UPDATE sexshop SET producto = ?, precio = ?, descripcion = ?, inventario = ?, categoria = ?, etiquetas = ?, producto_en = ?, descripcion_en = ? WHERE idProducto = ?');
    $stmt->bind_param('sisissssi', $d['producto'], $d['precio'], $d['descripcion'], $d['inventario'], $d['categoria'], $d['etiquetas'], $d['producto_en'], $d['descripcion_en'], $id);
  }
  $stmt->execute();
  json_out(['success' => 1]);
}

if (isset($_GET['borrar'])) {
  require_post();
  require_admin_api();
  $id = (int) $_GET['borrar'];
  $stmt = $conexionBD->prepare('DELETE FROM sexshop WHERE idProducto = ?');
  $stmt->bind_param('i', $id);
  $stmt->execute();
  json_out(['success' => 1]);
}

$rows = $conexionBD->query('SELECT * FROM sexshop ORDER BY idProducto DESC')->fetch_all(MYSQLI_ASSOC);
json_out($rows);
