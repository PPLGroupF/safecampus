"""
PBI-23 Batas Waktu Penanganan Laporan (SAF-501): badge dan filter laporan terlambat di antrean.

Teknik: Equivalence Partitioning pada status keterlambatan laporan.
  Kelas terlambat       : tidak diperbarui 3 hari  -> badge "Terlambat", muncul di filter Hanya terlambat
  Kelas tidak terlambat : laporan baru             -> tanpa badge, tidak muncul di filter
"""
from selenium.webdriver.common.by import By

from helpers import AKUN, ada, buat_laporan, buka, buka_laporan_petugas, el, klik_dan_tunggu, klik, lihat, login, teks
from waktu import artisan, mundurkan_laporan


def _baris(driver, kode):
    """Elemen baris antrean untuk kode tiket tertentu (antrean sudah dibuka)."""
    for baris in el(driver, "queue-table").find_elements(By.CSS_SELECTOR, '[dusk^="queue-row-"]'):
        if kode in baris.text:
            return baris
    raise AssertionError(f"Laporan {kode} tidak ada di antrean")


def _punya_badge_terlambat(baris):
    return len(baris.find_elements(By.CSS_SELECTOR, '[dusk^="late-badge-"]')) > 0


def test_badge_dan_filter_laporan_terlambat(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    kode_terlambat = buat_laporan(driver, base_url)
    kode_baru = buat_laporan(driver, base_url)

    mundurkan_laporan(kode_terlambat, hari=3)
    artisan("safecampus:cek-terlambat")

    login(driver, base_url, AKUN["petugas"])

    # Kelas terlambat: badge tampil.
    buka(driver, base_url, "/petugas/antrean?q=" + kode_terlambat)
    baris = _baris(driver, kode_terlambat)
    assert _punya_badge_terlambat(baris)
    assert "Terlambat" in baris.text

    # Kelas tidak terlambat: tanpa badge.
    buka(driver, base_url, "/petugas/antrean?q=" + kode_baru)
    assert not _punya_badge_terlambat(_baris(driver, kode_baru))

    # Filter "Hanya terlambat" lewat formulir antrean.
    buka(driver, base_url, "/petugas/antrean")
    klik(driver, "filter-terlambat")
    klik_dan_tunggu(driver, "apply-filter")
    assert "terlambat=1" in driver.current_url
    isi_antrean = teks(driver, "queue-table")
    assert kode_baru not in isi_antrean
    # Antrean urut dari yang paling lama, jadi laporan ini bisa berada di halaman lain; cari dengan kode tiket.
    buka(driver, base_url, "/petugas/antrean?terlambat=1&q=" + kode_terlambat)
    assert _punya_badge_terlambat(_baris(driver, kode_terlambat))
    buka(driver, base_url, "/petugas/antrean?terlambat=1&q=" + kode_baru)
    assert not ada(driver, "queue-table")

    # Kartu statistik Terlambat menghitung laporan terlambat yang terlihat oleh petugas.
    buka(driver, base_url, "/petugas/antrean")
    assert int(el(driver, "stat-terlambat").text.strip().splitlines()[0]) >= 1


def test_badge_hilang_setelah_laporan_dibuka_petugas(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    kode = buat_laporan(driver, base_url)
    mundurkan_laporan(kode, hari=3)
    artisan("safecampus:cek-terlambat")

    login(driver, base_url, AKUN["petugas"])
    buka(driver, base_url, "/petugas/antrean?q=" + kode)
    assert _punya_badge_terlambat(_baris(driver, kode))

    # Membuka laporan mengubah status menjadi Dalam Verifikasi, sehingga tanda terlambat hilang.
    buka_laporan_petugas(driver, base_url, kode)
    lihat(driver, "Dalam Verifikasi", "current-status")
    buka(driver, base_url, "/petugas/antrean?q=" + kode)
    assert not _punya_badge_terlambat(_baris(driver, kode))
