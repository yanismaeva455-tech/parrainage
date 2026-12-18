<?php
declare(strict_types=1);
namespace App\Shared\Kernel;
final class EventBus { public static function dispatch(string $name,?int $year,string $actorType,?int $actorId,array $meta=[]): void {$q=Database::connection()->prepare('INSERT INTO journal_evenements(nom_evenement,id_annee,acteur_type,acteur_id,meta_json) VALUES(?,?,?,?,?)');$q->execute([$name,$year,$actorType,$actorId,json_encode($meta,JSON_THROW_ON_ERROR)]);} }
