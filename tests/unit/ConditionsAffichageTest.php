<?php

use App\Libraries\ConditionsAffichage;
use PHPUnit\Framework\TestCase;

final class ConditionsAffichageTest extends TestCase
{
    public function testGroupsAreCombinedWithAndAndAcrossGroupsWithOr(): void
    {
        $conditions = new ConditionsAffichage();

        self::assertTrue($conditions->estVisible([
            ['groupe' => 1, 'definition_fait_id' => 1, 'operateur' => 'egal', 'valeur' => '"publie"'],
            ['groupe' => 1, 'definition_fait_id' => 2, 'operateur' => 'vrai', 'valeur' => null],
            ['groupe' => 2, 'definition_fait_id' => 1, 'operateur' => 'egal', 'valeur' => '"non_publie"'],
        ], [
            1 => ['etat' => 'repondu', 'valeur' => 'non_publie'],
            2 => ['etat' => 'repondu', 'valeur' => 0],
        ]));
    }

    public function testMissingConditionsDistinguishUnknownFromAnswered(): void
    {
        $conditions = new ConditionsAffichage();

        self::assertTrue($conditions->estVisible([
            ['groupe' => 1, 'definition_fait_id' => 5, 'operateur' => 'manquant', 'valeur' => null],
        ], []));
        self::assertFalse($conditions->estVisible([
            ['groupe' => 1, 'definition_fait_id' => 5, 'operateur' => 'manquant', 'valeur' => null],
        ], [5 => ['etat' => 'repondu', 'valeur' => '2026-01-01']]));
    }
}
