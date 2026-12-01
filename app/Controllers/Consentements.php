<?php

namespace App\Controllers;

use App\Libraries\AccesDossier;
use App\Libraries\Audit;
use CodeIgniter\Exceptions\PageNotFoundException;
use RuntimeException;

class Consentements extends BaseController
{
    public function textes()
    {
        $config = config('TextesLegaux');
        $acceptations = db_connect()->table('acceptations_textes')
            ->where('user_id', auth()->user()->id)
            ->orderBy('acceptee_le', 'DESC')
            ->get()
            ->getResultArray();

        return view('consentements/textes', [
            'title' => 'Textes et acceptations',
            'config' => $config,
            'acceptations' => $acceptations,
        ]);
    }

    public function accepterTexte(string $type)
    {
        $config = config('TextesLegaux');
        [$version, $url] = match ($type) {
            'conditions' => [$config->conditionsVersion, $config->conditionsUrl],
            'confidentialite' => [$config->confidentialiteVersion, $config->confidentialiteUrl],
            default => throw PageNotFoundException::forPageNotFound(),
        };

        if ($url === '' || $version === '') {
            return redirect()->back()->with('error', 'Le texte et sa version doivent être configurés avant de pouvoir les accepter.');
        }

        $userId = (int) auth()->user()->id;
        $db = db_connect();
        $existing = $db->table('acceptations_textes')
            ->where(['user_id' => $userId, 'type_texte' => $type, 'version' => $version])
            ->countAllResults();
        if ($existing > 0) {
            return redirect()->back()->with('success', 'Cette version est déjà acceptée.');
        }

        $now = date('Y-m-d H:i:s');
        if (! $db->table('acceptations_textes')->insert([
            'user_id' => $userId,
            'type_texte' => $type,
            'version' => $version,
            'acceptee_le' => $now,
            'created_at' => $now,
        ])) {
            throw new RuntimeException('L’enregistrement de l’acceptation a échoué.');
        }

        (new Audit())->enregistrer('acceptation_texte', 'acceptation_texte', (int) $db->insertID(), null, null, [
            'type' => $type,
            'version' => $version,
        ]);

        return redirect()->to(site_url('consentements/textes'))->with('success', 'Acceptation enregistrée.');
    }

    public function dossier(int $dossierId)
    {
        if ((new AccesDossier())->trouverDossierProprietaire($dossierId) === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $consentements = db_connect()->table('consentements')
            ->where(['dossier_id' => $dossierId, 'user_id' => auth()->user()->id])
            ->orderBy('accorde_le', 'DESC')
            ->get()
            ->getResultArray();

        return view('consentements/dossier', [
            'title' => 'Consentements du dossier',
            'dossierId' => $dossierId,
            'consentements' => $consentements,
        ]);
    }

    public function accorder(int $dossierId)
    {
        if ((new AccesDossier())->trouverDossierProprietaire($dossierId) === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $type = (string) $this->request->getPost('type');
        if (! in_array($type, ['ia', 'partage_juriste'], true)) {
            return redirect()->back()->with('error', 'Type de consentement invalide.');
        }

        $userId = (int) auth()->user()->id;
        $db = db_connect();
        $active = $db->table('consentements')
            ->where(['dossier_id' => $dossierId, 'user_id' => $userId, 'type' => $type])
            ->where('retire_le', null)
            ->countAllResults();
        if ($active > 0) {
            return redirect()->back()->with('success', 'Ce consentement est déjà actif.');
        }

        $now = date('Y-m-d H:i:s');
        if (! $db->table('consentements')->insert([
            'dossier_id' => $dossierId,
            'user_id' => $userId,
            'type' => $type,
            'perimetre' => null,
            'accorde_le' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ])) {
            throw new RuntimeException('L’enregistrement du consentement a échoué.');
        }

        $consentementId = (int) $db->insertID();
        (new Audit())->enregistrer('consentement_accorde', 'consentement', $consentementId, $dossierId, null, [
            'type' => $type,
        ]);

        return redirect()->back()->with('success', 'Consentement enregistré.');
    }

    public function retirer(int $dossierId, int $consentementId)
    {
        if ((new AccesDossier())->trouverDossierProprietaire($dossierId) === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $db = db_connect();
        $consentement = $db->table('consentements')
            ->where([
                'id' => $consentementId,
                'dossier_id' => $dossierId,
                'user_id' => auth()->user()->id,
            ])
            ->where('retire_le', null)
            ->get()
            ->getRowArray();
        if ($consentement === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $now = date('Y-m-d H:i:s');
        $db->transException(true)->transStart();
        if (! $db->table('consentements')->where('id', $consentementId)->update([
            'retire_le' => $now,
            'updated_at' => $now,
        ])) {
            $db->transRollback();
            throw new RuntimeException('Le retrait du consentement a échoué.');
        }
        if ($consentement['type'] === 'partage_juriste') {
            $assignations = $db->table('assignations_revue a')
                ->select('a.id, a.diagnostic_id')
                ->join('diagnostics d', 'd.id = a.diagnostic_id')
                ->where('d.dossier_id', $dossierId)
                ->whereIn('a.statut', ['en_attente', 'acceptee'])
                ->get()
                ->getResultArray();
            foreach ($assignations as $assignation) {
                if (! $db->table('assignations_revue')->where('id', $assignation['id'])->update([
                    'statut' => 'annulee',
                    'date_fin' => $now,
                    'updated_at' => $now,
                ])) {
                    $db->transRollback();
                    throw new RuntimeException('L’annulation d’une revue en cours a échoué.');
                }
                (new Audit($db))->enregistrer('revue_annulee_consentement_retire', 'assignation_revue', (int) $assignation['id'], $dossierId, [
                    'statut' => 'en_attente_ou_acceptee',
                ], [
                    'statut' => 'annulee',
                    'consentement_id' => $consentementId,
                ]);
            }
        }
        $db->transComplete();

        (new Audit())->enregistrer('consentement_retire', 'consentement', $consentementId, $dossierId, [
            'type' => $consentement['type'],
        ], [
            'retire_le' => $now,
        ]);

        return redirect()->back()->with('success', 'Consentement retiré.');
    }
}
