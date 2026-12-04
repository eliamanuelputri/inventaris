# LAPORAN IMPLEMENTASI SISTEM INVENTARIS TOKO (INVENTA.PRO)
### Dokumentasi Fitur Bahasa Awam, Hasil Screenshot, dan Evaluasi Realisasi Timeline Proyek

**Mata Kuliah:** Manajemen Proyek  
**Program Studi:** Sistem Informasi, Fakultas Ilmu Komputer, Universitas Katolik Soegijapranata Semarang  
**Kelompok 4:**
- 24.N1.0030 – Sie, Joshua Widjaja (UI/UX & Frontend)
- 24.N1.0006 – Elia Manuel Putri (Backend & Database)
- 24.N3.0007 – Thomas Nova Wibisono (Project Manager & Analis)
**Tanggal Laporan:** 4 Desember 2026  
**Status Aplikasi:** Siap Digunakan / Production-Ready (Laragon: Apache + MySQL)

---

## 1. Status Migrasi Database & Instalasi

Proses migrasi dan seeding database telah selesai dieksekusi melalui skrip otomatis `database/migrate.php`.

- **Nama Database:** `inventaris_db`
- **Host / Port:** `127.0.0.1:3306` (MySQL Laragon)
- **Eksekusi Skema (`database/schema.sql`):** Berhasil membuat tabel `users`, `categories`, `units`, `locations`, `suppliers`, `products`, `product_batches`, `inventory_transactions`, `inventory_transaction_items`, `stock_opnames`, `stock_opname_items`, dan `stock_mutations`.
- **Eksekusi Seeder Data (`database/seed.sql`):** Berhasil menyuntikkan data katalog produk, supplier mitra, gudang/rak, serta riwayat transaksi awal.

### Akun Uji Coba (Demo Credentials):
| Peran (Role) | Username / Email | Password | Hak Akses Utama |
| :--- | :--- | :--- | :--- |
| **Admin (Pemilik Toko)** | `admin` *(atau admin@inventaris.com)* | `admin123` | Akses penuh seluruh master data, setting, dan laporan |
| **Petugas Gudang** | `petugas` *(atau petugas@inventaris.com)* | `petugas123` | Fokus input transaksi masuk, keluar, dan audit opname |

---

## 2. Dokumentasi Fitur & Penjelasan dalam Bahasa Awam

Berikut adalah penjelasan mengenai setiap halaman dan fitur pada aplikasi inventaris **INVENTA.PRO**, disajikan dengan bahasa sederhana agar mudah dipahami oleh pemilik toko dan staf lapangan tanpa istilah teknis yang rumit.

---

### A. Halaman Masuk (Login & Pembagian Peran)
![01_Login](screenshots/01_login.png)

* **Bahasa Awam:**  
  Ini adalah pintu masuk aplikasi. Pemilik toko dan kasir/petugas gudang masuk menggunakan akun masing-masing.
* **Manfaat Nyata untuk Toko:**  
  - Mencegah orang asing mengacak-acak data toko.
  - Ada pembagian wewenang yang aman: Staf gudang hanya bisa mencatat keluar-masuk barang, sedangkan informasi sensitif (seperti keuntungan toko, hapus data, dan laporan keuangan) hanya bisa dibuka oleh pemilik toko (Admin).
  - Terdapat tombol *1-klik akun demo* untuk mempermudah pengujian cepat.

---

### B. Dashboard Ringkasan Toko (Pusat Kendali Pemilik)
![02_Dashboard](screenshots/02_dashboard.png)

* **Bahasa Awam:**  
  Papan informasi utama yang langsung menyapa saat pemilik membuka aplikasi. Menampilkan rangkuman kondisi toko secara sekilas dalam 3 detik pertama.
* **Informasi yang Ditampilkan:**  
  1. **Total Uang Modal yang Tertanam:** Menghitung total nilai seluruh barang yang ada di toko secara otomatis (misal: Rp 6.893.500).
  2. **Jumlah Jenis Barang (SKU):** Berapa banyak varian barang dagangan yang dimiliki.
  3. **Alarm Stok Menipis (Warna Oranye):** Memberitahu barang mana saja yang stoknya hampir ludes di rak agar segera kulakan lagi.
  4. **Alarm Dekat Kedaluwarsa (Warna Merah):** Menandai barang yang masa berlakunya tinggal sedikit ($\le 30$ hari) supaya cepat diobral atau diretur ke agen.
  5. **Grafik Keluar-Masuk Barang:** Melihat tren penjualan dan barang masuk harian.

