<?php require __DIR__.'/bootstrap.php';
use App\Shared\Kernel\Database;
use App\Shared\Kernel\View;
use App\Shared\Kernel\Csrf;
if(empty($_SESSION['student'])){header('Location: connexion.php');
exit;
}
$s=$_SESSION['student'];
$pdo=Database::connection();
$pairs=[];
$mentor=null;
if($s['niveau']==='L1'){$q=$pdo->prepare("SELECT m.nom,m.prenom,m.id_permanent,f.code filiere FROM parrainages p JOIN etudiants m ON m.id_etudiant=p.id_parrain JOIN filieres f ON f.id_filiere=m.id_filiere WHERE p.id_filleul=? AND p.id_annee=?");
$q->execute([$s['id_etudiant'],$s['id_annee']]);$mentor=$q->fetch();}else{$q=$pdo->prepare("SELECT l.nom,l.prenom,l.id_permanent,f.code filiere FROM parrainages p JOIN etudiants l ON l.id_etudiant=p.id_filleul JOIN filieres f ON f.id_filiere=l.id_filiere WHERE p.id_parrain=? AND p.id_annee=? ORDER BY l.nom");
$q->execute([$s['id_etudiant'],$s['id_annee']]);$pairs=$q->fetchAll();}ob_start();?><div class="bar"><h1>Mon parrainage</h1><form method="post" action="logout.php"><input type="hidden" name="_csrf" value="<?=View::e(Csrf::token())?>"><button class="linkbtn">Déconnexion</button></form></div><p>Bonjour <?=View::e($s['prenom'].' '.$s['nom'])?> — <?=View::e($s['niveau'])?></p><?php if($s['niveau']==='L1'):?><section class="panel"><h2>Mon parrain / ma marraine</h2><?php if($mentor):?><p><?=View::e($mentor['prenom'].' '.$mentor['nom'])?> (<?=View::e($mentor['id_permanent'])?>) — <?=View::e($mentor['filiere'])?></p><?php else:?><p>Votre parrainage n'a pas encore été attribué.</p><?php endif;?></section><?php else:?><section class="panel"><h2>Mes filleuls</h2><?php if(!$pairs):?><p>Aucun filleul attribué pour le moment.</p><?php else:?><ul><?php foreach($pairs as $p):?><li><?=View::e($p['prenom'].' '.$p['nom'].' — '.$p['id_permanent'].' — '.$p['filiere'])?></li><?php endforeach;?></ul><?php endif;?></section><?php endif;?><?php $content=ob_get_clean();$title='Mon parrainage';$baseUrl='/parrainage-universitaire/public';View::render($title,$content);
