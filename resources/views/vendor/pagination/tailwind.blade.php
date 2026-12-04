@if ($paginator->hasPages())
    <nav data-pagination role="navigation" aria-label="Navigasi halaman" class="flex flex-wrap items-center justify-between gap-4">
        <p class="hidden text-sm text-muted sm:block">
            Menampilkan {{ $paginator->firstItem() ?? 0 }} sampai {{ $paginator->lastItem() ?? 0 }} dari {{ $paginator->total() }} data
        </p>

        <div class="flex flex-wrap items-center gap-2">
            @if ($paginator->onFirstPage())
                <span class="btn btn-secondary cursor-not-allowed opacity-50" aria-disabled="true">
                    <x-icon name="chevron-left" class="size-4" />
                    Sebelumnya
                </span>
            @else
                <a class="btn btn-secondary" href="{{ $paginator->previousPageUrl() }}" rel="prev">
                    <x-icon name="chevron-left" class="size-4" />
                    Sebelumnya
                </a>
            @endif

            <div class="hidden items-center gap-1 sm:flex">
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="inline-flex size-11 items-center justify-center text-sm text-muted" aria-hidden="true">{{ $element }}</span>
                    @else
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span class="inline-flex size-11 items-center justify-center rounded-xl border border-green bg-green-soft text-sm font-bold text-green" aria-current="page">{{ $page }}</span>
                            @else
                                <a class="inline-flex size-11 items-center justify-center rounded-xl border border-control bg-white text-sm font-semibold hover:bg-control-hover" href="{{ $url }}" aria-label="Buka halaman {{ $page }}">{{ $page }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            </div>

            @if ($paginator->hasMorePages())
                <a class="btn btn-secondary" href="{{ $paginator->nextPageUrl() }}" rel="next">
                    Berikutnya
                    <x-icon name="chevron-right" class="size-4" />
                </a>
            @else
                <span class="btn btn-secondary cursor-not-allowed opacity-50" aria-disabled="true">
                    Berikutnya
                    <x-icon name="chevron-right" class="size-4" />
                </span>
            @endif
        </div>
    </nav>
@endif
