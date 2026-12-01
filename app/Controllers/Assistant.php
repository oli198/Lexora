<?php

namespace App\Controllers;

use App\Libraries\AccesDossier;
use App\Libraries\Audit;
use CodeIgniter\Exceptions\PageNotFoundException;
use RuntimeException;

class Assistant extends BaseController
{
    public function index(?int $conversationId = null)
    {
        $userId = (int) auth()->user()->id;
        $db = db_connect();
        $conversation = null;
        $messages = [];
        if ($conversationId !== null) {
            $conversation = $db->table('conversations_ia')
                ->where(['id' => $conversationId, 'user_id' => $userId])
                ->get()
                ->getRowArray();
            if ($conversation === null) {
                throw PageNotFoundException::forPageNotFound();
            }
            if ($conversation['dossier_id'] !== null && (new AccesDossier())->trouverDossierProprietaire((int) $conversation['dossier_id']) === null) {
                throw PageNotFoundException::forPageNotFound();
            }
            $messages = $db->table('messages_ia')
                ->where('conversation_id', $conversationId)
                ->orderBy('created_at')
                ->get()
                ->getResultArray();
        }

        return view('assistant/index', [
            'title' => 'Assistant Lexora',
            'dossiers' => $db->table('dossiers')->where(['proprietaire_id' => $userId, 'deleted_at' => null])->orderBy('nom')->get()->getResultArray(),
            'conversation' => $conversation,
            'messages' => $messages,
            'localAnswer' => null,
            'localOnly' => false,
        ]);
    }

