<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Livewire\BookingWizard;
use App\Models\Dish;
use App\Models\MenuCategory;
use App\Services\Booking\HallPreview;
use App\Services\SiteContent;
use App\Support\HeroPlates;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class HomeController extends Controller
{
    // Скільки карток показувати на одній полиці: два ряди по чотири
    private const SHELF_SIZE = 8;

    public function __invoke(HallPreview $preview): View
    {
        $categories = MenuCategory::query()
            ->where('is_active', true)
            ->orderBy('sort')
            ->with(['dishes' => fn ($query) => $query->where('is_available', true)->orderBy('sort')])
            ->get()
            ->each(fn (MenuCategory $category) => $category->dishes->each->setRelation('category', $category));

        $dishes = $categories->flatMap(fn (MenuCategory $category) => $category->dishes);
        $hall = null;

        // Зайнятість рахується лише тоді, коли блок із планом справді показується
        if (SiteContent::block('home.hall') !== null) {
            $hall = $preview->build(session(BookingWizard::HOLD_OWNER_KEY));
        }

        return view('site.home', [
            'shelves' => $this->shelves($categories, $dishes),
            'plates' => HeroPlates::all(),
            'hall' => $hall,
        ]);
    }

    /**
     * Перша полиця — популярні страви, далі по одній на категорію.
     *
     * @param  Collection<int, MenuCategory>  $categories
     * @param  Collection<int, Dish>  $dishes
     * @return list<array{title: string, name: string, dishes: Collection<int, Dish>}>
     */
    private function shelves(Collection $categories, Collection $dishes): array
    {
        $shelves = [[
            'title' => __('site.home.popular'),
            'name' => __('site.home.popular_short'),
            'dishes' => $dishes->where('is_popular', true)->take(self::SHELF_SIZE),
        ]];

        foreach ($categories as $category) {
            $shelves[] = [
                'title' => $category->name,
                'name' => $category->name,
                'dishes' => $category->dishes->take(self::SHELF_SIZE),
            ];
        }

        return array_values(array_filter($shelves, fn (array $shelf) => $shelf['dishes']->isNotEmpty()));
    }
}
