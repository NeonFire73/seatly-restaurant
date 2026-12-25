<?php

use App\Enums\TableShape;
use App\Models\DiningTable;
use App\Models\Hall;
use App\Support\FloorPlan;

function planTable(int $seats, TableShape $shape, int $width, int $height, int $rotation = 0): DiningTable
{
    return new DiningTable(['seats' => $seats, 'shape' => $shape, 'x' => 100, 'y' => 100, 'width' => $width, 'height' => $height, 'rotation' => $rotation]);
}

it('малює по стільцю на кожне місце', function (int $seats, TableShape $shape, int $width, int $height) {
    expect(substr_count(FloorPlan::chairs(planTable($seats, $shape, $width, $height)), 'M'))->toBe($seats);
})->with([
    'круглий на 2' => [2, TableShape::Round, 80, 80],
    'квадратний на 4' => [4, TableShape::Square, 90, 90],
    'довгий на 6' => [6, TableShape::Rect, 160, 80],
    'довгий на 7' => [7, TableShape::Rect, 160, 80],
    'довгий на 8' => [8, TableShape::Rect, 200, 90],
]);

it('проводить стіни довкола повернутих столиків', function () {
    $hall = new Hall(['plan_width' => 900, 'plan_height' => 600]);
    $hall->setRelation('tables', collect([planTable(6, TableShape::Rect, 200, 80, 90)]));

    $walls = FloorPlan::walls($hall);

    // Повернутий на 90° столик 200×80 займає 80×200, ще по 50 з кожного боку
    expect(round($walls['width']))->toBe(180.0)->and(round($walls['height']))->toBe(300.0);
});

it('відносить столик до кольору за місткістю', function (int $seats, int $size) {
    expect(FloorPlan::size($seats))->toBe($size);
})->with([[1, 2], [2, 2], [3, 4], [5, 6], [7, 8], [12, 8]]);
