"""
Fungsi bantu untuk menguji fitur berbasis waktu (retensi data, laporan terlambat).

Selenium tidak bisa menunggu bertahun-tahun, jadi tes memanggil perintah artisan khusus
pengujian untuk memundurkan waktu laporan, lalu menjalankan perintah terjadwal secara manual.

Perintah dijalankan dari folder proyek dengan PHP yang sama dengan server (php artisan serve),
sehingga memakai basis data yang sama dengan aplikasi yang sedang diuji.

Pengaturan (opsional):
  SC_PHP   lokasi program php jika perintah "php" tidak dikenali (contoh: C:\\xampp\\php\\php.exe)
"""
import os
import pathlib
import subprocess

PROYEK = pathlib.Path(__file__).resolve().parents[2]
PHP = os.environ.get("SC_PHP", "php")


def artisan(*argumen):
    """Menjalankan `php artisan ...` dan mengembalikan keluarannya. Tes gagal jika perintah gagal."""
    hasil = subprocess.run([PHP, "artisan", *argumen], cwd=PROYEK, capture_output=True, text=True)
    assert hasil.returncode == 0, f"php artisan {' '.join(argumen)} gagal:\n{hasil.stdout}\n{hasil.stderr}"
    return hasil.stdout


def mundurkan_laporan(kode, tahun=0, hari=0):
    """Atur waktu laporan (dibuat, diperbarui, dan riwayat status) menjadi sekian tahun/hari yang lalu.
    Hari negatif berarti maju, misalnya tahun=5, hari=-1 = 5 tahun kurang 1 hari."""
    return artisan("uji:umur-laporan", kode, f"--tahun={tahun}", f"--hari={hari}")


def jalankan_retensi():
    """Menjalankan perintah retensi data yang biasanya berjalan otomatis setiap hari."""
    return artisan("safecampus:retensi")
