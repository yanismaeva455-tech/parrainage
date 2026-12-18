<?php
declare(strict_types=1);
namespace App\Shared\Kernel;
use PDO;
final class Database {
 private static ?PDO $pdo=null;
 public static function connection(): PDO {
  if(self::$pdo===null){$c=require dirname(__DIR__,3).'/config/config.php';$d=$c['db'];$dsn="mysql:host={$d['host']};dbname={$d['name']};charset={$d['charset']}";self::$pdo=new PDO($dsn,$d['user'],$d['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);}
  return self::$pdo;
 }
}
