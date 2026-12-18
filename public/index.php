<?php require __DIR__.'/bootstrap.php';use App\Shared\Kernel\View;ob_start();?>
<section class="panel">
    <span class="eyebrow">Bienvenue</span>
    <h1>Le parrainage universitaire, simplement.</h1>
    <p>Inscrivez-vous à la campagne de parrainage en cours afin de faciliter votre intégration et les échanges entre étudiants.</p>
    <a class="btn" href="inscription.php">Commencer mon inscription</a><p><a href="connexion.php">Déjà inscrit ? Se connecter</a> 
    </p>
</section>
<section class="grid"><article class="card">
    <h2>Vous êtes en L1 ?</h2>
    <p>Inscrivez-vous comme filleul ou filleule pour bénéficier de l'accompagnement d'un étudiant de niveau supérieur.</p></article>
    <article class="card"><h2>Vous êtes en L2 ?</h2><p>Inscrivez-vous comme parrain ou marraine pour accompagner les nouveaux étudiants.</p>
</article>
</section>
<?php $content=ob_get_clean();$title='Accueil étudiant';$baseUrl='/parrainage-universitaire/public';View::render($title,$content);
