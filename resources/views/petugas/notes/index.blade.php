<x-app-layout>
    <x-slot name="title">Catatan Internal</x-slot>

    <x-page-header title="Catatan Internal" :subtitle="'Laporan '.$report->kode_tiket" :back="route('petugas.laporan.show', $report).'#catatan-internal'" />

    <div class="max-w-3xl">
        @include('petugas.partials.internal-notes', ['report' => $report, 'semua' => true])
    </div>
</x-app-layout>
