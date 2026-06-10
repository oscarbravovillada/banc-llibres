<?php
// src/helpers/LogProfessors.php
// Registra accions dels professors a la taula log_professors

class LogProfessors {

    /**
     * Registra una acció al log.
     *
     * @param int|null    $usuari_id  ID de l'usuari que fa l'acció (null = sistema)
     * @param string      $accio      Codi d'acció (ex: 'prestec_creat', 'devolucio', etc.)
     * @param string|null $detalls    Detalls addicionals en text lliure
     */
    public static function registrar(?int $usuari_id, string $accio, ?string $detalls = null): void {
        if (!$usuari_id) return;

        try {
            $ip  = self::getIp();
            $url = $_SERVER['REQUEST_URI'] ?? null;

            Database::execute(
                "INSERT INTO log_professors (usuari_id, accio, detalls, ip, url)
                 VALUES (?, ?, ?, ?, ?)",
                [$usuari_id, $accio, $detalls, $ip, $url]
            );
        } catch (\Throwable $e) {
            // El log no ha de bloquejar cap operació
            error_log('[LogProfessors] Error: ' . $e->getMessage());
        }
    }

    /**
     * Registra automàticament l'usuari actual de sessió.
     */
    public static function log(string $accio, ?string $detalls = null): void {
        self::registrar(Auth::id(), $accio, $detalls);
    }

    private static function getIp(): string {
        foreach (['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $k) {
            if (!empty($_SERVER[$k])) {
                return trim(explode(',', $_SERVER[$k])[0]);
            }
        }
        return '0.0.0.0';
    }
}
