"""
PBI-23 Batas Waktu Penanganan Laporan (SAF-500): penanda terlambat dan notifikasi.

Teknik: Boundary Value Analysis pada lama laporan tidak diperbarui (batas 3 hari).
  2 hari -> belum terlambat, tidak ada notifikasi
  3 hari -> terlambat, petugas dan admin mendapat notifikasi

Waktu laporan dimundurkan dengan perintah khusus pengujian (lihat waktu.py),
lalu perintah pengecekan dijalankan seperti yang dilakukan jadwal setiap jam.
"""
from helpers import AKUN, buat_laporan, buka, lihat, login, teks
from waktu import artisan, mundurkan_laporan


def _isi_notifikasi(driver, base_url, akun):
    login(driver, base_url, AKUN[akun])
    buka(driver, base_url, "/notifikasi")
    return teks(driver, "notification-list")


def test_laporan_tiga_hari_ditandai_terlambat_dan_dua_hari_belum(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    kode_dua_hari = buat_laporan(driver, base_url)
    kode_tiga_hari = buat_laporan(driver, base_url)

    mundurkan_laporan(kode_dua_hari, hari=2)   # tepat di bawah batas
    mundurkan_laporan(kode_tiga_hari, hari=3)  # tepat di batas
    keluaran = artisan("safecampus:cek-terlambat")
    assert "ditandai terlambat" in keluaran

    # Laporan belum ditugaskan, jadi semua petugas aktif mendapat notifikasi.
    petugas = _isi_notifikasi(driver, base_url, "petugas")
    assert f"Laporan {kode_tiga_hari} belum ditangani lebih dari 3 hari." in petugas
    assert kode_dua_hari not in petugas
    lihat(driver, "Laporan terlambat ditangani", "notification-list")

    admin = _isi_notifikasi(driver, base_url, "admin")
    assert f"Laporan {kode_tiga_hari} belum ditangani lebih dari 3 hari." in admin
    assert kode_dua_hari not in admin


def test_notifikasi_terlambat_hanya_dikirim_sekali(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    kode = buat_laporan(driver, base_url)
    mundurkan_laporan(kode, hari=4)

    artisan("safecampus:cek-terlambat")
    artisan("safecampus:cek-terlambat")  # dijalankan lagi satu jam kemudian

    admin = _isi_notifikasi(driver, base_url, "admin")
    assert admin.count(f"Laporan {kode} belum ditangani") == 1
