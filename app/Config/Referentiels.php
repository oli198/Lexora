<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Referentiels extends BaseConfig
{
    public array $items = [
        'types-documents' => [
            'table' => 'types_documents', 'label' => 'Types de documents',
            'fields' => [
                'code' => ['label' => 'Code', 'type' => 'text', 'required' => true, 'max' => 50],
                'libelle' => ['label' => 'Libellé', 'type' => 'text', 'required' => true, 'max' => 150],
                'categorie' => ['label' => 'Catégorie', 'type' => 'enum', 'required' => true, 'values' => ['preuve_creation', 'contrat', 'justificatif', 'correspondance_organisme', 'autre']],
                'description' => ['label' => 'Description', 'type' => 'textarea'],
            ],
            'references' => [['documents', 'type_document_id'], ['informations_manquantes', 'type_document_id']],
        ],
        'juridictions' => [
            'table' => 'juridictions', 'label' => 'Juridictions',
            'fields' => [
                'code' => ['label' => 'Code', 'type' => 'text', 'required' => true, 'max' => 10],
                'nom' => ['label' => 'Nom', 'type' => 'text', 'required' => true, 'max' => 120],
                'est_nationale' => ['label' => 'Juridiction nationale', 'type' => 'checkbox'],
            ],
            'references' => [['organisations', 'juridiction_id'], ['profils', 'juridiction_id'], ['dossiers', 'juridiction_id'], ['textes_juridiques', 'juridiction_id'], ['regles', 'juridiction_id']],
        ],
        'organismes' => [
            'table' => 'organismes', 'label' => 'Organismes',
            'fields' => [
                'code' => ['label' => 'Code', 'type' => 'text', 'required' => true, 'max' => 20],
                'nom' => ['label' => 'Nom', 'type' => 'text', 'required' => true, 'max' => 190],
                'competence' => ['label' => 'Compétence', 'type' => 'enum', 'required' => true, 'values' => ['propriete_industrielle', 'droit_auteur', 'international']],
                'description' => ['label' => 'Description', 'type' => 'textarea'],
                'site_web' => ['label' => 'Site web', 'type' => 'url', 'max' => 255],
                'juridiction_id' => ['label' => 'Juridiction', 'type' => 'select', 'table' => 'juridictions', 'label_field' => 'nom'],
            ],
            'references' => [['types_protection', 'organisme_id'], ['recommandations', 'organisme_id']],
        ],
        'categories-actifs' => [
            'table' => 'categories_actifs', 'label' => 'Catégories d’actifs',
            'fields' => [
                'code' => ['label' => 'Code', 'type' => 'text', 'required' => true, 'max' => 50],
                'libelle' => ['label' => 'Libellé', 'type' => 'text', 'required' => true, 'max' => 150],
                'famille' => ['label' => 'Famille', 'type' => 'enum', 'required' => true, 'values' => ['propriete_industrielle', 'droit_auteur', 'droits_voisins', 'transversal']],
                'description' => ['label' => 'Description', 'type' => 'textarea'],
                'ordre' => ['label' => 'Ordre', 'type' => 'number'],
                'actif' => ['label' => 'Actif', 'type' => 'checkbox'],
            ],
            'references' => [['actifs', 'categorie_id'], ['questionnaires', 'categorie_id'], ['durees_protection', 'categorie_id']],
        ],
        'types-protection' => [
            'table' => 'types_protection', 'label' => 'Types de protection',
            'fields' => [
                'code' => ['label' => 'Code', 'type' => 'text', 'required' => true, 'max' => 50],
                'libelle' => ['label' => 'Libellé', 'type' => 'text', 'required' => true, 'max' => 150],
                'famille' => ['label' => 'Famille', 'type' => 'enum', 'required' => true, 'values' => ['propriete_industrielle', 'droit_auteur', 'droits_voisins', 'transversal']],
                'necessite_enregistrement' => ['label' => 'Enregistrement nécessaire', 'type' => 'checkbox'],
                'organisme_id' => ['label' => 'Organisme', 'type' => 'select', 'table' => 'organismes', 'label_field' => 'nom'],
            ],
            'references' => [['durees_protection', 'type_protection_id'], ['qualifications', 'type_protection_id'], ['titres_pi', 'type_protection_id']],
        ],
        'roles-parties' => [
            'table' => 'roles_parties', 'label' => 'Rôles des parties',
            'fields' => [
                'code' => ['label' => 'Code', 'type' => 'text', 'required' => true, 'max' => 50],
                'libelle' => ['label' => 'Libellé', 'type' => 'text', 'required' => true, 'max' => 150],
                'famille' => ['label' => 'Famille', 'type' => 'enum', 'required' => true, 'values' => ['propriete_industrielle', 'droit_auteur', 'droits_voisins', 'transversal']],
                'description' => ['label' => 'Description', 'type' => 'textarea'],
            ],
            'references' => [['actif_parties', 'role_id']],
        ],
    ];
}
