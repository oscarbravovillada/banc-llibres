-- Migració: Token de reset de contrasenya
ALTER TABLE `usuaris`
  ADD COLUMN IF NOT EXISTS `reset_token`      varchar(64)  DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `reset_token_exp`  datetime     DEFAULT NULL;