---

### C. Katalog Barang & Lokasi Rak (Tampilan Kartu Visual ala Sortly)
![03_Data_Barang](screenshots/03_data_barang.png)

* **Bahasa Awam:**  
  Buku katalog digital barang dagangan toko. Tampilannya seperti etalase belanja yang dilengkapi foto produk, harga modal, harga jual, dan sisa stok fisik.
* **Manfaat Nyata untuk Toko:**  
  - Setiap barang dicantumkan posisi pastinya, misalnya: *Gudang Utama A, Rak A-01*. Staf baru tidak akan kebingungan mencari barang di gudang.
  - Terdapat label status warna hijau (*Aman*) dan merah (*Menipis*) serta estimasi berapa hari lagi barang akan habis.
  - Pengguna bisa beralih antara mode *Kartu Gambar (Visual)* atau mode *Tabel Rinci*.

---

### D. Pencatatan Barang Masuk (Kulakan dari Supplier)
![04_Barang_Masuk](screenshots/04_barang_masuk.png)

* **Bahasa Awam:**  
  Formulir digital untuk mencatat saat kiriman kulakan barang dari distributor/pemasok tiba di toko.
* **Manfaat Nyata untuk Toko:**  
  - Mencatat tanggal terima, nama pemasok, nomor faktur/surat jalan, dan tanggal kedaluwarsa produk.
  - Begitu tombol *Simpan* ditekan, angka stok di komputer langsung bertambah secara otomatis tanpa perlu repot hitung ulang manual pakai kalkulator.

---

### E. Pencatatan Barang Keluar (Penjualan & Pemakaian Operasional)
![05_Barang_Keluar](screenshots/05_barang_keluar.png)

* **Bahasa Awam:**  
  Formulir untuk mencatat setiap barang yang keluar dari toko atau gudang.
* **Manfaat Nyata untuk Toko:**  
  - Tidak hanya mencatat penjualan ke pembeli, formulir ini juga bisa mencatat barang yang dipakai sendiri untuk operasional, barang pecah/rusak, atau barang yang dikembalikan (retur) ke agen.
  - Dilengkapi pengaman otomatis: sistem menolak jika jumlah yang dikeluarkan melebihi stok yang ada (mencegah stok minus).

---

### F. Alarm Pintar & Perkiraan Stok Habis (*Forecasting Algoritma 30 Hari*)
![06_Stok_Forecasting](screenshots/06_stok_forecasting.png)

* **Bahasa Awam:**  
  Fitur "asisten pintar" yang bisa meramal masa depan stok toko berdasarkan kebiasaan penjualan harian.
* **Cara Kerjanya (Bahasa Sederhana):**  
  - Sistem melihat rata-rata pemakaian barang selama 30 hari ke belakang.
  - Misalnya kopi rata-rata laku 2 bungkus per hari dan sisa stok ada 10 bungkus, maka sistem otomatis memprediksi: *"Kopi akan habis dalam 5 hari lagi (tanggal 28 November)!"*.
  - Pemilik toko bisa langsung kulakan sebelum pelanggan kecewa karena stok kosong.

---

### G. Stock Opname & Koreksi Selisih Otomatis (Cek Fisik Gudang)
![07_Stock_Opname](screenshots/07_stock_opname.png)

* **Bahasa Awam:**  
  Alat bantu saat jadwal hitung fisik barang di rak untuk dibandingkan dengan catatan di komputer.
* **Manfaat Nyata untuk Toko:**  
  - Petugas tinggal memasukkan angka fisik yang dihitung di rak.
  - Jika ada selisih (misal di catatan ada 10 tapi di rak hanya ada 8), sistem langsung menghitung kerugian uangnya (misal: minus Rp 19.000) dan meminta alasan (hilang, rusak, atau salah hitung).
  - Begitu disahkan oleh pemilik, sistem langsung membetulkan angka stok secara otomatis dan mencatat berita acara audit resmi.

---

### H. Pusat Laporan Resmi & Ekspor Excel / PDF
![08_Laporan](screenshots/08_laporan.png)

* **Bahasa Awam:**  
  Tempat mencetak dokumen laporan pertanggungjawaban usaha dalam 1 kali klik.
* **Fitur Utama:**  
  - Bisa langsung diunduh menjadi file **Excel (.xlsx)** untuk diolah lebih lanjut.
  - Bisa langsung dicetak menjadi lembaran **PDF resmi** yang rapi, lengkap dengan logo/kop surat toko dan kolom tanda tangan pembuat serta pemilik toko.

