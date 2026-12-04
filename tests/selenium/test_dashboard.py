"""SAF-461 Dashboard agregat: ringkasan, grafik, penyembunyian kelompok kecil (<5), dan otorisasi admin."""
from selenium.webdriver.common.by import By

from helpers import AKUN, buka, el, lihat, login, teks


def _nilai(driver, grafik):
    """Semua angka yang tampil di satu grafik (misalnya chart-unit)."""
    return [e.text.strip() for e in el(driver, grafik).find_elements(By.CSS_SELECTOR, f'[dusk="{grafik}-value"]')]


def test_admin_diarahkan_ke_dashboard_dan_melihat_ringkasan(driver, base_url):
    login(driver, base_url, AKUN["admin"])
    assert "/admin/dashboard" in driver.current_url
    lihat(driver, "Dashboard", "page-title")
    lihat(driver, "Total laporan", "stat-total")
    assert int(el(driver, "stat-total").text.split()[0]) >= 5
    assert len(_nilai(driver, "chart-status")) == 6


def _angka_kecil(nilai):
    """Angka 1-4 yang tampil apa adanya (seharusnya ditulis "<5")."""
    return [n for n in nilai if n.isdigit() and 0 < int(n) < 5]


def test_kelompok_kurang_dari_lima_disembunyikan(driver, base_url):
    # Pada data contoh setiap kategori dan unit punya kurang dari 5 laporan, jadi harus tampil "<5".
    # Tes lain bisa menambah laporan, jadi yang dicek: tidak ada angka 1-4 yang tampil apa adanya.
    login(driver, base_url, AKUN["admin"])
    buka(driver, base_url, "/admin/dashboard")
    lihat(driver, "<5", "suppression-note")

    kategori = _nilai(driver, "chart-kategori")
    assert kategori and not _angka_kecil(kategori), f"Grafik kategori masih menampilkan angka kecil: {kategori}"

    unit = _nilai(driver, "chart-unit")
    assert unit and not _angka_kecil(unit), f"Grafik unit masih menampilkan angka kecil: {unit}"


def test_dashboard_tidak_menampilkan_identitas_pelapor(driver, base_url):
    login(driver, base_url, AKUN["admin"])
    buka(driver, base_url, "/admin/dashboard")
    halaman = teks(driver)
    assert "Mahasiswa Pelapor" not in halaman
    assert "Aisyah" not in halaman
    assert "SC-" not in halaman


def test_petugas_dan_mahasiswa_tidak_dapat_membuka_dashboard(driver, base_url):
    for akun in ("petugas", "mahasiswa"):
        login(driver, base_url, AKUN[akun])
        buka(driver, base_url, "/admin/dashboard")
        assert "403" in teks(driver)
