<x-app-layout>
    <x-slot name="title">Kebijakan Privasi</x-slot>

    <x-page-header title="Kebijakan Privasi" subtitle="Bagaimana SafeCampus menyimpan, melindungi, dan menghapus data laporan Anda." />

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-card title="Data yang kami simpan" dusk="privacy-data">
                <div class="space-y-3 text-sm leading-relaxed text-gray-700">
                    <p>Saat Anda mengirim laporan, SafeCampus menyimpan kategori kejadian, kronologi, data terlapor, bukti yang Anda unggah, tanggapan Anda, serta riwayat status penanganan. Unit asal diambil dari profil akun Anda.</p>
                    <p>Kronologi, keterangan terlapor, tanggapan, catatan petugas, dan nama file bukti disimpan <strong>terenkripsi</strong> di basis data. File bukti disimpan di penyimpanan privat dan hanya bisa dibuka melalui aplikasi oleh pihak yang berhak.</p>
                </div>
            </x-card>

            <x-card title="Siapa yang dapat melihat laporan Anda" dusk="privacy-access">
                <ul class="space-y-3 text-sm text-gray-700">
                    <li class="flex gap-2"><x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-green-600" /> <span><strong>Petugas Satgas PPKPT</strong> membaca isi laporan untuk menanganinya.</span></li>
                    <li class="flex gap-2"><x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-green-600" /> <span><strong>Admin</strong> tidak dapat membuka isi laporan. Admin hanya melihat statistik jumlah, dan kelompok yang berisi kurang dari 5 laporan ditampilkan sebagai "&lt;5".</span></li>
                    <li class="flex gap-2"><x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-green-600" /> <span>Mahasiswa lain tidak dapat melihat laporan Anda.</span></li>
                </ul>
            </x-card>

            <x-card title="Arti mode Anonim" dusk="privacy-anonymous">
                <div class="space-y-3 text-sm leading-relaxed text-gray-700">
                    <p>Pada mode <strong>Anonim ke Petugas</strong>, petugas tidak melihat nama, NIM, email, maupun unit Anda. Petugas hanya melihat kode tiket, kategori, kronologi, dan bukti.</p>
                    <p>Laporan tetap terhubung ke akun Anda di dalam sistem agar Anda bisa memantau status, menerima notifikasi, dan menanggapi petugas. Hubungan ini tidak ditampilkan kepada petugas maupun admin, dan aktivitas pelapor di audit log dicatat tanpa identitas.</p>
                </div>
            </x-card>

            <x-card title="Berapa lama data disimpan" dusk="privacy-retention">
                <div class="overflow-x-auto">
                    <table class="sc-table">
                        <thead>
                            <tr>
                                <th>Data</th>
                                <th>Lama penyimpanan</th>
                                <th>Setelah masa simpan berakhir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr>
                                <td>Laporan berstatus Selesai atau Ditolak</td>
                                <td class="font-semibold">5 tahun sejak kasus ditutup</td>
                                <td>Dianonimkan: identitas pelapor, kronologi, keterangan terlapor, bukti, tanggapan, dan catatan dihapus</td>
                            </tr>
                            <tr>
                                <td>Laporan yang dibatalkan pelapor</td>
                                <td class="font-semibold">1 tahun sejak dibatalkan</td>
                                <td>Dihapus seluruhnya</td>
                            </tr>
                            <tr>
                                <td>Audit log aktivitas</td>
                                <td class="font-semibold">5 tahun</td>
                                <td>Dihapus</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p class="mt-4 text-sm text-gray-600">Laporan yang dianonimkan tetap dihitung pada statistik (kategori, unit, status, dan tanggal) tanpa data yang dapat mengenali pelapor. Penghapusan dijalankan otomatis oleh sistem setiap hari.</p>
            </x-card>
        </div>

        <div class="space-y-6">
            <x-card title="Hak Anda sebagai pelapor" dusk="privacy-rights">
                <ul class="space-y-3 text-sm text-gray-700">
                    <li class="flex gap-2"><x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-green-600" /> Memilih mode Teridentifikasi atau Anonim ke Petugas.</li>
                    <li class="flex gap-2"><x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-green-600" /> Mengubah atau membatalkan laporan selama belum diverifikasi petugas.</li>
                    <li class="flex gap-2"><x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-green-600" /> Memantau status dan menerima notifikasi perkembangan laporan.</li>
                    <li class="flex gap-2"><x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-green-600" /> Laporan yang belum ditangani lebih dari 3 hari ditandai terlambat dan diingatkan kepada petugas.</li>
                </ul>
            </x-card>

            <div class="sc-card p-5 text-sm text-gray-600">
                <div class="font-semibold text-gray-900">Pertanyaan tentang data Anda?</div>
                <p class="mt-1">Hubungi Satgas PPKPT Telkom University di posko Gedung Bangkit.</p>
            </div>
        </div>
    </div>
</x-app-layout>
