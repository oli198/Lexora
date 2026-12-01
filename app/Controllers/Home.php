<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index(): string
    {
        $user = auth()->user();
        $db = db_connect();

        $dossiersQuery = $db->table('dossiers')
            ->where('proprietaire_id', $user->id)
            ->where('deleted_at', null);
        $dossierCount = (clone $dossiersQuery)->countAllResults();

        $assetCount = $db->table('actifs a')
            ->join('dossiers d', 'd.id = a.dossier_id')
            ->where('d.proprietaire_id', $user->id)
            ->where('d.deleted_at', null)
            ->where('a.deleted_at', null)
            ->countAllResults();

        $recentDossiers = $dossiersQuery
            ->select('id, reference, nom, statut, created_at')
            ->orderBy('created_at', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        return view('home', [
            'title' => 'Tableau de bord',
            'username' => $user->username ?: $user->email,
            'dossierCount' => $dossierCount,
            'assetCount' => $assetCount,
            'recentDossiers' => $recentDossiers,
            'isAdmin' => $user->inGroup('admin'),
        ]);
    }
}
