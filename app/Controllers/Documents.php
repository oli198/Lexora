<?php

namespace App\Controllers;

use App\Libraries\AccesDossier;
use App\Libraries\Audit;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use RuntimeException;

class Documents extends BaseController
{
    private const MAX_SIZE = 100 * 1024 * 1024;
    private const ALLOWED_MIME = [
        'pdf' => ['application/pdf'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        'odt' => ['application/vnd.oasis.opendocument.text'],
        'png' => ['image/png'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'txt' => ['text/plain'],
        'csv' => ['text/plain', 'text/csv', 'application/csv'],
    ];

    public function index(int $dossierId)
    {
        if ((new AccesDossier())->trouverDossierProprietaire($dossierId) === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $db = db_connect();
        return view('documents/index', [
            'title' => 'Documents',
            'dossierId' => $dossierId,
            'types' => $db->table('types_documents')->orderBy('libelle')->get()->getResultArray(),
            'documents' => $db->table('documents')->where(['dossier_id' => $dossierId, 'deleted_at' => null])->orderBy('created_at', 'DESC')->get()->getResultArray(),
            'actifs' => $db->table('actifs')->where(['dossier_id' => $dossierId, 'deleted_at' => null])->orderBy('nom')->get()->getResultArray(),
            'dependances' => $db->table('dependances_logicielles')->where('dossier_id', $dossierId)->orderBy('nom_composant')->get()->getResultArray(),
        ]);
    }

    public function televerser(int $dossierId)
    {
        if ((new AccesDossier())->trouverDossierProprietaire($dossierId) === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $file = $this->request->getFile('document');
        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return redirect()->back()->with('error', 'Sélectionnez un document.');
        }
        if (! $file->isValid() || $file->getSize() > self::MAX_SIZE) {
            return redirect()->back()->with('error', 'Le fichier est invalide ou dépasse la limite de 100 Mo.');
        }

        $extension = strtolower((string) $file->getExtension());
        $mime = strtolower((string) $file->getMimeType());
        if (! isset(self::ALLOWED_MIME[$extension]) || ! in_array($mime, self::ALLOWED_MIME[$extension], true)) {
            return redirect()->back()->with('error', 'Le type de fichier détecté n’est pas autorisé.');
        }

        $db = db_connect();
        $typeId = (int) $this->request->getPost('type_document_id');
        $titre = trim((string) $this->request->getPost('titre'));
        if ($titre === '' || mb_strlen($titre) > 190
            || ! $db->table('types_documents')->where('id', $typeId)->countAllResults()
        ) {
            return redirect()->back()->withInput()->with('error', 'Titre ou type de document invalide.');
        }

        $directory = WRITEPATH . 'uploads/documents/' . $dossierId;
        if (! is_dir($directory) && ! mkdir($directory, 0750, true) && ! is_dir($directory)) {
            throw new RuntimeException('Le répertoire privé des documents ne peut pas être créé.');
        }
        $storageName = bin2hex(random_bytes(20));
        $file->move($directory, $storageName);
        $storedPath = $directory . DIRECTORY_SEPARATOR . $storageName;
        $size = filesize($storedPath);
        $hash = hash_file('sha256', $storedPath);
        if ($size === false || $hash === false) {
            unlink($storedPath);
            throw new RuntimeException('Le document téléversé ne peut pas être vérifié.');
        }

        $clientName = basename(str_replace('\\', '/', str_replace(["\r", "\n"], '', $file->getClientName())));
        $now = date('Y-m-d H:i:s');
        $actifId = (int) $this->request->getPost('actif_id');
        try {
            $db->transException(true)->transStart();
            if (! $db->table('documents')->insert([
                'dossier_id' => $dossierId,
                'type_document_id' => $typeId,
                'titre' => $titre,
                'nom_original' => mb_substr($clientName, 0, 255),
                'nom_stockage' => $storageName,
                'chemin_relatif' => 'uploads/documents/' . $dossierId . '/' . $storageName,
                'extension' => $extension,
                'type_mime' => $mime,
                'taille_octets' => $size,
                'empreinte_sha256' => $hash,
                'numero_version' => 1,
                'confidentialite' => 'standard',
                'televerse_par' => auth()->user()->id,
                'created_at' => $now,
                'updated_at' => $now,
            ])) {
                $db->transRollback();
                unlink($storedPath);
                throw new RuntimeException('L’enregistrement du document a échoué.');
            }
            $documentId = (int) $db->insertID();
            if ($actifId > 0) {
                if (! $db->table('actifs')->where(['id' => $actifId, 'dossier_id' => $dossierId])->countAllResults()) {
                    $db->transRollback();
                    unlink($storedPath);
                    return redirect()->back()->withInput()->with('error', 'Actif invalide.');
                }
                if (! $db->table('document_actifs')->insert([
                    'dossier_id' => $dossierId,
                    'document_id' => $documentId,
                    'actif_id' => $actifId,
                    'created_at' => $now,
                ])) {
                    $db->transRollback();
                    unlink($storedPath);
                    throw new RuntimeException('Le lien entre le document et l’actif a échoué.');
                }
            }
            $db->transComplete();
        } catch (DatabaseException $exception) {
            $db->transRollback();
            if (is_file($storedPath)) {
                unlink($storedPath);
            }
            throw $exception;
        }

        (new Audit())->enregistrer('document_televerse', 'document', $documentId, $dossierId, null, [
            'titre' => $titre,
            'mime' => $mime,
            'taille_octets' => $size,
            'sha256' => $hash,
        ]);

        return redirect()->to(site_url("dossiers/{$dossierId}/documents"))->with('success', 'Document téléversé.');
    }

    public function telecharger(int $documentId)
    {
        $db = db_connect();
        $document = $db->table('documents')->where(['id' => $documentId, 'deleted_at' => null])->get()->getRowArray();
        if ($document === null || (new AccesDossier())->trouverDossierProprietaire((int) $document['dossier_id']) === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $root = realpath(WRITEPATH . 'uploads/documents');
        $path = realpath(WRITEPATH . $document['chemin_relatif']);
        if ($root === false || $path === false || ! str_starts_with($path, $root . DIRECTORY_SEPARATOR) || ! is_file($path)) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->response->download($path, null)->setFileName($document['nom_original']);
    }

    public function ajouterDependance(int $dossierId)
    {
        if ((new AccesDossier())->trouverDossierProprietaire($dossierId) === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $db = db_connect();
        $actifId = (int) $this->request->getPost('actif_id');
        $nom = trim((string) $this->request->getPost('nom_composant'));
        if ($nom === '' || mb_strlen($nom) > 190
            || ! in_array($this->request->getPost('origine'), ['directe', 'transitive', 'inconnue'], true)
            || ! $db->table('actifs')->where(['id' => $actifId, 'dossier_id' => $dossierId])->countAllResults()
        ) {
            return redirect()->back()->withInput()->with('error', 'Dépendance invalide.');
        }

        $documentId = (int) $this->request->getPost('document_id');
        if ($documentId > 0 && ! $db->table('documents')->where(['id' => $documentId, 'dossier_id' => $dossierId])->countAllResults()) {
            return redirect()->back()->withInput()->with('error', 'Document justificatif invalide.');
        }

        $now = date('Y-m-d H:i:s');
        $data = [
            'dossier_id' => $dossierId,
            'actif_id' => $actifId,
            'nom_composant' => $nom,
            'version' => trim((string) $this->request->getPost('version')) ?: null,
            'licence' => trim((string) $this->request->getPost('licence')) ?: null,
            'origine' => $this->request->getPost('origine'),
            'url_source' => trim((string) $this->request->getPost('url_source')) ?: null,
            'document_id' => $documentId > 0 ? $documentId : null,
            'created_at' => $now,
            'updated_at' => $now,
        ];
        if (! $db->table('dependances_logicielles')->insert($data)) {
            throw new RuntimeException('L’enregistrement de la dépendance logicielle a échoué.');
        }

        $id = (int) $db->insertID();
        (new Audit())->enregistrer('dependance_declaree', 'dependance_logicielle', $id, $dossierId, null, [
            'nom_composant' => $nom,
            'version' => $data['version'],
            'licence' => $data['licence'],
        ]);

        return redirect()->to(site_url("dossiers/{$dossierId}/documents"))->with('success', 'Dépendance ajoutée.');
    }
}
