<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мій холодильник</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-b from-emerald-50/60 via-slate-50 to-slate-100 text-slate-900 min-h-screen py-10 px-4">
    <div class="max-w-4xl mx-auto px-4 py-8">
        <div class="mb-6 text-center">
            <h1 class="text-2xl font-bold text-slate-900">Мій холодильник</h1>
            <p class="text-sm text-slate-600 mt-1">
                Позначте продукти, які є вдома, щоб підібрати доступні страви.
            </p>
        </div>

        @if (session('error'))
            <div class="mb-4 rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">
                {{ session('error') }}
            </div>
        @endif

        <form action="{{ route('fridge.results') }}" method="GET" class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
            <div class="flex flex-col sm:flex-row gap-3 justify-between items-stretch sm:items-center mb-4">
                <input
                    type="text"
                    id="ingredient-search"
                    placeholder="Пошук продукту (наприклад: garlic, chicken, rice)..."
                    class="w-full sm:w-96 rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
                >

                <div class="flex items-center gap-4 text-sm">
                    <span class="text-slate-600">
                        Обрано: <strong id="selected-count" class="text-slate-900">{{ count($selectedIds) }}</strong>
                    </span>
                    <button
                        type="button"
                        id="clear-selection"
                        class="text-slate-500 hover:text-slate-800 underline"
                    >
                        Очистити все
                    </button>
                </div>
            </div>

            @if ($ingredients->isEmpty())
                <p class="text-sm text-slate-500 py-8 text-center">
                    У базі даних ще немає інгредієнтів. Запустіть імпорт рецептів із TheMealDB.
                </p>
            @else
                <div id="ingredients-list" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5 max-h-96 overflow-y-auto pr-1 py-2 border-y border-slate-100">
                    @foreach ($ingredients as $ingredient)
                        <label
                            data-name="{{ mb_strtolower($ingredient->name) }}"
                            class="ingredient-item flex items-center gap-2.5 rounded-lg border border-slate-200 px-3 py-2 cursor-pointer hover:bg-emerald-50/60 transition"
                        >
                            <input
                                type="checkbox"
                                name="ingredients[]"
                                value="{{ $ingredient->id }}"
                                @checked(in_array($ingredient->id, $selectedIds, true))
                                class="ingredient-checkbox h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                            >
                            <span class="text-sm text-slate-800 truncate">{{ $ingredient->name }}</span>
                        </label>
                    @endforeach
                </div>

                <p id="no-matches" class="hidden text-sm text-slate-500 py-6 text-center">
                    Продуктів за вашим запитом не знайдено.
                </p>
            @endif

            <div class="mt-6 flex justify-end">
                <button
                    type="submit"
                    class="rounded-lg bg-gradient-to-r from-emerald-600 to-teal-600 px-5 py-2.5 text-sm font-semibold text-white hover:from-emerald-700 hover:to-teal-700 transition"
                >
                    Знайти рецепти
                </button>
            </div>
        </form>
    </div>

    <script>
        const searchInput = document.getElementById('ingredient-search');
        const items = document.querySelectorAll('.ingredient-item');
        const checkboxes = document.querySelectorAll('.ingredient-checkbox');
        const countEl = document.getElementById('selected-count');
        const clearBtn = document.getElementById('clear-selection');
        const noMatchesEl = document.getElementById('no-matches');

        function updateCounter() {
            const checked = document.querySelectorAll('.ingredient-checkbox:checked').length;
            countEl.textContent = checked;
        }

        searchInput?.addEventListener('input', (e) => {
            const query = e.target.value.trim().toLowerCase();
            let visibleCount = 0;

            items.forEach((item) => {
                const match = item.dataset.name.includes(query);
                item.classList.toggle('hidden', !match);
                if (match) visibleCount++;
            });

            noMatchesEl?.classList.toggle('hidden', visibleCount > 0);
        });

        checkboxes.forEach((cb) => cb.addEventListener('change', updateCounter));

        clearBtn?.addEventListener('click', () => {
            checkboxes.forEach((cb) => (cb.checked = false));
            updateCounter();
        });
    </script>
</body>
</html>