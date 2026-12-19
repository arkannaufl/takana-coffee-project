<?php

use App\Models\Branch;

test('seeder mengisi empat cabang rawamangun', function () {
    $this->seed();

    expect(Branch::count())->toBe(4)
        ->and(Branch::where('radius_m', 150)->count())->toBe(4);
});

test('jarak dihitung dalam meter', function () {
    $branch = Branch::factory()->create(['latitude' => -6.1930, 'longitude' => 106.8800]);

    // ~111 m ke utara (0.001 derajat lintang)
    expect($branch->distanceTo(-6.1920, 106.8800))->toBeGreaterThan(100)->toBeLessThan(125);
});
