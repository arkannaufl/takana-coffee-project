<?php

/** @var \Illuminate\Database\Eloquent\Factories\Factory $factory */

use App\Models\Shift;
use Illuminate\Support\Str;

$factory->define(Shift::class, function () {
    $names = ['Pagi', 'Siang', 'Malam'];
    $name = $names[array_rand($names)];
    $shiftMap = [
        'Pagi' => ['07:00', '16:00', false],
        'Siang' => ['11:00', '20:00', false],
        'Malam' => ['20:00', '00:00', true],
    ];
    [$start, $end, $mid] = $shiftMap[$name];
    return [
        'name' => $name,
        'start_time' => $start,
        'end_time' => $end,
        'crosses_midnight' => $mid,
    ];
});
