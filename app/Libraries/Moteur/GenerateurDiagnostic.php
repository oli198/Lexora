<?php

namespace App\Libraries\Moteur;

use App\Libraries\Audit;
use App\Libraries\ConditionsAffichage;
use CodeIgniter\Database\BaseConnection;
use DomainException;
use RuntimeException;
use Throwable;

class GenerateurDiagnostic
{
    private const VERSION_MOTEUR = '1.0';

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * @param list<string> $famillesActifs
     */
    public function estDisponible(int $juridictionId, array $famillesActifs): bool
    {
        foreach ($this->chargerReglesActives($juridictionId) as $regle) {
            foreach ($famillesActifs as $famille) {
                if ($this->estApplicable($regle['categorie_juridique'], $famille)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @return array{id: int, cree: bool}
     */
    public function generer(int $dossierId, int $userId): array
    {
        $dossier = $this->db->table('dossiers')
            ->where(['id' => $dossierId, 'deleted_at' => null])
            ->get()
            ->getRowArray();
        if ($dossier === null) {
            throw new DomainException('Dossier introuvable.');
        }

        $completude = (new Completude($this->db))->calculer($dossierId);
        if ($completude['statut'] !== 'pret_pour_analyse') {
            throw new DomainException('Complétez les informations obligatoires avant de lancer une analyse.');
        }

        $actifs = $this->db->table('actifs')
            ->select('actifs.*, categories_actifs.famille AS famille_actif')
            ->join('categories_actifs', 'categories_actifs.id = actifs.categorie_id')
            ->where(['dossier_id' => $dossierId, 'deleted_at' => null])
            ->orderBy('actifs.id')
            ->get()
            ->getResultArray();
        if ($actifs === []) {
            throw new DomainException('Déclarez au moins un actif avant de lancer une analyse.');
        }

        $regles = $this->chargerReglesActives((int) $dossier['juridiction_id']);
        if ($regles === []) {
            throw new DomainException('Aucune règle active et juridiquement validée n’est disponible pour cette juridiction.');
        }
        foreach ($regles as $regle) {
            if ($regle['sources'] === [] || $regle['actions'] === []) {
                throw new DomainException('Une version de règle active ne comporte pas de source ou d’action; faites-la vérifier par un juriste.');
            }
        }
        $reglesApplicables = array_values(array_filter(
            $regles,
            fn (array $regle): bool => $this->estApplicableAUnActif($regle, $actifs),
        ));
        if ($reglesApplicables === []) {
            throw new DomainException('Aucune règle active ne correspond à la famille des actifs de ce dossier.');
        }

        $reponses = $this->chargerReponses($dossierId);
        $faitsParActif = $this->indexerFaits($reponses, $actifs);
        $empreinte = $this->calculerEmpreinte($reponses, $reglesApplicables, $actifs);
        $dernier = $this->db->table('diagnostics')
            ->where('dossier_id', $dossierId)
            ->orderBy('numero_version', 'DESC')
            ->get()
            ->getRowArray();

        if ($dernier !== null
            && $dernier['statut'] !== 'remplace'
            && hash_equals($dernier['empreinte'], $empreinte)
        ) {
            return ['id' => (int) $dernier['id'], 'cree' => false];
        }
        if ($dernier !== null && $dernier['statut'] === 'en_revue') {
            throw new DomainException('Terminez ou annulez la revue juridique en cours avant de relancer une analyse.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transException(true)->transStart();

        try {
            $reference = 'DG-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $diagnosticId = $this->inserer('diagnostics', [
                'reference' => $reference,
                'dossier_id' => $dossierId,
                'numero_version' => (int) ($dernier['numero_version'] ?? 0) + 1,
                'statut' => 'genere',
                'niveau_risque_global' => 'non_evalue',
                'revue_requise' => 0,
                'genere_par' => $userId,
                'date_generation' => $now,
                'version_moteur' => self::VERSION_MOTEUR,
                'empreinte' => $empreinte,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($reponses as $reponse) {
                $this->inserer('diagnostic_faits', [
                    'diagnostic_id' => $diagnosticId,
                    'actif_id' => $reponse['actif_id'],
                    'definition_fait_id' => $reponse['definition_fait_id'],
                    'etat' => $reponse['etat'],
                    'valeur' => $reponse['valeur'],
                    'provenance' => $reponse['provenance'],
                ]);
            }

            $motifs = [];
            $niveaux = [];
            $risqueAVerifier = false;
            $this->evaluerRegles(
                $diagnosticId,
                $actifs,
                $faitsParActif,
                $reglesApplicables,
                $now,
                $motifs,
                $niveaux,
                $risqueAVerifier,
            );

            if ($risqueAVerifier) {
                $motifs['point_a_verifier'] = true;
            }
            if (in_array('eleve', $niveaux, true) || in_array('critique', $niveaux, true)) {
                $motifs['risque_eleve_critique'] = true;
            }

            foreach (array_keys($motifs) as $motif) {
                $this->inserer('diagnostic_motifs_revue', [
                    'diagnostic_id' => $diagnosticId,
                    'motif' => $motif,
                ]);
            }

            $niveauGlobal = (new CalculateurNiveauRisque())->global($niveaux, $risqueAVerifier);
            $this->mettreAJour('diagnostics', ['id' => $diagnosticId], [
                'niveau_risque_global' => $niveauGlobal,
                'revue_requise' => $motifs === [] ? 0 : 1,
                'updated_at' => $now,
            ]);

            if ($dernier !== null && $dernier['statut'] !== 'remplace') {
                $this->mettreAJour('diagnostics', ['id' => $dernier['id']], [
                    'statut' => 'remplace',
                    'remplace_par_id' => $diagnosticId,
                    'updated_at' => $now,
                ]);
            }

            (new Audit($this->db))->enregistrer(
                'diagnostic_genere',
                'diagnostic',
                $diagnosticId,
                $dossierId,
                null,
                [
                    'reference' => $reference,
                    'version' => (int) ($dernier['numero_version'] ?? 0) + 1,
                    'niveau_risque_global' => $niveauGlobal,
                    'revue_requise' => $motifs !== [],
                ],
            );

            $this->db->transComplete();
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        return ['id' => $diagnosticId, 'cree' => true];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function chargerReglesActives(int $juridictionId): array
    {
        $today = date('Y-m-d');
        $versions = $this->db->table('versions_regles vr')
            ->select('vr.id AS version_id, vr.numero_version, vr.intitule, vr.description, r.code AS regle_code, r.categorie_juridique')
            ->join('regles r', 'r.id = vr.regle_id')
            ->where([
                'vr.statut' => 'active',
                'r.juridiction_id' => $juridictionId,
                'r.archivee' => 0,
            ])
            ->where('vr.valide_par IS NOT NULL', null, false)
            ->where('vr.date_validation IS NOT NULL', null, false)
            ->where('vr.date_validite_debut <=', $today)
            ->groupStart()
            ->where('vr.date_validite_fin', null)
            ->orWhere('vr.date_validite_fin >=', $today)
            ->groupEnd()
            ->orderBy('r.code')
            ->orderBy('vr.numero_version')
            ->get()
            ->getResultArray();

        foreach ($versions as &$version) {
            $version['conditions'] = $this->db->table('conditions_regles')
                ->where('version_regle_id', $version['version_id'])
                ->orderBy('groupe')
                ->orderBy('ordre')
                ->get()
                ->getResultArray();
            $version['actions'] = $this->db->table('actions_regles')
                ->where('version_regle_id', $version['version_id'])
                ->orderBy('ordre')
                ->get()
                ->getResultArray();
            $version['sources'] = $this->db->table('regles_references rr')
                ->select('a.id, a.numero, a.intitule AS article_intitule, a.contenu, a.resume, a.statut_verification AS article_verification, t.code AS texte_code, t.intitule AS texte_intitule, t.version_label, t.reference_jo, t.url_officielle, t.statut_verification AS texte_verification, t.statut_vigueur')
                ->join('articles_juridiques a', 'a.id = rr.article_id')
                ->join('textes_juridiques t', 't.id = a.texte_id')
                ->where('rr.version_regle_id', $version['version_id'])
                ->orderBy('a.id')
                ->get()
                ->getResultArray();
        }
        unset($version);

        return $versions;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function chargerReponses(int $dossierId): array
    {
        return $this->db->table('reponses r')
            ->select('r.actif_id, r.definition_fait_id, r.etat, r.valeur, r.provenance')
            ->join('actifs a', 'a.id = r.actif_id', 'left')
            ->where('r.dossier_id', $dossierId)
            ->groupStart()
            ->where('r.actif_id', null)
            ->orWhere('a.deleted_at', null)
            ->groupEnd()
            ->orderBy('r.actif_id')
            ->orderBy('r.definition_fait_id')
            ->get()
            ->getResultArray();
    }

    /**
     * @param list<array<string, mixed>> $reponses
     * @param list<array<string, mixed>> $actifs
     * @return array<int, array<int, array{etat: string, valeur: mixed}>>
     */
    private function indexerFaits(array $reponses, array $actifs): array
    {
        $globaux = [];
        $parActif = [];
        foreach ($reponses as $reponse) {
            $fait = [
                'etat' => $reponse['etat'],
                'valeur' => json_decode((string) ($reponse['valeur'] ?? 'null'), true),
            ];
            if ($reponse['actif_id'] === null) {
                $globaux[(int) $reponse['definition_fait_id']] = $fait;
            } else {
                $parActif[(int) $reponse['actif_id']][(int) $reponse['definition_fait_id']] = $fait;
            }
        }

        $index = [];
        foreach ($actifs as $actif) {
            $actifId = (int) $actif['id'];
            $index[$actifId] = array_replace($globaux, $parActif[$actifId] ?? []);
        }

        return $index;
    }

    /**
     * @param list<array<string, mixed>> $reponses
     * @param list<array<string, mixed>> $regles
     * @param list<array<string, mixed>> $actifs
     */
    private function calculerEmpreinte(array $reponses, array $regles, array $actifs): string
    {
        $versions = [];
        foreach ($regles as $regle) {
            $versions[] = [
                'id' => (int) $regle['version_id'],
                'sources' => array_map(static fn (array $source): array => [
                    'id' => (int) $source['id'],
                    'numero' => $source['numero'],
                    'article_intitule' => $source['article_intitule'],
                    'contenu' => $source['contenu'],
                    'resume' => $source['resume'],
                    'article' => $source['article_verification'],
                    'texte_code' => $source['texte_code'],
                    'texte_intitule' => $source['texte_intitule'],
                    'version' => $source['version_label'],
                    'reference_jo' => $source['reference_jo'],
                    'url_officielle' => $source['url_officielle'],
                    'texte' => $source['texte_verification'],
                    'vigueur' => $source['statut_vigueur'],
                ], $regle['sources']),
            ];
        }

        return hash('sha256', json_encode([
            'moteur' => self::VERSION_MOTEUR,
            'reponses' => $reponses,
            'actifs' => array_map(static fn (array $actif): array => [
                'id' => (int) $actif['id'],
                'categorie_id' => (int) $actif['categorie_id'],
                'famille' => $actif['famille_actif'],
                'nom' => $actif['nom'],
                'description' => $actif['description'],
                'confidentialite' => $actif['niveau_confidentialite'],
                'date_creation' => $actif['date_creation'],
                'precision_date' => $actif['precision_date'],
                'statut_publication' => $actif['statut_publication'],
                'date_premiere_publication' => $actif['date_premiere_publication'],
            ], $actifs),
            'versions_regles' => $versions,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }

    /**
     * @param array<string, mixed> $regle
     * @param list<array<string, mixed>> $actifs
     */
    private function estApplicableAUnActif(array $regle, array $actifs): bool
    {
        foreach ($actifs as $actif) {
            if ($this->estApplicable($regle['categorie_juridique'], $actif['famille_actif'])) {
                return true;
            }
        }

        return false;
    }

    private function estApplicable(string $categorieJuridique, string $familleActif): bool
    {
        return match ($categorieJuridique) {
            'pi_marque', 'pi_brevet', 'pi_dessin_modele', 'pi_nom_commercial' => $familleActif === 'propriete_industrielle',
            'droit_auteur' => $familleActif === 'droit_auteur',
            'droits_voisins' => $familleActif === 'droits_voisins',
            'contrat', 'transversal' => true,
            default => false,
        };
    }

    /**
     * @param list<array<string, mixed>> $actifs
     * @param array<int, array<int, array{etat: string, valeur: mixed}>> $faitsParActif
     * @param list<array<string, mixed>> $regles
     * @param array<string, bool> $motifs
     * @param list<string> $niveaux
     */
    private function evaluerRegles(
        int $diagnosticId,
        array $actifs,
        array $faitsParActif,
        array $regles,
        string $now,
        array &$motifs,
        array &$niveaux,
        bool &$risqueAVerifier,
    ): void {
        $conditions = new ConditionsAffichage();
        $seuils = $this->db->table('seuils_risque')->get()->getResultArray();
        $informationsEnregistrees = [];

        foreach ($actifs as $actif) {
            $actifId = (int) $actif['id'];
            $faits = $faitsParActif[$actifId] ?? [];
            foreach ($regles as $regle) {
                if (! $this->estApplicable($regle['categorie_juridique'], $actif['famille_actif'])) {
                    continue;
                }
                $resultat = $conditions->evaluer($regle['conditions'], $faits);
                if ($resultat === 'faux') {
                    continue;
                }

                $inconnus = $this->faitsIndetermines($regle['conditions'], $faits, $conditions);
                $evaluation = [
                    'resultat' => $resultat,
                    'conditions' => $regle['conditions'],
                    'faits_indetermines' => $inconnus,
                    'version_moteur' => self::VERSION_MOTEUR,
                ];
                $justification = $resultat === 'vrai'
                    ? 'Les conditions de la règle sont remplies selon les faits figés dans ce diagnostic.'
                    : 'L’évaluation est indéterminée; au moins un fait nécessaire est absent ou inconnu.';

                $regleDeclencheeId = $this->inserer('regles_declenchees', [
                    'diagnostic_id' => $diagnosticId,
                    'version_regle_id' => $regle['version_id'],
                    'actif_id' => $actifId,
                    'resultat' => $resultat === 'vrai' ? 'declenchee' : 'indeterminee',
                    'justification' => $justification,
                    'evaluation' => json_encode($evaluation, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    'created_at' => $now,
                ]);

                if ($this->sourceAConfirmer($regle['sources'])) {
                    $motifs['source_a_confirmer'] = true;
                }
                if ($resultat === 'indetermine') {
                    $motifs['point_a_verifier'] = true;
                    $this->enregistrerFaitsManquants(
                        $diagnosticId,
                        $actifId,
                        $regleDeclencheeId,
                        $regle,
                        $inconnus,
                        $now,
                        $informationsEnregistrees,
                    );
                } else {
                    $this->appliquerActions(
                        $diagnosticId,
                        $actifId,
                        $regleDeclencheeId,
                        $regle['actions'],
                        $now,
                        $seuils,
                        $motifs,
                        $niveaux,
                        $risqueAVerifier,
                    );
                }
            }
        }
    }

    /**
     * @param list<array<string, mixed>> $conditions
     * @param array<int, array{etat: string, valeur: mixed}> $faits
     * @return list<int>
     */
    private function faitsIndetermines(array $conditions, array $faits, ConditionsAffichage $evaluateur): array
    {
        $groupes = [];
        foreach ($conditions as $condition) {
            $groupes[(int) $condition['groupe']][] = $condition;
        }

        $ids = [];
        foreach ($groupes as $conditionsDuGroupe) {
            if ($evaluateur->evaluer($conditionsDuGroupe, $faits) !== 'indetermine') {
                continue;
            }
            foreach ($conditionsDuGroupe as $condition) {
                if (in_array($condition['operateur'], ['manquant', 'renseigne'], true)) {
                    continue;
                }
                $faitId = (int) $condition['definition_fait_id'];
                if (! isset($faits[$faitId]) || $faits[$faitId]['etat'] !== 'repondu') {
                    $ids[$faitId] = $faitId;
                }
            }
        }

        return array_values($ids);
    }

    /**
     * @param list<array<string, mixed>> $conditions
     * @param array<int, array{etat: string, valeur: mixed}> $faits
     * @return list<int>
     */
    /**
     * @param array<string, mixed> $regle
     * @param list<int> $faitsIndetermines
     * @param array<string, bool> $informationsEnregistrees
     */
    private function enregistrerFaitsManquants(
        int $diagnosticId,
        int $actifId,
        int $regleDeclencheeId,
        array $regle,
        array $faitsIndetermines,
        string $now,
        array &$informationsEnregistrees,
    ): void {
        foreach ($faitsIndetermines as $faitId) {
            $cle = $actifId . ':' . $faitId;
            if (isset($informationsEnregistrees[$cle])) {
                continue;
            }

            $this->inserer('informations_manquantes', [
                'diagnostic_id' => $diagnosticId,
                'actif_id' => $actifId,
                'nature' => 'fait',
                'definition_fait_id' => $faitId,
                'type_document_id' => null,
                'regle_declenchee_id' => $regleDeclencheeId,
                'message' => 'Fait requis pour évaluer la règle ' . $regle['regle_code'] . '.',
                'created_at' => $now,
            ]);
            $informationsEnregistrees[$cle] = true;
        }
    }

    /**
     * @param list<array<string, mixed>> $actions
     * @param list<array<string, mixed>> $seuils
     * @param array<string, bool> $motifs
     * @param list<string> $niveaux
     */
    private function appliquerActions(
        int $diagnosticId,
        int $actifId,
        int $regleDeclencheeId,
        array $actions,
        string $now,
        array $seuils,
        array &$motifs,
        array &$niveaux,
        bool &$risqueAVerifier,
    ): void {
        foreach ($actions as $action) {
            switch ($action['type_action']) {
                case 'qualifier_protection':
                    $this->inserer('qualifications', [
                        'diagnostic_id' => $diagnosticId,
                        'actif_id' => $actifId,
                        'type_protection_id' => $action['type_protection_id'],
                        'conclusion' => $action['conclusion'],
                        'regle_declenchee_id' => $regleDeclencheeId,
                        'created_at' => $now,
                    ]);
                    if ($action['conclusion'] === 'a_verifier') {
                        $motifs['point_a_verifier'] = true;
                    }
                    break;

                case 'creer_risque':
                    $probabilite = $action['probabilite_defaut'] === null ? null : (int) $action['probabilite_defaut'];
                    $impact = $action['impact_defaut'] === null ? null : (int) $action['impact_defaut'];
                    if ($probabilite === null || $impact === null) {
                        $probabilite = null;
                        $impact = null;
                        $niveau = 'a_verifier';
                        $risqueAVerifier = true;
                    } else {
                        $niveau = (new CalculateurNiveauRisque())->depuisScore($probabilite * $impact, $seuils);
                    }
                    $this->inserer('risques', [
                        'diagnostic_id' => $diagnosticId,
                        'actif_id' => $actifId,
                        'type_risque_id' => $action['type_risque_id'],
                        'regle_declenchee_id' => $regleDeclencheeId,
                        'probabilite' => $probabilite,
                        'impact' => $impact,
                        'niveau' => $niveau,
                        'justification' => 'Risque associé à la règle validée; la cotation doit être interprétée avec ses critères de notation.',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                    $niveaux[] = $niveau;
                    break;

                case 'creer_recommandation':
                    $this->inserer('recommandations', [
                        'diagnostic_id' => $diagnosticId,
                        'regle_declenchee_id' => $regleDeclencheeId,
                        'risque_id' => null,
                        'actif_id' => $actifId,
                        'type' => $action['reco_type'],
                        'libelle' => $action['reco_libelle'],
                        'description' => $action['reco_description'],
                        'priorite' => $action['priorite'],
                        'organisme_id' => $action['organisme_id'],
                        'delai_indicatif_jours' => $action['delai_indicatif_jours'],
                        'origine' => 'moteur',
                        'ordre' => $action['ordre'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                    break;

                case 'demander_precisions':
                case 'signaler_a_verifier':
                    $motifs['point_a_verifier'] = true;
                    break;
            }
        }
    }

    /**
     * @param list<array<string, mixed>> $sources
     */
    private function sourceAConfirmer(array $sources): bool
    {
        foreach ($sources as $source) {
            if ($source['article_verification'] !== 'verifie'
                || $source['texte_verification'] !== 'verifie'
                || $source['statut_vigueur'] !== 'en_vigueur'
            ) {
                return true;
            }
        }

        return $sources === [];
    }

    /**
     * @param array<string, mixed> $donnees
     */
    private function inserer(string $table, array $donnees): int
    {
        if (! $this->db->table($table)->insert($donnees)) {
            $error = $this->db->error();
            throw new RuntimeException('Échec de l’écriture dans ' . $table . ' : ' . ($error['message'] ?? 'erreur inconnue'));
        }

        return (int) $this->db->insertID();
    }

    /**
     * @param array<string, int|string|null> $where
     * @param array<string, int|string|null> $donnees
     */
    private function mettreAJour(string $table, array $where, array $donnees): void
    {
        if (! $this->db->table($table)->where($where)->update($donnees)) {
            $error = $this->db->error();
            throw new RuntimeException('Échec de la mise à jour dans ' . $table . ' : ' . ($error['message'] ?? 'erreur inconnue'));
        }
    }
}
