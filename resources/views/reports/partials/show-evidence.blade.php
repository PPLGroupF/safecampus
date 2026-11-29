{{-- SAF-436: Bukti laporan (sisi pelapor): unggah, daftar, ganti, hapus. --}}
@if (Route::has('bukti.store'))
    @php($files = \App\Models\ReportFile::forReport($report)->get())

    <x-card title="Bukti Pendukung" subtitle="Foto atau dokumen yang mendukung laporan. Hanya Anda dan petugas Satgas yang dapat melihatnya." id="bukti" dusk="evidence">
        <x-evidence-list :files="$files" :editable="true" />

        @if ($files->count() < \App\Models\ReportFile::MAX_FILES)
            <form method="POST" action="{{ route('bukti.store', $report) }}" enctype="multipart/form-data" class="mt-4 space-y-2 border-t border-gray-100 pt-4">
                @csrf
                <label for="file" class="sc-label">Unggah bukti baru</label>
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <input id="file" type="file" name="file" accept=".jpg,.jpeg,.png,.pdf" class="block w-full text-sm text-gray-600" dusk="evidence-input">
                    <x-btn size="sm" icon="paperclip" dusk="submit-evidence">Unggah</x-btn>
                </div>
                <p class="text-xs text-gray-500">Format JPG, JPEG, PNG, atau PDF. Maksimal 5 MB per file, {{ \App\Models\ReportFile::MAX_FILES }} file per laporan.</p>
            </form>
        @endif

        @error('file')<p class="mt-2 text-xs font-medium text-red-600" dusk="error-file">{{ $message }}</p>@enderror
    </x-card>
@endif
