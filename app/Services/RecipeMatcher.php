<?php

namespace App\Services;

use App\Models\Recipe;
use Illuminate\Support\Collection;

/**
 * підбір страв за інгредієнтами з холодильника.
 * колекція моделей Recipe, до кожної додано атрибути
 *   matched_count  кількість інгредієнтів рецепта, які є в холодильнику (int)
 *   missing_count  скільки інгредієнтів бракує (int)
 *   coverage       відсоток готовності, 0..100 з двома знаками (float)
 *   missing_names  назви інгредієнтів, яких бракує (string[])
 */
class RecipeMatcher
{
    # скільки відсутніх інгредієнтів допускається за замовчуванням
    public const DEFAULT_MAX_MISSING = 2;

    /**
     * param  array<int|string>  $ingredientIds  ID інгредієнтів із холодильника
     * param  int  $maxMissing  показувати страви, де бракує не більше стільки інгредієнтів
     * return Collection<int, Recipe>
     */
    public function match(array $ingredientIds, int $maxMissing = self::DEFAULT_MAX_MISSING): Collection
    {
        # привід до унікальних цілих
        $ids = collect($ingredientIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        # порожній холодильник
        if ($ids === []) {
            return collect();
        }

        # 100.0 (а не 100) і NULLIF потрібні, щоб SQL не ділив цілі числа націло
        $recipes = Recipe::query()
            ->join('ingredient_recipe as ir', 'ir.recipe_id', '=', 'recipes.id')
            ->whereIn('ir.ingredient_id', $ids)
            ->groupBy('recipes.id')
            ->selectRaw('recipes.*')
            ->selectRaw('COUNT(ir.ingredient_id) as matched_count')
            ->selectRaw('(recipes.total_ingredients_count - COUNT(ir.ingredient_id)) as missing_count')
            ->selectRaw('ROUND(COUNT(ir.ingredient_id) * 100.0 / NULLIF(recipes.total_ingredients_count, 0), 2) as coverage')
            # у HAVING псевдоніми SQL не бачить, тому вираз повторено
            ->havingRaw('(recipes.total_ingredients_count - COUNT(ir.ingredient_id)) <= ?', [max(0, $maxMissing)])
            ->orderByDesc('coverage')
            ->orderBy('missing_count')
            ->orderBy('recipes.title')
            # Eager Loading: усі категорії та інгредієнти завантажуються двома запитами
            ->with(['category', 'ingredients'])
            ->get();

        return $recipes->each(function (Recipe $recipe) use ($ids) {
            # SQL повертає COUNT і ROUND як рядки, тому типи приводимо вручну
            $recipe->matched_count = (int) $recipe->matched_count;
            $recipe->missing_count = (int) $recipe->missing_count;
            $recipe->coverage = (float) $recipe->coverage;
            $recipe->missing_names = $recipe->ingredients
                ->reject(fn ($ingredient) => in_array($ingredient->id, $ids, true))
                ->pluck('name')
                ->values()
                ->all();
        });
    }
}