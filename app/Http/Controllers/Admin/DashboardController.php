<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Report;
use App\Models\Unit;
use App\Support\SmallGroupSuppression;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Dashboard agregat untuk admin. Hanya menampilkan jumlah, tidak pernah identitas pelapor atau isi laporan.
 */
class DashboardController extends Controller
{
    /** Batas minimum jumlah laporan agar sebuah kelompok boleh ditampilkan angkanya. */
    public const MIN_GROUP_SIZE = 5;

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
