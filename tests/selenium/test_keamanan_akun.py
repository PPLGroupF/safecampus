"""SAF-430 Reset kata sandi dan paksa keluar oleh admin."""
from selenium.webdriver.support import expected_conditions as EC

from helpers import (AKUN, buka, el, isi, klik, klik_dan_tunggu, lihat, login, pilih, teks, terima_konfirmasi, tunggu,
                     unik)

SANDI_AWAL = "SandiAwal123"


def _buat_akun_petugas(driver, base_url):
    """Admin membuat akun petugas baru supaya tes tidak mengubah akun contoh."""
    nama = unik("Petugas Uji")
    email = nama.lower().replace(" ", ".") + "@safecampus.test"
    buka(driver, base_url, "/admin/pengguna/tambah")
    isi(driver, "nama", nama)
    isi(driver, "email", email)
    pilih(driver, "role", value="petugas")
    isi(driver, "password", SANDI_AWAL)
    klik_dan_tunggu(driver, "save-user")
    lihat(driver, "Akun berhasil ditambahkan.")
    return email


def _buka_keamanan(driver, base_url, email):
    buka(driver, base_url, "/admin/pengguna?q=" + email)
    tombol = tunggu(driver).until(EC.element_to_be_clickable(("css selector", '[dusk^="security-user-"]')))
    lama = driver.find_element("tag name", "html")
    tombol.click()
    tunggu(driver, 15).until(EC.staleness_of(lama))
    lihat(driver, "Keamanan Akun", "page-title")


def test_admin_memaksa_keluar_pengguna_yang_sedang_login(driver, driver_factory, base_url):
    login(driver, base_url, AKUN["admin"])
    email = _buat_akun_petugas(driver, base_url)

    pengguna = driver_factory()
    login(pengguna, base_url, email, SANDI_AWAL)
    lihat(pengguna, "Antrean", "page-title")

    _buka_keamanan(driver, base_url, email)
    assert int(el(driver, "active-sessions").text) >= 1
    klik(driver, "submit-force-logout")
    terima_konfirmasi(driver)
    lihat(driver, "telah dikeluarkan dari semua perangkat")
    assert el(driver, "active-sessions").text == "0"

    # Pengguna memuat ulang halaman dan diarahkan ke halaman login.
    buka(pengguna, base_url, "/petugas/antrean")
    assert "/login" in pengguna.current_url


def test_admin_mereset_kata_sandi_lalu_pengguna_login_ulang(driver, driver_factory, base_url):
    login(driver, base_url, AKUN["admin"])
    email = _buat_akun_petugas(driver, base_url)

    pengguna = driver_factory()
    login(pengguna, base_url, email, SANDI_AWAL)

    _buka_keamanan(driver, base_url, email)
    klik(driver, "submit-reset-password")
    terima_konfirmasi(driver)
    lihat(driver, "berhasil direset")
    sementara = el(driver, "temporary-password").text.strip()
    assert len(sementara) == 10

    # Sesi lama berakhir, sandi lama tidak berlaku, dan sandi sementara bisa dipakai login.
    buka(pengguna, base_url, "/petugas/antrean")
    assert "/login" in pengguna.current_url
    login(pengguna, base_url, email, SANDI_AWAL)
    lihat(pengguna, "salah")
    login(pengguna, base_url, email, sementara)
    assert "/login" not in pengguna.current_url

    # Kata sandi sementara hanya tampil sekali.
    driver.refresh()
    lihat(driver, "Keamanan Akun", "page-title")
    assert sementara not in teks(driver)


def test_admin_tidak_dapat_mereset_akunnya_sendiri(driver, base_url):
    login(driver, base_url, AKUN["admin"])
    _buka_keamanan(driver, base_url, AKUN["admin"])
    lihat(driver, "Ini akun Anda sendiri", "own-account-warning")
    klik(driver, "submit-reset-password")
    terima_konfirmasi(driver)
    lihat(driver, "Gunakan menu Profil untuk mengganti kata sandi akun Anda sendiri.")


def test_non_admin_tidak_dapat_membuka_halaman_keamanan_akun(driver, base_url):
    login(driver, base_url, AKUN["petugas"])
    buka(driver, base_url, "/admin/pengguna/1/keamanan")
    assert "403" in teks(driver)
