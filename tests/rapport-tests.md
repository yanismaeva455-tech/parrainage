# Rapport de tests — Parrainage universitaire

Date : 18 décembre 2026.

## Résultats exécutés dans l'environnement de génération

- **Syntaxe PHP : réussite.** Tous les fichiers PHP ont été contrôlés par `php -l`.
- **Tests statiques : réussite.** `php tests/run.php` valide les routes des trois espaces, les routes d'activation, les tables du schéma, la base `parrainage`, la suppression du contrôle d'âge, la normalisation des intérêts, les triggers L1/L2, les gardes de rôle et de filière, l'absence de liens de gestion dans le portail étudiant, l'attribution incrémentale et le verrou de concurrence.

## Limites de l'environnement de test

`php tests/smoke.php` détecte PHP 8.4, PDO, JSON, fileinfo et sessions, mais ne trouve pas les extensions **pdo_mysql** et **mbstring**. Les tests d'intégration MySQL et les essais HTTP de bout en bout ne peuvent donc pas être exécutés dans cet environnement. Les fichiers XLSX n'ont pas non plus été exécutés avec PhpSpreadsheet, qui doit être installé sur la machine WAMP.

## Vérifications obligatoires sur WAMP

1. Activer `pdo_mysql` et `mbstring` dans WAMP, puis redémarrer les services.
2. Importer `database/schema.sql`, puis `database/seed.sql`.
3. Copier `config/config.example.php` vers `config/config.php` et vérifier les accès MySQL.
4. Exécuter `composer install` pour installer PhpSpreadsheet.
5. Créer le premier Super Administrateur avec `public/setup.php`, puis supprimer ce fichier.
6. Tester les inscriptions, les connexions des trois profils, les refus `403` croisés, l'activation par code, les imports CSV/XLSX, l'attribution, la réaffectation, les exports et le responsive.

**Conclusion :** les contrôles statiques et syntaxiques sont réussis. La validation opérationnelle complète avec MySQL/WAMP doit encore être effectuée sur la machine cible ; l'application ne doit pas être considérée comme validée en production avant cette étape.
