"""Regresi PBI-09 Verifikasi dan status laporan (petugas): terima, tolak dengan alasan, minta informasi, tutup kasus."""
from helpers import (AKUN, dusk, buat_laporan, buka_laporan_pelapor, buka_laporan_petugas, isi, klik, klik_dan_tunggu, lihat,
                     login, terima_laporan)


def test_laporan_baru_otomatis_dalam_verifikasi_saat_dibuka(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    kode = buat_laporan(driver, base_url)
    login(driver, base_url, AKUN["petugas"])
    buka_laporan_petugas(driver, base_url, kode)
    lihat(driver, "Dalam Verifikasi", "current-status")
    lihat(driver, "Dalam Verifikasi", "status-timeline")


def test_petugas_menerima_lalu_menutup_kasus(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    kode = buat_laporan(driver, base_url)
    login(driver, base_url, AKUN["petugas"])
    buka_laporan_petugas(driver, base_url, kode)
    terima_laporan(driver)

    klik(driver, "choose-update-status")
    isi(driver, "status-note", "Pendampingan selesai dan kasus ditindaklanjuti pimpinan.")
    klik_dan_tunggu(driver, "submit-status")
    lihat(driver, "Selesai", "current-status")
    lihat(driver, "status akhir")


def test_penolakan_wajib_alasan_dan_alasan_terlihat_oleh_pelapor(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    kode = buat_laporan(driver, base_url)
    login(driver, base_url, AKUN["petugas"])
    buka_laporan_petugas(driver, base_url, kode)

    klik(driver, "choose-tolak")
    klik_dan_tunggu(driver, "submit-verification")
    # Pesan error ada di dalam form yang tertutup setelah halaman dimuat ulang, jadi dicek isinya (bukan tampilannya).
    error = driver.find_element(*dusk("error-catatan"))
    assert "wajib diisi" in error.get_attribute("textContent")
    lihat(driver, "Dalam Verifikasi", "current-status")

    klik(driver, "choose-tolak")
    isi(driver, "verification-note", "Kejadian di luar lingkungan dan kewenangan kampus.")
    klik_dan_tunggu(driver, "submit-verification")
    lihat(driver, "Ditolak", "current-status")

    login(driver, base_url, AKUN["mahasiswa"])
    buka_laporan_pelapor(driver, base_url, kode)
    lihat(driver, "Ditolak", "current-status")
    lihat(driver, "di luar lingkungan dan kewenangan kampus", "status-timeline")


def test_minta_informasi_lalu_lanjutkan_verifikasi(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    kode = buat_laporan(driver, base_url)
    login(driver, base_url, AKUN["petugas"])
    buka_laporan_petugas(driver, base_url, kode)

    klik(driver, "choose-minta-info")
    isi(driver, "verification-note", "Mohon jelaskan waktu kejadian.")
    klik_dan_tunggu(driver, "submit-verification")
    lihat(driver, "Perlu Informasi", "current-status")

    klik(driver, "choose-update-status")
    klik_dan_tunggu(driver, "submit-status")
    lihat(driver, "Dalam Verifikasi", "current-status")
