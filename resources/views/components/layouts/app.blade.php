<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Administrasi' }} · PC IPNU IPPNU Kota Malang</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php($tablePage = request()->routeIs('organizations.index', 'members.index', 'periods.index', 'trainings.index', 'letters.index', 'documents.index'))
<body x-data="layout" @class(['table-page' => $tablePage])>
<a href="#content" class="fixed left-3 top-3 z-50 inline-flex min-h-11 -translate-y-20 items-center bg-white px-4 py-2 font-semibold text-green focus:translate-y-0">Lewati ke konten</a>
<div class="app-shell min-h-screen lg:grid lg:h-screen lg:grid-cols-[248px_1fr] lg:overflow-hidden" x-bind:inert="menuOpen">
    <aside x-ref="desktopNavigation" class="navigation-surface hidden bg-green px-4 py-5 text-white lg:block lg:h-screen lg:overflow-y-auto">@include('partials.navigation')</aside>
    <div class="app-workspace min-w-0 lg:flex lg:h-screen lg:flex-col lg:overflow-hidden">
        <header class="flex min-h-16 items-center justify-between gap-4 border-b bg-white px-4 lg:px-8">
            <button x-ref="menuButton" class="btn btn-secondary gap-2 lg:hidden" type="button" x-on:click="openMenu" x-bind:aria-expanded="menuOpen" aria-controls="mobile-menu" aria-label="Buka menu"><x-icon name="menu" class="size-5" />Menu</button>
            <p class="hidden text-sm font-semibold text-muted lg:block" aria-hidden="true">Ruang kerja <span class="mx-2 text-line">/</span> <span class="text-ink">{{ $title ?? 'Administrasi' }}</span></p>
            <div class="min-w-0 text-right"><p class="truncate text-sm font-semibold">{{ auth()->user()->person?->full_name ?? auth()->user()->email }}</p><p class="truncate text-xs text-muted">{{ auth()->user()->email }}</p></div>
        </header>
        <main id="content" class="mx-auto min-w-0 w-full max-w-[1360px] p-4 pb-10 sm:p-6 lg:flex-1 lg:overflow-y-auto lg:p-8">
            @if(session('status'))<div role="status" class="mb-5 rounded-xl border border-green bg-green-soft px-4 py-3 text-sm font-medium text-green">{{ session('status') }}</div>@endif
            @if(session('warning'))<div role="alert" class="mb-5 rounded-xl border border-amber bg-amber-soft px-4 py-3 text-sm font-medium text-amber">{{ session('warning') }}</div>@endif
            @if($errors->any())<div role="alert" class="mb-5 rounded-xl border border-danger bg-danger-soft px-4 py-3 text-sm text-danger"><p class="font-semibold">Periksa kembali data berikut:</p><ul class="mt-1 list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            @if(request()->routeIs('periods.edit'))<a class="btn btn-secondary mb-5" href="{{ route('periods.management', request()->route('period')) }}">Susunan pengurus</a>@endif
            @if(request()->routeIs('trainings.edit'))<a class="btn btn-secondary mb-5" href="{{ route('trainings.participants', request()->route('training')) }}">Peserta dan kelulusan</a>@endif
            @if(request()->routeIs('letters.edit'))<a class="btn btn-secondary mb-5" href="{{ route('letters.workflow', request()->route('letter')) }}">Penandatangan dan disposisi</a>@endif
            {{ $slot }}
            @if(auth()->user()->isSuperadmin())
                @if(request()->routeIs('organizations.edit'))
                    <x-delete-resource :action="route('organizations.destroy', request()->route('organization'))" :label="request()->route('organization')->name" />
                @elseif(request()->routeIs('members.edit'))
                    <x-delete-resource :action="route('members.destroy', request()->route('membership'))" :label="request()->route('membership')->person->full_name" />
                @elseif(request()->routeIs('periods.edit'))
                    <x-delete-resource :action="route('periods.destroy', request()->route('period'))" :label="request()->route('period')->name" />
                @elseif(request()->routeIs('trainings.edit'))
                    <x-delete-resource :action="route('trainings.destroy', request()->route('training'))" :label="request()->route('training')->name" />
                @elseif(request()->routeIs('letters.edit'))
                    <x-delete-resource :action="route('letters.destroy', request()->route('letter'))" :label="request()->route('letter')->letter_number" />
                @endif
            @endif
        </main>
    </div>
</div>
<div id="mobile-menu" x-ref="mobileNavigation" role="dialog" aria-modal="true" aria-label="Menu utama" x-cloak x-show="menuOpen" x-on:keydown="trapMenu" x-on:keydown.escape.window="closeMenu" class="fixed inset-0 z-40 lg:hidden">
    <button class="absolute inset-0 bg-black/50" type="button" tabindex="-1" x-on:click="closeMenu" aria-label="Tutup menu"></button>
    <aside class="navigation-surface relative h-full w-[min(88vw,320px)] overflow-y-auto bg-green p-5 text-white"><button x-ref="menuClose" type="button" class="btn mb-5 gap-2 border-white/40 text-white" x-on:click="closeMenu"><x-icon name="close" class="size-5" />Tutup</button>@include('partials.navigation')</aside>
</div>
</body>
</html>
