"""Boundary Value Analysis bukti laporan: batas jumlah (5 file) dan batas ukuran (5 MB = 5120 KB) per file."""
import pathlib
import tempfile

from helpers import AKUN, ada, buat_laporan, el, klik_dan_tunggu, lihat, login

DATA = pathlib.Path(__file__).parent / "data"
FOTO = (DATA / "bukti-foto.png").read_bytes()
BATAS_KB = 5120


def _file_uji(nama, ukuran_kb=None):
    """Salinan bukti-foto.png dengan nama sendiri; jika ukuran_kb diisi, file ditambah nol sampai ukuran itu."""
    path = pathlib.Path(tempfile.gettempdir()) / nama
    isi = FOTO if ukuran_kb is None else FOTO + b"\0" * (ukuran_kb * 1024 - len(FOTO))
    path.write_bytes(isi)
    return path


def _unggah(driver, path):
    el(driver, "evidence-input").send_keys(str(path))
    klik_dan_tunggu(driver, "submit-evidence")


def _jumlah_bukti(driver):
    return len(el(driver, "evidence-list").find_elements("css selector", 'li[dusk^="evidence-"]'))


def test_batas_jumlah_bukti_lima_file(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    buat_laporan(driver, base_url)

    # 4 file (di bawah batas): formulir unggah masih tersedia.
    for i in range(1, 5):
        _unggah(driver, _file_uji(f"bva-bukti-{i}.png"))
        lihat(driver, "Bukti berhasil diunggah.")
    assert _jumlah_bukti(driver) == 4
    assert ada(driver, "evidence-input"), "Formulir unggah harus masih ada saat baru 4 file"

    # File ke-5 (tepat di batas): diterima.
    _unggah(driver, _file_uji("bva-bukti-5.png"))
    lihat(driver, "Bukti berhasil diunggah.")
    lihat(driver, "bva-bukti-5.png", "evidence-list")
    assert _jumlah_bukti(driver) == 5

    # File ke-6 (di atas batas): formulir unggah tidak lagi tersedia.
    assert not ada(driver, "evidence-input"), "File ke-6 seharusnya tidak bisa diunggah"


def test_batas_ukuran_bukti_lima_mb(driver, base_url):
    login(driver, base_url, AKUN["mahasiswa"])
    buat_laporan(driver, base_url)

    # Sedikit di atas batas (5140 KB): ditolak.
    _unggah(driver, _file_uji("bva-di-atas-batas.png", BATAS_KB + 20))
    assert "5 MB" in el(driver, "error-file").text
    lihat(driver, "Belum ada bukti yang diunggah.", "evidence-empty")

    # Sedikit di bawah batas (5100 KB): diterima.
    _unggah(driver, _file_uji("bva-di-bawah-batas.png", BATAS_KB - 20))
    lihat(driver, "Bukti berhasil diunggah.")
    lihat(driver, "bva-di-bawah-batas.png", "evidence-list")
