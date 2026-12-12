-- Migración 2026-12-11: hasta 12 fotos y 3 videos por modelo.
-- Ejecutar ANTES de subir el código nuevo (o usar sql/migrar_bd.php, que lo hace solo si falta).

USE divinas;

ALTER TABLE modelos
  ADD COLUMN imagen10 VARCHAR(256) NOT NULL DEFAULT '' AFTER imagen9,
  ADD COLUMN imagen11 VARCHAR(256) NOT NULL DEFAULT '' AFTER imagen10,
  ADD COLUMN video0   VARCHAR(256) NOT NULL DEFAULT '' AFTER imagen11,
  ADD COLUMN video1   VARCHAR(256) NOT NULL DEFAULT '' AFTER video0,
  ADD COLUMN video2   VARCHAR(256) NOT NULL DEFAULT '' AFTER video1;
