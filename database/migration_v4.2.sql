-- ============================================================
-- Migració v4.2 — Simplificació BD + noves funcionalitats
-- ============================================================
-- Executa sobre una BD ja a v4.1:
--   mysql -u root -p banc_llibres < migration_v4.2.sql
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

-- 1. Afegir en_transit a exemplars
ALTER TABLE `exemplars`
  MODIFY COLUMN `estat` enum('nou','bo','deteriorat','perdut','en_transit') NOT NULL DEFAULT 'nou';

-- 2. Unificar extraviu → perdut en incidencies
ALTER TABLE `incidencies`
  MODIFY COLUMN `tipus` enum('perdut','deteriorament_greu','altre') NOT NULL;

UPDATE `incidencies` SET tipus = 'perdut' WHERE tipus = 'extraviu';
UPDATE `incidencies` SET tipus = 'perdut' WHERE tipus = 'perdua';

-- 3. Afegir alumne_id + exemplar_id a log_professors (per absorbir historial)
ALTER TABLE `log_professors`
  ADD COLUMN IF NOT EXISTS `alumne_id`   int(10) unsigned DEFAULT NULL AFTER `usuari_id`,
  ADD COLUMN IF NOT EXISTS `exemplar_id` int(10) unsigned DEFAULT NULL AFTER `alumne_id`;

-- Migrar dades de historial a log_professors
INSERT INTO `log_professors` (usuari_id, alumne_id, exemplar_id, accio, detalls, creat_at)
  SELECT usuari_id, alumne_id, exemplar_id, accio, detalls, creat_at FROM `historial`;

-- 4. Eliminar taules mortes
DROP TABLE IF EXISTS `historial`;
DROP TABLE IF EXISTS `documents`;
DROP TABLE IF EXISTS `enviaments_correu`;

-- 5. Eliminar columna duplicada estat_prestec
ALTER TABLE `prestecs` DROP COLUMN IF EXISTS `estat_prestec`;

-- 6. Afegir email_enviat i email_resultat a albarans (substitueix enviaments_correu)
ALTER TABLE `albarans`
  ADD COLUMN IF NOT EXISTS `email_enviat`   tinyint(1)   NOT NULL DEFAULT 0 AFTER `data`,
  ADD COLUMN IF NOT EXISTS `email_resultat` varchar(10)  DEFAULT NULL AFTER `email_enviat`,
  ADD COLUMN IF NOT EXISTS `email_dest`     varchar(150) DEFAULT NULL AFTER `email_resultat`;

SET FOREIGN_KEY_CHECKS = 1;

SELECT 'Migració v4.2 completada.' AS resultat;
