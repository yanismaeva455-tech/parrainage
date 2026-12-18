<?php
declare(strict_types=1);
namespace App\Shared\Kernel;
final class AuthGuard {
    public static function requireRole(string $role): array {
        Session::start();
        $user = $_SESSION['admin'] ?? null;
        if (!$user) {
            $login = $role === 'super_admin' ? 'admin/login.php' : 'organisateur/login.php';
            header('Location: ' . self::baseUrl() . '/' . $login); exit;
        }
        if (($user['role'] ?? null) !== $role) { http_response_code(403); exit('403 — Accès interdit : espace réservé à un autre rôle.'); }
        return $user;
    }
    public static function requireFiliereScope(array $user, ?int $requested = null): int {
        if (($user['role'] ?? '') !== 'organisateur' || empty($user['id_filiere'])) { http_response_code(403); exit('403 — Périmètre invalide.'); }
        $filiere = (int)$user['id_filiere'];
        if ($requested !== null && $requested !== $filiere) { http_response_code(403); exit('403 — Accès à une autre filière interdit.'); }
        return $filiere;
    }
    private static function baseUrl(): string {
        $config = require dirname(__DIR__, 3) . '/config/config.php';
        return rtrim((string)($config['app']['base_url'] ?? '/parrainage-universitaire/public'), '/');
    }
}
