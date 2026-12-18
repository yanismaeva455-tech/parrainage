<?php
declare(strict_types=1);
namespace App\Students;
use App\Shared\Kernel\Database;
use App\Shared\Kernel\EventBus;
final class ImportService {
 public static function import(string $path,int $year,?int $forcedFiliere,string $actorType,?int $actorId,?string $originalName=null):array{
  if(!is_file($path)||!is_readable($path))throw new \RuntimeException('Fichier illisible.');if(filesize($path)>5*1024*1024)throw new \RuntimeException('Fichier supérieur à 5 Mo.');
  $ext=strtolower(pathinfo($originalName??$path,PATHINFO_EXTENSION));if(!in_array($ext,['csv','xlsx'],true))throw new \RuntimeException('Utilisez un fichier CSV ou XLSX.');
  $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($path)?:'';
  if($ext==='xlsx'&&!in_array($mime,['application/zip','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet','application/octet-stream'],true))throw new \RuntimeException('Fichier XLSX invalide.');
  if($ext==='csv'&&!in_array($mime,['text/plain','text/csv','application/csv','application/octet-stream'],true))throw new \RuntimeException('Fichier CSV invalide.');
  if($ext==='xlsx'){if(!class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class))throw new \RuntimeException('Installez PhpSpreadsheet avec composer install pour importer XLSX.');$reader=\PhpOffice\PhpSpreadsheet\IOFactory::createReader('Xlsx');$reader->setReadDataOnly(true);$data=$reader->load($path)->getActiveSheet()->toArray(null,true,true,false);}
  else{$h=fopen($path,'rb');if(!$h)throw new \RuntimeException('CSV illisible.');$first=fgets($h);rewind($h);$delimiter=substr_count((string)$first,';')>substr_count((string)$first,',')?';':',';$data=[];while(($row=fgetcsv($h,0,$delimiter))!==false)$data[]=$row;fclose($h);}
  if(count($data)<2)throw new \RuntimeException('Aucune ligne à importer.');$headers=array_map(static fn($v)=>mb_strtolower(trim((string)$v)),array_shift($data));if(isset($headers[0]))$headers[0]=preg_replace('/^\xEF\xBB\xBF/','',$headers[0]);if(count($headers)!==count(array_unique($headers)))throw new \RuntimeException('Colonnes en double.');
  $required=['id_permanent','nom','prenom','niveau'];$missing=array_diff($required,$headers);if($forcedFiliere===null&&!in_array('id_filiere',$headers,true))$missing[]='id_filiere';if($missing)throw new \RuntimeException('Colonnes obligatoires manquantes : '.implode(', ',$missing));
  $map=array_flip($headers);$pdo=Database::connection();$q=$pdo->prepare('SELECT COUNT(*) FROM annees_academiques WHERE id_annee=?');$q->execute([$year]);if(!$q->fetchColumn())throw new \RuntimeException('Campagne inexistante.');
  $fields=array_map('intval',$pdo->query('SELECT id_filiere FROM filieres')->fetchAll(\PDO::FETCH_COLUMN));if(count($data)>10000)throw new \RuntimeException('Maximum 10 000 lignes.');$inserted=0;$errors=[];$line=1;$pdo->beginTransaction();
  try{foreach($data as $row){$line++;if(!is_array($row)||!array_filter($row,static fn($v)=>trim((string)$v)!==''))continue;$v=static fn($k)=>trim((string)($row[$map[$k]]??''));$id=$v('id_permanent');$nom=$v('nom');$prenom=$v('prenom');$niveau=strtoupper($v('niveau'));$field=$forcedFiliere??(int)$v('id_filiere');$email=$v('email');$phone=$v('telephone');
    try{if($id===''||mb_strlen($id)>50||$nom===''||mb_strlen($nom)>100||$prenom===''||mb_strlen($prenom)>120||!in_array($niveau,['L1','L2'],true)||$field<1||!in_array($field,$fields,true)||($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL))||mb_strlen($email)>190||mb_strlen($phone)>30)throw new \RuntimeException('Identifiant, nom, prénom, niveau, filière ou contact invalide.');
     $q=$pdo->prepare("INSERT INTO etudiants(id_permanent,id_annee,id_filiere,nom,prenom,email,telephone,niveau,statut_activation) VALUES(?,?,?,?,?,?,?,?, 'a_verifier')");$q->execute([$id,$year,$field,$nom,$prenom,$email?:null,$phone?:null,$niveau]);$sid=(int)$pdo->lastInsertId();$interests=$v('centres_interet')!==''?preg_split('/[|,]/',$v('centres_interet')):[];StudentService::syncInterests($pdo,$sid,$interests);$inserted++;
    }catch(\PDOException $e){$errors[]=['ligne'=>$line,'identifiant'=>$id,'erreur'=>'Doublon ou contrainte de base de données.'];}catch(\Throwable $e){$errors[]=['ligne'=>$line,'identifiant'=>$id,'erreur'=>$e->getMessage()];}
   }EventBus::dispatch('ImportEtudiantsTermine',$year,$actorType,$actorId,['importes'=>$inserted,'erreurs'=>count($errors)]);$pdo->commit();return ['importes'=>$inserted,'erreurs'=>$errors];
  }catch(\Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
 }
}
