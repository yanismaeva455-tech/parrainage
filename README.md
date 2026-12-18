# Parrainage universitaire — application web

Application web de gestion du parrainage universitaire L1/L2. Elle met en œuvre trois espaces indépendants : portail public étudiant, espace Super Administrateur et espace Organisateur cloisonné par filière.

## 1. Technologies et prérequis

- PHP **8.1 ou supérieur** avec `pdo_mysql`, `mbstring`, `json`, `fileinfo` et `session`.
- MySQL **8.0.16 ou supérieur** (version nécessaire pour l'application effective des contraintes `CHECK`).
- Apache avec `mod_rewrite` si des règles de réécriture supplémentaires sont ajoutées ; l'application fonctionne avec les routes PHP directes fournies.
- Composer 2 recommandé et nécessaire pour les échanges `.xlsx` via PhpSpreadsheet.
- WampServer ou XAMPP récent.

Sans Composer, l'application possède un autoloader PSR-4 minimal et fonctionne pour les opérations CSV. Les imports `.xlsx` sont désactivés et les exports retombent sur CSV tant que PhpSpreadsheet n'est pas installé.

## 2. Installation sous WAMP

1. Extraire le dossier `parrainage-universitaire` dans `C:\\wamp64\\www\\`.
2. Démarrer Apache et MySQL depuis WAMP.
3. Ouvrir phpMyAdmin (`http://localhost/phpmyadmin`).
4. Importer `database/schema.sql`. Le script crée la base `parrainage` et les huit tables (six métier et deux techniques).
5. Importer `database/seed.sql` pour créer la campagne `2026-2027` et les filières d'exemple `IGL` et `ARS`.
6. Copier `config/config.example.php` sous le nom `config/config.php`. Vérifier les paramètres MySQL (`root` et mot de passe vide par défaut dans une installation WAMP neuve ; adaptez-les à votre environnement).
7. Depuis PowerShell, ouvrir le dossier du projet et exécuter `composer install` pour activer PhpSpreadsheet et son autoload.
8. Vérifier que PHP peut écrire dans `storage/locks/` et `storage/tmp/`.
9. Ouvrir `http://localhost/parrainage-universitaire/public/setup.php` et créer le premier Super Administrateur avec un mot de passe fort (12 caractères minimum).
10. Après la création du compte, supprimer `public/setup.php` du dossier ou le désactiver côté serveur.

### URLs des espaces

- Portail étudiant : `http://localhost/parrainage-universitaire/public/`
- Connexion Super Administrateur : `http://localhost/parrainage-universitaire/public/admin/login.php`
- Connexion Organisateur : `http://localhost/parrainage-universitaire/public/organisateur/login.php`

Les liens de navigation ne relient pas les trois espaces. Un compte connecté à un rôle ne peut pas ouvrir l'espace de l'autre rôle : le serveur renvoie `403`.

## 3. Configuration

Le fichier réel `config/config.php` est local et ignoré par Git. Il ne doit jamais être publié. Exemple de configuration :

```php
return [
  'db' => ['host'=>'127.0.0.1','name'=>'parrainage','user'=>'root','password'=>'','charset'=>'utf8mb4'],
  'app' => ['base_url'=>'/parrainage-universitaire/public','session_lifetime'=>1800,'https'=>false],
];
```

En production, activer HTTPS, renseigner un compte MySQL dédié avec privilèges minimaux, utiliser des secrets robustes et configurer la racine web sur `public/`.

## 4. Utilisation

### Étudiants

Le portail public permet l'inscription d'un étudiant L1 ou L2 sur la campagne active avec un mot de passe. L'identifiant permanent est unique par campagne. Aucun âge n'est demandé ni contrôlé (choix B). Une confirmation est affichée après l'enregistrement. Les étudiants importés passent par une vérification humaine et une activation par code à usage unique. Après connexion, l'étudiant ne consulte que son propre parrainage.

### Super Administrateur

Après connexion, le Super Administrateur peut :

- créer et activer une campagne académique (une seule campagne active à la fois) ;
- créer les filières ;
- créer, activer ou désactiver les comptes organisateurs ;
- importer des étudiants pour une campagne ;
- consulter, filtrer et rechercher les binômes globalement ;
- lancer l'attribution incrémentale, avec option explicite de repli inter-filières ;
- réaffecter manuellement un filleul ;
- réinitialiser les binômes d'une campagne après confirmation ;
- consulter le journal des événements et exporter globalement ou par onglets de filière.

### Organisateur

Chaque compte organisateur est rattaché à une filière obligatoire. Son périmètre est lu depuis la session côté serveur. Il peut importer les étudiants de sa filière, lancer une attribution strictement intra-filière, consulter/rechercher les binômes, réaffecter un filleul à un L2 de sa filière et exporter uniquement sa filière. Les binômes inter-filières explicitement créés par le Super Administrateur sont visibles pour le responsable de la filière du filleul, mais celui-ci ne peut pas les réaffecter à un parrain d'une autre filière.

## 5. Import des étudiants

Le fichier doit être un CSV (séparateur `;` ou `,`) ou un `.xlsx` (PhpSpreadsheet requis), de taille maximale 5 Mo et de 10 000 lignes de données. Aucun âge n’est requis.

Colonnes obligatoires : `id_permanent;nom;prenom;niveau`. Les colonnes `telephone`, `email` et `centres_interet` sont facultatives.

Pour un import global sans filière forcée, ajouter `id_filiere` (identifiant numérique de la filière en base). Pour un organisateur, la filière est imposée côté serveur et toute colonne `id_filiere` fournie par le fichier est ignorée.

Les centres d'intérêt peuvent être séparés par `|` ou `,` et sont normalisés dans les tables `centres_interet` et `etudiant_centres_interet`. Le fichier d'exemple est `database/template_import.csv`. Un rapport par ligne signale les doublons et les données invalides. Les étudiants importés sont créés sans mot de passe et restent « à vérifier » jusqu'à la validation de leur identité.

## 6. Attribution des binômes

L'attribution traite uniquement les L1 non encore affectés. Elle privilégie les L2 de la même filière, calcule la similarité de Jaccard des centres d'intérêt, tient compte de la charge actuelle et applique un départage déterministe par charge puis identifiant. Les charges des parrains sont calculées à l'échelle de la campagne, toutes filières confondues. L'option de repli inter-filières est disponible uniquement au Super Administrateur. Les binômes existants, y compris les affectations manuelles, sont conservés lors d'une relance.

## 7. Architecture

- `public/` : points d'entrée HTTP et ressources statiques.
- `app/Shared/Kernel/` : PDO, sessions, CSRF, contrôle d'accès, limitation de débit, événements et vues.
- `app/Auth/` : authentification et gestion des sessions de connexion.
- `app/Students/` : inscription et import.
- `app/Mentoring/` : attribution des binômes.
- `app/Reporting/` : export Excel/CSV.
- `database/` : schéma SQL, données d'exemple, MCD/MLD et modèle d'import.
- `config/` : configuration d'exemple ; configuration réelle exclue du dépôt.
- `storage/` : verrous et fichiers temporaires non publics.
- `tests/` : contrôles statiques et vérification de l'environnement.

Le journal `journal_evenements` conserve les événements métier avec des métadonnées minimales. Les mots de passe et les numéros de téléphone ne doivent jamais y être consignés.

## 8. Tests et validation

Depuis la racine du projet :

```powershell
php tests/smoke.php
php tests/run.php
```

- `tests/smoke.php` vérifie les prérequis PHP/extensions.
- `tests/run.php` vérifie statiquement la présence des routes, des tables, des triggers et des contrôles de sécurité.
- Vérifier ensuite dans WAMP les scénarios réels : création du premier administrateur, création d'un organisateur par filière, inscription L1/L2, import CSV/XLSX, attribution, réaffectation, export et journal.
- Vérifier les refus `403` en tentant d'ouvrir `/admin/*` avec une session organisateur puis `/organisateur/*` avec une session super administrateur, ainsi que les tentatives de changement de filière dans les paramètres de requête/formulaires.

**Limite de validation de l'archive :** les contrôles syntaxiques PHP et les tests statiques peuvent être exécutés dans l'environnement de génération. Les tests HTTP intégrés à MySQL, l'ouverture effective des fichiers `.xlsx` et les essais visuels multi-navigateurs doivent être effectués dans ton WAMP, car cet environnement de génération ne dispose pas du pilote PHP MySQL ni du serveur MySQL. Le rapport de tests distingue donc les contrôles réalisés des vérifications restant à effectuer sur la machine cible.

## 9. Sécurité

Requêtes PDO préparées, échappement HTML, mots de passe Argon2id avec repli bcrypt, jetons CSRF sur les POST (y compris la déconnexion), régénération d'identifiant de session à la connexion, cookies HttpOnly/SameSite, expiration après inactivité, limitation de débit, honeypot public, contrôles RBAC côté serveur, et filtrage de filière anti-IDOR. Les contraintes SQL et triggers protègent également l'intégrité L1/L2/campagne.
