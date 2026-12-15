"""
PBI-22 Kebijakan Privasi Pelaporan (SAF-498).

Teknik: Equivalence Partitioning pada checkbox persetujuan Kebijakan Privasi.
  Kelas valid   : checkbox dicentang      -> laporan terkirim
  Kelas invalid : checkbox tidak dicentang -> laporan ditolak dengan pesan, tetap di formulir
"""
from helpers import (AKUN, KRONOLOGI, buat_laporan, buka, el, isi, klik, klik_dan_tunggu, lihat, login, pilih)


def _isi_formulir_tanpa_kirim(driver, base_url):
    buka(driver, base_url, "/laporan/buat")
    pilih(driver, "category_id", index=1)
    isi(driver, "kronologi", KRONOLOGI)
    klik(driver, "next-step")
    klik(driver, "next-step")
    pilih(driver, "terlapor_peran", value="mahasiswa")
    klik(driver, "next-step")
    klik(driver, "mode-teridentifikasi")


def test_laporan_tanpa_persetujuan_privasi_ditolak(driver, base_url):
    # Kelas invalid: checkbox persetujuan tidak dicentang.
    login(driver, base_url, AKUN["mahasiswa"])
    _isi_formulir_tanpa_kirim(driver, base_url)
    assert not el(driver, "persetujuan-privasi").is_selected()
    klik_dan_tunggu(driver, "submit-report")

    lihat(driver, "Anda harus menyetujui Kebijakan Privasi sebelum mengirim laporan.", "error-persetujuan_privasi")
    assert "/laporan/buat" in driver.current_url
    # Isian sebelumnya tidak hilang, pelapor cukup mencentang lalu mengirim ulang.
    assert el(driver, "persetujuan-privasi").is_displayed()


def test_laporan_dengan_persetujuan_privasi_terkirim(driver, base_url):
    # Kelas valid: checkbox persetujuan dicentang (helper buat_laporan mencentangnya).
    login(driver, base_url, AKUN["mahasiswa"])
    kode = buat_laporan(driver, base_url)
    assert kode.startswith("SC-")
    lihat(driver, "Diajukan", "current-status")


def test_panduan_menautkan_halaman_kebijakan_privasi(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    buka(driver, base_url, "/panduan")
    klik_dan_tunggu(driver, "privacy-link")

    assert "/kebijakan-privasi" in driver.current_url
    lihat(driver, "5 tahun sejak kasus ditutup", "privacy-retention")
    lihat(driver, "1 tahun sejak dibatalkan", "privacy-retention")
    lihat(driver, "petugas tidak melihat nama, NIM, email", "privacy-anonymous")
