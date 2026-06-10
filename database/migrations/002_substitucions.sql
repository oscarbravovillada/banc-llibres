-- Migració: Substitucions temporals de professor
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
