<?php
declare(strict_types=1);

namespace Tests;

use App\CovertypeModel;
use PHPUnit\Framework\TestCase;

/** Parity: native PHP Random Forest must reproduce scikit-learn (golden.json, produced by Python). */
final class NativeModelTest extends TestCase
{
    public function testMatchesScikitLearnGoldenOutputs(): void
    {
        $model = new CovertypeModel(__DIR__ . '/../models');
        /** @var list<array{input:array<string,int>,prediction:int,probabilities:list<float>}> $golden */
        $golden = json_decode((string) file_get_contents(__DIR__ . '/golden.json'), true, 512, JSON_THROW_ON_ERROR);
        $this->assertGreaterThanOrEqual(30, count($golden));
        $worst = 0.0;
        foreach ($golden as $g) {
            $out = $model->predict($g['input']);
            $this->assertSame($g['prediction'], $out['prediction']);
            foreach ($g['probabilities'] as $i => $p) {
                $worst = max($worst, abs($p - $out['probabilities'][$i]));
            }
        }
        $this->assertLessThan(1e-9, $worst, 'max |PHP - sklearn| probability difference');
    }

    public function testModelInfoExposesResearchMetrics(): void
    {
        $info = (new CovertypeModel(__DIR__ . '/../models'))->modelInfo();
        $this->assertSame(100, $info['n_trees']);
        $this->assertGreaterThan(0.75, $info['results']['Random Forest']['test_accuracy']);
    }
}
