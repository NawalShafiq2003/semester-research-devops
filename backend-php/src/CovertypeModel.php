<?php
declare(strict_types=1);

namespace App;

/**
 * Covertype model in pure PHP: preprocessing (recovered scaler, engineered features, one-hot)
 * and Random Forest inference from the JSON exported by ml-service/export_model_json.py.
 * No Python is needed at runtime.
 */
final class CovertypeModel implements MlClient
{
    /** @var array<string,mixed> */
    private array $meta;
    /** @var array<string,mixed> */
    private array $metrics;
    /** @var list<array<string,mixed>>|null */
    private ?array $forest = null;
    private string $dir;

    public function __construct(string $modelDir)
    {
        $this->dir = rtrim($modelDir, '/\\');
        $this->meta = $this->readJson($this->dir . '/meta.json');
        $this->metrics = is_readable($this->dir . '/metrics.json') ? $this->readJson($this->dir . '/metrics.json') : [];
    }

    /** @return array<string,mixed> */
    private function readJson(string $path): array
    {
        $raw = @file_get_contents($path);
        if ($raw === false) {
            throw new \RuntimeException('Model file missing: ' . basename($path));
        }
        /** @var array<string,mixed> */
        return json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    }

    public function modelInfo(): array
    {
        return [
            'engine' => 'php-native',
            'model_version' => $this->meta['model_version'] ?? null,
            'n_trees' => $this->meta['n_trees'] ?? null,
            'features' => $this->meta['features'] ?? [],
        ] + $this->metrics;
    }

    /**
     * Raw form values -> the 50 standardized model inputs in training order, each rounded to
     * float32 exactly as scikit-learn does before tree traversal.
     *
     * @param array<string,float|int> $d
     * @return list<float>
     */
    private function transform(array $d): array
    {
        /** @var array<string,mixed> $p */
        $p = $this->meta['prep'];
        $v = [];
        foreach ($p['raw_numeric'] as $n) {
            $v[$n] = (float) $d[$n];
        }
        $h = $v['Horizontal_Distance_To_Hydrology'];
        $z = $v['Vertical_Distance_To_Hydrology'];
        $v['Distance_To_Hydrology'] = sqrt($h * $h + $z * $z);
        $v['Hillshade_Mean'] = (($v['Hillshade_9am'] + $v['Hillshade_Noon']) + $v['Hillshade_3pm']) / 3.0;

        $x = [];
        foreach ($p['scaled_numeric'] as $n) {
            [$mean, $scale] = $p['scaler'][$n];
            $x[] = ($v[$n] - $mean) / $scale;
        }
        $wild = (int) $d['Wilderness_Area'];
        foreach ($p['wilderness_onehot'] as $i) {
            $x[] = $wild === $i ? 1.0 : 0.0;
        }
        $soil = (int) $d['Soil_Type'];
        foreach ($p['soil_onehot'] as $i) {
            $x[] = $soil === $i ? 1.0 : 0.0;
        }
        foreach ($x as $i => $val) {
            $x[$i] = unpack('g', pack('g', $val))[1];   // float64 -> float32 -> float64
        }
        return $x;
    }

    public function predict(array $features): array
    {
        if ($this->forest === null) {
            /** @var list<array<string,mixed>> $forest */
            $forest = json_decode((string) file_get_contents($this->dir . '/forest.json'), true, 512, JSON_THROW_ON_ERROR);
            $this->forest = $forest;
        }
        $x = $this->transform($features);
        /** @var list<int> $classes */
        $classes = $this->meta['classes'];
        $k = count($classes);
        $sum = array_fill(0, $k, 0.0);

        foreach ($this->forest as $t) {
            $l = $t['l'];
            $r = $t['r'];
            $f = $t['f'];
            $thr = $t['t'];
            $node = 0;
            while ($l[$node] !== -1) {
                $node = ($x[$f[$node]] <= $thr[$node]) ? $l[$node] : $r[$node];
            }
            $leaf = $t['p'][$r[$node]];
            for ($c = 0; $c < $k; $c++) {
                $sum[$c] += $leaf[$c];
            }
        }
        $n = count($this->forest);
        $best = 0;
        for ($c = 0; $c < $k; $c++) {
            $sum[$c] /= $n;
            if ($sum[$c] > $sum[$best]) {
                $best = $c;
            }
        }
        $pred = $classes[$best];
        /** @var array<string,string> $names */
        $names = $this->meta['class_names'];
        return [
            'prediction' => $pred,
            'label' => $names[(string) $pred] ?? (string) $pred,
            'probabilities' => $sum,
            'classes' => $classes,
            'class_labels' => array_map(static fn (int $c): string => $names[(string) $c] ?? (string) $c, $classes),
            'engine' => 'php-native',
        ];
    }
}
