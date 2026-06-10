<?php
// src/helpers/Auth.php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/Database.php';

class Auth {

    public static function start(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function login(array $user): void {
        self::start();
        session_regenerate_id(true);

        $_SESSION['user_id']    = $user['id'];
        $_SESSION['user_nom']   = $user['nom'] . ' ' . $user['cognoms'];
        $_SESSION['user_rol']   = $user['rol'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['dark_mode']  = (bool)($user['dark_mode'] ?? false);

        // Registrar login al log
        try {
            require_once __DIR__ . '/LogProfessors.php';
            LogProfessors::registrar($user['id'], 'login', 'Inici de sessió');
        } catch (\Throwable $e) {}
    }

    public static function logout(): void {
        self::start();
        session_unset();
        session_destroy();
    }

    public static function check(): bool {
        self::start();
        return isset($_SESSION['user_id']);
    }

    public static function requireLogin(): void {
        if (!self::check()) {
            header('Location: ' . BASE_URL . '/login.php');
            exit;
        }
        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > 7200) {
            self::logout();
            header('Location: ' . BASE_URL . '/login.php?timeout=1');
            exit;
        }
        $_SESSION['last_activity'] = time();
    }

    public static function requireAdmin(): void {
        self::requireLogin();
        if ($_SESSION['user_rol'] !== 'admin') {
            header('Location: ' . BASE_URL . '/index.php?error=no_permisos');
            exit;
        }
    }

    public static function id(): ?int {
        return $_SESSION['user_id'] ?? null;
    }

    public static function rol(): ?string {
        return $_SESSION['user_rol'] ?? null;
    }

    public static function nom(): string {
        return $_SESSION['user_nom'] ?? '';
    }

    public static function csrfToken(): string {
        self::start();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function csrfField(): string {
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(self::csrfToken(), ENT_QUOTES) . '">';
    }

    public static function csrfCheck(): void {
        self::start();
        $token = trim($_POST['csrf_token'] ?? '');
        if (empty($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            http_response_code(403);
            die('Petició no vàlida. Torna enrere i reintenta l\'acció.');
        }
    }

    public static function canAccessAlumne(int $alumne_id): bool {
        if (self::rol() === 'admin') return true;

        // Accés directe: el professor és tutor o assignat a la classe
        $row = Database::fetchOne(
            "SELECT 1
             FROM alumnes a
             LEFT JOIN professor_classe pc ON pc.classe_id = a.classe_id
             LEFT JOIN classes cl ON cl.id = a.classe_id
             WHERE a.id = ?
               AND (pc.professor_id = ? OR cl.tutor_id = ?)",
            [$alumne_id, self::id(), self::id()]
        );
        if ($row) return true;

        // Accés per substitució activa: sóc substitut del tutor d'aquest alumne
        $sub = Database::fetchOne(
            "SELECT 1
             FROM substitucions s
             JOIN classes cl ON cl.tutor_id = s.tutor_id
             JOIN alumnes a  ON a.classe_id = cl.id
             WHERE a.id = ?
               AND s.substitut_id = ?
               AND s.activa = 1
               AND s.data_inici <= CURDATE()
               AND (s.data_fi IS NULL OR s.data_fi >= CURDATE())",
            [$alumne_id, self::id()]
        );
        return (bool)$sub;
    }

    /**
     * Retorna true si l'usuari actual és substitut actiu d'algun tutor.
     * Útil per mostrar avisos a la UI.
     */
    public static function esSubstitutActiu(): bool {
        if (!self::id()) return false;
        $row = Database::fetchOne(
            "SELECT 1 FROM substitucions
             WHERE substitut_id = ? AND activa = 1
               AND data_inici <= CURDATE()
               AND (data_fi IS NULL OR data_fi >= CURDATE())",
            [self::id()]
        );
        return (bool)$row;
    }

    public static function requireAccessToAlumne(int $alumne_id): void {
        if (!self::canAccessAlumne($alumne_id)) {
            header('Location: ' . BASE_URL . '/index.php?error=no_permisos');
            exit;
        }
    }
}
