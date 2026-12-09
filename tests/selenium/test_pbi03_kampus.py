"""Regresi PBI-03 Kelola kampus (admin): tambah, nama unik, ubah, nonaktifkan, dan hak akses."""
from selenium.webdriver.common.by import By

from helpers import (AKUN, buka, el, isi, klik, klik_dan_tunggu, lihat, login, teks, terima_konfirmasi, unik)


def _tambah_kampus(driver, base_url, nama):
    buka(driver, base_url, "/admin/kampus")
    klik_dan_tunggu(driver, "add-campus")
    isi(driver, "nama_kampus", nama)
    klik_dan_tunggu(driver, "save-campus")


def _id_kampus(driver, base_url, nama):
    buka(driver, base_url, "/admin/kampus?q=" + nama)
    baris = el(driver, "campus-table").find_element(By.CSS_SELECTOR, '[dusk^="campus-row-"]')
    return baris.get_attribute("dusk").split("-")[-1]


def test_admin_menambah_dan_mengubah_kampus(driver, base_url):
    login(driver, base_url, AKUN["admin"])
    nama = unik("Kampus Uji")
    _tambah_kampus(driver, base_url, nama)
    lihat(driver, "Kampus berhasil ditambahkan.")
    buka(driver, base_url, "/admin/kampus?q=" + nama)
    lihat(driver, nama, "campus-table")

    klik_dan_tunggu(driver, f"edit-campus-{_id_kampus(driver, base_url, nama)}")
    isi(driver, "nama_kampus", nama + " Baru")
    klik_dan_tunggu(driver, "save-campus")
    lihat(driver, "Kampus berhasil diperbarui.")
    buka(driver, base_url, "/admin/kampus?q=" + nama)
    lihat(driver, nama + " Baru", "campus-table")


def test_nama_kampus_harus_unik(driver, base_url):
    login(driver, base_url, AKUN["admin"])
    _tambah_kampus(driver, base_url, "Telkom University Bandung")
    lihat(driver, "sudah digunakan", "error-nama_kampus")


def test_admin_menonaktifkan_kampus(driver, base_url):
    login(driver, base_url, AKUN["admin"])
    nama = unik("Kampus Nonaktif")
    _tambah_kampus(driver, base_url, nama)
    kampus_id = _id_kampus(driver, base_url, nama)
    klik(driver, f"toggle-campus-{kampus_id}")
    terima_konfirmasi(driver)
    lihat(driver, "dinonaktifkan")
    buka(driver, base_url, "/admin/kampus?q=" + nama)
    lihat(driver, "Nonaktif", f"campus-row-{kampus_id}")


def test_non_admin_tidak_dapat_membuka_halaman_kampus(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    buka(driver, base_url, "/admin/kampus")
    assert "403" in teks(driver)
