# Build Default Scema
Setiap kali melakukan perubahan pada database, maka developer perlu menyimpan pembaharuan scema database dengan ketentuan sebagai berikut :

|No| Nama Tabel | Struktur | Data |Keterangan|
| :--- | :---: | ---: |  ---: |---: |
| 1 | akses | Ya | Tidak | Data akses pengguna aplikasi
| 2 | akses_entitas | Ya | Tidak | Entitas/Level akses
| 3 | akses_fitur  | Ya | Ya | Referensi Kode Fitur Aplikasi |
| 4 |  akses_ijin   | Ya | Tidak | Menghubungkan tabel akses dengan akses_fitur |
| 5 |  akses_login   | Ya | Tidak | Mencatat sesi akses pengguna |
| 6 |  akses_referensi   | Ya | Tidak | Menghubungkan entitas dengan fitur |
| 7 |  akses_validasi   | Ya | Tidak | Mencatat kode rahasia validasi akses pengguna |
| 8 |  api_raja_ongkir   | Ya | Tidak | Mencatat kredensial Raja Ongkir |
| 9 |  api_session   | Ya | Tidak | Mencatat Sesi/token akses API |
| 10 |  barang   | Ya | Tidak | Master data barang |
| 11 |  Event   | Ya | Tidak | Master data event |

---