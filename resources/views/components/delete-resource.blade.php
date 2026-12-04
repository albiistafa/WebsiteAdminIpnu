@props(['action', 'label', 'compact' => false])

@if(auth()->user()->isSuperadmin())
@if($compact)
    <button class="delete-trigger" type="button" data-delete-open>Hapus</button>
    <dialog class="delete-dialog" aria-label="Hapus data">
        <div class="delete-dialog-head"><h2 >Hapus data</h2><button class="delete-close" type="button" data-delete-close aria-label="Tutup">×</button></div>
        <p class="mt-3 text-sm leading-6 text-muted">Data hilang dari tampilan, tetapi riwayatnya tetap tersimpan. Ketik persis nama berikut untuk melanjutkan:</p>
        <p class="mt-2 break-words font-semibold">{{ $label }}</p>
        <form class="mt-4 space-y-3" method="POST" action="{{ $action }}">
            @csrf
            @method('DELETE')
            <label class="label">Konfirmasi nama data<input class="field" name="confirmation" autocomplete="off" required></label>
            @error('confirmation')<p class="error">{{ $message }}</p>@enderror
            <button class="btn btn-danger" type="submit">Hapus dari tampilan</button>
        </form>
    </dialog>
@else
<details class="panel mt-5 max-w-2xl p-5">
    <summary class="min-h-11 cursor-pointer py-2 font-semibold text-danger">Hapus data</summary>
    <p class="mt-2 text-sm leading-6 text-muted">Data hilang dari tampilan, tetapi riwayatnya tetap tersimpan. Ketik persis nama berikut untuk melanjutkan:</p>
    <p class="mt-2 break-words font-semibold">{{ $label }}</p>
    <form class="mt-4 max-w-xl space-y-3" method="POST" action="{{ $action }}">
        @csrf
        @method('DELETE')
        <label class="label">Konfirmasi nama data<input class="field" name="confirmation" autocomplete="off" required></label>
        @error('confirmation')<p class="error">{{ $message }}</p>@enderror
        <button class="btn btn-danger" type="submit">Hapus dari tampilan</button>
    </form>
</details>
@endif
@endif
