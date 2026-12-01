<?php

namespace App\Controllers\Bibliotheque;

use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;

class BibliothequeController extends BaseController
{
    public function index(): string
    {
        $db = db_connect();
        $builder = $db->table('textes_juridiques t')
            ->select('t.*, j.nom AS juridiction')
            ->join('juridictions j', 'j.id = t.juridiction_id');
        $domain = (string) $this->request->getGet('domaine');
        $force = (string) $this->request->getGet('vigueur');
        $verification = (string) $this->request->getGet('verification');
        $search = trim((string) $this->request->getGet('q'));

        if (in_array($domain, ['propriete_industrielle', 'droit_auteur', 'droits_voisins', 'institutionnel', 'international'], true)) {
            $builder->where('t.domaine', $domain);
        } else {
            $domain = '';
        }
        if (in_array($force, ['en_vigueur', 'a_confirmer', 'abroge', 'projet'], true)) {
            $builder->where('t.statut_vigueur', $force);
        } else {
            $force = '';
        }
        if (in_array($verification, ['verifie', 'partiel', 'non_verifie'], true)) {
            $builder->where('t.statut_verification', $verification);
        } else {
            $verification = '';
        }
        if ($search !== '') {
            // Recherche dans le texte, puis dans ses articles (sous-requête : pas de GROUP BY, compatible MySQL 8).
            $articles = $db->table('articles_juridiques a')
                ->select('a.texte_id')
                ->groupStart()
                ->like('a.resume', $search)
                ->orLike('a.mots_cles', $search)
                ->groupEnd();
            $builder->groupStart()
                ->like('t.intitule', $search)
                ->orLike('t.notes', $search)
                ->orLike('t.code', $search)
                ->orWhere('t.id IN (' . $articles->getCompiledSelect() . ')', null, false)
                ->groupEnd();
        }

        $page = max(1, (int) $this->request->getGet('page'));
        $perPage = 20;
               $total = (clone $builder)->countAllResults();
        $texts = $builder->orderBy('t.intitule', 'ASC')
            ->limit($perPage, ($page - 1) * $perPage)
            ->get()
            ->getResultArray();

        return view('bibliotheque/index', [
            'title' => 'Bibliothèque juridique',
            'texts' => $texts,
            'domain' => $domain,
            'force' => $force,
            'verification' => $verification,
            'search' => $search,
            'page' => $page,
            'perPage' => $perPage,
            'total' => $total,
        ]);
    }

    public function texte(int $id): string
    {
        $db = db_connect();
        $text = $db->table('textes_juridiques t')
            ->select('t.*, j.nom AS juridiction')
            ->join('juridictions j', 'j.id = t.juridiction_id')
            ->where('t.id', $id)
            ->get()
            ->getRowArray();
        if ($text === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $articles = $db->table('articles_juridiques')
            ->where('texte_id', $id)
            ->orderBy('numero')
            ->get()
            ->getResultArray();
        $durations = $db->table('durees_protection dp')
            ->select('dp.*, tp.libelle AS type_protection, ca.libelle AS categorie, aj.numero AS article_numero')
            ->join('types_protection tp', 'tp.id = dp.type_protection_id')
            ->join('articles_juridiques aj', 'aj.id = dp.article_id')
            ->join('categories_actifs ca', 'ca.id = dp.categorie_id', 'left')
            ->where('aj.texte_id', $id)
            ->get()
            ->getResultArray();

        return view('bibliotheque/texte', [
            'title' => $text['intitule'],
            'text' => $text,
            'articles' => $articles,
            'durations' => $durations,
        ]);
    }

    public function glossaire(): string
    {
        $entries = db_connect()->table('glossaire g')
            ->select('g.*, a.numero AS article_numero, t.id AS texte_id, t.intitule AS texte_intitule')
            ->join('articles_juridiques a', 'a.id = g.article_id', 'left')
            ->join('textes_juridiques t', 't.id = a.texte_id', 'left')
            ->orderBy('g.terme')
            ->get()
            ->getResultArray();

        return view('bibliotheque/glossaire', [
            'title' => 'Glossaire juridique',
            'entries' => $entries,
        ]);
    }
}
