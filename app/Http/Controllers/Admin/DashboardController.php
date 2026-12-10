<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Report;
use App\Models\Unit;
use App\Services\AuditLogger;
use App\Support\SmallGroupSuppression;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Dashboard agregat untuk admin. Hanya menampilkan jumlah, tidak pernah identitas pelapor atau isi laporan.
 */
class DashboardController extends Controller
{
    /** Batas minimum jumlah laporan agar sebuah kelompok boleh ditampilkan angkanya. */
    public const MIN_GROUP_SIZE = 5;

    /** Kolom file rekap CSV (SAF-467). */
    private const REKAP_HEADERS = ['Kategori', 'Total', 'Sedang diproses', 'Selesai', 'Ditolak'];

    public function index(Request $request): View
    {
        return view('admin.dashboard', ['data' => $this->getAggregateData($request)]);
    }

    /**
     * Menghitung data agregat laporan untuk dashboard.
     * Laporan yang dibatalkan pelapor tidak ikut dihitung.
     */
    public function getAggregateData(Request $request): array
    {
        $periode = $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ], [
            'sampai.after_or_equal' => 'Tanggal akhir harus sama dengan atau setelah tanggal awal.',
        ]);

        $base = fn (): Builder => $this->reportsInPeriod($periode['dari'] ?? null, $periode['sampai'] ?? null);

        $perStatus = (clone $base())->selectRaw('status, COUNT(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status');

        return [
            'periode' => ['dari' => $periode['dari'] ?? null, 'sampai' => $periode['sampai'] ?? null],
            'batas' => self::MIN_GROUP_SIZE,
            'ringkasan' => [
                'total' => (int) $perStatus->sum(),
                'aktif' => (int) $perStatus->only([Report::STATUS_DIAJUKAN, Report::STATUS_DALAM_VERIFIKASI, Report::STATUS_PERLU_INFORMASI, Report::STATUS_DALAM_PENANGANAN])->sum(),
                'selesai' => (int) ($perStatus[Report::STATUS_SELESAI] ?? 0),
                'ditolak' => (int) ($perStatus[Report::STATUS_DITOLAK] ?? 0),
            ],
            'per_status' => collect(Report::STATUSES)
                ->except(Report::STATUS_DIBATALKAN)
                ->map(fn ($status, $key) => ['label' => $status['label'], 'jumlah' => (int) ($perStatus[$key] ?? 0), 'disembunyikan' => false])
                ->values()->all(),
            // Kelompok kecil (< 5 laporan) disembunyikan agar pelapor tidak bisa dikenali.
            'per_kategori' => SmallGroupSuppression::apply(
                $this->groupCounts($base(), 'category_id', Category::pluck('nama_kategori', 'id')->all()),
                self::MIN_GROUP_SIZE,
            ),
            'per_unit' => SmallGroupSuppression::apply(
                $this->groupCounts($base(), 'unit_id', Unit::pluck('nama_unit', 'id')->all(), 'Tanpa unit'),
                self::MIN_GROUP_SIZE,
            ),
            'per_bulan' => $this->monthlyCounts($base()),
        ];
    }

    /**
     * Halaman ekspor rekap beserta pratinjau isi CSV.
     */
    public function rekap(Request $request): View
    {
        $periode = $this->validatedPeriod($request);

        return view('admin.rekap.index', [
            'periode' => $periode,
            'headers' => self::REKAP_HEADERS,
            'rows' => $this->rekapRows($periode),
        ]);
    }

    /**
     * Mengunduh rekap jumlah laporan per kategori sebagai file CSV.
     * Pemisah kolom titik koma (;) agar langsung terbaca rapi di Excel berbahasa Indonesia.
     */
    public function exportCSV(Request $request): StreamedResponse
    {
        $periode = $this->validatedPeriod($request);
        $rows = $this->rekapRows($periode);
        $filename = 'rekap-laporan-safecampus-'.now()->format('Ymd-His').'.csv';

        AuditLogger::record('Mengekspor rekap laporan (CSV)', 'rekap');

        return response()->streamDownload(function () use ($rows, $periode) {
            $out = fopen('php://output', 'w');
            // BOM UTF-8 supaya Excel membaca huruf dengan benar.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Rekap Laporan SafeCampus'], ';');
            fputcsv($out, ['Periode', ($periode['dari'] ?? 'awal').' s.d. '.($periode['sampai'] ?? now()->toDateString())], ';');
            fputcsv($out, [], ';');
            fputcsv($out, self::REKAP_HEADERS, ';');
            foreach ($rows as $row) {
                fputcsv($out, $row, ';');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Baris rekap: satu baris per kategori, ditambah baris total.
     *
     * @return array<int, array<int, string>>
     */
    private function rekapRows(array $periode): array
    {
        $aktif = [Report::STATUS_DIAJUKAN, Report::STATUS_DALAM_VERIFIKASI, Report::STATUS_PERLU_INFORMASI, Report::STATUS_DALAM_PENANGANAN];
        $labels = Category::pluck('nama_kategori', 'id');

        $counts = $this->reportsInPeriod($periode['dari'], $periode['sampai'])
            ->selectRaw('category_id, status, COUNT(*) as jumlah')
            ->groupBy('category_id', 'status')
            ->get()
            ->groupBy('category_id');

        $rows = $counts->map(function ($items, $categoryId) use ($labels, $aktif) {
            $byStatus = $items->pluck('jumlah', 'status')->map(fn ($n) => (int) $n);

            return [
                'label' => $labels[$categoryId] ?? '-',
                'total' => $byStatus->sum(),
                'aktif' => $byStatus->only($aktif)->sum(),
                'selesai' => $byStatus[Report::STATUS_SELESAI] ?? 0,
                'ditolak' => $byStatus[Report::STATUS_DITOLAK] ?? 0,
            ];
        })->sortByDesc('total')->values();

        if ($rows->isEmpty()) {
            return [];
        }

        $rows->push([
            'label' => 'Total',
            'total' => $rows->sum('total'),
            'aktif' => $rows->sum('aktif'),
            'selesai' => $rows->sum('selesai'),
            'ditolak' => $rows->sum('ditolak'),
        ]);

        // Setiap angka 1-4 ditulis "<5" (termasuk baris Total), sehingga angka yang disembunyikan
        // tidak bisa dihitung balik dari selisih total.
        $cell = fn (int $count) => SmallGroupSuppression::format($count, self::MIN_GROUP_SIZE);

        return $rows->map(fn ($row) => [
            $row['label'], $cell($row['total']), $cell($row['aktif']), $cell($row['selesai']), $cell($row['ditolak']),
        ])->all();
    }

    private function validatedPeriod(Request $request): array
    {
        $periode = $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ], [
            'sampai.after_or_equal' => 'Tanggal akhir harus sama dengan atau setelah tanggal awal.',
        ]);

        return ['dari' => $periode['dari'] ?? null, 'sampai' => $periode['sampai'] ?? null];
    }

    private function reportsInPeriod(?string $dari, ?string $sampai): Builder
    {
        return Report::query()
            ->where('status', '!=', Report::STATUS_DIBATALKAN)
            ->when($dari, fn ($query) => $query->where('created_at', '>=', Carbon::parse($dari)->startOfDay()))
            ->when($sampai, fn ($query) => $query->where('created_at', '<=', Carbon::parse($sampai)->endOfDay()));
    }

    /**
     * Jumlah laporan per kelompok (kategori atau unit), urut dari yang terbanyak.
     *
     * @return array<int, array{label: string, jumlah: int, disembunyikan: bool}>
     */
    private function groupCounts(Builder $query, string $column, array $labels, string $emptyLabel = '-'): array
    {
        return $query->selectRaw("$column as kelompok, COUNT(*) as jumlah")
            ->groupBy($column)
            ->orderByDesc('jumlah')
            ->get()
            ->map(fn ($row) => [
                'label' => $labels[$row->kelompok] ?? $emptyLabel,
                'jumlah' => (int) $row->jumlah,
                'disembunyikan' => false,
            ])
            ->all();
    }

    /**
     * Jumlah laporan masuk per bulan selama 6 bulan terakhir (termasuk bulan ini).
     */
    private function monthlyCounts(Builder $query): array
    {
        $start = now()->startOfMonth()->subMonths(5);
        $dates = $query->where('created_at', '>=', $start)->pluck('created_at');

        return collect(range(0, 5))->map(function ($offset) use ($start, $dates) {
            $month = $start->copy()->addMonths($offset);

            return [
                'label' => $month->translatedFormat('M Y'),
                'jumlah' => $dates->filter(fn ($date) => $date->isSameMonth($month))->count(),
                'disembunyikan' => false,
            ];
        })->all();
    }
}
