<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$configFile = $root . '/config/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('Configuration absente. Copiez config/config.example.php vers config/config.php puis configurez MySQL.');
}
// Composer reste prioritaire ; un autoloader PSR-4 minimal permet aussi le démarrage sans vendor/.
$autoload = $root . '/vendor/autoload.php';
if (is_file($autoload)) {
    require $autoload;
} else {
    spl_autoload_register(static function (string $class) use ($root): void {
        $prefix = 'App\\';
        if (strncmp($class, $prefix, strlen($prefix)) !== 0) return;
        $file = $root . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) require $file;
    });
}
date_default_timezone_set('Africa/Abidjan');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; form-action 'self'; frame-ancestors 'none'");
require_once $root . '/app/Shared/Kernel/Session.php';
\App\Shared\Kernel\Session::start();
