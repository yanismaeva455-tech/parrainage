<?php
declare(strict_types=1);
namespace App\Shared\Kernel;
final class Session {
    public static function start(): void {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
            $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/'));
            if (preg_match('~^(.*?/public/admin/)~', $script, $m)) { session_name('PAR_ADMIN'); $cookiePath=$m[1]; }
            elseif (preg_match('~^(.*?/public/organisateur/)~', $script, $m)) { session_name('PAR_ORG'); $cookiePath=$m[1]; }
            elseif (preg_match('~^(.*?/public/)~', $script, $m)) { session_name('PAR_STUDENT'); $cookiePath=$m[1]; }
            else { session_name('PAR_STUDENT'); $cookiePath='/'; }
            session_set_cookie_params(['lifetime'=>0,'path'=>$cookiePath,'secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']);
            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');
            session_start();
        }
        $now = time();
        $config = require dirname(__DIR__, 3) . '/config/config.php';
        $lifetime = (int)($config['app']['session_lifetime'] ?? 1800);
        if (isset($_SESSION['last_activity']) && $now - (int)$_SESSION['last_activity'] > $lifetime) {
            self::destroy();
            session_start();
        }
        $_SESSION['last_activity'] = $now;
    }
    public static function destroy(): void {
        if (session_status() !== PHP_SESSION_ACTIVE) return;
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', ['expires'=>time()-42000,'path'=>$p['path'],'domain'=>$p['domain'],'secure'=>$p['secure'],'httponly'=>$p['httponly'],'samesite'=>'Lax']);
        }
        session_destroy();
    }
}