    public function envoyer()
    {
        $dossierId = (int) $this->request->getPost('dossier_id');
        if ((new AccesDossier())->trouverDossierProprietaire($dossierId) === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $message = trim((string) $this->request->getPost('message'));
        if ($message === '' || mb_strlen($message) > 4000) {
            return redirect()->back()->withInput()->with('error', 'Le message doit contenir entre 1 et 4 000 caractères.');
        }

        $db = db_connect();
        $userId = (int) auth()->user()->id;
        $consentement = $db->table('consentements')
            ->where(['dossier_id' => $dossierId, 'user_id' => $userId, 'type' => 'ia'])
            ->where('retire_le', null)
            ->get()
            ->getRowArray();
        if ($consentement === null) {
            return view('assistant/index', [
                'title' => 'Assistant Lexora',
                'dossiers' => $db->table('dossiers')->where(['proprietaire_id' => $userId, 'deleted_at' => null])->orderBy('nom')->get()->getResultArray(),
                'conversation' => null,
                'messages' => [],
                'localAnswer' => $this->reponseLocale($this->rechercherSources($dossierId, $message), true),
                'localOnly' => true,
            ]);
        }

        $conversationId = (int) $this->request->getPost('conversation_id');
        $conversation = null;
        if ($conversationId > 0) {
            $conversation = $db->table('conversations_ia')
                ->where(['id' => $conversationId, 'user_id' => $userId, 'dossier_id' => $dossierId])
                ->get()
                ->getRowArray();
            if ($conversation === null) {
                throw PageNotFoundException::forPageNotFound();
            }
        } else {
            $now = date('Y-m-d H:i:s');
            if (! $db->table('conversations_ia')->insert([
                'user_id' => $userId,
                'dossier_id' => $dossierId,
                'titre' => mb_substr($message, 0, 190),
                'fournisseur' => 'local-fallback',
                'created_at' => $now,
                'updated_at' => $now,
            ])) {
                throw new RuntimeException('La conversation n’a pas pu être créée.');
            }
            $conversationId = (int) $db->insertID();
        }

        $now = date('Y-m-d H:i:s');
        if (! $db->table('messages_ia')->insert([
            'conversation_id' => $conversationId,
            'role' => 'utilisateur',
            'contenu' => $message,
            'perimetre_transmis' => json_encode([], JSON_THROW_ON_ERROR),
            'consentement_id' => $consentement['id'],
            'statut_appel' => 'ok',
            'created_at' => $now,
        ])) {
            throw new RuntimeException('Le message n’a pas pu être enregistré.');
        }

        $sources = $this->rechercherSources($dossierId, $message);
        $answer = $this->reponseLocale($sources);
        if (! $db->table('messages_ia')->insert([
            'conversation_id' => $conversationId,
            'role' => 'assistant',
            'contenu' => $answer,
            'modele' => 'sans-ia',
            'perimetre_transmis' => json_encode([], JSON_THROW_ON_ERROR),
            'consentement_id' => $consentement['id'],
            'statut_appel' => 'indisponible',
            'created_at' => date('Y-m-d H:i:s'),
        ])) {
            throw new RuntimeException('La réponse locale n’a pas pu être enregistrée.');
        }

        $assistantMessageId = (int) $db->insertID();
        foreach ($sources as $source) {
            $db->table('messages_ia_sources')->insert([
                'message_id' => $assistantMessageId,
                'article_id' => $source['id'],
                'regle_declenchee_id' => null,
            ]);
        }

        (new Audit())->enregistrer('assistant_reponse_locale', 'conversation_ia', $conversationId, $dossierId, null, [
            'message_id' => $assistantMessageId,
            'sources' => count($sources),
        ]);

        return redirect()->to(site_url('assistant/' . $conversationId));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rechercherSources(int $dossierId, string $query): array
    {
        $db = db_connect();
        $dossier = $db->table('dossiers d')
            ->select('j.code AS juridiction_code')
            ->join('juridictions j', 'j.id = d.juridiction_id')
            ->where('d.id', $dossierId)
            ->get()
            ->getRowArray();
        if ($dossier === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $termes = array_slice(array_filter(preg_split('/\s+/u', $query) ?: [], static fn (string $term): bool => mb_strlen($term) >= 3), 0, 6);
        if ($termes === []) {
            return [];
        }

        $builder = $db->table('articles_juridiques a')
            ->select('a.id, a.numero, a.intitule, a.resume, a.contenu, t.code AS texte_code, t.intitule AS texte_intitule')
            ->join('textes_juridiques t', 't.id = a.texte_id')
            ->join('juridictions j', 'j.id = t.juridiction_id')
            ->whereIn('j.code', [$dossier['juridiction_code'], 'INT'])
            ->where('a.statut_verification', 'verifie')
            ->where('t.statut_verification', 'verifie')
            ->where('t.statut_vigueur', 'en_vigueur')
            ->groupStart();
        foreach ($termes as $index => $term) {
            if ($index > 0) {
                $builder->orLike('a.resume', $term)->orLike('a.contenu', $term)->orLike('a.mots_cles', $term);
            } else {
                $builder->like('a.resume', $term)->orLike('a.contenu', $term)->orLike('a.mots_cles', $term);
            }
        }

        return $builder->groupEnd()->limit(3)->get()->getResultArray();
    }

    /**
     * @param list<array<string, mixed>> $sources
     */
    private function reponseLocale(array $sources, bool $sansConsentement = false): string
    {
        if ($sources === []) {
            return ($sansConsentement ? 'Aucun consentement IA n’est actif. ' : 'Le fournisseur IA n’est pas configuré. ')
                . 'Le mode sans IA n’a trouvé aucune source juridique vérifiée correspondante dans la base locale. Aucune conclusion juridique ne peut être tirée.';
        }

        $parts = [
            ($sansConsentement ? 'Aucun consentement IA n’est actif. ' : 'Le fournisseur IA n’est pas configuré. ')
                . 'Voici les sources locales vérifiées correspondantes ; elles ne constituent pas une analyse juridique ni un avis.',
        ];
        foreach ($sources as $source) {
            $extrait = trim((string) ($source['resume'] ?: $source['contenu'] ?: ''));
            $parts[] = $source['texte_code'] . ', article ' . $source['numero'] . ': '
                . mb_substr(preg_replace('/\s+/u', ' ', $extrait) ?? '', 0, 700);
        }

        return implode("\n\n", $parts);
    }
}
