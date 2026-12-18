<?php
declare(strict_types=1);
namespace App\Students;
use App\Shared\Kernel\Database;
use App\Shared\Kernel\EventBus;
final class ActivationService {
 public static function issue(int $studentId,int $year,?int $filiere,string $actorType,int $actorId): string {
  $pdo=Database::connection();$sql="SELECT id_etudiant,id_annee FROM etudiants WHERE id_etudiant=? AND id_annee=? AND statut_activation IN('a_verifier','en_attente_code')";$args=[$studentId,$year];if($filiere!==null){$sql.=' AND id_filiere=?';$args[]=$filiere;}$q=$pdo->prepare($sql);$q->execute($args);if(!$q->fetch())throw new \RuntimeException('Étudiant introuvable ou déjà activé.');
  $code=strtoupper(bin2hex(random_bytes(4)));$pdo->beginTransaction();try{$q=$pdo->prepare("UPDATE etudiants SET statut_activation='en_attente_code',code_activation_hash=?,code_expiration=DATE_ADD(NOW(),INTERVAL 24 HOUR),activation_validateur_id=?,activation_demande_at=NOW() WHERE id_etudiant=?");$q->execute([password_hash($code,PASSWORD_DEFAULT),$actorId,$studentId]);
  EventBus::dispatch('CodeActivationEmis',$year,$actorType,$actorId,['id_etudiant'=>$studentId]);$pdo->commit();return $code;}catch(\Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
 }
 public static function activate(array $d): void {
  $id=trim((string)($d['id_permanent']??''));$nom=trim((string)($d['nom']??''));$prenom=trim((string)($d['prenom']??''));$contact=trim((string)($d['contact']??''));$code=strtoupper(trim((string)($d['code']??'')));$password=(string)($d['password']??'');
  if($id===''||$nom===''||$prenom===''||$code===''||strlen($password)<10)throw new \InvalidArgumentException('Tous les champs sont obligatoires. Le mot de passe doit contenir au moins 10 caractères.');
  $pdo=Database::connection();$q=$pdo->prepare("SELECT * FROM etudiants WHERE id_permanent=? AND LOWER(nom)=LOWER(?) AND LOWER(prenom)=LOWER(?) AND ((?<>'' AND email=?) OR (?<>'' AND telephone=?) OR (?='' AND email IS NULL AND telephone IS NULL)) AND id_annee=(SELECT id_annee FROM annees_academiques WHERE est_active=1) AND statut_activation='en_attente_code' AND code_expiration>NOW() LIMIT 1");$q->execute([$id,$nom,$prenom,$contact,$contact,$contact,$contact,$contact]);$student=$q->fetch();
  if(!$student||!password_verify($code,$student['code_activation_hash']??''))throw new \RuntimeException('Informations ou code invalides/expirés. Contactez votre organisateur.');
  $pdo->beginTransaction();try{$q=$pdo->prepare("UPDATE etudiants SET mot_de_passe_hash=?,statut_activation='actif',code_activation_hash=NULL,code_expiration=NULL WHERE id_etudiant=? AND statut_activation='en_attente_code'");$q->execute([password_hash($password,PASSWORD_DEFAULT),$student['id_etudiant']]);if($q->rowCount()!==1)throw new \RuntimeException('Ce code a déjà été utilisé.');
  EventBus::dispatch('CompteEtudiantActive',(int)$student['id_annee'],'public',null,['id_etudiant'=>(int)$student['id_etudiant']]);$pdo->commit();}catch(\Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
 }
}
