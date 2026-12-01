"""SAF-436 Bukti laporan: unggah, validasi jenis dan ukuran, ganti, hapus, dan batas setelah verifikasi."""
import pathlib
import tempfile

from helpers import (AKUN, ada, buat_laporan, buka_laporan_pelapor, buka_laporan_petugas, el, klik, klik_dan_tunggu,
                     lihat, login, terima_konfirmasi, terima_laporan)

DATA = pathlib.Path(__file__).parent / "data"


def _unggah(driver, nama_file):
    el(driver, "evidence-input").send_keys(str(nama_file))
    klik_dan_tunggu(driver, "submit-evidence")


def _id_bukti_pertama(driver):
    return el(driver, "evidence-list").find_element("css selector", '[dusk^="evidence-"]').get_attribute("dusk").split("-")[-1]


def test_pelapor_mengunggah_mengganti_dan_menghapus_bukti(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    kode = buat_laporan(driver, base_url)
    lihat(driver, "Belum ada bukti yang diunggah.", "evidence-empty")

    _unggah(driver, DATA / "bukti-foto.png")
    lihat(driver, "Bukti berhasil diunggah.")
    lihat(driver, "bukti-foto.png", "evidence-list")
    _unggah(driver, DATA / "bukti-dokumen.pdf")
    lihat(driver, "bukti-dokumen.pdf", "evidence-list")

    # Ganti file pertama
    bukti = _id_bukti_pertama(driver)
    klik(driver, f"replace-evidence-{bukti}")
    el(driver, f"replace-input-{bukti}").send_keys(str(DATA / "bukti-foto-baru.png"))
    klik_dan_tunggu(driver, f"submit-replace-{bukti}")
    lihat(driver, "Bukti berhasil diganti.")
    lihat(driver, "bukti-foto-baru.png", f"evidence-{bukti}")

    # Hapus file pertama
    klik(driver, f"delete-evidence-{bukti}")
    terima_konfirmasi(driver)
    lihat(driver, "Bukti berhasil dihapus.")
    assert not ada(driver, f"evidence-{bukti}")
    lihat(driver, "bukti-dokumen.pdf", "evidence-list")

    # Petugas dapat melihat bukti, tetapi tidak ada tombol ganti/hapus.
    login(driver, base_url, AKUN["petugas"])
    buka_laporan_petugas(driver, base_url, kode)
    lihat(driver, "bukti-dokumen.pdf", "evidence-list")
    assert not driver.find_elements("css selector", '[dusk^="delete-evidence-"]')


def test_jenis_dan_ukuran_file_divalidasi(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    buat_laporan(driver, base_url)

    _unggah(driver, DATA / "catatan.txt")
    lihat(driver, "Format file harus JPG, JPEG, PNG, atau PDF.", "error-file")

    # File gambar berukuran sekitar 5,5 MB (dibuat sementara saat tes).
    besar = pathlib.Path(tempfile.gettempdir()) / "bukti-besar.png"
    besar.write_bytes((DATA / "bukti-foto.png").read_bytes() + b"\0" * (5_500 * 1024))
    _unggah(driver, besar)
    assert "5 MB" in el(driver, "error-file").text
    lihat(driver, "Belum ada bukti yang diunggah.", "evidence-empty")


def test_bukti_terkunci_setelah_laporan_diverifikasi(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    kode = buat_laporan(driver, base_url)
    _unggah(driver, DATA / "bukti-foto.png")

    login(driver, base_url, AKUN["petugas"])
    buka_laporan_petugas(driver, base_url, kode)
    terima_laporan(driver)

    login(driver, base_url, AKUN["mahasiswa"])
    buka_laporan_pelapor(driver, base_url, kode)
    lihat(driver, "bukti tidak dapat ditambah atau diubah", "evidence-locked")
    assert not ada(driver, "evidence-input")
    assert not driver.find_elements("css selector", '[dusk^="delete-evidence-"]')
