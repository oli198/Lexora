<?php

use App\Libraries\Moteur\CalculateurNiveauRisque;
use PHPUnit\Framework\TestCase;

final class CalculateurNiveauRisqueTest extends TestCase
{
    private const SEUILS = [
        ['niveau' => 'faible', 'score_min' => 1, 'score_max' => 4],
        ['niveau' => 'modere', 'score_min' => 5, 'score_max' => 9],
        ['niveau' => 'eleve', 'score_min' => 10, 'score_max' => 15],
        ['niveau' => 'critique', 'score_min' => 16, 'score_max' => 25],
    ];

    public function testScoreBoundariesUseTheConfiguredThresholds(): void
    {
        $calculateur = new CalculateurNiveauRisque();

        self::assertSame('faible', $calculateur->depuisScore(4, self::SEUILS));
        self::assertSame('modere', $calculateur->depuisScore(5, self::SEUILS));
        self::assertSame('modere', $calculateur->depuisScore(9, self::SEUILS));
        self::assertSame('eleve', $calculateur->depuisScore(10, self::SEUILS));
        self::assertSame('eleve', $calculateur->depuisScore(15, self::SEUILS));
        self::assertSame('critique', $calculateur->depuisScore(16, self::SEUILS));
        self::assertSame('critique', $calculateur->depuisScore(25, self::SEUILS));
    }

    public function testAnUncoveredOrOverlappingScoreIsRejected(): void
    {
        $calculateur = new CalculateurNiveauRisque();

        $this->expectException(\DomainException::class);
        $calculateur->depuisScore(5, [
            ['niveau' => 'faible', 'score_min' => 1, 'score_max' => 5],
            ['niveau' => 'modere', 'score_min' => 5, 'score_max' => 9],
        ]);
    }

    public function testGlobalRiskUsesHighestKnownLevelAndKeepsUnknownExplicit(): void
    {
        $calculateur = new CalculateurNiveauRisque();

        self::assertSame('critique', $calculateur->global(['faible', 'critique', 'modere'], false));
        self::assertSame('a_verifier', $calculateur->global(['faible', 'eleve'], true));
        self::assertSame('non_evalue', $calculateur->global([], false));
    }
}
