{{-- Daftar bukti laporan. $editable = tampilkan tombol ganti dan hapus (khusus pelapor). --}}
@props(['files', 'editable' => false])

@if ($files->isEmpty())
    <p class="text-sm text-gray-500" dusk="evidence-empty">Belum ada bukti yang diunggah.</p>
@else
    <ul class="divide-y divide-gray-100" dusk="evidence-list">
        @foreach ($files as $file)
            <li class="py-3" x-data="{ replacing: false }" dusk="evidence-{{ $file->id }}">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex min-w-0 items-center gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg {{ $file->isImage() ? 'bg-purple-50 text-purple-700' : 'bg-red-50 text-red-700' }}">
                            <x-icon name="paperclip" class="h-5 w-5" />
                        </div>
                        <div class="min-w-0">
                            <a href="{{ route('bukti.show', $file) }}" target="_blank" rel="noopener" class="block truncate font-medium text-gray-900 hover:text-brand-700" dusk="evidence-link-{{ $file->id }}">{{ $file->nama_file }}</a>
                            <div class="text-xs text-gray-500">{{ $file->isImage() ? 'Gambar' : 'PDF' }} · {{ $file->sizeLabel() }} · {{ $file->created_at->translatedFormat('d M Y, H:i') }}</div>
                        </div>
                    </div>

                    @if ($editable)
                        <div class="flex shrink-0 gap-1">
                            <x-btn type="button" variant="ghost" size="sm" icon="swap" x-on:click="replacing = ! replacing" dusk="replace-evidence-{{ $file->id }}">Ganti</x-btn>
                            <form method="POST" action="{{ route('bukti.destroy', $file) }}" onsubmit="return confirm('Hapus bukti ini?')">
                                @csrf
                                @method('DELETE')
                                <x-btn variant="ghost" size="sm" icon="trash" dusk="delete-evidence-{{ $file->id }}">Hapus</x-btn>
                            </form>
                        </div>
                    @endif
                </div>

                @if ($editable)
                    <form method="POST" action="{{ route('bukti.update', $file) }}" enctype="multipart/form-data" x-show="replacing" x-cloak
                          class="mt-3 flex flex-col gap-2 rounded-lg bg-gray-50 p-3 sm:flex-row sm:items-center">
                        @csrf
                        @method('PUT')
                        <input type="file" name="file" accept=".jpg,.jpeg,.png,.pdf" class="block w-full text-sm text-gray-600" dusk="replace-input-{{ $file->id }}">
                        <x-btn size="sm" dusk="submit-replace-{{ $file->id }}">Simpan</x-btn>
                    </form>
                @endif
            </li>
        @endforeach
    </ul>
@endif
