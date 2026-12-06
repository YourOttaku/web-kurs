<?php

namespace App\Services;

use App\Exceptions\TheMealDbException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class TheMealDbClient
{
    private readonly string $baseUrl;

    private readonly int $timeoutSeconds;

    public function __construct(?string $baseUrl = null, ?int $timeoutSeconds = null)
    {
        if ($baseUrl !== null) {
            $this->baseUrl = rtrim($baseUrl, '/');
        } elseif (function_exists('config')) {
            $rawBase = rtrim((string) config('services.themealdb.base_url', 'https://www.themealdb.com/api/json/v1'), '/');
            $apiKey = trim((string) config('services.themealdb.api_key', '1'), '/');

            $this->baseUrl = ($apiKey !== '' && ! str_ends_with($rawBase, '/'.$apiKey))
                ? "{$rawBase}/{$apiKey}"
                : $rawBase;
        } else {
            $this->baseUrl = 'https://www.themealdb.com/api/json/v1/1';
        }

        $defaultTimeout = function_exists('config')
            ? (int) config('services.themealdb.timeout', 15)
            : 15;

        $this->timeoutSeconds = $timeoutSeconds ?? $defaultTimeout;
    }

    /**
     * Список усіх категорій (categories.php).
     *
     * @return array<int, array{name: string, description: ?string}>
     */
    public function getCategories(): array
    {
        $data = $this->request('categories.php');
        $categories = $data['categories'] ?? [];

        if (! is_array($categories)) {
            return [];
        }

        $result = [];

        foreach ($categories as $item) {
            if (! is_array($item)) {
                continue;
            }

            $name = trim((string) ($item['strCategory'] ?? ''));

            if ($name === '') {
                continue;
            }

            $description = trim((string) ($item['strCategoryDescription'] ?? ''));

            $result[] = [
                'name' => $name,
                'description' => $description !== '' ? $description : null,
            ];
        }

        return $result;
    }

    /**
     * Довідник усіх відомих інгредієнтів (list.php?i=list).
     *
     * @return array<int, array{name: string}>
     */
    public function getAllIngredients(): array
    {
        $data = $this->request('list.php', ['i' => 'list']);
        $meals = $data['meals'] ?? [];

        if (! is_array($meals)) {
            return [];
        }

        $result = [];

        foreach ($meals as $item) {
            if (! is_array($item)) {
                continue;
            }

            $name = trim((string) ($item['strIngredient'] ?? ''));

            if ($name === '') {
                continue;
            }

            $result[] = [
                'name' => $name,
            ];
        }

        return $result;
    }

    /**
     * Короткий список страв за назвою категорії (filter.php?c=...).
     *
     * @return array<int, array{external_meal_id: string, title: string, image_url: ?string}>
     */
    public function getMealsByCategory(string $category): array
    {
        $data = $this->request('filter.php', ['c' => $category]);
        $meals = $data['meals'] ?? [];

        if (! is_array($meals)) {
            return [];
        }

        $result = [];

        foreach ($meals as $item) {
            if (! is_array($item)) {
                continue;
            }

            $id = trim((string) ($item['idMeal'] ?? ''));

            if ($id === '') {
                continue;
            }

            $thumb = trim((string) ($item['strMealThumb'] ?? ''));

            $result[] = [
                'external_meal_id' => $id,
                'title' => trim((string) ($item['strMeal'] ?? '')),
                'image_url' => $thumb !== '' ? $thumb : null,
            ];
        }

        return $result;
    }

    /**
     * Детальна інформація про страву за ID (lookup.php?i=...)
     * із парсингом динамічних ключів strIngredient1..20 та strMeasure1..20.
     *
     * @return array{
     *     external_meal_id: string,
     *     title: string,
     *     category: ?string,
     *     instructions: ?string,
     *     image_url: ?string,
     *     ingredients: array<int, array{name: string, measure_raw: ?string}>
     * }|null
     */
    public function getMealById(string $id): ?array
    {
        $data = $this->request('lookup.php', ['i' => $id]);
        $meals = $data['meals'] ?? null;

        if (! is_array($meals) || ! isset($meals[0]) || ! is_array($meals[0])) {
            return null;
        }

        $raw = $meals[0];
        $category = trim((string) ($raw['strCategory'] ?? ''));
        $thumb = trim((string) ($raw['strMealThumb'] ?? ''));

        return [
            'external_meal_id' => trim((string) ($raw['idMeal'] ?? '')),
            'title' => trim((string) ($raw['strMeal'] ?? '')),
            'category' => $category !== '' ? $category : null,
            'instructions' => isset($raw['strInstructions']) ? (string) $raw['strInstructions'] : null,
            'image_url' => $thumb !== '' ? $thumb : null,
            'ingredients' => $this->extractIngredients($raw),
        ];
    }

    /**
     * Розбирає плоскі поля strIngredient1..20 та strMeasure1..20 у нормалізований список.
     *
     * @param  array<string, mixed>  $raw
     * @return array<int, array{name: string, measure_raw: ?string}>
     */
    private function extractIngredients(array $raw): array
    {
        $ingredients = [];

        for ($i = 1; $i <= 20; $i++) {
            $name = trim((string) ($raw["strIngredient{$i}"] ?? ''));

            if ($name === '') {
                continue;
            }

            $measure = trim((string) ($raw["strMeasure{$i}"] ?? ''));

            $ingredients[] = [
                'name' => $name,
                'measure_raw' => $measure !== '' ? $measure : null,
            ];
        }

        return $ingredients;
    }

    /**
     * @param  array<string, scalar>  $query
     * @return array<string, mixed>
     */
    private function request(string $endpoint, array $query = []): array
    {
        $url = $this->baseUrl.'/'.ltrim($endpoint, '/');

        try {
            $response = Http::acceptJson()
                ->timeout($this->timeoutSeconds)
                ->retry(2, 200, throw: false)
                ->get($url, $query);
        } catch (ConnectionException $e) {
            throw new TheMealDbException("Не вдалося підключитися до TheMealDB ({$endpoint}): ".$e->getMessage(), 0, $e);
        }

        if ($response->failed()) {
            throw new TheMealDbException("Помилка відповіді TheMealDB ({$endpoint}): HTTP {$response->status()}");
        }

        $data = $response->json();

        if (! is_array($data)) {
            throw new TheMealDbException("Некоректний JSON у відповіді TheMealDB ({$endpoint})");
        }

        return $data;
    }
}