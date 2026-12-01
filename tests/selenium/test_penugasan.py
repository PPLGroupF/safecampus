"""SAF-410 Penugasan laporan: tugaskan, alihkan dengan alasan, dan hak akses berdasarkan penugasan."""
from helpers import (AKUN, dusk, terima_konfirmasi, buat_laporan, buka, buka_laporan_petugas, el, isi, klik, klik_dan_tunggu,
                     lihat, login, pilih, teks)

DEWI = "Dewi Nuraini"
RIZKY = "Rizky Hardian"


def _tugaskan(driver, nama):
    if not driver.find_element(*dusk("assignment-officer")).is_displayed():
        klik(driver, "toggle-assignment")
    select = pilih(driver, "assignment-officer", index=0)
    for option in select.options:
        if option.text.startswith(nama):
            select.select_by_visible_text(option.text)
            break


def test_petugas_menugaskan_laporan_dan_laporan_hanya_terlihat_oleh_penanggung_jawab(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    kode = buat_laporan(driver, base_url)

    login(driver, base_url, AKUN["petugas"])
    buka_laporan_petugas(driver, base_url, kode)
    lihat(driver, "Belum ditugaskan", "assigned-officer")
    _tugaskan(driver, DEWI)
    klik_dan_tunggu(driver, "submit-assignment")

    # Laporan ditugaskan ke petugas lain, jadi petugas ini kembali ke antrean
    # dan laporan tersebut tidak lagi muncul di antreannya.
    lihat(driver, "Laporan ditugaskan ke " + DEWI)
    buka(driver, base_url, "/petugas/antrean?status=&q=" + kode)
    assert kode not in teks(driver)

    # Dewi melihat laporan dan mendapat notifikasi penugasan.
    login(driver, base_url, AKUN["dewi"])
    buka(driver, base_url, "/notifikasi")
    lihat(driver, "Penugasan laporan baru")
    lihat(driver, kode)
    buka_laporan_petugas(driver, base_url, kode)
    lihat(driver, DEWI, "assigned-officer")
    lihat(driver, DEWI, "assignment-history")


def test_pengalihan_penugasan_wajib_alasan(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    kode = buat_laporan(driver, base_url)

    login(driver, base_url, AKUN["petugas"])
    buka_laporan_petugas(driver, base_url, kode)
    _tugaskan(driver, "Petugas Satgas")
    klik_dan_tunggu(driver, "submit-assignment")
    lihat(driver, "Petugas Satgas", "assigned-officer")

    # Tanpa alasan: ditolak.
    _tugaskan(driver, RIZKY)
    driver.execute_script("document.getElementById('alasan').removeAttribute('maxlength');")
    klik_dan_tunggu(driver, "submit-assignment")
    lihat(driver, "Alasan pengalihan wajib diisi.", "error-alasan")
    lihat(driver, "Petugas Satgas", "assigned-officer")

    # Dengan alasan: berhasil dan tercatat di riwayat.
    _tugaskan(driver, RIZKY)
    isi(driver, "assignment-reason", "Pembagian beban kerja tim.")
    klik_dan_tunggu(driver, "submit-assignment")
    lihat(driver, "Penugasan dialihkan ke " + RIZKY)

    login(driver, base_url, AKUN["rizky"])
    buka_laporan_petugas(driver, base_url, kode)
    riwayat = el(driver, "assignment-history").text
    assert RIZKY in riwayat and "Petugas Satgas" in riwayat
    assert "Pembagian beban kerja tim." in riwayat


def test_petugas_mencabut_penugasan_dan_laporan_kembali_ke_antrean_bersama(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    kode = buat_laporan(driver, base_url)

    login(driver, base_url, AKUN["petugas"])
    buka_laporan_petugas(driver, base_url, kode)
    _tugaskan(driver, "Petugas Satgas")
    klik_dan_tunggu(driver, "submit-assignment")
    lihat(driver, "Petugas Satgas", "assigned-officer")

    klik(driver, "revoke-assignment")
    terima_konfirmasi(driver)
    lihat(driver, "Penugasan dicabut.")
    lihat(driver, "Belum ditugaskan", "assigned-officer")
    lihat(driver, "Dicabut", "assignment-history")

    # Petugas lain kembali dapat membuka laporan tersebut.
    login(driver, base_url, AKUN["dewi"])
    buka_laporan_petugas(driver, base_url, kode)
