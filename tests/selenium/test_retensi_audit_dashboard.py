"""
PBI-21 Retensi Data Laporan (SAF-496): retensi audit log dan statistik dashboard.

Teknik: Boundary Value Analysis pada umur audit log.
  Audit log 5 tahun kurang 1 hari -> tetap ada | tepat 5 tahun -> dihapus

Ditambah pengecekan bahwa angka dashboard (total, selesai, ditolak) pada periode yang sama
tidak berubah setelah laporan di periode itu dianonimkan.
"""
import datetime
import uuid

from helpers import (AKUN, ada, buat_laporan, buka, buka_laporan_petugas, el, isi, klik, klik_dan_tunggu, lihat,
                     login, teks, terima_laporan)
from waktu import artisan, jalankan_retensi, mundurkan_laporan


def _tambah_kategori(driver, base_url, nama):
    buka(driver, base_url, "/admin/kategori")
    klik_dan_tunggu(driver, "add-category")
    isi(driver, "nama_kategori", nama)
    klik_dan_tunggu(driver, "save-category")
    lihat(driver, "Kategori berhasil ditambahkan.")


def _cari_audit_log(driver, base_url, kata):
    buka(driver, base_url, "/admin/audit-log?q=" + kata)
    return teks(driver)


def test_audit_log_dihapus_tepat_lima_tahun(driver, base_url):
    kode = uuid.uuid4().hex[:6]
    nama_batas_bawah = f"Retensi Log A {kode}"
    nama_tepat = f"Retensi Log B {kode}"

    login(driver, base_url, AKUN["admin"])
    _tambah_kategori(driver, base_url, nama_batas_bawah)
    _tambah_kategori(driver, base_url, nama_tepat)

    artisan("uji:umur-log", "Menambah kategori " + nama_batas_bawah, "--tahun=5", "--hari=-1")  # 5 tahun kurang 1 hari
    artisan("uji:umur-log", "Menambah kategori " + nama_tepat, "--tahun=5")                     # tepat 5 tahun
    jalankan_retensi()

    halaman = _cari_audit_log(driver, base_url, kode)
    assert "Menambah kategori " + nama_batas_bawah in halaman
    assert "Menambah kategori " + nama_tepat not in halaman

    # Penghapusan oleh retensi tercatat di audit log sebagai aksi Sistem.
    buka(driver, base_url, "/admin/audit-log?modul=retensi")
    lihat(driver, "Retensi data:", "audit-table")
    lihat(driver, "Sistem", "audit-table")


def _angka_dashboard(driver, base_url, dari, sampai):
    login(driver, base_url, AKUN["admin"])
    buka(driver, base_url, f"/admin/dashboard?dari={dari}&sampai={sampai}")
    # Kartu statistik berisi angka di baris pertama, lalu labelnya.
    return {nama: el(driver, "stat-" + nama).text.strip().splitlines()[0] for nama in ("total", "selesai", "ditolak")}


def _tolak(driver, alasan="Kejadian di luar kewenangan kampus."):
    klik(driver, "choose-tolak")
    isi(driver, "verification-note", alasan)
    klik_dan_tunggu(driver, "submit-verification")
    lihat(driver, "Ditolak", "current-status")


def _selesaikan(driver):
    terima_laporan(driver)
    klik(driver, "choose-update-status")
    isi(driver, "status-note", "Pendampingan selesai dan kasus ditindaklanjuti pimpinan.")
    klik_dan_tunggu(driver, "submit-status")
    lihat(driver, "Selesai", "current-status")


def test_statistik_dashboard_tetap_setelah_laporan_dianonimkan(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    kode_selesai = buat_laporan(driver, base_url)
    kode_ditolak = buat_laporan(driver, base_url)

    login(driver, base_url, AKUN["petugas"])
    buka_laporan_petugas(driver, base_url, kode_selesai)
    _selesaikan(driver)
    buka_laporan_petugas(driver, base_url, kode_ditolak)
    _tolak(driver)

    # Kedua laporan seolah-olah masuk dan ditutup 6 tahun lalu (sudah melewati masa simpan 5 tahun).
    mundurkan_laporan(kode_selesai, tahun=6)
    mundurkan_laporan(kode_ditolak, tahun=6)

    # Periode dashboard dibuat lebar (6 tahun lalu +/- 10 hari) supaya tidak terpengaruh beda zona waktu.
    tengah = datetime.date.today() - datetime.timedelta(days=6 * 365 + 1)
    dari = (tengah - datetime.timedelta(days=10)).isoformat()
    sampai = (tengah + datetime.timedelta(days=10)).isoformat()

    sebelum = _angka_dashboard(driver, base_url, dari, sampai)
    assert int(sebelum["total"]) >= 2

    jalankan_retensi()

    # Laporan benar-benar sudah dianonimkan...
    login(driver, base_url, AKUN["mahasiswa"])
    buka(driver, base_url, "/laporan?q=" + kode_selesai)
    assert not ada(driver, "report-table")

    # ...tetapi angka dashboard pada periode yang sama tidak berubah.
    sesudah = _angka_dashboard(driver, base_url, dari, sampai)
    assert sesudah == sebelum
