<?php
/**
 * Utilidades para generar campos de formulario y listas de opciones
 * compartidas por workus.php (registro) y adminModels.php (edición).
 */

const OPCIONES_MODELO = [
  'sexo'          => ['Mujer' => 'Mujer', 'Hombre' => 'Hombre'],
  'documentType'  => ['CC' => 'Cédula de ciudadanía', 'CE' => 'Cédula de extranjería', 'P01' => 'Pasaporte', 'PEP' => 'Permiso especial de permanencia', 'NIT' => 'NIT'],
  'colorPiel'     => ['Caucasica' => 'Caucásica', 'Trigueña' => 'Trigueña', 'Morena' => 'Morena', 'Afro' => 'Afro'],
  'contextura'    => ['Delgada' => 'Delgada', 'Atletica' => 'Atlética', 'Curvilinea' => 'Curvilínea', 'Gordita' => 'Gordita'],
  'tipoBusto'     => ['Natural' => 'Natural', 'Implantes' => 'Con implantes'],
  'colorCabello'  => ['Negro' => 'Negro', 'Castaño' => 'Castaño', 'Rubio' => 'Rubio', 'Rojo' => 'Rojo', 'Otros' => 'Otros'],
  'largoCabello'  => ['Largo' => 'Largo', 'Corto' => 'Corto', 'Medio' => 'Medio'],
  'formaCabello'  => ['Liso' => 'Liso', 'Ondulado' => 'Ondulado', 'Crespo' => 'Crespo'],
  'colorOjos'     => ['Negros' => 'Negros', 'Cafes' => 'Cafés', 'Miel' => 'Miel', 'Azules' => 'Azules', 'Verdes' => 'Verdes'],
  'velloPubico'   => ['Depilado' => 'Depilado', 'Corto' => 'Corto', 'Sin depilar' => 'Sin depilar'],
  'tatuajes'      => ['Sin Tatuajes' => 'Sin tatuajes', 'Pocos Tatuajes' => 'Pocos tatuajes', 'Muchos Tatuajes' => 'Muchos tatuajes'],
  'perforaciones' => ['No' => 'Sin perforaciones', 'Si' => 'Con perforaciones'],
];

const SERVICIOS_MODELO = [
  'besos' => 'Besos', 'anal' => 'Sexo anal', 'posicion' => '¿Permite oral vaginal?',
  'cif' => 'Corrida en la cara (CIF)', 'cim' => 'Corrida en boca (CIM)', 'handjob' => 'Estimulación manual',
  'groupSex' => 'Sexo en grupo', 'masaje' => 'Masaje erótico', 'striptease' => 'Striptease',
  'garganta' => 'Garganta profunda', 'oralNatural' => 'Oral natural', 'atencionMujeres' => 'Atención a mujeres',
  'atencionParejas' => 'Atención a parejas', 'besoNegro' => 'Beso negro',
];

/** Select con opción vacía. $label puede contener HTML de confianza (p. ej. el asterisco). */
function select_field($id, $label, array $options, $col = 'col-md-6 col-lg-3')
{
  echo '<div class="' . $col . '"><label for="' . e($id) . '" class="form-label">' . $label . '</label>';
  echo '<select class="form-select" id="' . e($id) . '"><option value="" selected>' . te('Seleccione una') . '</option>';
  // El valor se guarda siempre en español; solo se traduce el texto visible
  foreach ($options as $value => $text) {
    echo '<option value="' . e($value) . '">' . te($text) . '</option>';
  }
  echo '</select></div>';
}

/** Input de texto. $extra son atributos HTML adicionales de confianza. */
function text_field($id, $label, $col = 'col-md-6 col-lg-3', $type = 'text', $extra = '')
{
  echo '<div class="' . $col . '"><label for="' . e($id) . '" class="form-label">' . $label . '</label>';
  echo '<input type="' . e($type) . '" class="form-control" id="' . e($id) . '" ' . $extra . '></div>';
}

/**
 * Zona para subir fotos y videos con sus miniaturas (la maneja assets/js/galeriaMedia.js).
 * Se usa en el registro (workus.php) y en el panel (adminModels.php).
 */
function media_uploader($id)
{
  $limites = [
    'maxFotos'  => MAX_FOTOS_MODELO,
    'maxVideos' => MAX_VIDEOS_MODELO,
    'maxFoto'   => MAX_UPLOAD_SIZE,
    'maxVideo'  => MAX_VIDEO_SIZE,
  ];
  $accept = implode(',', array_merge(array_keys(ALLOWED_IMAGE_MIME), array_keys(ALLOWED_VIDEO_MIME), ['.mov']));
  $fid = e($id . 'Archivos');
  ?>
  <div class="media-uploader" id="<?= e($id) ?>">
    <label class="dropzone d-block" for="<?= $fid ?>">
      <i class="bi bi-cloud-arrow-up"></i>
      <p class="mb-1 mt-2 fw-medium"><?= te('Arrastra tus fotos y videos aquí o haz clic para elegirlos') ?></p>
      <p class="small text-muted-soft mb-0"><?= te('Hasta {fotos} fotos (JPG, PNG, GIF o WEBP, máx. 5 MB) y {videos} videos (MP4, WEBM o MOV, máx. 50 MB)', ['{fotos}' => MAX_FOTOS_MODELO, '{videos}' => MAX_VIDEOS_MODELO]) ?></p>
      <input type="file" id="<?= $fid ?>" accept="<?= e($accept) ?>" multiple>
    </label>
    <p class="small text-muted-soft mt-2 mb-0" data-contador></p>
    <h3 class="media-list-title d-none" data-titulo="fotos"><i class="bi bi-images"></i><?= te('Fotos') ?> <small><?= te('(la primera es la portada; usa la estrella para cambiarla)') ?></small></h3>
    <ul class="media-grid" data-lista="fotos"></ul>
    <h3 class="media-list-title d-none" data-titulo="videos"><i class="bi bi-camera-video"></i><?= te('Videos') ?></h3>
    <ul class="media-grid" data-lista="videos"></ul>
  </div>
  <script nonce="<?= e(csp_nonce()) ?>">window.MEDIA_LIMITS = <?= json_encode($limites) ?>;</script>
  <?php
}

/** Cuadrícula de interruptores Sí/No para los servicios. */
function service_switches($prefix = '')
{
  echo '<div class="switch-grid">';
  foreach (SERVICIOS_MODELO as $id => $label) {
    $fid = e($prefix . $id);
    echo '<label class="form-check form-switch switch-tile" for="' . $fid . '">';
    echo '<input class="form-check-input" type="checkbox" role="switch" id="' . $fid . '" value="Si">';
    echo '<span class="form-check-label">' . te($label) . '</span></label>';
  }
  echo '</div>';
}
