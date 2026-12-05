<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\Recipe;
use App\Services\RecipeMatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RecipeMatcherTest extends TestCase
{
    use RefreshDatabase;

    /** var array<string, Ingredient> */
    private array $ing = [];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['chicken', 'garlic', 'cream', 'salt', 'rice', 'butter'] as $name) {
            $this->ing[$name] = Ingredient::create(['name' => $name]);
        }
    }

    /** рецепт із переліку назв інгредієнтів */
    private function recipe(string $title, array $names): Recipe
    {
        return Recipe::factory()
            ->withIngredients(collect($names)->map(fn ($n) => $this->ing[$n]))
            ->create(['title' => $title]);
    }

    private function ids(string ...$names): array
    {
        return array_map(fn ($n) => $this->ing[$n]->id, $names);
    }

    public function test_it_calculates_matched_missing_and_coverage(): void
    {
        $this->recipe('Chicken in cream', ['chicken', 'garlic', 'cream', 'salt']);

        $result = (new RecipeMatcher)->match($this->ids('chicken', 'garlic', 'salt'));

        $this->assertCount(1, $result);
        $recipe = $result->first();
        $this->assertSame(3, $recipe->matched_count);
        $this->assertSame(1, $recipe->missing_count);
        # 3 / 4 мало б дати 0 при цілочисельному діленні, очікуємо 75
        $this->assertSame(75.0, $recipe->coverage);
        $this->assertSame(['cream'], $recipe->missing_names);
    }

    public function test_full_match_has_100_coverage_and_no_missing(): void
    {
        $this->recipe('Garlic rice', ['rice', 'garlic']);

        $recipe = (new RecipeMatcher)->match($this->ids('rice', 'garlic', 'salt'))->first();

        $this->assertSame(100.0, $recipe->coverage);
        $this->assertSame(0, $recipe->missing_count);
        $this->assertSame([], $recipe->missing_names);
    }

    public function test_sorted_by_coverage_desc_then_missing_asc(): void
    {
        $this->recipe('A: 2 of 4', ['chicken', 'garlic', 'cream', 'salt']);   # 50%, бракує 2
        $this->recipe('B: 2 of 2', ['chicken', 'garlic']);                    # 100%, бракує 0
        $this->recipe('C: 2 of 3', ['chicken', 'garlic', 'rice']);            # 66.67%, бракує 1

        $titles = (new RecipeMatcher)
            ->match($this->ids('chicken', 'garlic'))
            ->pluck('title')
            ->all();

        $this->assertSame(['B: 2 of 2', 'C: 2 of 3', 'A: 2 of 4'], $titles);
    }

    public function test_recipes_missing_more_than_limit_are_excluded(): void
    {
        $this->recipe('Too far', ['chicken', 'garlic', 'cream', 'salt', 'rice']);  # бракує 4
        $this->recipe('Close', ['chicken', 'garlic', 'cream']);                    # бракує 2

        $titles = (new RecipeMatcher)->match($this->ids('chicken'))->pluck('title')->all();
        $this->assertSame(['Close'], $titles);

        # власний ліміт
        $strict = (new RecipeMatcher)->match($this->ids('chicken'), 0);
        $this->assertCount(0, $strict);
    }

    public function test_recipe_without_any_matching_ingredient_is_not_returned(): void
    {
        $this->recipe('Unrelated', ['rice', 'butter']);

        $this->assertCount(0, (new RecipeMatcher)->match($this->ids('chicken')));
    }

    public function test_empty_pantry_returns_empty_collection_without_queries(): void
    {
        $this->recipe('Any', ['chicken']);

        DB::enableQueryLog();
        $result = (new RecipeMatcher)->match([]);

        $this->assertCount(0, $result);
        $this->assertCount(0, DB::getQueryLog());
    }

    public function test_duplicate_and_invalid_ids_do_not_break_counts(): void
    {
        $this->recipe('Chicken garlic', ['chicken', 'garlic']);
        $chicken = $this->ing['chicken']->id;

        $recipe = (new RecipeMatcher)->match([$chicken, (string) $chicken, $chicken, 0, 'abc'])->first();

        $this->assertSame(1, $recipe->matched_count);
        $this->assertSame(50.0, $recipe->coverage);
    }

    public function test_relations_are_eager_loaded_without_n_plus_one(): void
    {
        foreach (range(1, 5) as $i) {
            $this->recipe("Recipe $i", ['chicken', 'garlic']);
        }

        DB::enableQueryLog();
        $result = (new RecipeMatcher)->match($this->ids('chicken'));
        foreach ($result as $recipe) {
            $recipe->category->name;
            $recipe->ingredients->count();
        }

        # основний запит + category + ingredients незалежно від к-кості рецептів
        $this->assertCount(5, $result);
        $this->assertLessThanOrEqual(3, count(DB::getQueryLog()));
    }
}