# Guide d'installation — WampServer (Windows)

## Étape 1 — Préparer WAMP

1. Installer/démarrer WampServer.
2. Démarrer les services Apache et MySQL.
3. Vérifier que PHP est en version 8.1 ou supérieure.
4. Dans le menu WAMP > PHP > Extensions PHP, activer `pdo_mysql`, `mbstring`, `fileinfo` et `openssl` si elles ne sont pas déjà actives.
5. Redémarrer tous les services WAMP après toute modification des extensions.

## Étape 2 — Copier le projet

Extraire l'archive et placer le dossier `parrainage-universitaire` dans :

`C:\\wamp64\\www\\parrainage-universitaire`

Le chemin attendu doit contenir directement `public`, `app`, `database`, `config`, `storage` et `tests`.

## Étape 3 — Créer la base MySQL

1. Ouvrir `http://localhost/phpmyadmin`.
2. Sélectionner l'onglet **Importer**.
3. Importer `database/schema.sql` (il crée la base `parrainage`).
4. Importer `database/seed.sql` (campagne 2026-2027 et filières IGL/ARS).

Ne réimportez pas les scripts sur une base déjà peuplée : ils sont destinés à une installation neuve.

## Étape 4 — Configurer la connexion

Copier `config/config.example.php` en `config/config.php`, puis vérifier :

- `host` : adresse MySQL, normalement `127.0.0.1` ;
- `name` : `parrainage` ;
- `user` et `password` : identifiants MySQL configurés dans WAMP ;
- `base_url` : `/parrainage-universitaire/public` pour l'installation standard.

Ne jamais publier `config/config.php`.

## Étape 5 — Installer PhpSpreadsheet

Ouvrir PowerShell dans le dossier du projet :

```powershell
cd C:\\wamp64\\www\\parrainage-universitaire
composer install
```

Composer doit générer le dossier `vendor/`. Cette dépendance active la lecture et la génération des fichiers `.xlsx`. Sans elle, utiliser le CSV.

## Étape 6 — Créer le Super Administrateur

Ouvrir :

`http://localhost/parrainage-universitaire/public/setup.php`

Créer le compte initial. Utiliser un mot de passe fort d'au moins 12 caractères. Une fois l'opération réussie, supprimer le fichier `public/setup.php`.

## Étape 7 — Se connecter et créer les responsables

- Super Administrateur : `http://localhost/parrainage-universitaire/public/admin/login.php`
- Organisateur : `http://localhost/parrainage-universitaire/public/organisateur/login.php`

Depuis le tableau de bord Super Administrateur, créer les comptes organisateurs et leur attribuer une filière obligatoire. Les identifiants de connexion sont ceux définis à la création du compte.

## Étape 8 — Vérifier l'installation

Dans PowerShell :

```powershell
cd C:\\wamp64\\www\\parrainage-universitaire
php tests/smoke.php
php tests/run.php
```

Puis vérifier depuis le navigateur les inscriptions, les connexions des trois profils, l'activation d'un étudiant importé, l'import CSV/XLSX, l'attribution, la réaffectation, les exports, la journalisation et les refus d'accès croisés. Les vérifications HTTP réelles doivent être faites sur le serveur WAMP.

## Dépannage rapide

- **Configuration absente** : vérifier la présence de `config/config.php`.
- **Could not find driver** : activer `pdo_mysql` dans WAMP puis redémarrer Apache.
- **Call to undefined function mb_*()** : activer `mbstring` puis redémarrer Apache.
- **XLSX indisponible** : vérifier Composer et la présence de `vendor/autoload.php` ; relancer `composer install`.
- **403 sur un espace** : vérifier le rôle du compte. Les accès croisés sont volontairement interdits.
- **Initialisation verrouillée** : le premier Super Administrateur existe déjà ; supprimer `public/setup.php`.
