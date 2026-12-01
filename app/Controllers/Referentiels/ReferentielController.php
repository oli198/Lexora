<?php

namespace App\Controllers\Referentiels;

use App\Controllers\BaseController;
use App\Libraries\Audit;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

class ReferentielController extends BaseController
{
    private function definition(string $key): array
    {
        $definition = config('Referentiels')->items[$key] ?? null;
        if ($definition === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $definition;
    }

    public function index(): string
    {
        return view('referentiels/index', [
            'title' => 'Référentiels',
            'items' => config('Referentiels')->items,
        ]);
    }

    public function liste(string $key): string
    {
        $definition = $this->definition($key);
        $rows = db_connect()->table($definition['table'])->orderBy('id', 'DESC')->get()->getResultArray();

        return view('referentiels/liste', [
            'title' => $definition['label'],
            'key' => $key,
            'definition' => $definition,
            'rows' => $rows,
        ]);
    }

    public function nouveau(string $key): string
    {
        return $this->form($key, null);
    }

    public function modifier(string $key, int $id): string
    {
        $definition = $this->definition($key);
        $record = db_connect()->table($definition['table'])->where('id', $id)->get()->getRowArray();
        if ($record === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->form($key, $record);
    }

    private function form(string $key, ?array $record): string
    {
        $definition = $this->definition($key);
        $options = [];
        foreach ($definition['fields'] as $name => $field) {
            if ($field['type'] === 'select') {
                $options[$name] = db_connect()->table($field['table'])
                    ->orderBy($field['label_field'])
                    ->get()->getResultArray();
            }
        }

        return view('referentiels/form', [
            'title' => ($record === null ? 'Nouveau' : 'Modifier') . ' — ' . $definition['label'],
            'key' => $key,
            'definition' => $definition,
            'record' => $record,
            'options' => $options,
        ]);
    }

    public function creer(string $key): RedirectResponse
    {
        return $this->save($key, null);
    }

    public function enregistrer(string $key, int $id): RedirectResponse
    {
        return $this->save($key, $id);
    }

    private function save(string $key, ?int $id): RedirectResponse
    {
        $definition = $this->definition($key);
        $db = db_connect();
        $old = $id === null ? null : $db->table($definition['table'])->where('id', $id)->get()->getRowArray();
        if ($id !== null && $old === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $data = [];
        $errors = [];
        foreach ($definition['fields'] as $name => $field) {
            if ($name === 'code' && $id !== null) {
                continue;
            }
            $raw = $this->request->getPost($name);
            if ($field['type'] === 'checkbox') {
                $data[$name] = $raw === '1' ? 1 : 0;
            } elseif ($field['type'] === 'select') {
                $value = $raw === '' || $raw === null ? null : filter_var($raw, FILTER_VALIDATE_INT);
                if ($value !== null && $value === false) {
                    $errors[$name] = 'La valeur sélectionnée est invalide.';
                } elseif ($value !== null && db_connect()->table($field['table'])->where('id', $value)->countAllResults() === 0) {
                    $errors[$name] = 'La référence sélectionnée est introuvable.';
                } else {
                    $data[$name] = $value;
                }
            } elseif ($field['type'] === 'enum') {
                $value = trim((string) $raw);
                if ($value === '' && empty($field['required'])) {
                    $data[$name] = null;
                } elseif (! in_array($value, $field['values'], true)) {
                    $errors[$name] = 'La valeur sélectionnée est invalide.';
                } else {
                    $data[$name] = $value;
                }
            } else {
                $value = trim((string) $raw);
                if ($value === '' && empty($field['required'])) {
                    $data[$name] = null;
                    continue;
                }
                if (! empty($field['required']) && $value === '') {
                    $errors[$name] = 'Ce champ est obligatoire.';
                } elseif (isset($field['max']) && mb_strlen($value) > $field['max']) {
                    $errors[$name] = 'La valeur dépasse la longueur autorisée.';
                } elseif ($field['type'] === 'url' && $value !== '' && filter_var($value, FILTER_VALIDATE_URL) === false) {
                    $errors[$name] = 'Veuillez saisir une URL valide.';
                } elseif ($field['type'] === 'number' && $value !== '' && filter_var($value, FILTER_VALIDATE_INT) === false) {
                    $errors[$name] = 'Veuillez saisir un nombre entier valide.';
                } else {
                    $data[$name] = $field['type'] === 'number' && $value !== '' ? (int) $value : ($value === '' ? null : $value);
                }
            }
        }
        if ($errors !== []) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }
        if (isset($data['code'])) {
            $duplicate = $db->table($definition['table'])->where('code', $data['code']);
            if ($id !== null) {
                $duplicate->where('id !=', $id);
            }
            if ($duplicate->countAllResults() > 0) {
                return redirect()->back()->withInput()->with('errors', ['code' => 'Ce code existe déjà dans ce référentiel.']);
            }
        }
        $data['updated_at'] = date('Y-m-d H:i:s');
        $db->transStart();
        if ($id === null) {
            $data['created_at'] = date('Y-m-d H:i:s');
            $db->table($definition['table'])->insert($data);
            $newId = (int) $db->insertID();
            (new Audit())->enregistrer('creation', $definition['table'], $newId, null, null, $data);
        } else {
            $db->table($definition['table'])->where('id', $id)->update($data);
            (new Audit())->enregistrer('modification', $definition['table'], $id, null, $old, array_merge($old, $data));
        }
        $db->transComplete();
        if (! $db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'La sauvegarde du référentiel et sa journalisation ont échoué.');
        }

        return redirect()->to(site_url('admin/referentiels/' . $key))->with('message', 'Référentiel enregistré.');
    }

    public function supprimer(string $key, int $id): RedirectResponse
    {
        $definition = $this->definition($key);
        $db = db_connect();
        $record = $db->table($definition['table'])->where('id', $id)->get()->getRowArray();
        if ($record === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        if ($key === 'categories-actifs') {
            $db->transStart();
            $db->table('categories_actifs')->where('id', $id)->update(['actif' => 0, 'updated_at' => date('Y-m-d H:i:s')]);
            (new Audit())->enregistrer('desactivation', 'categories_actifs', $id, null, $record, array_merge($record, ['actif' => 0]));
            $db->transComplete();
            if (! $db->transStatus()) {
                return redirect()->to(site_url('admin/referentiels/' . $key))
                    ->with('error', 'La désactivation et sa journalisation ont échoué.');
            }

            return redirect()->to(site_url('admin/referentiels/' . $key))->with('message', 'Catégorie désactivée; aucune donnée n’a été supprimée.');
        }

        foreach ($definition['references'] as [$table, $column]) {
            if ($db->table($table)->where($column, $id)->countAllResults() > 0) {
                return redirect()->to(site_url('admin/referentiels/' . $key))
                    ->with('error', 'Suppression refusée : cette valeur est encore utilisée dans « ' . $table . ' ».');
            }
        }

        return redirect()->to(site_url('admin/referentiels/' . $key))
            ->with('error', 'Suppression non effectuée : les référentiels ne sont jamais supprimés physiquement.');
    }
}
