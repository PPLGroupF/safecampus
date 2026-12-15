"""
PBI-21 Retensi Data Laporan (SAF-495).

Teknik: Boundary Value Analysis pada umur laporan.
  Laporan Selesai/Ditolak : 5 tahun kurang 1 hari -> tetap utuh   | tepat 5 tahun -> dianonimkan
  Laporan Dibatalkan      : 1 tahun kurang 1 hari -> tetap ada    | tepat 1 tahun -> dihapus

Waktu laporan dimundurkan dengan perintah khusus pengujian (lihat waktu.py),
lalu perintah retensi dijalankan seperti yang dilakukan jadwal harian.
"""
import uuid

from selenium.webdriver.common.by import By
from selenium.webdriver.support import expected_conditions as EC

from helpers import (AKUN, ada, buat_laporan, buka, el, isi, klik, klik_dan_tunggu, lihat, login, teks,
                     terima_konfirmasi, terima_laporan, tunggu, _tunggu_halaman_baru)
from waktu import jalankan_retensi, mundurkan_laporan


def _kronologi(label):
    return f"Data dummy Selenium retensi {label} {uuid.uuid4().hex[:8]}: kejadian di ruang kelas pukul 10.00."


def _tutup_kasus(driver, base_url, kode):
    """Petugas (sudah login) membuka laporan baru, menerimanya, lalu menutup kasus (Selesai)."""
    buka(driver, base_url, "/petugas/antrean?status=&q=" + kode)
    _buka_baris_pertama(driver)
    terima_laporan(driver)
    klik(driver, "choose-update-status")
    isi(driver, "status-note", "Pendampingan selesai dan kasus ditindaklanjuti pimpinan.")
    klik_dan_tunggu(driver, "submit-status")
    lihat(driver, "Selesai", "current-status")


def _buka_baris_pertama(driver):
    tombol = tunggu(driver).until(EC.element_to_be_clickable((By.CSS_SELECTOR, '[dusk^="open-"]')))
    lama = driver.find_element(By.TAG_NAME, "html")
    tombol.click()
    _tunggu_halaman_baru(driver, lama)


def _ada_di_laporan_saya(driver, base_url, kode):
    """True jika kode tiket tampil di menu Laporan Saya milik mahasiswa yang sedang login."""
    buka(driver, base_url, "/laporan?q=" + kode)
    return ada(driver, "report-table") and kode in teks(driver, "report-table")


def test_laporan_selesai_dianonimkan_tepat_lima_tahun(driver, base_url):
    kronologi_batas_bawah = _kronologi("A")
    kronologi_tepat = _kronologi("B")

    login(driver, base_url, AKUN["mahasiswa"])
    kode_batas_bawah = buat_laporan(driver, base_url, kronologi=kronologi_batas_bawah)
    kode_tepat = buat_laporan(driver, base_url, kronologi=kronologi_tepat)

    login(driver, base_url, AKUN["petugas"])
    _tutup_kasus(driver, base_url, kode_batas_bawah)
    _tutup_kasus(driver, base_url, kode_tepat)

    mundurkan_laporan(kode_batas_bawah, tahun=5, hari=-1)  # 5 tahun kurang 1 hari
    mundurkan_laporan(kode_tepat, tahun=5)                 # tepat 5 tahun
    jalankan_retensi()

    # Pelapor: laporan 5 tahun kurang 1 hari masih ada, laporan tepat 5 tahun sudah tidak terhubung ke akunnya.
    login(driver, base_url, AKUN["mahasiswa"])
    assert _ada_di_laporan_saya(driver, base_url, kode_batas_bawah)
    assert not _ada_di_laporan_saya(driver, base_url, kode_tepat)

    # Petugas: isi laporan tepat 5 tahun sudah dihapus, laporan lainnya masih utuh.
    login(driver, base_url, AKUN["petugas"])
    buka(driver, base_url, "/petugas/antrean?status=selesai&q=" + kode_batas_bawah)
    _buka_baris_pertama(driver)
    assert not ada(driver, "anonymized-notice")
    lihat(driver, kronologi_batas_bawah, "kronologi")

    buka(driver, base_url, "/petugas/antrean?status=selesai&q=" + kode_tepat)
    _buka_baris_pertama(driver)
    lihat(driver, "dianonimkan", "anonymized-notice")
    lihat(driver, "Isi laporan telah dihapus sesuai kebijakan retensi data.", "kronologi")
    assert kronologi_tepat not in teks(driver)
    lihat(driver, "Selesai", "current-status")  # status tetap tersimpan untuk statistik


def test_laporan_dibatalkan_dihapus_tepat_satu_tahun(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    kode = {}
    for label in ("batas_bawah", "tepat"):
        kode[label] = buat_laporan(driver, base_url)
        klik(driver, "cancel-report")
        terima_konfirmasi(driver)
        lihat(driver, "Laporan telah dibatalkan.")

    mundurkan_laporan(kode["batas_bawah"], tahun=1, hari=-1)  # 1 tahun kurang 1 hari
    mundurkan_laporan(kode["tepat"], tahun=1)                 # tepat 1 tahun
    jalankan_retensi()

    assert _ada_di_laporan_saya(driver, base_url, kode["batas_bawah"])
    assert not _ada_di_laporan_saya(driver, base_url, kode["tepat"])
