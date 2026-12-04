<x-layouts.app title="Tindak lanjut disposisi">
    <div class="page-head">
        <div>
            <h1 class="page-title">Tindak lanjut disposisi</h1>
            <p class="page-copy">Surat {{ $disposition->letter->letter_number }} · {{ $disposition->letter->organization->name }}</p>
        </div>
        <x-status :value="$disposition->status" />
    </div>
    <section class="panel max-w-2xl p-5 sm:p-7">
        <dl class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2"><dt class="text-sm font-semibold">Instruksi</dt><dd class="mt-1 leading-6">{{ $disposition->instruction }}</dd></div>
            <div><dt class="text-sm font-semibold">Penanggung jawab</dt><dd class="mt-1 text-muted">{{ $disposition->assignee->person?->full_name ?? $disposition->assignee->email }}</dd></div>
            <div><dt class="text-sm font-semibold">Batas waktu</dt><dd class="mt-1 text-muted">{{ $disposition->due_date?->translatedFormat('d F Y') ?? 'Tidak ditentukan' }}</dd></div>
        </dl>
        <form class="mt-6 space-y-4 border-t pt-5" method="POST" action="{{ route('letters.dispositions.update', $disposition) }}">
            @csrf @method('PATCH')
            <input type="hidden" name="assigned_to" value="{{ $disposition->assigned_to }}">
            <input type="hidden" name="instruction" value="{{ $disposition->instruction }}">
            <input type="hidden" name="due_date" value="{{ $disposition->due_date?->format('Y-m-d') }}">
            <x-form-field name="status" label="Status tindak lanjut">
                <select aria-describedby="status-feedback" aria-invalid="{{ $errors->has('status') ? 'true' : 'false' }}" class="field" id="status" name="status" required>
                    @foreach(['open' => 'Belum dimulai', 'in_progress' => 'Sedang dikerjakan', 'completed' => 'Selesai'] as $value => $label)
                        <option value="{{ $value }}" @selected($disposition->status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </x-form-field>
            <div class="flex flex-wrap gap-3"><button class="btn btn-primary">Simpan status</button><a class="btn btn-secondary" href="{{ route('dashboard') }}">Kembali ke ringkasan</a></div>
        </form>
    </section>
</x-layouts.app>
