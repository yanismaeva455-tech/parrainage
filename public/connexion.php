<?php require __DIR__.'/bootstrap.php';
use App\Shared\Kernel\Database;
use App\Shared\Kernel\View;
use App\Shared\Kernel\Csrf;

use App\Shared\Kernel\RateLimiter;
$error='';if($_SERVER['REQUEST_METHOD']==='POST'){Csrf::verify();
if(!RateLimiter::allow('student_login',8,900))$error='Trop de tentatives. Réessayez plus tard.';
else{$q=Database::connection()->prepare("SELECT id_etudiant,id_permanent,nom,prenom,niveau,id_annee,id_filiere,mot_de_passe_hash FROM etudiants WHERE id_permanent=? AND id_annee=(SELECT id_annee FROM annees_academiques WHERE est_active=1) AND statut_activation='actif' LIMIT 1");
$q->execute([trim($_POST['id_permanent']??'')]);$s=$q->fetch();
if($s&&$s['mot_de_passe_hash']&&password_verify((string)($_POST['password']??''),$s['mot_de_passe_hash'])){session_regenerate_id(true);
$_SESSION['student']=$s;unset($_SESSION['student']['mot_de_passe_hash']);
header('Location: mon-parrainage.php');exit;}$error='Identifiant ou mot de passe incorrect, ou compte non activé.';}}ob_start();
?><section class="panel narrow"><h1>Connexion étudiant</h1><?php if($error):?><p class="alert error"><?=View::e($error)?></p><?php endif;?><form method="post"><input type="hidden" name="_csrf" value="<?=View::e(Csrf::token())?>">
<label>Identifiant permanent
<input name="id_permanent" required>
</label>
<label>Mot de passe<input type="password" name="password" required>
</label>
<button class="btn">Se connecter</button>
</form>
</section><?php $content=ob_get_clean();$title='Connexion étudiant';$baseUrl='/parrainage-universitaire/public';View::render($title,$content);