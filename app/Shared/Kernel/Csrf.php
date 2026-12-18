<?php
declare(strict_types=1);
namespace App\Shared\Kernel;
final class Csrf {
    public static function token(): string {
        Session::start();
        if (empty($_SESSION['_csrf']) || !is_string($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        return $_SESSION['_csrf'];
    }
    public static function verify(): void {
        Session::start();
        $value = $_POST['_csrf'] ?? '';
        if (!is_string($value) || empty($_SESSION['_csrf']) || !hash_equals($_SESSION['_csrf'], $value)) {
            http_response_code(419); exit('Jeton CSRF invalide. Rechargez la page.');
        }
    }
}
