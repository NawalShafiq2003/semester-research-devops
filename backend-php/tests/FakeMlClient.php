<?php
declare(strict_types=1);

namespace Tests;

use App\MlClient;

final class FakeMlClient implements MlClient
{
    public function predict(array $features): array
    {
        return ['prediction' => 2, 'label' => 'Lodgepole Pine', 'probabilities' => [0.1, 0.9, 0, 0, 0, 0, 0],
            'classes' => [1, 2, 3, 4, 5, 6, 7], 'engine' => 'fake'];
    }

    public function modelInfo(): array
    {
        return ['engine' => 'fake'];
    }
}
