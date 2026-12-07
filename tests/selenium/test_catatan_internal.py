"""SAF-417 Catatan internal petugas: tambah, ubah, hapus, dan tidak terlihat oleh pelapor."""
from helpers import (AKUN, buat_laporan, buka_laporan_pelapor, buka_laporan_petugas, el, isi, klik, klik_dan_tunggu,
                     lihat, login, teks, terima_konfirmasi)

CATATAN = "Data dummy: korban meminta pendampingan psikolog minggu depan."


def _id_catatan_pertama(driver):
    return el(driver, "note-list").find_element("css selector", '[dusk^="note-"]').get_attribute("dusk").split("-")[1]


def test_petugas_mengelola_catatan_internal_dan_pelapor_tidak_melihatnya(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    kode = buat_laporan(driver, base_url)

    login(driver, base_url, AKUN["petugas"])
    buka_laporan_petugas(driver, base_url, kode)
    lihat(driver, "tidak terlihat oleh pelapor dan admin", "note-warning")

    # Tambah
    isi(driver, "note-input", CATATAN)
    klik_dan_tunggu(driver, "submit-note")
    lihat(driver, "Catatan internal ditambahkan.")
    lihat(driver, CATATAN, "note-list")

    # Ubah
    note_id = _id_catatan_pertama(driver)
    klik(driver, f"edit-note-{note_id}")
    isi(driver, f"edit-note-input-{note_id}", CATATAN + " Jadwal Selasa.")
    klik_dan_tunggu(driver, f"save-note-{note_id}")
    lihat(driver, "Catatan internal diperbarui.")
    lihat(driver, "Jadwal Selasa.", f"note-text-{note_id}")

    # Pelapor tidak melihat catatan internal di halaman laporannya.
    login(driver, base_url, AKUN["mahasiswa"])
    buka_laporan_pelapor(driver, base_url, kode)
    assert "korban meminta pendampingan" not in teks(driver)

    # Hapus
    login(driver, base_url, AKUN["petugas"])
    buka_laporan_petugas(driver, base_url, kode)
    klik(driver, f"delete-note-{note_id}")
    terima_konfirmasi(driver)
    lihat(driver, "Catatan internal dihapus.")
    lihat(driver, "Belum ada catatan internal.", "notes-empty")


def test_catatan_kosong_ditolak(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    kode = buat_laporan(driver, base_url)

    login(driver, base_url, AKUN["petugas"])
    buka_laporan_petugas(driver, base_url, kode)
    isi(driver, "note-input", "  ")
    klik_dan_tunggu(driver, "submit-note")
    lihat(driver, "Isi catatan wajib diisi.", "error-note")
