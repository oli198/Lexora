<?php

namespace App\Controllers;

use App\Models\EtudiantModel;
use App\Models\PersonneModel;
use CodeIgniter\Database\Exceptions\DatabaseException;

class ImportController extends BaseController
{
    public function index()
    {
        return view('upload');
    }

    public function upload()
    {
        $importType = strtolower(trim((string) $this->request->getPost('type_import')));
        $config = $this->getImportConfig($importType);

        if ($config === null) {
            return redirect()->back()->with('error', 'Type d\'import invalide.');
        }

        $file = $this->request->getFile('csv_file');

        // Vérifier si le fichier est présent
        if (!$file || $file->getError() == UPLOAD_ERR_NO_FILE) {
            return redirect()->back()->with('error', 'Veuillez sélectionner un fichier');
        }

        if (! $file->isValid()) {
            return redirect()->back()->with('error', 'Fichier invalide');
        }

        $extension = strtolower((string) $file->getExtension());
        if (! in_array($extension, ['csv'], true)) {
            return redirect()->back()->with('error', 'Le fichier doit être un CSV.');
        }

        $handle = fopen($file->getTempName(), 'r');
        if (! $handle) {
            return redirect()->back()->with('error', 'Impossible d\'ouvrir le fichier');
        }
       

        // Lire les en-têtes et normaliser les noms de colonnes
        $headers = fgetcsv($handle, 0, ';');
        if ($headers === false) {
            fclose($handle);
            return redirect()->back()->with('error', 'Le fichier CSV est vide ou invalide.');
        }
        
        $headers = array_map(static fn ($h) => strtolower(trim((string) $h)), $headers);
        // $missingHeaders = array_diff($config['required'], $headers);
        
        $expectedHeaders = [
                            'nom',
                            'prenom',
                            'email'
                            ];
        $expectedHeaders2 = [
                            'matricule',
                            'nom',
                            'prenom',
                            'email',
                            'filiere',
                            'niveau'
                            ];                   
        if ($headers !== $expectedHeaders && $headers !== $expectedHeaders2) {
        return redirect()->back()->with('error', 'Structure du fichier incorrecte.');
                }
        // if ($missingHeaders !== []) {
        //     fclose($handle);
        //     return redirect()->back()->with('error', 'Colonnes manquantes: ' . implode(', ', $missingHeaders));
        // }

        $modelClass = $config['model'];
        $model = new $modelClass();

        $inserted = 0;
        $skipped = 0;

        try {
            // Lire les données ligne par ligne et insérer en base
            while (($row = fgetcsv($handle, 0, ';')) !== false) {
                if (count($row) !== count($headers)) {
                    $skipped++;
                    continue;
                }

                $data = array_combine($headers, $row);
                if ($data === false) {
                    $skipped++;
                    continue;
                }

                $data = $this->buildInsertData($data, $config['required']);
                if ($data === null) {
                    $skipped++;
                    continue;
                }

                $ok = $model->insert($data);

                if ($ok) {
                    $inserted++;
                } else {
                    $skipped++;
                }
            }
        } catch (DatabaseException $e) {
            fclose($handle);
            return redirect()->back()->with('error', 'Erreur base de données: ' . $e->getMessage());
        }

        fclose($handle);

        return redirect()->back()->with('success', strtoupper($importType) . ': ' . $inserted . ' ligne(s) insérée(s), ' . $skipped . ' ignorée(s).');
    }

    private function getImportConfig(string $importType): ?array
    {
        $configs = [
            'personne' => [
                'model'    => PersonneModel::class,
                'required' => ['nom', 'prenom', 'email'],
            ],
            'etudiant' => [
                'model'    => EtudiantModel::class,
                'required' => ['matricule', 'nom', 'prenom', 'email', 'filiere', 'niveau'],
            ],
        ];

        return $configs[$importType] ?? null;
    }

    private function buildInsertData(array $csvData, array $requiredFields): ?array
    {
        $insertData = [];
        // if (empty($csvData['nom'])) {
        // return null;
        // }

        foreach ($requiredFields as $field) {
            $value = trim((string) ($csvData[$field] ?? ''));
            // if ($value === '') {
            //     return null;
            // }
            //  if (empty($csvData['nom'])) {
            //     return null;
            // }
            if (!filter_var(
            $csvData['email'],
            FILTER_VALIDATE_EMAIL
            )) {
            redirect()->back()->with('error', 'il y a un email invalide pour :' . $csvData['nom']);
            return null;
            }
            $errors = [];

            if (empty($csvData['nom'])) {
                $errors[] = [
                'ligne' => $lineNumber,
                'message' => 'Nom manquant'
                ];
                
            redirect()->back()->with('error', 'nom manquant dans la ligne :' . $errors['ligne']);
            return null;
                }

            $insertData[$field] = $value;
        }

        return $insertData;
    }
}
