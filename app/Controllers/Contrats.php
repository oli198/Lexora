<?php

namespace App\Controllers;

use App\Libraries\AccesDossier;
use App\Libraries\Audit;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use RuntimeException;

class Contrats extends BaseController
{
    private const TYPES = [
        'cession',
        'licence',
        'autorisation_exploitation',
        'prestation',
        'travail',
        'licence_informatique',
        'commande_publicite',
        'autre',
    ];

    public function index(int $dossierId)
    {
        if ((new AccesDossier())->trouverDossierProprietaire($dossierId) === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $db = db_connect();
        $contrats = $db->table('contrats')->where(['dossier_id' => $dossierId, 'deleted_at' => null])->orderBy('date_fin')->get()->getResultArray();
        $dateLimite = date('Y-m-d', strtotime('+30 days'));
        $aEcheance = array_values(array_filter($contrats, static fn (array $contrat): bool => $contrat['date_fin'] !== null && $contrat['date_fin'] <= $dateLimite));

        return view('contrats/index', [
            'title' => 'Contrats',
            'dossierId' => $dossierId,
            'contrats' => $contrats,
            'aEcheance' => $aEcheance,
            'documents' => $db->table('documents')->where(['dossier_id' => $dossierId, 'deleted_at' => null])->orderBy('titre')->get()->getResultArray(),
            'parties' => $db->table('parties')->where(['dossier_id' => $dossierId, 'deleted_at' => null])->orderBy('nom')->get()->getResultArray(),
            'actifs' => $db->table('actifs')->where(['dossier_id' => $dossierId, 'deleted_at' => null])->orderBy('nom')->get()->getResultArray(),
            'manquants' => $db->table('actif_parties ap')
                ->select('ap.actif_id, ap.partie_id, p.nom AS partie_nom, a.nom AS actif_nom')
                ->join('parties p', 'p.id = ap.partie_id')
                ->join('actifs a', 'a.id = ap.actif_id')
                ->where('ap.dossier_id', $dossierId)
                ->where('p.deleted_at', null)
                ->where('a.deleted_at', null)
                ->whereIn('ap.lien_emploi', ['salarie', 'prestataire'])
                ->where('ap.contrat_id', null)
                ->get()
                ->getResultArray(),
        ]);
    }

    public function store(int $dossierId)
    {
        if ((new AccesDossier())->trouverDossierProprietaire($dossierId) === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $type = (string) $this->request->getPost('type_contrat');
        $intitule = trim((string) $this->request->getPost('intitule'));
        $debut = trim((string) $this->request->getPost('date_debut'));
        $fin = trim((string) $this->request->getPost('date_fin'));
        $dateSignature = trim((string) $this->request->getPost('date_signature'));
        $dateTranscription = trim((string) $this->request->getPost('date_transcription'));
        $boolFields = [
            $this->request->getPost('reconduction_tacite') ?? '0',
            $this->request->getPost('forme_ecrite') ?? '0',
            $this->request->getPost('signe') ?? '0',
            $this->request->getPost('transcrit_organisme') ?? '0',
        ];
        $exclusif = $this->request->getPost('exclusif');
        if (! in_array($type, self::TYPES, true) || $intitule === '' || mb_strlen($intitule) > 190
            || ($debut !== '' && ! $this->dateValide($debut))
            || ($fin !== '' && ! $this->dateValide($fin))
            || ($debut !== '' && $fin !== '' && $fin < $debut)
            || ($dateSignature !== '' && ! $this->dateValide($dateSignature))
            || ($dateTranscription !== '' && ! $this->dateValide($dateTranscription))
            || array_filter($boolFields, static fn ($value): bool => ! in_array($value, ['0', '1'], true)) !== []
            || ($exclusif !== null && ! in_array($exclusif, ['', '0', '1'], true))
            || mb_strlen((string) $this->request->getPost('territoire')) > 190
            || mb_strlen((string) $this->request->getPost('reference_transcription')) > 100
        ) {
            return redirect()->back()->withInput()->with('error', 'Informations du contrat invalides.');
        }

        $db = db_connect();
        $documentId = (int) $this->request->getPost('document_id');
        $partieId = (int) $this->request->getPost('partie_id');
        $actifId = (int) $this->request->getPost('actif_id');
        if (($documentId > 0 && ! $db->table('documents')->where(['id' => $documentId, 'dossier_id' => $dossierId])->countAllResults())
            || ($partieId > 0 && ! $db->table('parties')->where(['id' => $partieId, 'dossier_id' => $dossierId])->countAllResults())
            || ($actifId > 0 && ! $db->table('actifs')->where(['id' => $actifId, 'dossier_id' => $dossierId])->countAllResults())
        ) {
            return redirect()->back()->withInput()->with('error', 'Document, partie ou actif invalide.');
        }

        $now = date('Y-m-d H:i:s');
        $data = [
            'dossier_id' => $dossierId,
            'document_id' => $documentId > 0 ? $documentId : null,
            'type_contrat' => $type,
            'intitule' => $intitule,
            'date_signature' => $dateSignature ?: null,
            'date_debut' => $debut ?: null,
            'date_fin' => $fin ?: null,
            'reconduction_tacite' => $this->request->getPost('reconduction_tacite') === '1' ? 1 : 0,
            'territoire' => trim((string) $this->request->getPost('territoire')) ?: null,
            'exclusif' => $this->request->getPost('exclusif') === '' ? null : (int) ($this->request->getPost('exclusif') === '1'),
            'restrictions' => trim((string) $this->request->getPost('restrictions')) ?: null,
            'forme_ecrite' => $this->request->getPost('forme_ecrite') === '1' ? 1 : 0,
            'signe' => $this->request->getPost('signe') === '1' ? 1 : 0,
            'transcrit_organisme' => $this->request->getPost('transcrit_organisme') === '1' ? 1 : 0,
            'reference_transcription' => trim((string) $this->request->getPost('reference_transcription')) ?: null,
            'date_transcription' => $dateTranscription ?: null,
            'statut' => 'actif',
            'created_at' => $now,
            'updated_at' => $now,
        ];

        try {
            $db->transException(true)->transStart();
            if (! $db->table('contrats')->insert($data)) {
                $db->transRollback();
                throw new RuntimeException('La création du contrat a échoué.');
            }
            $contratId = (int) $db->insertID();
            if ($partieId > 0 && ! $db->table('contrat_parties')->insert([
                'dossier_id' => $dossierId,
                'contrat_id' => $contratId,
                'partie_id' => $partieId,
                'role_contrat' => 'autre',
                'created_at' => $now,
            ])) {
                $db->transRollback();
                throw new RuntimeException('Le lien entre le contrat et la partie a échoué.');
            }
            if ($actifId > 0 && ! $db->table('contrat_actifs')->insert([
                'dossier_id' => $dossierId,
                'contrat_id' => $contratId,
                'actif_id' => $actifId,
                'created_at' => $now,
            ])) {
                $db->transRollback();
                throw new RuntimeException('Le lien entre le contrat et l’actif a échoué.');
            }
            if ($partieId > 0 && $actifId > 0 && ! $db->table('actif_parties')->where([
                'dossier_id' => $dossierId,
                'partie_id' => $partieId,
                'actif_id' => $actifId,
            ])->update([
                'contrat_id' => $contratId,
                'updated_at' => $now,
            ])) {
                $db->transRollback();
                throw new RuntimeException('Le contrat n’a pas pu être lié à la partie et à l’actif concernés.');
            }
            $db->transComplete();
        } catch (DatabaseException $exception) {
            $db->transRollback();
            throw $exception;
        }

        (new Audit())->enregistrer('contrat_cree', 'contrat', $contratId, $dossierId, null, [
            'type_contrat' => $type,
            'intitule' => $intitule,
            'date_fin' => $fin ?: null,
        ]);

        return redirect()->to(site_url("dossiers/{$dossierId}/contrats"))->with('success', 'Contrat enregistré.');
    }

    private function dateValide(string $date): bool
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $date !== '' && $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}
