<?php

namespace App\Libraries\Moteur;

use DomainException;

class CalculateurNiveauRisque
{
    /**
     * @param list<array{niveau: string, score_min: int|string, score_max: int|string}> $seuils
     */
    public function depuisScore(int $score, array $seuils): string
    {
        $correspondances = array_values(array_filter(
            $seuils,
            static fn (array $seuil): bool => $score >= (int) $seuil['score_min']
                && $score <= (int) $seuil['score_max'],
        ));

        if (count($correspondances) !== 1) {
            throw new DomainException('La grille de seuils doit couvrir chaque score exactement une fois.');
        }

        return $correspondances[0]['niveau'];
    }

    /**
     * @param list<string> $niveaux
     */
    public function global(array $niveaux, bool $aVerifier): string
    {
        if ($aVerifier || in_array('a_verifier', $niveaux, true)) {
            return 'a_verifier';
        }

        $ordre = ['faible', 'modere', 'eleve', 'critique'];
        $connus = array_values(array_intersect($ordre, $niveaux));
        if ($connus === []) {
            return 'non_evalue';
        }

        return $connus[array_key_last($connus)];
    }
}
