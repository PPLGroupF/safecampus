"""SAF-467 Ekspor rekap CSV: pratinjau, unduh file, penyembunyian kelompok kecil, dan otorisasi admin."""
import time

from selenium.webdriver.common.by import By

from helpers import AKUN, buka, el, klik, lihat, login, teks


def _tunggu_file(folder, sebelum, batas_detik=20):
    """Tunggu sampai file CSV baru selesai diunduh Chrome ke folder unduhan tes."""
    akhir = time.time() + batas_detik
    while time.time() < akhir:
        baru = [f for f in folder.glob("rekap-laporan-safecampus-*.csv") if f not in sebelum]
        if baru and not list(folder.glob("*.crdownload")):
            return baru[0]
        time.sleep(0.5)
    raise AssertionError("File CSV tidak terunduh")


def test_admin_melihat_pratinjau_dan_mengunduh_csv(driver, base_url, download_dir):
    login(driver, base_url, AKUN["admin"])
    buka(driver, base_url, "/admin/rekap")
    lihat(driver, "Ekspor Rekap Laporan", "page-title")

    # Data contoh: setiap kategori kurang dari 5 laporan, jadi angkanya disamarkan.
    sel = [e.text for e in el(driver, "rekap-table").find_elements(By.CSS_SELECTOR, '[dusk="rekap-cell"]')]
    assert sel and not [n for n in sel if n.isdigit() and 0 < int(n) < 5], sel
    assert "SC-" not in teks(driver, "rekap-table")

    sebelum = set(download_dir.glob("*.csv"))
    klik(driver, "download-csv")
    berkas = _tunggu_file(download_dir, sebelum)
    isi = berkas.read_text(encoding="utf-8-sig")

    assert "Rekap Laporan SafeCampus" in isi
    assert 'Kategori;Total;"Sedang diproses";Selesai;Ditolak' in isi
    import re
    assert not re.search(r";[1-4](;|\r?$)", isi, re.M), "CSV memuat angka 1-4 tanpa disamarkan"
    assert "SC-" not in isi
    assert "Mahasiswa Pelapor" not in isi


def test_ekspor_tercatat_di_audit_log(driver, base_url, download_dir):
    login(driver, base_url, AKUN["admin"])
    buka(driver, base_url, "/admin/rekap")
    sebelum = set(download_dir.glob("*.csv"))
    klik(driver, "download-csv")
    _tunggu_file(download_dir, sebelum)

    buka(driver, base_url, "/admin/audit-log?modul=rekap")
    lihat(driver, "Mengekspor rekap laporan (CSV)", "audit-table")


def test_petugas_tidak_dapat_mengunduh_rekap(driver, base_url):
    login(driver, base_url, AKUN["petugas"])
    buka(driver, base_url, "/admin/rekap/unduh")
    assert "403" in teks(driver)
