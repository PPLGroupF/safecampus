<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\InternalNote;
use App\Models\Report;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Catatan internal petugas Satgas pada laporan.
 * Semua petugas yang menangani laporan dapat membaca catatan,
 * tetapi hanya penulisnya yang boleh mengubah atau menghapus.
 */
class InternalNoteController extends Controller
{
    /**
     * Semua catatan internal sebuah laporan dalam satu halaman.
     * Di halaman detail laporan hanya tampil beberapa catatan terbaru.
     */
    public function index(Request $request, Report $report): View
    {
        $this->ensureCanAccess($request, $report);

        return view('petugas.notes.index', compact('report'));
    }

    public function store(Request $request, Report $report): RedirectResponse
    {
        $this->ensureCanAccess($request, $report);
        $data = $this->validated($request);

        InternalNote::create([
            'report_id' => $report->id,
            'user_id' => $request->user()->id,
            'isi' => $data['isi'],
        ]);
        AuditLogger::record('Menambah catatan internal', 'catatan_internal', $report->kode_tiket);

        return $this->backToReport($report, 'Catatan internal ditambahkan.');
    }

    public function update(Request $request, InternalNote $note): RedirectResponse
    {
        $this->ensureCanAccess($request, $note->report);
        $this->ensureOwner($request, $note);

        $note->update($this->validated($request, $note));
        // Isi catatan tidak pernah ditulis ke audit log.
        AuditLogger::record('Mengubah catatan internal', 'catatan_internal', $note->report->kode_tiket);

        return $this->backToReport($note->report, 'Catatan internal diperbarui.');
    }

    public function destroy(Request $request, InternalNote $note): RedirectResponse
    {
        $this->ensureCanAccess($request, $note->report);
        $this->ensureOwner($request, $note);

        $report = $note->report;
        $note->delete();
        AuditLogger::record('Menghapus catatan internal', 'catatan_internal', $report->kode_tiket);

        return $this->backToReport($report, 'Catatan internal dihapus.');
    }

    private function validated(Request $request, ?InternalNote $note = null): array
    {
        // Nama error dibedakan per catatan agar pesan tampil di form yang benar.
        $bag = $note ? 'note'.$note->id : 'default';

        return $request->validateWithBag($bag, [
            'isi' => ['required', 'string', 'min:3', 'max:2000'],
        ], [
            'isi.required' => 'Isi catatan wajib diisi.',
            'isi.min' => 'Isi catatan minimal 3 karakter.',
        ]);
    }

    /**
     * Rute ini hanya untuk peran petugas (pelapor dan admin ditolak 403 oleh middleware role).
     * Petugas pun hanya boleh mencatat pada laporan yang boleh ia buka:
     * laporan belum ditugaskan, atau ditugaskan kepadanya.
     */
    private function ensureCanAccess(Request $request, Report $report): void
    {
        abort_unless($report->isVisibleToPetugas($request->user()), 404);
    }

    /**
     * Catatan hanya boleh diubah atau dihapus oleh petugas yang menulisnya.
     */
    private function ensureOwner(Request $request, InternalNote $note): void
    {
        abort_unless($note->isOwnedBy($request->user()), 403, 'Anda hanya dapat mengubah catatan yang Anda tulis.');
    }

    private function backToReport(Report $report, string $message): RedirectResponse
    {
        return redirect()->to(route('petugas.laporan.show', $report).'#catatan-internal')->with('success', $message);
    }
}
