<?php
require __DIR__.'/bootstrap.php';
use App\Shared\Kernel\Database; use App\Shared\Kernel\View; use App\Shared\Kernel\Csrf; use App\Shared\Kernel\Password; use App\Shared\Kernel\EventBus;
$pdo=Database::connection(); $lockPath=dirname(__DIR__).'/storage/locks/setup.lock'; $lock=fopen($lockPath,'c');
if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){http_response_code(423);exit('Initialisation déjà en cours.');}
$done=$pdo->query("SELECT valeur FROM parametres_systeme WHERE cle='setup_done'")->fetchColumn();
$exists=(int)$pdo->query("SELECT COUNT(*) FROM administrateurs WHERE role='super_admin'")->fetchColumn()>0;
$message=''; $error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    Csrf::verify();
    if($done==='1'||$exists){http_response_code(410);$error='Initialisation déjà effectuée. Supprimez ce fichier du serveur.';}
    else {
        $nom=trim((string)($_POST['nom']??'')); $prenom=trim((string)($_POST['prenom']??''));
        $email=mb_strtolower(trim((string)($_POST['email']??''))); $password=(string)($_POST['password']??'');
        if($nom===''||mb_strlen($nom)>100||$prenom===''||mb_strlen($prenom)>120||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<12){$error='Renseignez un nom, un prénom, un email valide et un mot de passe de 12 caractères minimum.';}
        else {
            $pdo->beginTransaction();
            try {
                $check=$pdo->query("SELECT COUNT(*) FROM administrateurs WHERE role='super_admin'");
                if((int)$check->fetchColumn()>0) throw new RuntimeException('Un Super Administrateur existe déjà.');
                $stmt=$pdo->prepare("INSERT INTO administrateurs(email,nom,prenom,role,id_filiere,mot_de_passe_hash) VALUES(?,?,?,'super_admin',NULL,?)");
                $stmt->execute([$email,$nom,$prenom,Password::hash($password)]); $id=(int)$pdo->lastInsertId();
                $stmt=$pdo->prepare("UPDATE parametres_systeme SET valeur='1' WHERE cle='setup_done'"); $stmt->execute();
                EventBus::dispatch('SuperAdministrateurInitialise',null,'super_admin',$id,['id_admin'=>$id]);
                $pdo->commit(); $done='1'; $message='Super administrateur créé. Supprimez immédiatement public/setup.php du serveur.';
            } catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$error=$e instanceof PDOException?'Impossible de créer ce compte : vérifiez notamment que cet email n’est pas déjà utilisé.':$e->getMessage();}
        }
    }
}
ob_start(); ?>
<section class="panel narrow"><h1>Initialisation sécurisée</h1>
<?php if($done==='1'||$exists):?><p class="alert">Initialisation déjà verrouillée. Supprimez ce fichier du serveur.</p>
<?php else:?><p>Création du premier compte Super Administrateur. Cette opération ne peut être réalisée qu'une seule fois.</p>
<?php if($message):?><p class="alert"><?=View::e($message)?></p><?php endif;?><?php if($error):?><p class="alert error"><?=View::e($error)?></p><?php endif;?>
<form method="post"><input type="hidden" name="_csrf" value="<?=View::e(Csrf::token())?>"><label>Nom<input name="nom" maxlength="100" required></label><label>Prénom<input name="prenom" maxlength="120" required></label><label>Email<input type="email" name="email" required></label><label>Mot de passe (12 caractères minimum)<input type="password" name="password" minlength="12" autocomplete="new-password" required></label><button class="btn">Créer le compte</button></form><?php endif;?></section>
<?php $content=ob_get_clean();$title='Configuration initiale';$baseUrl='/parrainage-universitaire/public';View::render($title,$content);
