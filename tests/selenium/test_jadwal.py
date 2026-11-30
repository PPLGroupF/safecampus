"""SAF-424 Jadwal pendampingan: petugas membuat jadwal, pelapor mengonfirmasi, petugas mengubah dan membatalkan."""
import datetime

from helpers import (AKUN, buat_laporan, buka_laporan_pelapor, buka_laporan_petugas, el, isi, klik, klik_dan_tunggu,
                     lihat, login, pilih, terima_konfirmasi, terima_laporan)

LOKASI = "Ruang Satgas PPKPT, Gedung Rektorat Lt. 2"


def _isi_waktu(driver, hari_lagi):
    waktu = (datetime.datetime.now() + datetime.timedelta(days=hari_lagi)).replace(hour=10, minute=0)
    # Input datetime-local diisi lewat JavaScript karena format ketikannya berbeda di tiap bahasa Windows/Mac.
    driver.execute_script("arguments[0].value = arguments[1];", el(driver, "schedule-waktu"), waktu.strftime("%Y-%m-%dT%H:%M"))


def _laporan_dalam_penanganan(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    kode = buat_laporan(driver, base_url)
    login(driver, base_url, AKUN["petugas"])
    buka_laporan_petugas(driver, base_url, kode)
    terima_laporan(driver)
    return kode


def _id_jadwal(driver, prefix):
    return el(driver, "schedule-list" if prefix == "schedule-" else "reporter-schedules") \
        .find_element("css selector", f'[dusk^="{prefix}"]').get_attribute("dusk").split("-")[-1]


def test_petugas_membuat_jadwal_dan_pelapor_mengonfirmasi(driver, base_url):
    kode = _laporan_dalam_penanganan(driver, base_url)

    klik(driver, "new-schedule")
    pilih(driver, "schedule-jenis", value="pendampingan_psikologis")
    _isi_waktu(driver, 3)
    isi(driver, "schedule-lokasi", LOKASI)
    isi(driver, "schedule-catatan", "Silakan datang 10 menit lebih awal.")
    klik_dan_tunggu(driver, "submit-schedule")
    lihat(driver, "Jadwal pendampingan dibuat.")
    lihat(driver, "Pendampingan Psikologis", "schedule-list")
    jadwal = _id_jadwal(driver, "schedule-")
    lihat(driver, "Menunggu Konfirmasi", f"schedule-status-{jadwal}")

    login(driver, base_url, AKUN["mahasiswa"])
    buka_laporan_pelapor(driver, base_url, kode)
    lihat(driver, LOKASI, "reporter-schedules")
    klik_dan_tunggu(driver, f"confirm-schedule-{jadwal}")
    lihat(driver, "kehadiran Anda pada jadwal pendampingan sudah dikonfirmasi")
    lihat(driver, "Dikonfirmasi", f"reporter-schedule-status-{jadwal}")

    login(driver, base_url, AKUN["petugas"])
    buka_laporan_petugas(driver, base_url, kode)
    lihat(driver, "Dikonfirmasi", f"schedule-status-{jadwal}")


def test_jadwal_di_masa_lalu_ditolak_lalu_jadwal_diubah_dan_dibatalkan(driver, base_url):
    kode = _laporan_dalam_penanganan(driver, base_url)

    klik(driver, "new-schedule")
    _isi_waktu(driver, -1)
    isi(driver, "schedule-lokasi", LOKASI)
    klik_dan_tunggu(driver, "submit-schedule")
    lihat(driver, "harus setelah waktu sekarang", "error-waktu")

    _isi_waktu(driver, 2)
    isi(driver, "schedule-lokasi", LOKASI)
    klik_dan_tunggu(driver, "submit-schedule")
    jadwal = _id_jadwal(driver, "schedule-")

    # Ubah lokasi
    klik_dan_tunggu(driver, f"open-schedule-{jadwal}")
    isi(driver, "schedule-lokasi", "Daring (Zoom)")
    klik_dan_tunggu(driver, "update-schedule")
    lihat(driver, "Jadwal pendampingan diperbarui.")

    # Batalkan
    klik(driver, "cancel-schedule")
    terima_konfirmasi(driver)
    lihat(driver, "Jadwal pendampingan dibatalkan.")
    lihat(driver, "Dibatalkan", f"schedule-status-{jadwal}")

    # Pelapor melihat jadwal dibatalkan, tanpa tombol konfirmasi, dan mendapat notifikasi.
    login(driver, base_url, AKUN["mahasiswa"])
    buka_laporan_pelapor(driver, base_url, kode)
    lihat(driver, "Dibatalkan", f"reporter-schedule-status-{jadwal}")
    assert not driver.find_elements("css selector", f'[dusk="confirm-schedule-{jadwal}"]')
    klik(driver, "notification-bell")
    lihat(driver, "Jadwal pendampingan dibatalkan", "notification-dropdown")
