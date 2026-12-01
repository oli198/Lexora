# Bilan des travaux de Tsiory

**Projet :** Lexora  
**Mise à jour :** 1 décembre 2026  
**Périmètre :** tâches T1 à T10 du cahier des charges.

> Ce bilan distingue les fonctionnalités présentes dans le code des validations qui
> restent à effectuer. « Implémenté » ne signifie pas que tous les parcours ont été
> acceptés en recette ou vérifiés en production.

## Travaux réalisés

| Tâche | Sujet | État actuel |
|---|---|---|
| T1 | Pages d’information | Déjà présent dans le projet. À comparer à nouveau avec tous les contenus et critères du cahier. |
| T2 | Liste des notifications | Liste et actions de lecture des notifications disponibles, avec contrôle d’accès par utilisateur. |
| T3 | Bibliothèque juridique en lecture seule | Recherche, filtres, pagination, consultation des textes, articles et glossaire présents. |
| T4 | Préférences de notification | Préférences personnelles enregistrables : types, activation, délai et canal. Le générateur d’échéances tient compte des préférences prises en charge. |
| T5 | Profil utilisateur | Consultation et modification du profil propre à l’utilisateur, avec journalisation des changements. |
| T6 | Référentiels d’administration | Gestion des référentiels autorisés par liste blanche, avec contrôles de valeurs et journalisation. |
| T7 | Journal d’audit en lecture seule | Consultation et filtres présents; les changements sensibles sont masqués selon les règles prévues. |
| T8 | Gestion des utilisateurs | Administration via CodeIgniter Shield, avec protection contre la désactivation ou le retrait de ses propres droits administrateur. |
| T9 | Tableau de bord | Indicateurs limités aux dossiers du propriétaire connecté; état vide affiché sans inventer de risques. |
| T10 | Organisations et membres | Création et gestion des organisations, membres existants, droits d’accès et archivage logique présents. |

Les pages, routes, modèles, vues, contrôles d’accès et styles associés à ces modules
ont été ajoutés ou complétés. Aucune migration n’a été ajoutée pendant ce lot.

## À terminer et à vérifier

### Recette fonctionnelle

- [ ] Parcourir chaque tâche T1–T10 en suivant le cahier des charges et documenter les critères acceptés ou manquants.
- [ ] Tester les formulaires en lecture et en écriture avec des comptes membre et administrateur distincts; la validation récente a surtout couvert les pages GET.
- [ ] Tester les erreurs de validation, les droits insuffisants, les identifiants inexistants et les tentatives d’accès aux données d’un autre utilisateur.
- [ ] Vérifier les vues sur mobile et desktop, les liens de retour, les états vides et les messages de confirmation/erreur.
- [ ] Faire une recette d’administration avec un compte administrateur dédié. Les contrôles effectués avec un compte membre ne remplacent pas cette recette.

### Notifications et préférences

- [ ] Compléter et tester la correspondance entre tous les types d’alertes définis dans le cahier, les échéances et les préférences.
- [ ] Définir les règles métier pour les catégories sans échéance correspondante, notamment les documents manquants et les risques.
- [ ] Mettre en place et tester l’envoi e-mail avant d’activer les canaux « e-mail » ou « les deux ». À ce jour, l’envoi e-mail n’est pas configuré; la commande ne prétend pas envoyer ces messages.
- [ ] Vérifier l’idempotence, les rappels quotidiens, les échéances dépassées et les préférences désactivées sur une base de test isolée.

### Bibliothèque et profil

- [ ] Faire valider les textes juridiques, leur statut, leur vigueur et leurs métadonnées par une personne compétente; la bibliothèque ne constitue pas un avis juridique.
- [ ] Vérifier les recherches, filtres, pagination et affichage lorsque la base contient peu ou pas de textes.
- [ ] Vérifier toutes les règles de validation et la journalisation des modifications du profil.

### Administration, journal et organisations

- [ ] Tester les opérations d’ajout/modification et les protections de suppression des référentiels sur des données de test.
- [ ] Vérifier les permissions de chaque groupe et les cas de comptes désactivés, membres retirés et organisations archivées.
- [ ] Faire valider le masquage des données sensibles du journal d’audit selon la règle RG-18.
- [ ] Confirmer que les événements critiques de gestion des utilisateurs et organisations sont journalisés sans permettre la modification du journal.

### Validation technique

Dernière validation connue : `vendor/bin/phpunit --no-coverage` passe (**12 tests,
25 assertions**); l’analyse syntaxique PHP, `php spark routes` et `git diff --check`
ont également réussi. Des contrôles navigateur GET ont répondu correctement pour
plusieurs écrans membre et bibliothèque.

- [ ] Ajouter des tests automatisés couvrant les nouveaux contrôleurs, permissions, opérations POST et préférences.
- [ ] Refaire les vérifications de routes et les tests après toute modification ultérieure.
- [ ] Exécuter les tests sur une base isolée pour valider les contraintes et la persistance sans toucher aux données de démonstration.
- [ ] Vérifier les logs d’erreur et le rendu complet des écrans d’administration en session admin.

## Points de vigilance

- Les données T250 existantes ne doivent pas être supprimées pour effectuer la recette.
- Ne pas exécuter de seeder ou de commande qui écrit en base sans vérifier la cible et obtenir l’accord nécessaire.
- Les données et sources juridiques doivent être vérifiées; aucune règle ou conclusion juridique ne doit être fabriquée.
- Le statut de finalisation de T1–T10 reste **à confirmer après recette**, en particulier pour les parcours POST et administrateur.