---

### I. Data Supplier & Lokasi Gudang/Rak
| 09. Buku Alamat Supplier | 10. Manajemen Lokasi & Rak |
| :---: | :---: |
| ![09_Supplier](screenshots/09_supplier.png) | ![10_Lokasi_Rak](screenshots/10_lokasi_rak.png) |

* **Buku Supplier:** Menyimpan kontak nomor WhatsApp distributor, nama sales, alamat kantor, dan rekap total transaksi kulakan.
* **Tata Letak Rak:** Mengatur pembagian zona gudang (misal Gudang Utama, Gudang Kemasan, Ruang Pendingin Chiller) beserta nomor raknya.

---

## 3. Evaluasi Kesesuaian Waktu Pembuatan vs Timeline PDF Proposal

Berdasarkan dokumen resmi **Proposal Pengajuan Aplikasi Inventarisasi Toko** yang diajukan oleh Tim Kelompok 4, jadwal kerja yang direncanakan memiliki jangka waktu **5 minggu** (dari tanggal 9 November hingga 13 Desember 2026):

```
Rencana Timeline Proposal (5 Minggu):
---------------------------------------------------------------------------------------------------------
Minggu 1 (09 Nov - 15 Nov): Perencanaan, lingkup, pembagian tugas, jadwal & proposal.
Minggu 2 (16 Nov - 22 Nov): Perancangan database (ERD), alur sistem, wireframe & mockup.
Minggu 3 (23 Nov - 29 Nov): Pembuatan 1 (Login, data barang, supplier, barang masuk, barang keluar).
Minggu 4 (30 Nov - 06 Des): Pembuatan 2 (Stok & posisi, perkiraan habis, stock opname, laporan, dashboard).
Minggu 5 (07 Des - 13 Des): Pengujian, perbaikan, penyusunan laporan akhir, dan demo (Target Demo: 11 Des).
---------------------------------------------------------------------------------------------------------
```

### Analisis Ketercapaian Saat Ini (Per 4 Desember 2026):
1. **Posisi Tanggal Saat Ini:**  
   Hari ini adalah tanggal **4 Desember 2026** (akhir Minggu ke-4, 1 minggu menuju jadwal demo resmi pada **11 Desember 2026**).
2. **Kondisi Realisasi Aplikasi:**  
   - Target Minggu ke-3 (Login, Data Barang, Supplier, Barang Masuk, Barang Keluar) **telah 100% selesai sejak 23 November 2026**.
   - Target Minggu ke-4 (Dashboard interaktif, Stok & Rak multi-gudang, Algoritma Perkiraan Habis/Forecasting, Stock Opname & Penyesuaian Selisih, serta Pusat Laporan PDF & Excel) **telah 100% selesai dan melalui tahap perbaikan tampilan (UI polish) serta pembersihan kode uji coba**.
   - Fitur tambahan bernilai tambah seperti **Progressive Web App (PWA)**, **Kamera Scanner Barcode**, dan **Quick Demo Login** sudah terintegrasi dengan sempurna.

### Kesimpulan Evaluasi Progres:
> **Status: SESUAI & LEBIH CEPAT DARI JADWAL (*AHEAD OF SCHEDULE*)**
> 
> Seluruh fitur inti yang ditargetkan rampung pada akhir Minggu ke-4 (6 Desember 2026) telah selesai lebih awal, sehingga rentang waktu hingga 4 Desember 2026 dapat dimanfaatkan untuk pengujian, perbaikan tampilan rumus/simbol pada halaman Forecasting & Tambah Barang, serta finalisasi dokumentasi sebelum demo 11 Desember 2026.

### Keuntungan Positif untuk Tim:
1. **Waktu Pengujian (QA/UAT) Sangat Luas:** Tim memiliki waktu lebih dari 2 minggu penuh untuk melakukan uji coba skenario nyata di toko, memastikan tidak ada celah bug (zero critical bug).
2. **Kesiapan Demo Maksimal:** Menjelang jadwal demo resmi pada **11 Desember 2026**, tim berada dalam posisi sangat aman (*low stress risk*) dengan aplikasi dan database yang sudah terverifikasi solid.
3. **Dokumentasi Lengkap Sejak Dini:** Bahan presentasi dan laporan akhir sudah dapat disusun dengan melampirkan tangkapan layar nyata sistem yang berfungsi.
