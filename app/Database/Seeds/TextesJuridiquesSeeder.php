<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Textes juridiques, articles résumés avec leur statut de vérification et durées de protection sourcées. Dépend de ReferentielsSeeder.
 * Rejouable sans danger : ne fait rien si les données sont déjà présentes.
 */
class TextesJuridiquesSeeder extends Seeder
{
    public function run(): void
    {
        if ($this->db->table('textes_juridiques')->countAllResults() > 0) {
            echo "TextesJuridiquesSeeder : données déjà présentes, rien à faire.\n";

            return;
        }

        $instructions = [
            <<<'SQL'
SET @mg  = (SELECT id FROM juridictions WHERE code='MG')
SQL,
            <<<'SQL'
SET @int = (SELECT id FROM juridictions WHERE code='INT')
SQL,
            <<<'SQL'
INSERT INTO textes_juridiques
 (code, intitule, type_texte, numero, juridiction_id, domaine, date_adoption, date_promulgation, date_entree_vigueur,
  reference_jo, url_officielle, statut_vigueur, statut_verification, date_consultation, version_label, notes, created_at) VALUES
('ORD-89-019', 'Ordonnance n° 89-019 du 31 juillet 1989 relative à la propriété industrielle', 'ordonnance', '89-019', @mg,
 'propriete_industrielle', NULL, '1989-07-31', '1992-12-02', NULL, 'https://www.wipo.int/wipolex/fr/legislation/details/5313',
 'en_vigueur', 'verifie', '2026-11-29', '1989',
 'Texte intégral relu sur WIPO Lex. L''OMAPI indiquait en 2022 appliquer toujours cette ordonnance. Voir LOI-2017-049 : statut à confirmer auprès de l''OMAPI. Date du 31/07/1989 = date du texte.', NOW()),
('LOI-2017-049', 'Loi n° 2017-049 portant régime de protection de la propriété industrielle', 'loi', '2017-049', @mg,
 'propriete_industrielle', NULL, '2018-02-16', NULL, NULL, NULL,
 'a_confirmer', 'non_verifie', '2026-11-29', NULL,
 'Sources contradictoires : promulguée selon un rapport OMAPI 2018 (décret d''application attendu), jamais publiée au Journal officiel selon un commentaire de 2024. Texte non relu. À confirmer par écrit auprès de l''OMAPI avant toute utilisation.', NOW()),
('LOI-57-298', 'Loi n° 57-298 (propriété littéraire et artistique, ancien régime)', 'loi', '57-298', @mg,
 'droit_auteur', NULL, NULL, NULL, NULL, NULL,
 'abroge', 'non_verifie', '2026-11-29', '1957',
 'Abrogée par la loi 94-036 selon WIPO Lex. Utile pour le régime transitoire (œuvres antérieures à 1995) : à vérifier.', NOW()),
('LOI-94-036', 'Loi n° 94-036 portant sur la propriété littéraire et artistique', 'loi', '94-036', @mg,
 'droit_auteur', '1994-12-09', '1995-09-18', NULL, 'J.O. n° 2333 du 06.11.95',
 'https://www.wipo.int/wipolex/fr/legislation/details/5320',
 'en_vigueur', 'partiel', '2026-11-29', '1995',
 'Articles relus sur une copie reproduisant le Journal officiel ; le PDF officiel WIPO Lex n''a pas été recoupé. Articles 99 à 123 (droits voisins) non relus en entier.', NOW()),
('DEC-92-993', 'Décret n° 92-993 du 2 décembre 1992 d''application de l''ordonnance 89-019', 'decret', '92-993', @mg,
 'propriete_industrielle', NULL, '1992-12-02', NULL, NULL, NULL,
 'a_confirmer', 'non_verifie', '2026-11-29', NULL, 'Modifié par le décret 95-057 du 17 janvier 1995 selon WIPO Lex. Non relu.', NOW()),
('DEC-92-994', 'Décret n° 92-994 du 2 décembre 1992 portant création de l''OMAPI', 'decret', '92-994', @mg,
 'institutionnel', NULL, '1992-12-02', NULL, NULL, NULL,
 'a_confirmer', 'non_verifie', '2026-11-29', NULL, 'Un décret 2022-587 de réorganisation de l''OMAPI est cité par l''OMAPI : à vérifier.', NOW()),
('DEC-2022-587', 'Décret n° 2022-587 (réorganisation de l''OMAPI)', 'decret', '2022-587', @mg,
 'institutionnel', NULL, NULL, NULL, NULL, NULL,
 'a_confirmer', 'non_verifie', '2026-11-29', NULL, 'Cité dans un rapport d''activités OMAPI 2022. Non relu.', NOW()),
('DEC-98-434', 'Décret n° 98-434 du 16 juin 1998 portant création de l''OMDA', 'decret', '98-434', @mg,
 'institutionnel', NULL, '1998-06-16', NULL, NULL, NULL,
 'a_confirmer', 'non_verifie', '2026-11-29', NULL, 'Modifié par le décret 2011-606 selon WIPO Lex. Non relu en entier.', NOW()),
('DEC-98-435', 'Décret n° 98-435 sur la perception des droits d''auteur et droits voisins', 'decret', '98-435', @mg,
 'institutionnel', NULL, NULL, NULL, NULL, NULL,
 'a_confirmer', 'non_verifie', '2026-11-29', NULL, 'WIPO Lex liste aussi un décret 2018-069 sur le même sujet : lequel est en vigueur reste à vérifier.', NOW()),
('DEC-2018-069', 'Décret n° 2018-069 (règles générales de perception des droits)', 'decret', '2018-069', @mg,
 'institutionnel', NULL, NULL, NULL, NULL, NULL,
 'a_confirmer', 'non_verifie', '2026-11-29', NULL, 'Cité par WIPO Lex. Non relu.', NOW()),
('CONV-PARIS', 'Convention de Paris pour la protection de la propriété industrielle', 'convention', NULL, @int,
 'international', NULL, NULL, NULL, NULL, NULL,
 'a_confirmer', 'non_verifie', '2026-11-29', NULL, 'Rattachée à l''ordonnance 89-019 par WIPO Lex. Statut de Madagascar et date d''effet à vérifier.', NOW()),
('TRAITE-PCT', 'Traité de coopération en matière de brevets (PCT)', 'convention', NULL, @int,
 'international', NULL, NULL, NULL, NULL, NULL,
 'a_confirmer', 'non_verifie', '2026-11-29', NULL, 'Rattaché à l''ordonnance 89-019 par WIPO Lex. Statut de Madagascar à vérifier.', NOW()),
('ACCORD-ADPIC', 'Accord sur les aspects des droits de propriété intellectuelle qui touchent au commerce (ADPIC)', 'convention', NULL, @int,
 'international', NULL, NULL, NULL, NULL, NULL,
 'a_confirmer', 'non_verifie', '2026-11-29', NULL, 'Ratification par Madagascar en 1995 selon la stratégie nationale d''innovation en PI. À vérifier.', NOW())
SQL,
            <<<'SQL'
UPDATE textes_juridiques SET remplace_texte_id = (SELECT id FROM (SELECT id FROM textes_juridiques WHERE code='LOI-57-298') x)
 WHERE code='LOI-94-036'
SQL,
            <<<'SQL'
SET @ord = (SELECT id FROM textes_juridiques WHERE code='ORD-89-019')
SQL,
            <<<'SQL'
INSERT INTO articles_juridiques (texte_id, numero, intitule, resume, statut_verification, date_consultation, mots_cles, created_at) VALUES
(@ord,'5','Nouveauté de l''invention','La nouveauté s''apprécie avant la date de dépôt ; une divulgation publique antérieure la détruit, avec une exception limitée aux expositions officiellement reconnues, dans un délai de six mois.','verifie','2026-11-29','brevet nouveauté divulgation',NOW()),
(@ord,'8','Exclusions de la brevetabilité','Certains objets sont exclus du brevet, notamment les logiciels et les méthodes, systèmes ou plans dépourvus de solution technique concrète.','verifie','2026-11-29','brevet exclusion logiciel méthode',NOW()),
(@ord,'10','Durée du brevet','Le brevet dure quinze ans à compter du dépôt, avec une prolongation possible de cinq ans.','verifie','2026-11-29','brevet durée',NOW()),
(@ord,'16','Invention d''un salarié','Pour une invention réalisée par un salarié, le droit revient à l''employeur dans les conditions du texte (régime distinct du droit d''auteur).','verifie','2026-11-29','brevet salarié employeur titularité',NOW()),
(@ord,'55','Définition de la marque','La marque est un signe distinctif de produits ou services : dénominations, emblèmes, dessins, slogans, etc.','verifie','2026-11-29','marque signe distinctif logo',NOW()),
(@ord,'57','Conditions de validité de la marque','Le signe ne doit pas porter atteinte à des droits antérieurs (alinéa 4).','verifie','2026-11-29','marque droits antérieurs',NOW()),
(@ord,'58','Droit sur la marque','Le droit sur la marque revient au premier déposant ; l''usage seul ne confère pas un droit exclusif équivalent.','verifie','2026-11-29','marque premier déposant dépôt',NOW()),
(@ord,'62-64','Examen de la demande de marque','L''office examine la demande, y compris au regard des droits antérieurs.','verifie','2026-11-29','marque examen OMAPI',NOW()),
(@ord,'65','Certificat d''enregistrement','Le certificat indique si la marque a été « examinée » ou « non examinée ».','verifie','2026-11-29','marque certificat examinée',NOW()),
(@ord,'69','Durée de la marque','La marque est protégée dix ans, renouvelables.','verifie','2026-11-29','marque durée renouvellement',NOW()),
(@ord,'71','Transmission de la marque','Le transfert de la marque est inscrit au registre spécial pour être opposable.','verifie','2026-11-29','marque cession registre',NOW()),
(@ord,'73','Licence de marque','Le contrat de licence de marque doit être écrit, sous peine de nullité.','verifie','2026-11-29','marque licence écrit nullité',NOW()),
(@ord,'77','Inscription des actes','Les actes relatifs à la marque sont inscrits au registre spécial.','verifie','2026-11-29','marque inscription registre',NOW()),
(@ord,'83','Déchéance de la marque','Le non-usage de la marque pendant trois ans peut entraîner la déchéance (alinéa 4).','verifie','2026-11-29','marque déchéance non-usage',NOW()),
(@ord,'88','Dessins et modèles : cumul','La protection des dessins et modèles s''entend sans préjudice des droits résultant d''autres textes, d''où un cumul possible avec le droit d''auteur.','verifie','2026-11-29','dessin modèle cumul droit auteur',NOW()),
(@ord,'94','Dessin ou modèle d''un salarié','Le droit sur un dessin ou modèle créé par un salarié revient à l''employeur dans les conditions du texte.','verifie','2026-11-29','dessin modèle salarié employeur',NOW()),
(@ord,'106-107','Durée des dessins et modèles','Protection de cinq ans, renouvelable deux fois.','verifie','2026-11-29','dessin modèle durée renouvellement',NOW()),
(@ord,'117-120','Nom commercial','Régime de la dénomination d''entreprise, distinct de la marque : droits antérieurs et risque de confusion.','verifie','2026-11-29','nom commercial confusion',NOW()),
(@ord,'125','Durée du nom commercial','Protection de dix ans, renouvelable (point de départ à vérifier).','partiel','2026-11-29','nom commercial durée',NOW())
SQL,
            <<<'SQL'
SET @loi = (SELECT id FROM textes_juridiques WHERE code='LOI-94-036')
SQL,
            <<<'SQL'
INSERT INTO articles_juridiques (texte_id, numero, intitule, resume, statut_verification, date_consultation, mots_cles, created_at) VALUES
(@loi,'1','Droit exclusif de l''auteur','L''auteur d''une œuvre de l''esprit jouit d''un droit exclusif du seul fait de la création.','verifie','2026-11-29','droit auteur création',NOW()),
(@loi,'5','Œuvres protégées','Liste d''œuvres protégées (littéraires, musicales, photographiques, arts appliqués, logiciels, etc.).','verifie','2026-11-29','œuvres protégées logiciel musique photographie',NOW()),
(@loi,'10','Auteur et contrat','Le créateur reste l''auteur, même lorsqu''il travaille dans le cadre d''un contrat de travail ou de commande.','verifie','2026-11-29','auteur salarié commande titularité',NOW()),
(@loi,'19','Logiciel créé par un salarié','Pour un logiciel créé par un employé, les droits sont exercés par l''employeur, sauf stipulation contraire.','verifie','2026-11-29','logiciel salarié employeur titularité',NOW()),
(@loi,'37','Autorisation de l''auteur','Toute reproduction ou représentation faite sans le consentement de l''auteur est illicite.','verifie','2026-11-29','autorisation reproduction représentation',NOW()),
(@loi,'42-48','Exceptions au droit d''auteur','Exceptions limitées au droit exclusif (par exemple usage privé, citation).','partiel','2026-11-29','exceptions copie privée citation',NOW()),
(@loi,'51','Utilisation d''un logiciel','L''utilisation d''un logiciel non expressément autorisée est illicite.','verifie','2026-11-29','logiciel licence utilisation',NOW()),
(@loi,'52','Durée du droit d''auteur','Le droit patrimonial dure la vie de l''auteur et soixante-dix ans après son décès.','verifie','2026-11-29','durée droit auteur',NOW()),
(@loi,'57','Durée pour le logiciel','Pour le logiciel, la protection est de vingt-cinq ans à compter de la création.','verifie','2026-11-29','logiciel durée',NOW()),
(@loi,'62','Cession de droits','Chaque droit cédé doit être mentionné distinctement, avec l''étendue, la destination, le lieu et la durée.','verifie','2026-11-29','cession droits mentions',NOW())
SQL,
            <<<'SQL'
INSERT INTO durees_protection
 (type_protection_id, categorie_id, duree_annees, supplement_annees, point_depart, renouvelable, renouvellement_annees, renouvellements_max, article_id, created_at) VALUES
((SELECT id FROM types_protection WHERE code='MARQUE'), NULL, 10, NULL, 'depot', 1, NULL, NULL,
 (SELECT id FROM articles_juridiques WHERE texte_id=@ord AND numero='69'), NOW()),
((SELECT id FROM types_protection WHERE code='BREVET'), NULL, 15, 5, 'depot', 0, NULL, NULL,
 (SELECT id FROM articles_juridiques WHERE texte_id=@ord AND numero='10'), NOW()),
((SELECT id FROM types_protection WHERE code='DESSIN_MODELE'), NULL, 5, NULL, 'depot', 1, 5, 2,
 (SELECT id FROM articles_juridiques WHERE texte_id=@ord AND numero='106-107'), NOW()),
((SELECT id FROM types_protection WHERE code='DROIT_AUTEUR'), NULL, 70, NULL, 'deces_auteur', 0, NULL, NULL,
 (SELECT id FROM articles_juridiques WHERE texte_id=@loi AND numero='52'), NOW()),
((SELECT id FROM types_protection WHERE code='DROIT_AUTEUR'), (SELECT id FROM categories_actifs WHERE code='logiciel'), 25, NULL, 'creation', 0, NULL, NULL,
 (SELECT id FROM articles_juridiques WHERE texte_id=@loi AND numero='57'), NOW()),
((SELECT id FROM types_protection WHERE code='DROIT_AUTEUR'), (SELECT id FROM categories_actifs WHERE code='code_source'), 25, NULL, 'creation', 0, NULL, NULL,
 (SELECT id FROM articles_juridiques WHERE texte_id=@loi AND numero='57'), NOW())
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

        echo "TextesJuridiquesSeeder : " . count($instructions) . " instructions exécutées.\n";
    }
}
