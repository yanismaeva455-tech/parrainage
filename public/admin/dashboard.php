<?php
require dirname(__DIR__).'/bootstrap.php';
use App\Shared\Kernel\AuthGuard; use App\Shared\Kernel\Database; use App\Shared\Kernel\View; use App\Shared\Kernel\Csrf; use App\Shared\Kernel\EventBus; use App\Shared\Kernel\Password;
$u=AuthGuard::requireRole('super_admin'); $pdo=Database::connection(); $message=''; $error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    Csrf::verify(); $action=$_POST['action']??'';
    try {
        $pdo->beginTransaction();
        if($action==='add_filiere'){
            $code=strtoupper(trim((string)($_POST['code']??''))); $label=trim((string)($_POST['libelle']??''));
            if(!preg_match('/^[A-Z0-9_-]{2,20}$/',$code)||$label===''||mb_strlen($label)>120) throw new RuntimeException('Code ou libellé de filière invalide.');
            $q=$pdo->prepare('INSERT INTO filieres(code,libelle) VALUES(?,?)'); $q->execute([$code,$label]);
            EventBus::dispatch('FiliereCreee',null,'super_admin',(int)$u['id_admin'],['code'=>$code]); $message='Filière créée.';
        } elseif($action==='add_year') {
            $label=trim((string)($_POST['libelle']??''));
            if(!preg_match('/^(20[0-9]{2})-(20[0-9]{2})$/',$label)||((int)substr($label,5,4)!==(int)substr($label,0,4)+1)) throw new RuntimeException('Le libellé doit respecter le format AAAA-AAAA (années consécutives).');
            $pdo->exec('UPDATE annees_academiques SET est_active=0');
            $q=$pdo->prepare('INSERT INTO annees_academiques(libelle,est_active) VALUES(?,1)'); $q->execute([$label]); $newYear=(int)$pdo->lastInsertId();
            EventBus::dispatch('CampagneCreee',$newYear,'super_admin',(int)$u['id_admin'],['libelle'=>$label]); $pdo->commit(); $message='Campagne créée et activée.';
        } elseif($action==='activate_year') {
            $id=(int)($_POST['id_annee']??0); $q=$pdo->prepare('SELECT libelle FROM annees_academiques WHERE id_annee=?'); $q->execute([$id]); $label=$q->fetchColumn();
            if(!$label) throw new RuntimeException('Campagne introuvable.');
            $pdo->exec('UPDATE annees_academiques SET est_active=0'); $q=$pdo->prepare('UPDATE annees_academiques SET est_active=1 WHERE id_annee=?'); $q->execute([$id]);
            EventBus::dispatch('CampagneActivee',$id,'super_admin',(int)$u['id_admin'],['libelle'=>$label]); $pdo->commit(); $message='Campagne active mise à jour.';
        } elseif($action==='add_org') {
            $email=mb_strtolower(trim((string)($_POST['email']??''))); $nom=trim((string)($_POST['nom']??'')); $prenom=trim((string)($_POST['prenom']??'')); $password=(string)($_POST['password']??''); $fid=(int)($_POST['id_filiere']??0);
            if(!filter_var($email,FILTER_VALIDATE_EMAIL)||$nom===''||$prenom===''||mb_strlen($nom)>100||mb_strlen($prenom)>120||strlen($password)<12||$fid<1) throw new RuntimeException('Vérifiez les informations et utilisez un mot de passe de 12 caractères minimum.');
            $q=$pdo->prepare('SELECT COUNT(*) FROM filieres WHERE id_filiere=?'); $q->execute([$fid]); if(!$q->fetchColumn()) throw new RuntimeException('Filière invalide.');
            $q=$pdo->prepare("INSERT INTO administrateurs(email,nom,prenom,role,id_filiere,mot_de_passe_hash) VALUES(?,?,?,'organisateur',?,?)"); $q->execute([$email,$nom,$prenom,$fid,Password::hash($password)]);
            EventBus::dispatch('OrganisateurCree',null,'super_admin',(int)$u['id_admin'],['email'=>$email,'id_filiere'=>$fid]); $message='Compte organisateur créé.';
        } else throw new RuntimeException('Action inconnue.');
        if($pdo->inTransaction()) $pdo->commit();
        header('Location: dashboard.php?ok='.rawurlencode($message)); exit;
    } catch(Throwable $e) { if($pdo->inTransaction()) $pdo->rollBack(); $error=$e instanceof PDOException?'Opération impossible : vérifiez les doublons et les contraintes.':$e->getMessage(); }
}
$years=$pdo->query('SELECT * FROM annees_academiques ORDER BY est_active DESC,id_annee DESC')->fetchAll(); $filieres=$pdo->query('SELECT * FROM filieres ORDER BY libelle')->fetchAll();
$activeId=(int)$pdo->query('SELECT id_annee FROM annees_academiques WHERE est_active=1 LIMIT 1')->fetchColumn();
$stats=[]; if($activeId){$q=$pdo->prepare('SELECT niveau,COUNT(*) n FROM etudiants WHERE id_annee=? GROUP BY niveau');$q->execute([$activeId]);$stats=$q->fetchAll();}
$countLevel=static fn($level)=>(int)(array_values(array_filter($stats,static fn($x)=>$x['niveau']===$level))[0]['n']??0);
ob_start(); ?>
<div class="bar"><h1>Tableau de bord global</h1><div class="bar-actions"><a href="import.php" class="btn">Importer des étudiants</a><a href="activations.php" class="btn">Activer les comptes importés</a><a href="binomes.php" class="btn">Consulter les binômes</a><a href="export.php?by_filiere=1" class="btn">Export multi-onglets par filière</a><a href="organisateurs.php" class="btn">Organisateurs &amp; journal</a><form method="post" action="logout.php"><input type="hidden" name="_csrf" value="<?=View::e(Csrf::token())?>"><button class="linkbtn">Déconnexion</button></form></div></div>
<p class="role-banner">Espace Super Administrateur — Vue globale</p>
<?php if(isset($_GET['ok'])):?><p class="alert"><?=View::e($_GET['ok'])?></p><?php endif;?><?php if($error):?><p class="alert error"><?=View::e($error)?></p><?php endif;?>
<section class="grid"><article class="card"><h2>Étudiants L1</h2><strong class="metric"><?=$countLevel('L1')?></strong></article><article class="card"><h2>Étudiants L2</h2><strong class="metric"><?=$countLevel('L2')?></strong></article><article class="card"><h2>Campagnes</h2><strong class="metric"><?=count($years)?></strong></article><article class="card"><h2>Filières</h2><strong class="metric"><?=count($filieres)?></strong></article></section>
<section class="panel"><h2>Campagnes académiques</h2><p>Campagne active : <strong><?=View::e(array_values(array_filter($years,static fn($y)=>(int)$y['est_active']===1))[0]['libelle']??'Aucune')?></strong></p><div class="table-wrap"><table><tr><th>Libellé</th><th>Active</th></tr><?php foreach($years as $y):?><tr><td><?=View::e($y['libelle'])?></td><td><?=$y['est_active']?'Oui':'Non'?></td></tr><?php endforeach;?></table></div>
<form method="post" class="inline"><input type="hidden" name="_csrf" value="<?=View::e(Csrf::token())?>"><input type="hidden" name="action" value="activate_year"><select name="id_annee" required><option value="">Choisir une campagne</option><?php foreach($years as $yy):?><option value="<?=$yy['id_annee']?>"><?=View::e($yy['libelle'])?></option><?php endforeach;?></select><button class="btn secondary">Activer cette campagne</button></form>
<form method="post" class="inline"><input type="hidden" name="_csrf" value="<?=View::e(Csrf::token())?>"><input type="hidden" name="action" value="add_year"><input name="libelle" placeholder="2027-2028" pattern="20[0-9]{2}-20[0-9]{2}" required><button class="btn">Créer et activer</button></form></section>
<section class="panel"><h2>Filières</h2><div class="table-wrap"><table><tr><th>Code</th><th>Libellé</th></tr><?php foreach($filieres as $f):?><tr><td><?=View::e($f['code'])?></td><td><?=View::e($f['libelle'])?></td></tr><?php endforeach;?></table></div><form method="post" class="inline"><input type="hidden" name="_csrf" value="<?=View::e(Csrf::token())?>"><input type="hidden" name="action" value="add_filiere"><input name="code" placeholder="Code" maxlength="20" required><input name="libelle" placeholder="Libellé" maxlength="120" required><button class="btn">Ajouter</button></form></section>
<section class="panel"><h2>Créer un organisateur</h2><?php if(!$filieres):?><p>Créez d'abord au moins une filière.</p><?php else:?><form method="post"><input type="hidden" name="_csrf" value="<?=View::e(Csrf::token())?>"><input type="hidden" name="action" value="add_org"><div class="grid"><label>Nom<input name="nom" maxlength="100" required></label><label>Prénom<input name="prenom" maxlength="120" required></label></div><label>Email<input type="email" name="email" required></label><label>Mot de passe initial (12 caractères minimum)<input type="password" name="password" minlength="12" required></label><label>Filière<select name="id_filiere" required><?php foreach($filieres as $f):?><option value="<?=$f['id_filiere']?>"><?=View::e($f['code'].' — '.$f['libelle'])?></option><?php endforeach;?></select></label><button class="btn">Créer le compte</button></form><?php endif;?></section>

<?php $content=ob_get_clean();$title='Dashboard super admin';$baseUrl='/parrainage-universitaire/public';View::render($title,$content);
