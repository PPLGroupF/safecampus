"""Decision Table tanggapan mahasiswa: kapan pelapor boleh mengirim, mengubah, atau menghapus tanggapan.

Kondisi                                   | R1    | R2    | R3      | R4
------------------------------------------|-------|-------|---------|---------
C1 Status laporan terbuka*                | Tidak | Ya    | Ya      | Ya
C2 Petugas sudah membalas tanggapan       | -     | Tidak | Ya      | Tidak
C3 Status diubah petugas setelah dikirim  | -     | Tidak | Tidak   | Ya
Aksi: kirim tanggapan baru                | Tidak | Ya    | Ya      | Ya
Aksi: ubah/hapus tanggapan                | -     | Ya    | Terkunci| Terkunci

* Terbuka = Dalam Verifikasi, Perlu Informasi, atau Dalam Penanganan.
"""
from helpers import (AKUN, ada, buat_laporan, buka_laporan_pelapor, buka_laporan_petugas, el, isi, klik,
                     klik_dan_tunggu, lihat, login)


def _kirim_tanggapan(driver, pesan):
    isi(driver, "response-input", pesan)
    klik_dan_tunggu(driver, "submit-response")
    lihat(driver, "Tanggapan terkirim ke petugas Satgas.")


def _id_tanggapan(driver):
    return [e.get_attribute("dusk").split("-")[-1]
            for e in el(driver, "response-list").find_elements("css selector", '[dusk^="response-text-"]')]


def _bisa_diubah(driver, tanggapan):
    return ada(driver, f"edit-response-{tanggapan}") and ada(driver, f"delete-response-{tanggapan}")


def test_r1_laporan_belum_terbuka_tidak_bisa_mengirim_tanggapan(driver, base_url):
    # R1: status Diajukan (belum diverifikasi), formulir tanggapan tidak tersedia.
    login(driver, base_url, AKUN["mahasiswa"])
    buat_laporan(driver, base_url)
    lihat(driver, "Tanggapan dapat dikirim saat laporan berstatus", "responses-closed")
    assert not ada(driver, "response-input")


def test_r2_r3_r4_aturan_ubah_hapus_tanggapan(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    kode = buat_laporan(driver, base_url)

    # Petugas meminta informasi, laporan menjadi Perlu Informasi (terbuka).
    login(driver, base_url, AKUN["petugas"])
    buka_laporan_petugas(driver, base_url, kode)
    klik(driver, "choose-minta-info")
    isi(driver, "verification-note", "Mohon jelaskan waktu dan tempat kejadian.")
    klik_dan_tunggu(driver, "submit-verification")
    lihat(driver, "Perlu Informasi", "current-status")

    login(driver, base_url, AKUN["mahasiswa"])
    buka_laporan_pelapor(driver, base_url, kode)
    _kirim_tanggapan(driver, "Kejadian hari Senin pukul 10.00 di ruang kelas.")
    _kirim_tanggapan(driver, "Ada dua orang saksi dari kelas yang sama.")
    pertama, kedua = _id_tanggapan(driver)

    # R2: belum dibalas dan status belum berubah, keduanya masih bisa diubah atau dihapus.
    assert _bisa_diubah(driver, pertama) and _bisa_diubah(driver, kedua)

    # Petugas membalas tanggapan pertama saja.
    login(driver, base_url, AKUN["petugas"])
    buka_laporan_petugas(driver, base_url, kode)
    klik(driver, f"reply-response-{pertama}")
    isi(driver, f"reply-input-{pertama}", "Terima kasih, informasinya kami catat.")
    klik_dan_tunggu(driver, f"submit-reply-{pertama}")
    lihat(driver, "Balasan terkirim ke pelapor.")

    # R3 vs R2: tanggapan yang dibalas terkunci, tanggapan lain masih bisa diubah.
    login(driver, base_url, AKUN["mahasiswa"])
    buka_laporan_pelapor(driver, base_url, kode)
    lihat(driver, "Sudah dibaca petugas", f"response-read-{pertama}")
    assert not _bisa_diubah(driver, pertama)
    assert _bisa_diubah(driver, kedua)

    # Petugas melanjutkan verifikasi (status berubah setelah tanggapan kedua dikirim).
    login(driver, base_url, AKUN["petugas"])
    buka_laporan_petugas(driver, base_url, kode)
    klik(driver, "choose-update-status")
    klik_dan_tunggu(driver, "submit-status")
    lihat(driver, "Dalam Verifikasi", "current-status")

    # R4: tanggapan kedua ikut terkunci, tetapi laporan masih terbuka sehingga tanggapan baru tetap bisa dikirim.
    login(driver, base_url, AKUN["mahasiswa"])
    buka_laporan_pelapor(driver, base_url, kode)
    lihat(driver, "Sudah dibaca petugas", f"response-read-{kedua}")
    assert not _bisa_diubah(driver, kedua)
    assert ada(driver, "response-input")
