{{-- SAF-436: Bukti laporan (sisi petugas, hanya melihat). --}}
@if (Route::has('bukti.show'))
    <x-card title="Bukti Pendukung" subtitle="Klik nama file untuk membuka. File tidak dapat diakses tanpa login." dusk="evidence">
        <x-evidence-list :files="\App\Models\ReportFile::forReport($report)->get()" />
    </x-card>
@endif
