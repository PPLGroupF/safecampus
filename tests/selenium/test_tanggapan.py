"""SAF-443 Tanggapan mahasiswa: kirim, ubah, hapus, aturan sudah dibaca, dan notifikasi petugas."""
from helpers import (AKUN, ada, buat_laporan, buka, buka_laporan_pelapor, buka_laporan_petugas, el, isi, klik,
                     klik_dan_tunggu, lihat, login, teks, terima_konfirmasi)


def _minta_informasi(driver, base_url, kode):
    login(driver, base_url, AKUN["petugas"])
    buka_laporan_petugas(driver, base_url, kode)
    klik(driver, "choose-minta-info")
    isi(driver, "verification-note", "Mohon jelaskan waktu dan tempat kejadian.")
    klik_dan_tunggu(driver, "submit-verification")
    lihat(driver, "Perlu Informasi", "current-status")


def _id_tanggapan(driver, urutan=0):
    teks_tanggapan = el(driver, "response-list").find_elements("css selector", '[dusk^="response-text-"]')
    return teks_tanggapan[urutan].get_attribute("dusk").split("-")[-1]


def test_tanggapan_belum_bisa_dikirim_sebelum_verifikasi(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    buat_laporan(driver, base_url)
    lihat(driver, "Tanggapan dapat dikirim saat laporan berstatus", "responses-closed")
    assert not ada(driver, "response-input")


def test_pelapor_mengirim_mengubah_dan_menghapus_tanggapan(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    kode = buat_laporan(driver, base_url)
    _minta_informasi(driver, base_url, kode)

    login(driver, base_url, AKUN["mahasiswa"])
    buka_laporan_pelapor(driver, base_url, kode)
    isi(driver, "response-input", "Kejadian hari Senin pukul 10.00 di ruang kelas.")
    klik_dan_tunggu(driver, "submit-response")
    lihat(driver, "Tanggapan terkirim ke petugas Satgas.")
    isi(driver, "response-input", "Tanggapan kedua yang akan dihapus.")
    klik_dan_tunggu(driver, "submit-response")

    pertama, kedua = _id_tanggapan(driver, 0), _id_tanggapan(driver, 1)
    klik(driver, f"edit-response-{pertama}")
    isi(driver, f"edit-response-input-{pertama}", "Kejadian hari Senin pukul 10.00 di ruang kelas B201.")
    klik_dan_tunggu(driver, f"save-response-{pertama}")
    lihat(driver, "Tanggapan diperbarui.")
    lihat(driver, "B201", f"response-text-{pertama}")

    klik(driver, f"delete-response-{kedua}")
    terima_konfirmasi(driver)
    lihat(driver, "Tanggapan dihapus.")
    assert not ada(driver, f"response-{kedua}")


def test_tanggapan_terkunci_setelah_petugas_mengubah_status(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    kode = buat_laporan(driver, base_url)
    _minta_informasi(driver, base_url, kode)

    login(driver, base_url, AKUN["mahasiswa"])
    buka_laporan_pelapor(driver, base_url, kode)
    isi(driver, "response-input", "Kejadian di gedung kuliah umum lantai 3.")
    klik_dan_tunggu(driver, "submit-response")
    tanggapan = _id_tanggapan(driver)
    assert ada(driver, f"edit-response-{tanggapan}")

    # Petugas mendapat notifikasi, membaca tanggapan, lalu melanjutkan verifikasi (status berubah).
    login(driver, base_url, AKUN["petugas"])
    buka(driver, base_url, "/notifikasi")
    lihat(driver, "Tanggapan baru dari pelapor")
    buka_laporan_petugas(driver, base_url, kode)
    lihat(driver, "Belum dibaca", f"response-status-{tanggapan}")
    klik(driver, "choose-update-status")
    klik_dan_tunggu(driver, "submit-status")
    lihat(driver, "Dalam Verifikasi", "current-status")
    lihat(driver, "Sudah dibaca", f"response-status-{tanggapan}")

    login(driver, base_url, AKUN["mahasiswa"])
    buka_laporan_pelapor(driver, base_url, kode)
    lihat(driver, "Sudah dibaca petugas", f"response-read-{tanggapan}")
    assert not ada(driver, f"edit-response-{tanggapan}")
    assert not ada(driver, f"delete-response-{tanggapan}")


def test_pelapor_tidak_dapat_membuka_tanggapan_laporan_orang_lain(driver, base_url):
    # Laporan nomor 3 pada data contoh milik Aisyah, jadi formulir tanggapannya tidak bisa diakses mahasiswa lain.
    login(driver, base_url, AKUN["mahasiswa"])
    buka(driver, base_url, "/laporan/3")
    assert "404" in teks(driver)
