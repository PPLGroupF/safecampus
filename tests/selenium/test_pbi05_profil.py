"""Regresi PBI-05 Lihat dan ubah profil: data profil, ubah nama, ganti kata sandi, kata sandi lama salah."""
from helpers import AKUN, PASSWORD, buka, isi, klik_dan_tunggu, lihat, login, logout, teks, unik


def test_mahasiswa_melihat_data_profilnya(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    buka(driver, base_url, "/profil")
    lihat(driver, "Mahasiswa Pelapor", "profile-name")
    lihat(driver, "1202240001", "profile-details")
    lihat(driver, "Fakultas Rekayasa Industri", "profile-details")


def test_pengguna_mengubah_nama(driver, base_url):
    login(driver, base_url, AKUN["fahri"])
    buka(driver, base_url, "/profil")
    nama = unik("Fahri Akbar")
    isi(driver, "nama", nama)
    klik_dan_tunggu(driver, "save-profile")
    lihat(driver, "Profil berhasil diperbarui.")
    lihat(driver, nama, "profile-name")
    lihat(driver, nama, "current-user-name")


def test_kata_sandi_lama_salah_ditolak(driver, base_url):
    login(driver, base_url, AKUN["fahri"])
    buka(driver, base_url, "/profil")
    isi(driver, "current_password", "salah-sekali")
    isi(driver, "password", "sandibaru123")
    isi(driver, "password_confirmation", "sandibaru123")
    klik_dan_tunggu(driver, "save-password")
    assert teks(driver, "error-current_password")


def test_pengguna_mengganti_kata_sandi_lalu_login_dengan_sandi_baru(driver, base_url):
    login(driver, base_url, AKUN["fahri"])
    buka(driver, base_url, "/profil")
    isi(driver, "current_password", PASSWORD)
    isi(driver, "password", "sandibaru123")
    isi(driver, "password_confirmation", "sandibaru123")
    klik_dan_tunggu(driver, "save-password")
    lihat(driver, "Kata sandi berhasil diperbarui.")
    logout(driver)

    login(driver, base_url, AKUN["fahri"], "sandibaru123")
    assert "/login" not in driver.current_url

    # Kembalikan kata sandi supaya tes bisa dijalankan ulang.
    buka(driver, base_url, "/profil")
    isi(driver, "current_password", "sandibaru123")
    isi(driver, "password", PASSWORD)
    isi(driver, "password_confirmation", PASSWORD)
    klik_dan_tunggu(driver, "save-password")
    lihat(driver, "Kata sandi berhasil diperbarui.")
