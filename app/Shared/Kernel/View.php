<?php
declare(strict_types=1);
namespace App\Shared\Kernel;
final class View { public static function e(mixed $v): string{return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');} public static function render(string $title,string $content): void {require dirname(__DIR__,2).'/Views/layouts/main.php';} }
