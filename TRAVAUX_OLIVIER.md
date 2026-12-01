# Bilan des travaux d’Olivier

**Projet :** Lexora  
**Mise à jour :** 1 décembre 2026  
**Périmètre :** tâches O1 à O11.

> Les fonctionnalités décrites ci-dessous sont présentes à des degrés différents.
> Les contrôles techniques réussis ne remplacent pas une recette complète, une
> validation juridique ou une préparation à la production.

## Travaux réalisés

| Tâche | Sujet | État actuel |
|---|---|---|
| O1 | Socle, authentification, groupes, layout et audit | CodeIgniter 4 et Shield configurés; groupes/permissions, pages communes, santé et bibliothèque d’audit présents. |
| O2 | Textes acceptés et consentements | Consentements distincts IA/partage juriste, acceptation versionnée des textes et possibilité de retrait présents. Les textes légaux doivent être publiés/configurés avant usage réel. |
| O3 | Dossiers et actifs | Création et consultation des dossiers, actifs, statuts et historique présents; accès aux dossiers limité selon le propriétaire. |
| O4 | Parties et titularité | Gestion des parties et rattachements aux actifs présents; interface améliorée. |
| O5 | Questionnaire dynamique | Questions/réponses, conditions d’affichage, provenance et informations inconnues prises en charge dans les parcours existants. |
| O6 | Moteur de règles et complétude | Complétude, états de dossier et sélection des règles sont présents. Le moteur exige des règles actives, validées et sourcées. |
| O7 | Diagnostic | Génération transactionnelle et immuable, faits figés, risques, recommandations, motifs de revue et sources câblés. Le parcours réel avec des règles juridiques actives n’a pas encore été validé. |
| O8 | Revue juridique et rapport PDF | Assignation, gestion du conflit, décision et notification de fin de revue ainsi que génération PDF présents. À vérifier par recette de bout en bout. |
| O9 | Suivi et réévaluation | Plans, tâches, échéances et génération de notifications présents. La commande tient désormais compte de certaines préférences d’alerte. |
| O10 | Documents et contrats | Téléversement privé avec contrôles de type, nom de stockage aléatoire et empreinte; gestion des contrats présente. Limites serveur et atomicité des écritures restent à vérifier. |
| O11 | Assistant | Mode local sans fournisseur externe présent; sources locales uniquement et absence de conclusion juridique annoncée. Le comportement lié au consentement doit être couvert par des tests. |

Les données de démonstration T250 ont été créées antérieurement par l’utilisateur :
20 dossiers, 20 historiques, 70 actifs, 70 parties et 70 liens de titularité. Elles
appartiennent au compte membre de démonstration et ne doivent pas être supprimées.

## À terminer et à vérifier

### Règles, complétude et diagnostic

- [ ] Faire valider par un juriste les règles, leurs versions, leurs sources, leurs dates d’effet, leurs actions et leurs seuils avant activation.
- [ ] Ajouter une fixture de test isolée contenant une règle validée et sourcée afin de vérifier la génération complète d’un diagnostic sans activer de règle fictive dans la base réelle.
- [ ] Tester les quatre motifs de revue obligatoire, les informations manquantes, les faits indéterminés et les sources à confirmer.
- [ ] Vérifier l’immuabilité du diagnostic, le calcul des risques, l’empreinte des versions de règles et l’absence de doublons lors d’une nouvelle analyse.
- [ ] Vérifier que les modifications de faits ou de règles déclenchent la réévaluation attendue, sans modifier rétroactivement les diagnostics existants.
- [ ] Vérifier le questionnaire affiché, les questions conditionnelles, la provenance des réponses et les soumissions multiples; corriger toute incohérence découverte pendant la recette.

### Revue, consentements et rapports

- [ ] Tester le retrait du consentement de partage avant et après assignation, puis vérifier qu’aucune décision ni transmission non autorisée n’est possible.
- [ ] Tester les transitions d’assignation, le refus, la déclaration de conflit, les demandes de complément et la validation finale avec des comptes séparés.
- [ ] Vérifier que les observations, identités, dates et commentaires sont conservés et que les notifications ne sont créées qu’une seule fois.
- [ ] Contrôler le contenu PDF, les quatre statuts attendus, les avertissements, les sources et l’accès privé au téléchargement.
- [ ] Configurer et publier les versions réelles des conditions et de la politique de confidentialité avant d’activer leur acceptation en production.

### Suivi, documents et contrats

- [ ] Tester la commande `lexora:notifications` sur une base isolée : déduplication, échéances proches, retards, statuts et préférences.
- [ ] Compléter les types de notifications/préférences qui ne sont pas encore reliés à une échéance; l’envoi e-mail n’est pas configuré.
- [ ] Vérifier que les créations de contrats et leurs relations sont atomiques et qu’un échec n’enregistre pas un état partiel.
- [ ] Vérifier les transitions des plans et tâches, les échéances, les rappels et les notifications de revue terminée.
- [ ] Vérifier `upload_max_filesize`, `post_max_size` et les limites du serveur web pour la limite applicative annoncée de 100 Mio.
- [ ] Tester les refus de fichiers dangereux, les accès non autorisés, les noms de stockage, l’empreinte et la disponibilité des fichiers après téléversement; ne pas créer de documents fictifs pointant vers des fichiers inexistants.

### Assistant et sécurité

- [ ] Tester explicitement les cas sans consentement IA, consentement retiré, fournisseur absent et recherche locale sans résultat.
- [ ] Garantir par test qu’aucune donnée n’est envoyée à un service externe sans consentement IA actif et qu’aucun fournisseur n’est activé sans décision et configuration explicites.
- [ ] Vérifier les permissions, limites de tentatives de connexion, protections CSRF, validation des entrées, journalisation via `Audit` et absence d’écriture directe au journal.
- [ ] Faire une revue de sécurité avant toute mise en production.

### Validation et mise en production

Dernière validation connue : `vendor/bin/phpunit --no-coverage` passe (**12 tests,
25 assertions**); l’analyse syntaxique PHP, `php spark routes` et `git diff --check`
ont également réussi. La commande de notifications n’a pas été lancée durant cette
validation afin d’éviter toute écriture en base.

- [ ] Ajouter des tests unitaires et d’intégration couvrant les contrôleurs, droits, workflows, transactions et contraintes de base de données.
- [ ] Réaliser une recette navigateur complète avec comptes administrateur, juriste et membre, sans se limiter aux requêtes GET.
- [ ] Vérifier toutes les migrations sur une base jetable sauvegardée; ne pas lancer de migration destructive sur la base de démonstration.
- [ ] Documenter les variables d’environnement, les sauvegardes/restaurations, les tâches planifiées, les journaux et la procédure de déploiement.
- [ ] Vérifier les réglages PHP/web, les erreurs, les logs, les en-têtes et les fichiers téléversés hors du répertoire public.
- [ ] Corriger le script Composer de tests ou documenter l’usage de `vendor/bin/phpunit --no-coverage` si le pilote de couverture reste absent.

## Conditions avant de déclarer O1–O11 terminées

1. Les tests fonctionnels et techniques ci-dessus sont réussis et consignés.
2. Les règles et contenus juridiques sont validés par les personnes compétentes.
3. Les paramètres de consentement, de courriel, de téléversement et d’exploitation sont configurés et vérifiés.
4. Les essais sont faits sur une base isolée, sans effacer les données T250 ni lancer de commande d’écriture sans autorisation.

**Statut global :** travaux largement implémentés, mais **finalisation et validation
de bout en bout encore nécessaires**. Ne pas présenter le projet comme prêt pour la
production avant ces vérifications.
