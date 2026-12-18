<?php
declare(strict_types=1);
namespace App\Students;
use App\Shared\Kernel\Database;
use App\Shared\Kernel\EventBus;
final class StudentService {
 public static function register(array $data): int {
  $id=trim((string)($data['id_permanent']??'')); $nom=trim((string)($data['nom']??'')); $prenom=trim((string)($data['prenom']??''));
  $telephone=trim((string)($data['telephone']??'')); $email=trim((string)($data['email']??'')); $password=(string)($data['password']??'');
  $filiere=(int)($data['id_filiere']??0); $niveau=(string)($data['niveau']??''); $interests=$data['centres_interet']??[];
  if($id===''||mb_strlen($id)>50||$nom===''||mb_strlen($nom)>100||$prenom===''||mb_strlen($prenom)>120||mb_strlen($telephone)>30||($telephone===''&&$email==='')||($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL))||mb_strlen($email)>190||strlen($password)<10||$filiere<1||!in_array($niveau,['L1','L2'],true)||!is_array($interests)) throw new \InvalidArgumentException('Les informations fournies sont invalides.');
  $pdo=Database::connection(); $check=$pdo->prepare('SELECT COUNT(*) FROM filieres WHERE id_filiere=?');$check->execute([$filiere]);if(!$check->fetchColumn())throw new \InvalidArgumentException('La filière sélectionnée est invalide.');
  $active=$pdo->query('SELECT id_annee FROM annees_academiques WHERE est_active=1 LIMIT 1')->fetchColumn();if(!$active)throw new \RuntimeException('Aucune campagne active.');
  $pdo->beginTransaction();try{
   $stmt=$pdo->prepare("INSERT INTO etudiants(id_permanent,id_annee,id_filiere,nom,prenom,email,telephone,niveau,mot_de_passe_hash,statut_activation) VALUES(?,?,?,?,?,?,?,?,?, 'actif')");
   $stmt->execute([$id,(int)$active,$filiere,$nom,$prenom,$email?:null,$telephone?:null,$niveau,password_hash($password,PASSWORD_DEFAULT)]);$studentId=(int)$pdo->lastInsertId();
   self::syncInterests($pdo,$studentId,$interests);
   EventBus::dispatch('EtudiantInscrit',(int)$active,'public',null,['id_etudiant'=>$studentId,'niveau'=>$niveau]);$pdo->commit();return $studentId;
  }catch(\Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
 }
 public static function syncInterests(\PDO $pdo,int $studentId,array $interests): void {
  if(!$interests)return;
  $find=$pdo->prepare('SELECT id_centre FROM centres_interet WHERE LOWER(libelle)=LOWER(?)');
  $insert=$pdo->prepare('INSERT IGNORE INTO etudiant_centres_interet(id_etudiant,id_centre) VALUES(?,?)');
  foreach(array_unique(array_filter(array_map(static fn($v)=>trim((string)$v),$interests))) as $interest){if($interest===''||mb_strlen($interest)>80)continue;$find->execute([$interest]);$cid=$find->fetchColumn();if(!$cid){$add=$pdo->prepare('INSERT INTO centres_interet(libelle) VALUES(?)');$add->execute([$interest]);$cid=$pdo->lastInsertId();}$insert->execute([$studentId,(int)$cid]);}
 }
}
