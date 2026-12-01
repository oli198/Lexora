<?php

namespace App\Libraries;

class ConditionsAffichage
{
    /**
     * @param list<array<string, mixed>> $conditions
     * @param array<int, array{etat: string, valeur: mixed}> $faits
     */
    public function estVisible(array $conditions, array $faits): bool
    {
        if ($conditions === []) {
            return true;
        }

        $groupes = [];
        foreach ($conditions as $condition) {
            $groupes[(int) $condition['groupe']][] = $condition;
        }

        foreach ($groupes as $conditionsDuGroupe) {
            $groupeValide = true;
            foreach ($conditionsDuGroupe as $condition) {
                if (! $this->evaluer($condition, $faits[(int) $condition['definition_fait_id']] ?? null)) {
                    $groupeValide = false;
                    break;
                }
            }
            if ($groupeValide) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $condition
     * @param array{etat: string, valeur: mixed}|null $fait
     */
    private function evaluer(array $condition, ?array $fait): bool
    {
        $renseigne = $fait !== null && $fait['etat'] === 'repondu';
        $actuel = $renseigne ? $fait['valeur'] : null;
        $attendu = json_decode((string) ($condition['valeur'] ?? 'null'), true);

        return match ($condition['operateur']) {
            'egal' => $renseigne && $actuel === $attendu,
            'different' => $renseigne && $actuel !== $attendu,
            'dans' => $renseigne && is_array($attendu) && in_array($actuel, $attendu, true),
            'hors' => $renseigne && is_array($attendu) && ! in_array($actuel, $attendu, true),
            'vrai' => $renseigne && in_array($actuel, [true, 1], true),
            'faux' => $renseigne && in_array($actuel, [false, 0], true),
            'manquant' => ! $renseigne,
            'renseigne' => $renseigne,
            'inferieur' => $renseigne && is_numeric($actuel) && is_numeric($attendu) && $actuel < $attendu,
            'superieur' => $renseigne && is_numeric($actuel) && is_numeric($attendu) && $actuel > $attendu,
            'avant' => $renseigne && is_string($actuel) && is_string($attendu) && $actuel < $attendu,
            'apres' => $renseigne && is_string($actuel) && is_string($attendu) && $actuel > $attendu,
            default => false,
        };
    }
}
