-- Migració: Log d'accions dels professors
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
