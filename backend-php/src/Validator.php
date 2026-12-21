<?php
declare(strict_types=1);

namespace App;

final class Validator
{
    /** numeric raw inputs => [min, max] (ranges of the published Covertype data) */
    public const NUMERIC = [
        'Elevation' => [1859, 3858], 'Aspect' => [0, 359], 'Slope' => [0, 66],
        'Horizontal_Distance_To_Hydrology' => [0, 1397], 'Vertical_Distance_To_Hydrology' => [-173, 601],
        'Horizontal_Distance_To_Roadways' => [0, 7117], 'Hillshade_9am' => [0, 255],
        'Hillshade_Noon' => [0, 255], 'Hillshade_3pm' => [0, 255],
        'Horizontal_Distance_To_Fire_Points' => [0, 7173],
    ];
    public const WILDERNESS = [1, 2, 3, 4];
    /** soil types 7, 8, 15, 36 were removed from the training data */
    public const SOIL = [1, 2, 3, 4, 5, 6, 9, 10, 11, 12, 13, 14, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26,
        27, 28, 29, 30, 31, 32, 33, 34, 35, 37, 38, 39, 40];

    /** @return list<string> */
    public static function registration(string $name, string $email, string $password): array
    {
        $e = [];
        if (trim($name) === '') {
            $e[] = 'name is required';
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $e[] = 'email is invalid';
        }
        if (strlen($password) < 8) {
            $e[] = 'password must be at least 8 characters';
        }
        return $e;
    }

    /**
     * @param array<string,mixed> $input
     * @return array{clean: array<string,float|int>, errors: list<string>}
     */
    public static function prediction(array $input): array
    {
        $clean = [];
        $errors = [];
        foreach (self::NUMERIC as $name => [$min, $max]) {
            if (!array_key_exists($name, $input) || !is_numeric($input[$name])) {
                $errors[] = "$name is required and must be numeric";
                continue;
            }
            $v = $input[$name] + 0;
            if ($v < $min || $v > $max) {
                $errors[] = "$name must be between $min and $max";
                continue;
            }
            $clean[$name] = $v;
        }
        foreach (['Wilderness_Area' => self::WILDERNESS, 'Soil_Type' => self::SOIL] as $name => $options) {
            if (!array_key_exists($name, $input) || !is_numeric($input[$name]) || !in_array((int) $input[$name], $options, true)
                || (float) $input[$name] !== (float) (int) $input[$name]) {
                $errors[] = "$name must be one of [" . implode(', ', $options) . ']';
                continue;
            }
            $clean[$name] = (int) $input[$name];
        }
        return ['clean' => $clean, 'errors' => $errors];
    }
}
