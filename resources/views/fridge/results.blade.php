<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Підібрані рецепти — Мій холодильник</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen py-10 px-4">
    <div class="max-w-4xl mx-auto">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Підібрані рецепти</h1>
                <p class="text-sm text-slate-600 mt-1">
                    Обрані продукти ({{ $selectedIngredients->count() }}):
                    <span class="font-semibold text-slate-800">{{ $selectedIngredients->pluck('name')->join(', ') }}</span>
                </p>
            </div>

            <a href="{{ route('fridge.index', ['ingredients' => $selectedIds]) }}"
               class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-100 transition">
                ← Змінити продукти
            </a>
        </div>

        @if ($recipes->isEmpty())
            <div class="bg-white border border-slate-200 rounded-xl p-8 text-center shadow-sm">
                <p class="text-base font-medium text-slate-800">За обраним набором продуктів страв поки не знайдено.</p>
                <p class="text-sm text-slate-500 mt-1">Спробуйте додати ще кілька базових інгредієнтів (наприклад, сіль, олію, часник або масло).</p>
                <a href="{{ route('fridge.index', ['ingredients' => $selectedIds]) }}"
                   class="inline-block mt-4 px-5 py-2.5 text-sm font-semibold text-white bg-emerald-600 rounded-lg hover:bg-emerald-700 transition">
                    Повернутися до вибору
                </a>
            </div>
        @else
            <div class="space-y-4">
                @foreach ($recipes as $recipe)
                    @php
                        $matchedCount = (int) ($recipe->matched_count ?? count($recipe->matched_names ?? []));
                        $missingNames = array_map(
                            fn ($name) => \Illuminate\Support\Str::ucfirst((string) $name),
                            (array) ($recipe->missing_names ?? [])
                        );
                        $missingCount = count($missingNames);
                        $totalCount = max(1, $matchedCount + $missingCount);
                        $coverage = (int) round(($matchedCount / $totalCount) * 100);
                    @endphp

                    <div class="bg-white border border-slate-200 rounded-xl p-6 shadow-sm">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h2 class="text-lg font-bold text-slate-900">{{ $recipe->title }}</h2>
                            @if ($recipe->category)
                                <span class="px-2.5 py-0.5 text-xs font-medium bg-slate-100 text-slate-600 rounded-full">
                                    {{ $recipe->category->name }}
                                </span>
                            @endif
                        </div>

                        <div class="mt-3">
                            @if ($missingCount === 0)
                                <span class="inline-block px-3 py-1 text-sm font-medium bg-emerald-100 text-emerald-800 rounded-lg">
                                    Збіг 100% — всі інгредієнти є вдома
                                </span>
                            @else
                                <span class="inline-block px-3 py-1 text-sm font-medium bg-amber-100 text-amber-900 rounded-lg">
                                    Збіг {{ $coverage }}% — бракує лише: {{ implode(', ', $missingNames) }}
                                </span>
                            @endif
                        </div>

                        <p class="text-sm text-slate-500 mt-3">
                            Наявно інгредієнтів: {{ $matchedCount }} із {{ $totalCount }}
                        </p>

                        @if (! empty($recipe->instructions))
                            <details class="mt-3 text-sm text-slate-600">
                                <summary class="cursor-pointer font-medium text-emerald-700 hover:text-emerald-800">
                                    Показати інструкцію приготування
                                </summary>
                                <p class="mt-2 whitespace-pre-line leading-relaxed text-slate-700 bg-slate-50 p-3 rounded-lg border border-slate-100">
                                    {{ $recipe->instructions }}
                                </p>
                            </details>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</body>
</html>