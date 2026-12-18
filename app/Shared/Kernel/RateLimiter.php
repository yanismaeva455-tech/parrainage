<?php
declare(strict_types=1);
namespace App\Shared\Kernel;
final class RateLimiter {
 public static function allow(string $action,int $limit=8,int $windowSeconds=900): bool {$pdo=Database::connection();$key=hash('sha256',(string)($_SERVER['REMOTE_ADDR']??'unknown'));$since=date('Y-m-d H:i:s',time()-$windowSeconds);$del=$pdo->prepare('DELETE FROM tentatives_limitation WHERE created_at < ?');$del->execute([$since]);$q=$pdo->prepare('SELECT COUNT(*) FROM tentatives_limitation WHERE cle_hash=? AND action=? AND created_at>=?');$q->execute([$key,$action,$since]);if((int)$q->fetchColumn()>=$limit)return false;$i=$pdo->prepare('INSERT INTO tentatives_limitation(cle_hash,action) VALUES(?,?)');$i->execute([$key,$action]);return true;}
}
