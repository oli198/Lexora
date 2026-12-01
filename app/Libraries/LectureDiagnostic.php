<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

class LectureDiagnostic
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function chargerRegles(int $diagnosticId): array
    {
        $regles = $this->db->table('regles_declenchees rd')
            ->select('rd.id, rd.actif_id, rd.resultat, rd.justification, vr.id AS version_id, vr.numero_version, vr.intitule, r.code, actif.nom AS actif_nom')
            ->join('versions_regles vr', 'vr.id = rd.version_regle_id')
            ->join('regles r', 'r.id = vr.regle_id')
            ->join('actifs actif', 'actif.id = rd.actif_id', 'left')
            ->where('rd.diagnostic_id', $diagnosticId)
            ->orderBy('r.code')
            ->orderBy('rd.actif_id')
            ->get()
            ->getResultArray();

        foreach ($regles as &$regle) {
            $regle['sources'] = $this->db->table('regles_references rr')
                ->select('t.intitule AS texte_intitule, t.version_label, t.reference_jo, t.url_officielle, t.statut_vigueur, t.statut_verification AS texte_verification, a.numero, a.intitule AS article_intitule, a.statut_verification AS article_verification')
                ->join('articles_juridiques a', 'a.id = rr.article_id')
                ->join('textes_juridiques t', 't.id = a.texte_id')
                ->where('rr.version_regle_id', $regle['version_id'])
                ->orderBy('a.numero')
                ->get()
                ->getResultArray();
        }
        unset($regle);

        return $regles;
    }
}
