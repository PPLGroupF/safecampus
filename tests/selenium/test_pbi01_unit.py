"""Regresi PBI-01 Kelola unit/fakultas (admin): tambah, nama unik per kampus, ubah, nonaktifkan, dan hak akses."""
from selenium.webdriver.common.by import By

from helpers import (AKUN, buka, el, isi, klik, klik_dan_tunggu, lihat, login, pilih, teks, terima_konfirmasi, unik)


def _tambah_unit(driver, base_url, nama):
    buka(driver, base_url, "/admin/unit")
    klik_dan_tunggu(driver, "add-unit")
    pilih(driver, "campus_id", index=1)
    isi(driver, "nama_unit", nama)
    klik_dan_tunggu(driver, "save-unit")


def _baris(driver, base_url, nama):
    buka(driver, base_url, "/admin/unit?q=" + nama)
    return el(driver, "unit-table").find_element(By.CSS_SELECTOR, '[dusk^="unit-row-"]')


def test_admin_menambah_dan_mengubah_unit(driver, base_url):
    login(driver, base_url, AKUN["admin"])
    nama = unik("Fakultas Uji")
    _tambah_unit(driver, base_url, nama)
    lihat(driver, "Unit/fakultas berhasil ditambahkan.")

    # Daftar unit berhalaman, jadi unit baru dicari lewat kolom pencarian.
    baris = _baris(driver, base_url, nama)
    assert nama in baris.text
    unit_id = baris.get_attribute("dusk").split("-")[-1]
    klik_dan_tunggu(driver, f"edit-unit-{unit_id}")
    isi(driver, "nama_unit", nama + " Baru")
    klik_dan_tunggu(driver, "save-unit")
    lihat(driver, "Unit/fakultas berhasil diperbarui.")
    assert nama + " Baru" in _baris(driver, base_url, nama + " Baru").text


def test_nama_unit_harus_unik_dalam_kampus_yang_sama(driver, base_url):
    login(driver, base_url, AKUN["admin"])
    nama = unik("Fakultas Kembar")
    _tambah_unit(driver, base_url, nama)
    _tambah_unit(driver, base_url, nama)
    lihat(driver, "sudah digunakan", "error-nama_unit")


def test_admin_menonaktifkan_unit(driver, base_url):
    login(driver, base_url, AKUN["admin"])
    nama = unik("Fakultas Nonaktif")
    _tambah_unit(driver, base_url, nama)
    unit_id = _baris(driver, base_url, nama).get_attribute("dusk").split("-")[-1]
    klik(driver, f"toggle-unit-{unit_id}")
    terima_konfirmasi(driver)
    lihat(driver, "Unit/fakultas dinonaktifkan.")
    assert "Nonaktif" in _baris(driver, base_url, nama).text


def test_non_admin_tidak_dapat_membuka_halaman_unit(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    buka(driver, base_url, "/admin/unit")
    assert "403" in teks(driver)
