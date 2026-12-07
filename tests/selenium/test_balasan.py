"""SAF-450 Balasan petugas: membalas tanggapan pelapor dan notifikasi ke pelapor."""
from helpers import (AKUN, buat_laporan, buka_laporan_pelapor, buka_laporan_petugas, el, isi, klik, klik_dan_tunggu,
                     lihat, login, terima_laporan)

BALASAN = "Terima kasih. Kami jadwalkan pendampingan minggu ini."


def _laporan_dengan_tanggapan(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    kode = buat_laporan(driver, base_url)
    login(driver, base_url, AKUN["petugas"])
    buka_laporan_petugas(driver, base_url, kode)
    terima_laporan(driver)

    login(driver, base_url, AKUN["mahasiswa"])
    buka_laporan_pelapor(driver, base_url, kode)
    isi(driver, "response-input", "Apakah saya bisa didampingi psikolog?")
    klik_dan_tunggu(driver, "submit-response")
    tanggapan = el(driver, "response-list").find_element("css selector", '[dusk^="response-text-"]').get_attribute("dusk").split("-")[-1]
    return kode, tanggapan


def test_petugas_membalas_dan_pelapor_melihat_balasan(driver, base_url):
    kode, tanggapan = _laporan_dengan_tanggapan(driver, base_url)

    login(driver, base_url, AKUN["petugas"])
    buka_laporan_petugas(driver, base_url, kode)
    klik(driver, f"reply-response-{tanggapan}")
    isi(driver, f"reply-input-{tanggapan}", BALASAN)
    klik_dan_tunggu(driver, f"submit-reply-{tanggapan}")
    lihat(driver, "Balasan terkirim ke pelapor.")
    lihat(driver, BALASAN, "response-list")
    # Tanggapan yang dibalas otomatis dianggap sudah dibaca.
    lihat(driver, "Sudah dibaca", f"response-status-{tanggapan}")

    login(driver, base_url, AKUN["mahasiswa"])
    klik(driver, "notification-bell")
    lihat(driver, "Balasan dari petugas", "notification-dropdown")
    buka_laporan_pelapor(driver, base_url, kode)
    lihat(driver, BALASAN, f"response-{tanggapan}")
    lihat(driver, "Petugas Satgas", f"response-{tanggapan}")


def test_balasan_kosong_ditolak(driver, base_url):
    kode, tanggapan = _laporan_dengan_tanggapan(driver, base_url)

    login(driver, base_url, AKUN["petugas"])
    buka_laporan_petugas(driver, base_url, kode)
    klik(driver, f"reply-response-{tanggapan}")
    driver.execute_script("arguments[0].value = '   ';", el(driver, f"reply-input-{tanggapan}"))
    klik_dan_tunggu(driver, f"submit-reply-{tanggapan}")
    lihat(driver, "Isi balasan wajib diisi.", f"error-reply-{tanggapan}")
