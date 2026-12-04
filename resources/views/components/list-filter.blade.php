@props(['route', 'filters', 'searchLabel', 'placeholder', 'categoryLabel', 'categoryName', 'categories', 'secondaryLabel' => null, 'secondaryName' => null, 'secondaryCategories' => []])
<form class="list-filter" action="{{ route($route) }}" method="GET" role="search">
    <div class="list-filter-search">
        <label class="sr-only" for="list-search">{{ $searchLabel }}</label>
        <x-icon name="search" class="size-5" />
        <input id="list-search" name="search" type="search" maxlength="100" value="{{ $filters['search'] ?? '' }}" placeholder="{{ $placeholder }}">
        <button class="btn btn-primary" type="submit">Cari</button>
    </div>
    <div class="list-filter-bottom">
        <div><span class="list-filter-heading">Saring hasil</span><p id="filter-help" class="text-xs text-muted">Pilihan kategori langsung memperbarui hasil.</p></div>
        <div class="list-filter-controls">
            <x-filter-menu :name="$categoryName" :label="$categoryLabel" :options="$categories" :selected="$filters[$categoryName] ?? ''" />
            @if($secondaryName)<x-filter-menu :name="$secondaryName" :label="$secondaryLabel" :options="$secondaryCategories" :selected="$filters[$secondaryName] ?? ''" />@endif
            @if($filters)<a class="filter-reset" href="{{ route($route) }}">Hapus filter</a>@endif
        </div>
    </div>
</form>
