<?php
declare(strict_types=1);

namespace App;

interface MlClient
{
    /**
     * @param array<string,float|int> $features the 12 raw Covertype inputs
     * @return array<string,mixed> prediction, label, probabilities, classes, class_labels
     */
    public function predict(array $features): array;

    /** @return array<string,mixed> */
    public function modelInfo(): array;
}
