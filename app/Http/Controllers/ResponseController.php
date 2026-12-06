<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\Response;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\NotifikasiLaporan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Tanggapan pelapor pada laporannya (misalnya informasi tambahan yang diminta petugas).
 */
class ResponseController extends Controller
{
    /**
     * Semua tanggapan pelapor pada laporannya dalam satu halaman.
     * Di halaman detail laporan hanya tampil beberapa tanggapan terbaru.
     */
    public function index(Request $request, Report $report): View
    {
        $this->ensureOwner($request, $report);

        return view('reports.responses.index', compact('report'));
    }

    public function store(Request $request, Report $report): RedirectResponse
    {
        $this->ensureOwner($request, $report);

        if (! Response::isOpenFor($report)) {
            return $this->back($report)->with('error', 'Tanggapan hanya dapat dikirim saat laporan sedang diverifikasi atau ditangani.');
        }

        Response::create($this->validated($request) + [
            'report_id' => $report->id,
            'user_id' => $request->user()->id,
        ]);

        // Aksi pelapor dicatat tanpa akun (anonymous); isi tanggapan tidak pernah masuk log maupun notifikasi.
        AuditLogger::record('Mengirim tanggapan', 'tanggapan', $report->kode_tiket, anonymous: true);
        NotifikasiLaporan::tanggapanBaru($report);

        return $this->back($report)->with('success', 'Tanggapan terkirim ke petugas Satgas.');
    }

    /**
     * Petugas membalas tanggapan pelapor. Balasan disimpan sebagai tanggapan baru dengan parent_id,
     * dan tanggapan pelapor yang dibalas otomatis dianggap sudah dibaca.
     */
    public function reply(Request $request, Response $response): RedirectResponse
    {
        $report = $response->report;
        abort_unless($this->canReply($response, $request->user()), 404);

        if (! Response::isOpenFor($report)) {
            return redirect()->route('petugas.laporan.show', $report)->with('error', 'Laporan ini tidak lagi menerima tanggapan.');
        }

        $data = $request->validateWithBag('reply'.$response->id, [
            'pesan' => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'pesan.required' => 'Isi balasan wajib diisi.',
            'pesan.min' => 'Isi balasan minimal 5 karakter.',
        ]);

        Response::create([
            'report_id' => $report->id,
            'user_id' => $request->user()->id,
            'parent_id' => $response->id,
            'pesan' => $data['pesan'],
        ]);

        $response->dibaca_at ??= now();
        $response->save();

        AuditLogger::record('Membalas tanggapan pelapor', 'tanggapan', $report->kode_tiket);
        NotifikasiLaporan::balasanBaru($report);

        return redirect()->to(route('petugas.laporan.show', $report).'#tanggapan')->with('success', 'Balasan terkirim ke pelapor.');
    }

    /**
     * Balasan hanya untuk tanggapan pelapor (bukan balasan lain), oleh petugas yang boleh membuka laporannya.
     */
    private function canReply(Response $response, User $petugas): bool
    {
        return ! $response->isReply() && $response->report->isVisibleToPetugas($petugas);
    }

    public function update(Request $request, Response $response): RedirectResponse
    {
        $this->ensureAuthor($request, $response);

        if ($response->isRead()) {
            return $this->lockedResponse($response);
        }

        $response->update($this->validated($request, $response));
        AuditLogger::record('Mengubah tanggapan', 'tanggapan', $response->report->kode_tiket, anonymous: true);

        return $this->back($response->report)->with('success', 'Tanggapan diperbarui.');
    }

    public function destroy(Request $request, Response $response): RedirectResponse
    {
        $this->ensureAuthor($request, $response);

        if ($response->isRead()) {
            return $this->lockedResponse($response);
        }

        $report = $response->report;
        $response->delete();
        AuditLogger::record('Menghapus tanggapan', 'tanggapan', $report->kode_tiket, anonymous: true);

        return $this->back($report)->with('success', 'Tanggapan dihapus.');
    }

    private function validated(Request $request, ?Response $response = null): array
    {
        $bag = $response ? 'response'.$response->id : 'default';

        return $request->validateWithBag($bag, [
            'pesan' => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'pesan.required' => 'Isi tanggapan wajib diisi.',
            'pesan.min' => 'Isi tanggapan minimal 5 karakter.',
        ]);
    }

    private function ensureOwner(Request $request, Report $report): void
    {
        abort_unless($report->user_id === $request->user()->id, 404);
    }

    /**
     * Hanya pelapor yang menulis tanggapan yang boleh mengubah atau menghapusnya.
     * Balasan petugas tidak dapat diubah lewat rute pelapor.
     */
    private function ensureAuthor(Request $request, Response $response): void
    {
        abort_unless(! $response->isReply() && $response->user_id === $request->user()->id, 404);
    }

    /**
     * Tanggapan yang sudah dibaca petugas tidak boleh diubah atau dihapus.
     * Percobaannya dicatat di audit log sebagai aksi gagal (tanpa akun pelapor).
     */
    private function lockedResponse(Response $response): RedirectResponse
    {
        AuditLogger::record('Mencoba mengubah tanggapan yang sudah dibaca', 'tanggapan', $response->report->kode_tiket, 'gagal', anonymous: true);

        return $this->back($response->report)->with('error', 'Tanggapan sudah dibaca petugas sehingga tidak dapat diubah atau dihapus.');
    }

    private function back(Report $report): RedirectResponse
    {
        return redirect()->to(route('laporan.show', $report).'#tanggapan');
    }
}
