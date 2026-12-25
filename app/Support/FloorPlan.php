<?php

namespace App\Support;

use App\Enums\TableShape;
use App\Models\DiningTable;
use App\Models\Hall;

/**
 * Геометрія плану залу (частина 1, п. 2.2): стіни, вікна й стільці навколо столиків.
 * Координати столиків — з адмінки; стіни проводяться довкола них, тож порожнього місця на плані немає.
 */
final class FloorPlan
{
    // Відступ стіни від крайнього столика
    private const MARGIN = 50;

    // Відступ стільця від краю столика
    private const CHAIR_GAP = 15;

    // Половина довжини стільця вздовж краю столика
    private const CHAIR_HALF = 18;

    /**
     * @return array{x: float, y: float, width: float, height: float}
     */
    public static function walls(Hall $hall): array
    {
        if ($hall->tables->isEmpty()) {
            return ['x' => 0, 'y' => 0, 'width' => (float) $hall->plan_width, 'height' => (float) $hall->plan_height];
        }

        $left = INF;
        $top = INF;
        $right = -INF;
        $bottom = -INF;

        foreach ($hall->tables as $table) {
            [$halfWidth, $halfHeight] = self::halfSize($table);
            $cx = $table->x + $table->width / 2;
            $cy = $table->y + $table->height / 2;

            $left = min($left, $cx - $halfWidth);
            $right = max($right, $cx + $halfWidth);
            $top = min($top, $cy - $halfHeight);
            $bottom = max($bottom, $cy + $halfHeight);
        }

        return [
            'x' => $left - self::MARGIN,
            'y' => $top - self::MARGIN,
            'width' => $right - $left + 2 * self::MARGIN,
            'height' => $bottom - $top + 2 * self::MARGIN,
        ];
    }

    /**
     * Вікна вздовж нижньої стіни — вона виходить на річку.
     *
     * @param  array{x: float, y: float, width: float, height: float}  $walls
     * @return list<array{x: float, width: float}>
     */
    public static function windows(array $walls): array
    {
        $count = max(1, (int) floor($walls['width'] / 150));
        $step = $walls['width'] / $count;
        $windows = [];

        for ($i = 0; $i < $count; $i++) {
            $windows[] = ['x' => $walls['x'] + $step * $i + 16, 'width' => $step - 32];
        }

        return $windows;
    }

    /**
     * Місткість, за якою столик отримує колір: до 2, 4, 6 і від 7 місць.
     */
    public static function size(int $seats): int
    {
        foreach ([2, 4, 6] as $size) {
            if ($seats <= $size) {
                return $size;
            }
        }

        return 8;
    }

    /**
     * Контури стільців одним шляхом SVG.
     */
    public static function chairs(DiningTable $table): string
    {
        if ($table->shape === TableShape::Round) {
            return self::chairsAround($table);
        }

        return self::chairsAlongSides($table);
    }

    private static function chairsAround(DiningTable $table): string
    {
        $cx = $table->x + $table->width / 2;
        $cy = $table->y + $table->height / 2;
        $rx = $table->width / 2 + self::CHAIR_GAP;
        $ry = $table->height / 2 + self::CHAIR_GAP;
        $seats = max(1, $table->seats);
        $half = min(28, 120 / $seats);
        $path = '';

        for ($i = 0; $i < $seats; $i++) {
            $angle = 360 / $seats * $i;
            $from = deg2rad($angle - $half);
            $to = deg2rad($angle + $half);

            $path .= sprintf(
                'M%.1F %.1FA%.1F %.1F 0 0 1 %.1F %.1F',
                $cx + $rx * cos($from), $cy + $ry * sin($from),
                $rx, $ry,
                $cx + $rx * cos($to), $cy + $ry * sin($to),
            );
        }

        return $path;
    }

    private static function chairsAlongSides(DiningTable $table): string
    {
        $seats = max(1, $table->seats);
        $isWide = $table->width >= $table->height;
        $long = max($table->width, $table->height);
        $short = min($table->width, $table->height);
        $ends = 0;

        // По торцях сідають за малим столиком, за квадратним на чотирьох і за найбільшим
        if ($seats <= 2 || ($seats === 4 && $long < $short * 1.3) || $seats >= 8) {
            $ends = min(2, $seats);
        }

        $first = (int) ceil(($seats - $ends) / 2);
        $path = '';

        foreach ([[-1, $first], [1, $seats - $ends - $first]] as [$side, $count]) {
            for ($i = 0; $i < $count; $i++) {
                $along = $long * (2 * $i + 1) / (2 * $count) - $long / 2;
                $half = min(self::CHAIR_HALF, $long / $count / 2 - 4);
                $path .= self::chair($table, $along, $side * ($short / 2 + self::CHAIR_GAP), $half, $isWide);
            }
        }

        for ($i = 0; $i < $ends; $i++) {
            $side = $i * 2 - 1;
            // Стілець біля торця стоїть упоперек довгої сторони
            $path .= self::chair($table, 0, $side * ($long / 2 + self::CHAIR_GAP), self::CHAIR_HALF, ! $isWide);
        }

        return $path;
    }

    /**
     * $along — зсув від центра столика вздовж стільця, $across — упоперек.
     */
    private static function chair(DiningTable $table, float $along, float $across, float $half, bool $horizontal): string
    {
        $cx = $table->x + $table->width / 2;
        $cy = $table->y + $table->height / 2;

        if ($horizontal) {
            return sprintf('M%.1F %.1Fh%.1F', $cx + $along - $half, $cy + $across, $half * 2);
        }

        return sprintf('M%.1F %.1Fv%.1F', $cx + $across, $cy + $along - $half, $half * 2);
    }

    /**
     * Половини ширини й висоти прямокутника, у який уміщується повернутий столик.
     *
     * @return array{0: float, 1: float}
     */
    private static function halfSize(DiningTable $table): array
    {
        $angle = deg2rad((float) $table->rotation);
        $cos = abs(cos($angle));
        $sin = abs(sin($angle));

        return [
            ($table->width * $cos + $table->height * $sin) / 2,
            ($table->width * $sin + $table->height * $cos) / 2,
        ];
    }
}
