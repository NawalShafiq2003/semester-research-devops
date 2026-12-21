<?php
declare(strict_types=1);

namespace Tests;

use App\Validator;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    public function testMissingFeaturesReported(): void
    {
        $r = Validator::prediction(['Elevation' => 3000]);
        $this->assertCount(count(Validator::NUMERIC) + 1, $r['errors']);
    }

    public function testPasswordTooShort(): void
    {
        $this->assertContains('password must be at least 8 characters', Validator::registration('A', 'a@b.co', 'short'));
    }

    public function testRemovedSoilTypeRejected(): void
    {
        $in = ['Wilderness_Area' => 2, 'Soil_Type' => 8];
        $r = Validator::prediction($in);
        $this->assertContains('Soil_Type must be one of [' . implode(', ', Validator::SOIL) . ']', $r['errors']);
    }
}
