<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Services\RecipeMatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FridgeController extends Controller
{
    public function index(Request $request): View
    {
        $ingredients = Ingredient::query()
            ->orderByRaw('LOWER(name) ASC')
            ->get(['id', 'name'])
            ->map(function (Ingredient $ingredient) {
                $ingredient->name = Str::ucfirst($ingredient->name);

                return $ingredient;
            });

        $selectedIds = array_map('intval', (array) $request->query('ingredients', []));

        if ($selectedIds === [] && $request->user()) {
            $selectedIds = $request->user()->pantry()->pluck('ingredients.id')->all();
        }

        return view('fridge.index', [
            'ingredients' => $ingredients,
            'selectedIds' => $selectedIds,
        ]);
    }

    public function results(Request $request, RecipeMatcher $matcher): View|RedirectResponse
    {
        $selectedIds = array_values(array_unique(
            array_filter(array_map('intval', (array) $request->query('ingredients', [])))
        ));

        if ($selectedIds === []) {
            return redirect()
                ->route('fridge.index')
                ->with('error', 'Оберіть хоча б один продукт із холодильника.');
        }

        $selectedIngredients = Ingredient::whereIn('id', $selectedIds)
            ->orderByRaw('LOWER(name) ASC')
            ->get(['id', 'name'])
            ->map(function (Ingredient $ingredient) {
                $ingredient->name = Str::ucfirst($ingredient->name);

                return $ingredient;
            });

        $recipes = $matcher->match($selectedIds);

        return view('fridge.results', [
            'recipes' => $recipes,
            'selectedIds' => $selectedIds,
            'selectedIngredients' => $selectedIngredients,
        ]);
    }
}