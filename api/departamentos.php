<?php
require_once __DIR__ . '/conectApi.php';

json_out($conexionBD->query('SELECT * FROM departamentos ORDER BY departamento')->fetch_all(MYSQLI_ASSOC));
