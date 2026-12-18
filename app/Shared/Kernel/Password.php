<?php
declare(strict_types=1);
namespace App\Shared\Kernel;
final class Password {public static function hash(string $password): string {$algo=in_array('argon2id',password_algos(),true)?PASSWORD_ARGON2ID:PASSWORD_BCRYPT;return password_hash($password,$algo);} }
