# Aplikasi Koperasi Kampus (Studi Kasus 3)

Website manajemen koperasi kampus berbasis PHP, MySQL, dan REST API dengan integrasi asisten AI melalui OmniRoute.

## 1. Daftar Kebutuhan Aplikasi (Berdasarkan Keputusan Akhir)

### A. Fitur yang Dibuat
* **Autentikasi:** Hanya pengurus dan penjaga koperasi yang bisa login menggunakan username & password. Pembeli tidak perlu login.
* **Data Barang:** Mencatat nama barang, kategori (Alat Tulis, Makanan, Perlengkapan Praktikum), harga, jumlah stok, dan batas minimum stok per barang.
* **Pencarian & Filter:** Pencarian barang berdasarkan nama, filter berdasarkan kategori, serta daftar barang hampir habis (`stok <= batas_minimum`).
* **Aturan Stok Habis:** Barang dengan stok `0` tetap ditampilkan dengan tanda **HABIS**, tetapi tidak bisa dijual.
* **Transaksi Penjualan:** Kasir memilih barang dan mengisi jumlah. Jumlah jual tidak boleh melebihi stok. Saat disimpan, stok otomatis berkurang.
* **Pembatalan Transaksi (Tanpa Hapus):** Transaksi yang salah tidak dihapus dari database, melainkan diubah statusnya menjadi `dibatalkan`, stok otomatis dikembalikan, dan catatan tetap ada.
* **Riwayat Barang:** Menampilkan riwayat terjual dan yang dibatalkan untuk setiap barang.
* **Asisten AI (OmniRoute):** Memberikan rekomendasi paket barang dari stok yang ada sesuai kebutuhan & budget pembeli (`total <= budget`). Hasil saran bisa diubah sebelum masuk transaksi. Jika AI gagal/lambat, tampil pesan error dan transaksi manual tetap berjalan.

### B. Fitur yang Tidak Dibuat (Ditolak / Ditunda)
* **Hapus Transaksi:** Ditolak (diganti dengan pembatalan agar ada jejak audit).
* **Simpan Pinjam & Bagi Hasil Anggota:** Ditunda.
* **Scan Barcode Kamera:** Ditunda.

---

## 2. Daftar Endpoint API

### 1. Login Pengguna
* **Metode & Alamat:** `POST /api/login.php`
* **Fungsi:** Autentikasi pengurus/penjaga koperasi.
* **Contoh Permintaan (Request):**
  ```json
  { "username": "admin", "password": "admin123" }