<?php

namespace Database\Seeders;

use App\Models\Dish;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Фото для демо-страв (частина 2, п. 10.3). Файли лежать поруч, у `images/dishes`, і названі за англійською
 * назвою страви: «Tuna tartare» → tuna-tartare.jpg. Автори й ліцензії — в `images/CREDITS.md`.
 *
 * Сидер нічого не перезаписує: бере лише страви без фото, тож його можна запускати на вже наповненій базі
 * (`php artisan db:seed --class=DishPhotoSeeder`) і після того, як власник завантажив власні знімки.
 */
class DishPhotoSeeder extends Seeder
{
    public function run(): void
    {
        $disk = Storage::disk('public');

        Dish::query()->whereNull('image')->each(function (Dish $dish) use ($disk): void {
            $file = Str::slug($dish->getTranslation('name', 'en', false)).'.jpg';
            $source = __DIR__.'/images/dishes/'.$file;

            if ($file === '.jpg' || ! is_file($source)) {
                return;
            }

            $path = 'dishes/'.$file;
            $disk->put($path, (string) file_get_contents($source));

            // Зменшені копії для srcset створює сама модель, щойно поле image змінилося (HasImageVariants)
            $dish->update(['image' => $path]);
        });
    }
}
