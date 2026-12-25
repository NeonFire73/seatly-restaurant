<?php

namespace App\Support;

use App\Models\Dish;
use Illuminate\Database\Eloquent\Builder;

/**
 * Вирізані тарілки з config/seatly.php (`hero_plates`) для першого екрана головної й заголовка меню:
 * лише страви, які зараз можна замовити, у порядку, заданому в конфігурації.
 */
final class HeroPlates
{
    /**
     * @return list<array{dish: Dish, file: string, width: int, height: int}>
     */
    public static function all(): array
    {
        $config = config('seatly.hero_plates');

        $dishes = Dish::with('category')
            ->where('is_available', true)
            ->whereIn('image', array_keys($config))
            ->whereHas('category', fn (Builder $query) => $query->where('is_active', true))
            ->get()
            ->keyBy('image');

        $plates = [];

        foreach ($config as $image => $plate) {
            $dish = $dishes->get($image);

            if ($dish !== null) {
                $plates[] = ['dish' => $dish, ...$plate];
            }
        }

        return $plates;
    }
}
