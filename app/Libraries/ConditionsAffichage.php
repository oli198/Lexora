<?php

namespace App\Libraries;

class ConditionsAffichage
{
    private const VRAI = 'vrai';
    private const FAUX = 'faux';
    private const INDETERMINE = 'indetermine';

    /**
     * @param list<array<string, mixed>> $conditions
     * @param array<int, array{etat: string, valeur: mixed}> $faits
     */
    public function estVisible(array $conditions, array $faits): bool
    {
        return $this->evaluer($conditions, $faits) === self::VRAI;
    }

    /**
     * @param list<array<string, mixed>> $conditions
     * @param array<int, array{etat: string, valeur: mixed}> $faits
     * @return 'vrai'|'faux'|'indetermine'
     */
    public function evaluer(array $conditions, array $faits): string
    {
        if ($conditions === []) {
            return self::VRAI;
        }

        $groupes = [];
        foreach ($conditions as $condition) {
            $groupes[(int) $condition['groupe']][] = $condition;
        }

        foreach ($groupes as $conditionsDuGroupe) {
            $groupe = self::VRAI;
            foreach ($conditionsDuGroupe as $condition) {
                $resultat = $this->evaluerCondition(
                    $condition,
                    $faits[(int) $condition['definition_fait_id']] ?? null,
                );
                if ($resultat === self::FAUX) {
                    $groupe = self::FAUX;
                    break;
                }
                if ($resultat === self::INDETERMINE) {
                    $groupe = self::INDETERMINE;
                }
            }
            if ($groupe === self::VRAI) {
                return self::VRAI;
            }
            if ($groupe === self::INDETERMINE) {
                $resultatIndetermine = true;
            }
        }

        return ($resultatIndetermine ?? false) ? self::INDETERMINE : self::FAUX;
    }

    /**
     * @param array<string, mixed> $condition
     * @param array{etat: string, valeur: mixed}|null $fait
     * @return 'vrai'|'faux'|'indetermine'
     */
    private function evaluerCondition(array $condition, ?array $fait): string
    {
        $renseigne = $fait !== null && $fait['etat'] === 'repondu';
        $actuel = $renseigne ? $fait['valeur'] : null;
        $attendu = json_decode((string) ($condition['valeur'] ?? 'null'), true);

        if (in_array($condition['operateur'], ['manquant', 'renseigne'], true)) {
            return $this->booleenVersResultat($condition['operateur'] === 'manquant' ? ! $renseigne : $renseigne);
        }
        if (! $renseigne) {
            return self::INDETERMINE;
        }

        $resultat = match ($condition['operateur']) {
            'egal' => $actuel === $attendu,
            'different' => $actuel !== $attendu,
            'dans' => is_array($attendu) && in_array($actuel, $attendu, true),
            'hors' => is_array($attendu) && ! in_array($actuel, $attendu, true),
            'vrai' => in_array($actuel, [true, 1], true),
            'faux' => in_array($actuel, [false, 0], true),
            'inferieur' => is_numeric($actuel) && is_numeric($attendu) && $actuel < $attendu,
            'superieur' => is_numeric($actuel) && is_numeric($attendu) && $actuel > $attendu,
            'avant' => is_string($actuel) && is_string($attendu) && $actuel < $attendu,
            'apres' => is_string($actuel) && is_string($attendu) && $actuel > $attendu,
            default => null,
        };

        return $resultat === null ? self::INDETERMINE : $this->booleenVersResultat($resultat);
    }

    private function booleenVersResultat(bool $resultat): string
    {
        return $resultat ? self::VRAI : self::FAUX;
    }
}
