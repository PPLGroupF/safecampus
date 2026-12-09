"""Regresi PBI-07 Beranda dan panduan pelaporan (mahasiswa): ringkasan laporan, pintasan, bantuan, dan panduan."""
from helpers import AKUN, buka, el, klik_dan_tunggu, lihat, login


def test_beranda_menampilkan_ringkasan_laporan_sendiri(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    assert "/beranda" in driver.current_url
    assert int(el(driver, "stat-total").text.split()[0]) >= 3
    el(driver, "stat-verifikasi")
    el(driver, "stat-penanganan")
    el(driver, "stat-selesai")
    lihat(driver, "SC-", "latest-reports")


def test_pintasan_dan_informasi_bantuan(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    buka(driver, base_url, "/beranda")
    lihat(driver, "Kondisi darurat", "help-card")
    klik_dan_tunggu(driver, "shortcut-create")
    assert "/laporan/buat" in driver.current_url
    buka(driver, base_url, "/beranda")
    klik_dan_tunggu(driver, "shortcut-guide")
    assert "/panduan" in driver.current_url


def test_panduan_menjelaskan_langkah_hak_dan_mode_identitas(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    buka(driver, base_url, "/panduan")
    lihat(driver, "Simpan kode tiket", "guide-steps")
    lihat(driver, "kerahasiaannya", "guide-rights")
    lihat(driver, "Anonim ke Petugas", "guide-modes")
