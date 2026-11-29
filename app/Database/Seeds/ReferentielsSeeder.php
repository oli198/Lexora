<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Juridictions, organismes (OMAPI, OMDA, OMPI), catégories d'actifs, types de protection, rôles des parties, types de documents.
 * Rejouable sans danger : ne fait rien si les données sont déjà présentes.
 */
class ReferentielsSeeder extends Seeder
{
    public function run(): void
    {
        if ($this->db->table('juridictions')->countAllResults() > 0) {
            echo "ReferentielsSeeder : données déjà présentes, rien à faire.\n";

            return;
        }

        $instructions = [
            <<<'SQL'
INSERT INTO juridictions (code, nom, est_nationale, created_at) VALUES
('MG',  'Madagascar',    1, NOW()),
('INT', 'International', 0, NOW())
SQL,
            <<<'SQL'
INSERT INTO organismes (code, nom, competence, description, site_web, juridiction_id, created_at) VALUES
('OMAPI', 'Office malgache de la propriété industrielle', 'propriete_industrielle',
 'Reçoit les dépôts et enregistre les actes affectant les droits de propriété industrielle (marques, brevets, dessins et modèles, noms commerciaux). Tarifs et procédures : à consulter sur le site officiel.',
 'http://www.omapi.mg', (SELECT id FROM juridictions WHERE code='MG'), NOW()),
('OMDA',  'Office malgache du droit d''auteur', 'droit_auteur',
 'Protège, défend et gère les droits patrimoniaux des auteurs et des artistes-interprètes. Des droits voisins ne sont pas forcément inscriptibles : à vérifier.',
 NULL, (SELECT id FROM juridictions WHERE code='MG'), NOW()),
('OMPI',  'Organisation mondiale de la propriété intellectuelle', 'international',
 'Fournit la base documentaire WIPO Lex, source de référence pour les textes.',
 'https://www.wipo.int/wipolex', (SELECT id FROM juridictions WHERE code='INT'), NOW())
SQL,
            <<<'SQL'
INSERT INTO categories_actifs (code, libelle, famille, ordre, actif, created_at) VALUES
('marque_verbale',       'Nom ou marque verbale',                     'propriete_industrielle',  1, 1, NOW()),
('marque_figurative',    'Logo ou marque figurative',                 'propriete_industrielle',  2, 1, NOW()),
('nom_commercial',       'Nom commercial',                            'propriete_industrielle',  3, 1, NOW()),
('invention',            'Invention ou innovation technique',         'propriete_industrielle',  4, 1, NOW()),
('dessin_modele',        'Dessin ou modèle industriel',               'propriete_industrielle',  5, 1, NOW()),
('indication_geographique','Indication géographique (hors MVP)',      'propriete_industrielle',  6, 0, NOW()),
('oeuvre_litteraire',    'Œuvre littéraire, livre ou article',        'droit_auteur',           10, 1, NOW()),
('photographie',         'Photographie',                              'droit_auteur',           11, 1, NOW()),
('musique',              'Composition musicale',                      'droit_auteur',           12, 1, NOW()),
('illustration_peinture','Illustration ou peinture',                  'droit_auteur',           13, 1, NOW()),
('film_video',           'Film ou vidéo',                             'droit_auteur',           14, 1, NOW()),
('logiciel',             'Logiciel',                                  'droit_auteur',           15, 1, NOW()),
('code_source',          'Code source',                               'droit_auteur',           16, 1, NOW()),
('interface_graphique',  'Interface graphique',                       'droit_auteur',           17, 1, NOW()),
('creation_numerique',   'Création numérique',                        'droit_auteur',           18, 1, NOW()),
('enregistrement_sonore','Enregistrement sonore (phonogramme)',       'droits_voisins',         20, 1, NOW()),
('enregistrement_video', 'Enregistrement audiovisuel (vidéogramme)',  'droits_voisins',         21, 1, NOW()),
('interpretation',       'Interprétation artistique',                 'droits_voisins',         22, 1, NOW()),
('autre',                'Autre création',                            'transversal',            90, 1, NOW())
SQL,
            <<<'SQL'
INSERT INTO types_protection (code, libelle, famille, necessite_enregistrement, organisme_id, created_at) VALUES
('MARQUE',        'Marque',                                  'propriete_industrielle', 1, (SELECT id FROM organismes WHERE code='OMAPI'), NOW()),
('BREVET',        'Brevet d''invention',                     'propriete_industrielle', 1, (SELECT id FROM organismes WHERE code='OMAPI'), NOW()),
('DESSIN_MODELE', 'Dessin ou modèle industriel',             'propriete_industrielle', 1, (SELECT id FROM organismes WHERE code='OMAPI'), NOW()),
('NOM_COMMERCIAL','Nom commercial',                          'propriete_industrielle', 1, (SELECT id FROM organismes WHERE code='OMAPI'), NOW()),
('DROIT_AUTEUR',  'Droit d''auteur',                         'droit_auteur',           0, (SELECT id FROM organismes WHERE code='OMDA'),  NOW()),
('DV_INTERPRETE', 'Droits voisins de l''artiste-interprète', 'droits_voisins',        0, (SELECT id FROM organismes WHERE code='OMDA'),  NOW()),
('DV_PHONOGRAMME','Droits voisins du producteur de phonogrammes','droits_voisins',    0, (SELECT id FROM organismes WHERE code='OMDA'),  NOW()),
('DV_VIDEOGRAMME','Droits voisins du producteur de vidéogrammes','droits_voisins',    0, (SELECT id FROM organismes WHERE code='OMDA'),  NOW())
SQL,
            <<<'SQL'
INSERT INTO roles_parties (code, libelle, famille, description, created_at) VALUES
('auteur',                 'Auteur',                          'droit_auteur',           NULL, NOW()),
('coauteur',               'Coauteur',                        'droit_auteur',           NULL, NOW()),
('contributeur',           'Contributeur',                    'transversal',            NULL, NOW()),
('titulaire_patrimonial',  'Titulaire des droits patrimoniaux','droit_auteur',          NULL, NOW()),
('employeur',              'Employeur',                       'transversal',            NULL, NOW()),
('prestataire',            'Prestataire externe',             'transversal',            NULL, NOW()),
('commanditaire',          'Commanditaire',                   'transversal',            NULL, NOW()),
('cessionnaire',           'Cessionnaire',                    'transversal',            NULL, NOW()),
('licencie',               'Licencié',                        'transversal',            NULL, NOW()),
('inventeur',              'Inventeur',                       'propriete_industrielle', NULL, NOW()),
('deposant',               'Déposant ou titulaire du titre',  'propriete_industrielle', NULL, NOW()),
('artiste_interprete',     'Artiste-interprète',              'droits_voisins',         NULL, NOW()),
('producteur_phonogramme', 'Producteur de phonogramme',       'droits_voisins',         NULL, NOW()),
('producteur_videogramme', 'Producteur de vidéogramme',       'droits_voisins',         NULL, NOW()),
('organisme_diffusion',    'Organisme de diffusion (hors MVP : droits à vérifier)','droits_voisins', NULL, NOW())
SQL,
            <<<'SQL'
INSERT INTO types_documents (code, libelle, categorie, description, created_at) VALUES
('preuve_creation_source',  'Preuve de création : fichier source ou historique', 'preuve_creation', NULL, NOW()),
('preuve_creation_horodatage','Preuve de création : horodatage ou dépôt',        'preuve_creation', 'Un justificatif conservé ne constitue pas automatiquement une preuve incontestable de titularité.', NOW()),
('contrat_travail',         'Contrat de travail',                 'contrat',      NULL, NOW()),
('contrat_prestation',      'Contrat de prestation',              'contrat',      NULL, NOW()),
('contrat_cession',         'Contrat de cession de droits',       'contrat',      NULL, NOW()),
('contrat_licence',         'Contrat de licence',                 'contrat',      NULL, NOW()),
('licence_logicielle',      'Licence d''un composant logiciel',   'justificatif', NULL, NOW()),
('autorisation_exploitation','Autorisation d''exploitation',      'justificatif', NULL, NOW()),
('recherche_anteriorite',   'Résultat de recherche d''antériorité','justificatif', 'Recherche réalisée manuellement ; LEXORA ne la réalise pas.', NOW()),
('depot_omapi',             'Justificatif de dépôt OMAPI',        'correspondance_organisme', NULL, NOW()),
('correspondance_omda',     'Correspondance OMDA',                'correspondance_organisme', NULL, NOW()),
('autre',                   'Autre document',                     'autre',        NULL, NOW())
SQL,
        ];

        $this->db->transException(true)->transStart();

        try {
            foreach ($instructions as $sql) {
                $this->db->query($sql);
            }
            $this->db->transComplete();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        echo "ReferentielsSeeder : " . count($instructions) . " instructions exécutées.\n";
    }
}
