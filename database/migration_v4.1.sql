-- ============================================================
-- Banc de Llibres — Migració v4.0 → v4.1
-- ============================================================
-- Executa aquest script en instal·lacions existents (v4.0)
-- per afegir les noves funcionalitats:
--   1. Reset de contrasenya per email
--   2. Substitucions de tutors
--   3. Log d'activitat de professors
--
-- Ús:
--   mysql -u root -p banc_llibres < migration_v4.1.sql
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

-- 1. Camps per al reset de contrasenya
ALTER TABLE `usuaris`
  ADD COLUMN IF NOT EXISTS `reset_token`      varchar(64)  DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `reset_token_exp`  datetime     DEFAULT NULL;

-- 2. Taula de substitucions
CREATE TABLE IF NOT EXISTS `substitucions` (
  `id`             int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tutor_id`       int(10) unsigned NOT NULL COMMENT 'Professor titular absent',
  `substitut_id`   int(10) unsigned NOT NULL COMMENT 'Professor que fa la cobertura',
  `data_inici`     date NOT NULL,
  `data_fi`        date DEFAULT NULL COMMENT 'NULL = indefinit fins que es tanqui',
  `motiu`          varchar(255) DEFAULT NULL,
  `activa`         tinyint(1) NOT NULL DEFAULT 1,
  `creada_per`     int(10) unsigned DEFAULT NULL,
  `creat_at`       timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tutor_id`     (`tutor_id`),
  KEY `substitut_id` (`substitut_id`),
  KEY `creada_per`   (`creada_per`),
  CONSTRAINT `sub_ibfk_1` FOREIGN KEY (`tutor_id`)     REFERENCES `usuaris` (`id`),
  CONSTRAINT `sub_ibfk_2` FOREIGN KEY (`substitut_id`) REFERENCES `usuaris` (`id`),
  CONSTRAINT `sub_ibfk_3` FOREIGN KEY (`creada_per`)   REFERENCES `usuaris` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 3. Log d'accions dels professors
CREATE TABLE IF NOT EXISTS `log_professors` (
  `id`          int(10) unsigned NOT NULL AUTO_INCREMENT,
  `usuari_id`   int(10) unsigned NOT NULL,
  `accio`       varchar(120) NOT NULL,
  `detalls`     text DEFAULT NULL,
  `ip`          varchar(45) DEFAULT NULL,
  `url`         varchar(255) DEFAULT NULL,
  `creat_at`    timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `usuari_id` (`usuari_id`),
  KEY `creat_at`  (`creat_at`),
  CONSTRAINT `log_ibfk_1` FOREIGN KEY (`usuari_id`) REFERENCES `usuaris` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET FOREIGN_KEY_CHECKS = 1;

SELECT 'Migració v4.1 completada correctament.' AS resultat;
