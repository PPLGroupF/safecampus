"""Regresi PBI-10 Audit log (admin): login dan perubahan data tercatat, filter modul, tanpa aksi ubah/hapus, hak akses."""
from selenium.webdriver.common.by import By

from helpers import AKUN, buka, el, isi, klik_dan_tunggu, lihat, login, pilih, teks, unik


def test_login_dan_perubahan_data_master_tercatat(driver, base_url):
    login(driver, base_url, AKUN["admin"])
    nama = unik("Kampus Audit")
    buka(driver, base_url, "/admin/kampus/tambah")
    isi(driver, "nama_kampus", nama)
    klik_dan_tunggu(driver, "save-campus")

    buka(driver, base_url, "/admin/audit-log")
    lihat(driver, "Login ke sistem", "audit-table")
    lihat(driver, "Menambah kampus " + nama, "audit-table")


def test_admin_memfilter_log_berdasarkan_modul(driver, base_url):
    login(driver, base_url, AKUN["admin"])
    buka(driver, base_url, "/admin/audit-log")
    pilih(driver, "filter-modul", value="autentikasi")
    klik_dan_tunggu(driver, "apply-filter")
    modul = [td.text for td in el(driver, "audit-table").find_elements(By.CSS_SELECTOR, "tbody tr td:nth-child(4)")]
    assert modul and all(m == "Autentikasi" for m in modul), modul


def test_halaman_audit_log_tidak_memiliki_aksi_ubah_atau_hapus(driver, base_url):
    login(driver, base_url, AKUN["admin"])
    buka(driver, base_url, "/admin/audit-log")
    tabel = el(driver, "audit-table")
    assert not tabel.find_elements(By.CSS_SELECTOR, "form, button")
    assert "Hapus" not in tabel.text and "Ubah" not in tabel.text


def test_non_admin_tidak_dapat_membuka_audit_log(driver, base_url):
    login(driver, base_url, AKUN["petugas"])
    buka(driver, base_url, "/admin/audit-log")
    assert "403" in teks(driver)
