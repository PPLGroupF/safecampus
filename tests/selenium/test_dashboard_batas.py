"""Boundary Value Analysis dashboard agregat: kelompok 4 laporan disamarkan "<5", kelompok 5 laporan tampil angka 5."""
import uuid

from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import Select

from helpers import (AKUN, KRONOLOGI, buka, el, isi, klik, klik_dan_tunggu, lihat, login)


def _tambah_kategori(driver, base_url, nama):
    buka(driver, base_url, "/admin/kategori")
    klik_dan_tunggu(driver, "add-category")
    isi(driver, "nama_kategori", nama)
    klik_dan_tunggu(driver, "save-category")
    lihat(driver, "Kategori berhasil ditambahkan.")


def _laporan_dengan_kategori(driver, base_url, kategori):
    """Mahasiswa (sudah login) mengirim satu laporan dengan kategori tertentu."""
    buka(driver, base_url, "/laporan/buat")
    Select(el(driver, "category_id")).select_by_visible_text(kategori)
    isi(driver, "kronologi", KRONOLOGI)
    klik(driver, "next-step")
    klik(driver, "next-step")
    Select(el(driver, "terlapor_peran")).select_by_value("mahasiswa")
    isi(driver, "terlapor_keterangan", "Data dummy: teman satu kelas.")
    klik(driver, "next-step")
    klik(driver, "mode-teridentifikasi")
    klik(driver, "persetujuan-privasi")
    klik_dan_tunggu(driver, "submit-report")
    lihat(driver, "Laporan berhasil dikirim.")


def _nilai_kategori(driver, base_url, kategori):
    """Angka yang tampil di grafik kategori dashboard untuk satu kategori."""
    login(driver, base_url, AKUN["admin"])
    buka(driver, base_url, "/admin/dashboard")
    for baris in el(driver, "chart-kategori").find_elements(By.CSS_SELECTOR, '[dusk="chart-kategori-row"]'):
        if kategori in baris.text:
            return baris.find_element(By.CSS_SELECTOR, '[dusk="chart-kategori-value"]').text.strip()
    raise AssertionError(f"Kategori {kategori} tidak ada di grafik kategori")


def test_kelompok_empat_disamarkan_dan_lima_ditampilkan(driver, base_url):
    # Kategori baru supaya jumlah laporannya dimulai dari nol dan tidak terpengaruh data contoh.
    kategori = "Uji Batas " + uuid.uuid4().hex[:6]
    login(driver, base_url, AKUN["admin"])
    _tambah_kategori(driver, base_url, kategori)

    login(driver, base_url, AKUN["mahasiswa"])
    for _ in range(4):
        _laporan_dengan_kategori(driver, base_url, kategori)

    # 4 laporan (tepat di bawah batas): disamarkan.
    assert _nilai_kategori(driver, base_url, kategori) == "<5"

    login(driver, base_url, AKUN["mahasiswa"])
    _laporan_dengan_kategori(driver, base_url, kategori)

    # 5 laporan (tepat di batas): angka asli ditampilkan.
    assert _nilai_kategori(driver, base_url, kategori) == "5"


def test_kelompok_satu_laporan_tetap_disamarkan(driver, base_url):
    # Batas bawah kelompok yang disamarkan: 1 laporan tampil "<5", bukan "1".
    kategori = "Uji Batas " + uuid.uuid4().hex[:6]
    login(driver, base_url, AKUN["admin"])
    _tambah_kategori(driver, base_url, kategori)

    login(driver, base_url, AKUN["mahasiswa"])
    _laporan_dengan_kategori(driver, base_url, kategori)

    assert _nilai_kategori(driver, base_url, kategori) == "<5"
