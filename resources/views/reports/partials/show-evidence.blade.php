{{-- SAF-436: Bukti laporan (sisi pelapor): unggah, daftar, ganti, hapus. --}}
@if (Route::has('bukti.store'))
    @php
        $files = \App\Models\ReportFile::forReport($report)->get();
        $canUpload = \App\Models\ReportFile::canUploadFor($report);
        $canModify = \App\Models\ReportFile::canModifyFor($report);
    @endphp

    <x-card title="Bukti Pendukung" subtitle="Foto atau dokumen yang mendukung laporan. Hanya Anda dan petugas Satgas yang dapat melihatnya." id="bukti" dusk="evidence">
        <x-evidence-list :files="$files" :editable="$canModify" />

        @if ($canUpload && $files->count() < \App\Models\ReportFile::MAX_FILES)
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

        @unless ($canUpload)
            <p class="mt-4 rounded-lg bg-gray-50 p-3 text-xs text-gray-500" dusk="evidence-locked">Laporan sedang atau sudah ditangani petugas, sehingga bukti tidak dapat ditambah atau diubah.</p>
        @endunless

        @error('file')<p class="mt-2 text-xs font-medium text-red-600" dusk="error-file">{{ $message }}</p>@enderror
    </x-card>
@endif
