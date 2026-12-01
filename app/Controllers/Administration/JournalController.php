<?php

namespace App\Controllers\Administration;

use App\Controllers\BaseController;

class JournalController extends BaseController
{
    public function index(): string
    {
        $db = db_connect();
        $builder = $db->table('journal_audit a')
            ->select('a.id, a.user_id, a.dossier_id, a.action, a.entite, a.entite_id, a.ancien, a.nouveau, a.adresse_ip, a.user_agent, a.created_at, u.username')
            ->join('users u', 'u.id = a.user_id', 'left');
        $userId = (string) $this->request->getGet('user_id');
        $action = trim((string) $this->request->getGet('action'));
        $entity = trim((string) $this->request->getGet('entite'));
        $from = trim((string) $this->request->getGet('du'));
        $to = trim((string) $this->request->getGet('au'));
        if ($userId !== '' && ctype_digit($userId)) {
            $builder->where('a.user_id', (int) $userId);
        } else {
            $userId = '';
        }
        if ($action !== '') {
            $builder->where('a.action', $action);
        }
        if ($entity !== '') {
            $builder->where('a.entite', $entity);
        }
        if ($from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $builder->where('a.created_at >=', $from . ' 00:00:00');
        } else {
            $from = '';
        }
        if ($to !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $builder->where('a.created_at <=', $to . ' 23:59:59');
        } else {
            $to = '';
        }

        $page = max(1, (int) $this->request->getGet('page'));
        $perPage = 30;
        $total = (clone $builder)->countAllResults();
        $entries = $builder->orderBy('a.created_at', 'DESC')
            ->limit($perPage, ($page - 1) * $perPage)->get()->getResultArray();
        foreach ($entries as &$entry) {
            $entry['adresse_ip'] = $entry['adresse_ip'] === null ? null : (inet_ntop($entry['adresse_ip']) ?: null);
        }
        unset($entry);

        return view('administration/journal', [
            'title' => 'Journal d’audit',
            'entries' => $entries,
            'users' => $db->table('users')->select('id, username')->orderBy('username')->get()->getResultArray(),
            'actions' => $db->table('journal_audit')->select('action')->distinct()->orderBy('action')->get()->getResultArray(),
            'entities' => $db->table('journal_audit')->select('entite')->distinct()->orderBy('entite')->get()->getResultArray(),
            'filters' => compact('userId', 'action', 'entity', 'from', 'to', 'page', 'perPage', 'total'),
        ]);
    }
}
