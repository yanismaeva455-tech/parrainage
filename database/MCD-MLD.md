# Modèle conceptuel et logique des données

## Entités
- **ANNEE_ACADEMIQUE** (`id_annee`, `libelle`, `est_active`) : une seule campagne active grâce à un index unique sur une colonne générée.
- **FILIERE** (`id_filiere`, `code`, `libelle`) : codes et libellés uniques.
- **CENTRE_INTERET** (`id_centre`, `libelle`) : référentiel des centres d'intérêt.
- **ETUDIANT** (`id_etudiant`, `id_permanent`, `id_annee`, `id_filiere`, `nom`, `prenom`, `email`, `telephone`, `niveau`, `mot_de_passe_hash`, `statut_activation`, `code_activation_hash`, `code_expiration`) : étudiant rattaché à une campagne et une filière. Aucun âge n'est demandé ni contrôlé. `UNIQUE(id_permanent,id_annee)`.
- **ETUDIANT_CENTRE_INTERET** (`id_etudiant`, `id_centre`) : association N,N entre étudiants et centres d'intérêt.
- **ADMINISTRATEUR** (`id_admin`, `email`, `nom`, `prenom`, `role`, `id_filiere`, `mot_de_passe_hash`, `actif`) : un super administrateur n'a pas de filière ; un organisateur en possède obligatoirement une.
- **PARRAINAGE** (`id_parrainage`, `id_annee`, `id_parrain`, `id_filleul`, `source_attribution`, `est_repli`, `date_attribution`) : un filleul a au plus un parrain par campagne.
- **JOURNAL_EVENEMENT** (`id_evenement`, `nom_evenement`, `id_annee`, `acteur_type`, `acteur_id`, `meta_json`, `created_at`) : traçabilité sans secret ni donnée personnelle superflue.

## Cardinalités
- Année 1,N Étudiants et 1,N Parrainages.
- Filière 1,N Étudiants et 1,N Organisateurs.
- Étudiant N,N Centre d'intérêt via ETUDIANT_CENTRE_INTERET.
- Étudiant L2 0,N Parrainages comme parrain ; étudiant L1 0,1 par campagne comme filleul.
- Année 0,N événements journalisés.

## Contraintes
- `UNIQUE(id_permanent,id_annee)` et `UNIQUE(id_filleul,id_annee)`.
- Clés étrangères InnoDB, contraintes CHECK pour rôle/filière et triggers pour cohérence L2/L1, campagne et repli.
- Le contrôle d'accès filière est effectué côté serveur et ne dépend jamais d'une valeur envoyée par un organisateur.
- Tables techniques : `tentatives_limitation` et `parametres_systeme`.
