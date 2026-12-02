{{-- SAF-417: Catatan internal petugas Satgas. --}}
@if (Route::has('petugas.catatan.store'))
    @php
        // Di detail laporan hanya 5 catatan terbaru; semua catatan ada di halaman Catatan Internal (index).
        $semua ??= false;
        $total = \App\Models\InternalNote::forReport($report)->count();
        $notes = \App\Models\InternalNote::forReport($report)->with('penulis')->when(! $semua, fn ($q) => $q->take(5))->get();
    @endphp

    <x-card title="Catatan Internal" subtitle="Catatan kerja tim Satgas untuk laporan ini." id="catatan-internal" dusk="internal-notes">
        <div class="mb-4 flex items-start gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800" dusk="note-warning">
            <x-icon name="lock" class="mt-0.5 h-4 w-4 shrink-0" />
            <span>Catatan internal tidak terlihat oleh pelapor dan admin. Jangan menyalin catatan ini ke kolom yang dapat dibaca pelapor.</span>
        </div>

        <form method="POST" action="{{ route('petugas.catatan.store', $report) }}" class="space-y-2">
            @csrf
            <textarea name="isi" rows="3" maxlength="2000" class="sc-input" placeholder="Tulis catatan internal..." dusk="note-input">{{ old('isi') }}</textarea>
            @error('isi')<p class="text-xs font-medium text-red-600" dusk="error-note">{{ $message }}</p>@enderror
            <div class="flex justify-end">
                <x-btn size="sm" icon="note" dusk="submit-note">Simpan Catatan</x-btn>
            </div>
        </form>

        @if ($notes->isEmpty())
            <p class="mt-4 text-sm text-gray-500" dusk="notes-empty">Belum ada catatan internal.</p>
        @else
            <ul class="mt-5 space-y-3" dusk="note-list">
                @foreach ($notes as $note)
                    @php($bag = $errors->getBag('note'.$note->id))
                    <li class="rounded-lg border border-gray-100 bg-gray-50 p-3" x-data="{ editing: {{ $bag->any() ? 'true' : 'false' }} }" dusk="note-{{ $note->id }}">
                        <div class="flex items-start justify-between gap-3">
                            <div class="text-xs text-gray-500">
                                <span class="font-semibold text-gray-700">{{ $note->penulis->nama }}</span>
                                · {{ $note->created_at->translatedFormat('d M Y, H:i') }}
                                @if ($note->wasEdited())<span class="italic">(diubah)</span>@endif
                            </div>
                            @if ($note->isOwnedBy(auth()->user()))
                                <div class="flex gap-1" x-show="! editing">
                                    <x-btn type="button" variant="ghost" size="sm" icon="pencil" x-on:click="editing = true" dusk="edit-note-{{ $note->id }}">Ubah</x-btn>
                                    <form method="POST" action="{{ route('petugas.catatan.destroy', $note) }}" onsubmit="return confirm('Hapus catatan ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <x-btn variant="ghost" size="sm" icon="trash" dusk="delete-note-{{ $note->id }}">Hapus</x-btn>
                                    </form>
                                </div>
                            @endif
                        </div>

                        <p class="mt-2 whitespace-pre-line text-sm text-gray-800" x-show="! editing" dusk="note-text-{{ $note->id }}">{{ $note->isi }}</p>

                        @if ($note->isOwnedBy(auth()->user()))
                            <form method="POST" action="{{ route('petugas.catatan.update', $note) }}" x-show="editing" x-cloak class="mt-2 space-y-2">
                                @csrf
                                @method('PUT')
                                <textarea name="isi" rows="3" maxlength="2000" class="sc-input" dusk="edit-note-input-{{ $note->id }}">{{ $bag->any() ? old('isi') : $note->isi }}</textarea>
                                @if ($bag->has('isi'))<p class="text-xs font-medium text-red-600">{{ $bag->first('isi') }}</p>@endif
                                <div class="flex justify-end gap-2">
                                    <x-btn type="button" variant="secondary" size="sm" x-on:click="editing = false">Batal</x-btn>
                                    <x-btn size="sm" dusk="save-note-{{ $note->id }}">Simpan</x-btn>
                                </div>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>

            @if (! $semua && $total > $notes->count())
                <a href="{{ route('petugas.catatan.index', $report) }}" class="mt-4 inline-block text-sm font-semibold text-brand-700 hover:underline" dusk="all-notes">
                    Lihat semua catatan ({{ $total }})
                </a>
            @endif
        @endif
    </x-card>
@endif
