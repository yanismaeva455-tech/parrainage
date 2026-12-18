<?php
declare(strict_types=1);
namespace App\Auth;
use App\Shared\Kernel\Database;
use App\Shared\Kernel\Session;
use App\Shared\Kernel\RateLimiter;
final class AuthService {
    public static function login(string $email, string $password, string $expectedRole): bool {
        if (!in_array($expectedRole, ['super_admin','organisateur'], true)) return false;
        if (!RateLimiter::allow('login_' . $expectedRole, 8, 900)) return false;
        $q = Database::connection()->prepare('SELECT id_admin,email,nom,prenom,role,id_filiere,mot_de_passe_hash,actif FROM administrateurs WHERE email=? LIMIT 1');
        $q->execute([mb_strtolower(trim($email))]);
        $user = $q->fetch();
        if (!$user || !(int)$user['actif'] || $user['role'] !== $expectedRole || !password_verify($password, $user['mot_de_passe_hash'])) return false;
        Session::start();
        session_regenerate_id(true);
        unset($user['mot_de_passe_hash']);
        $_SESSION['admin'] = $user;
        $_SESSION['last_activity'] = time();
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        return true;
    }
}
