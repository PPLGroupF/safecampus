"""Regresi PBI-06 Kelola laporan (mahasiswa): kirim laporan, validasi kronologi, daftar dan detail, ubah, batalkan."""
from helpers import (AKUN, buat_laporan, buka, buka_laporan_pelapor, el, isi, klik, klik_dan_tunggu, lihat, login, pilih,
                     teks, terima_konfirmasi)


def test_mahasiswa_mengirim_laporan_teridentifikasi(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    kode = buat_laporan(driver, base_url, mode="teridentifikasi")
    assert kode.startswith("SC-")
    lihat(driver, "Diajukan", "current-status")
    lihat(driver, "Diajukan", "status-timeline")


def test_mahasiswa_mengirim_laporan_anonim(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    buat_laporan(driver, base_url, mode="anonim")
    lihat(driver, "Anonim ke Petugas")


def test_kronologi_terlalu_pendek_ditolak(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    buka(driver, base_url, "/laporan/buat")
    pilih(driver, "category_id", index=1)
    driver.execute_script("document.getElementById('kronologi').removeAttribute('minlength');")
    isi(driver, "kronologi", "Terlalu pendek")
    klik(driver, "step-4")
    klik(driver, "mode-teridentifikasi")
    klik(driver, "persetujuan-privasi")
    klik_dan_tunggu(driver, "submit-report")
    assert "30" in teks(driver)  # pesan minimal 30 karakter
    assert "/laporan/buat" in driver.current_url


def test_mahasiswa_melihat_daftar_dan_detail_laporan(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    kode = buat_laporan(driver, base_url)
    buka(driver, base_url, "/laporan")
    lihat(driver, kode, "report-table")
    buka_laporan_pelapor(driver, base_url, kode)
    lihat(driver, "Data dummy Selenium", "kronologi")


def test_mahasiswa_mengubah_lalu_membatalkan_laporan_sebelum_diverifikasi(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    buat_laporan(driver, base_url)

    klik_dan_tunggu(driver, "edit-report")
    isi(driver, "kronologi", "Data dummy Selenium: kronologi yang sudah diperbaiki oleh pelapor dengan lebih lengkap.")
    klik(driver, "step-4")
    klik_dan_tunggu(driver, "submit-report")
    lihat(driver, "Laporan berhasil diperbarui.")
    lihat(driver, "sudah diperbaiki", "kronologi")

    klik(driver, "cancel-report")
    terima_konfirmasi(driver)
    lihat(driver, "Laporan telah dibatalkan.")
    lihat(driver, "Dibatalkan", "current-status")


def test_mahasiswa_tidak_dapat_membuka_laporan_milik_orang_lain(driver, base_url):
    # Laporan nomor 3 pada data contoh milik Aisyah.
    login(driver, base_url, AKUN["mahasiswa"])
    buka(driver, base_url, "/laporan/3")
    assert "404" in teks(driver)
