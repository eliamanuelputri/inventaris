import os
from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_ALIGN_VERTICAL
from docx.oxml import OxmlElement
from docx.oxml.ns import qn

def set_cell_background(cell, fill_hex):
    tcPr = cell._tc.get_or_add_tcPr()
    shd = OxmlElement('w:shd')
    shd.set(qn('w:val'), 'clear')
    shd.set(qn('w:color'), 'auto')
    shd.set(qn('w:fill'), fill_hex)
    tcPr.append(shd)

def set_cell_margins(cell, top=100, bottom=100, left=150, right=150):
    tcPr = cell._tc.get_or_add_tcPr()
    tcMar = OxmlElement('w:tcMar')
    for m, val in [('top', top), ('bottom', bottom), ('left', left), ('right', right)]:
        node = OxmlElement(f'w:{m}')
        node.set(qn('w:w'), str(val))
        node.set(qn('w:type'), 'dxa')
        tcMar.append(node)
    tcPr.append(tcMar)

def create_report():
    doc = Document()

    # Set standard margins (1 inch)
    for section in doc.sections:
        section.top_margin = Inches(1.0)
        section.bottom_margin = Inches(1.0)
        section.left_margin = Inches(1.0)
        section.right_margin = Inches(1.0)

    # Styles
    COLOR_PRIMARY = RGBColor(217, 70, 239) # Crimson/Brand
    COLOR_BRAND = RGBColor(234, 88, 12)    # Sunset Orange
    COLOR_DARK = RGBColor(30, 41, 59)      # Slate 800
    COLOR_MUTED = RGBColor(100, 116, 139)  # Slate 500

    # ================= COVER / HEADER =================
    title_p = doc.add_paragraph()
    title_p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    title_p.paragraph_format.space_after = Pt(4)
    run_inst = title_p.add_run("UNIVERSITAS KATOLIK SOEGIJAPRANATA SEMARANG\n")
    run_inst.font.name = "Calibri"
    run_inst.font.size = Pt(12)
    run_inst.font.bold = True
    run_inst.font.color.rgb = COLOR_DARK

    run_dept = title_p.add_run("FAKULTAS ILMU KOMPUTER - PROGRAM STUDI SISTEM INFORMASI\n")
    run_dept.font.name = "Calibri"
    run_dept.font.size = Pt(11)
    run_dept.font.color.rgb = COLOR_MUTED

    run_sub = title_p.add_run("MATA KULIAH MANAJEMEN PROYEK (2026)\n\n")
    run_sub.font.name = "Calibri"
    run_sub.font.size = Pt(11)
    run_sub.font.bold = True
    run_sub.font.color.rgb = COLOR_DARK

    h1_p = doc.add_paragraph()
    h1_p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    h1_p.paragraph_format.space_after = Pt(8)
    run_title = h1_p.add_run("LAPORAN IMPLEMENTASI SISTEM INVENTARIS TOKO\n\"INVENTA.PRO\"")
    run_title.font.name = "Calibri"
    run_title.font.size = Pt(20)
    run_title.font.bold = True
    run_title.font.color.rgb = COLOR_BRAND

    sub_p = doc.add_paragraph()
    sub_p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    sub_p.paragraph_format.space_after = Pt(20)
    run_desc = sub_p.add_run("Dokumentasi Fitur Berbahasa Awam, Hasil Screenshot Pengujian,\ndan Evaluasi Realisasi Progres Terhadap Timeline Proposal")
    run_desc.font.name = "Calibri"
    run_desc.font.size = Pt(11)
    run_desc.font.italic = True
    run_desc.font.color.rgb = COLOR_MUTED

    # Team Info Table
    team_table = doc.add_table(rows=4, cols=3)
    team_table.alignment = WD_TABLE_ALIGNMENT.CENTER
    headers = ["NIM", "Nama Anggota", "Jabatan & Tanggung Jawab"]
    team_data = [
        ("24.N1.0030", "Sie, Joshua Widjaja", "UI/UX Designer & Frontend Developer"),
        ("24.N1.0006", "Elia Manuel Putri", "Backend Developer & Database Engineer"),
        ("24.N3.0007", "Thomas Nova Wibisono", "Project Manager & Business Analyst")
    ]
    for col_idx, h in enumerate(headers):
        cell = team_table.cell(0, col_idx)
        cell.text = h
        set_cell_background(cell, "F1F5F9")
        p = cell.paragraphs[0]
        p.alignment = WD_ALIGN_PARAGRAPH.CENTER
        for r in p.runs:
            r.font.bold = True
            r.font.size = Pt(10)
            r.font.color.rgb = COLOR_DARK

    for row_idx, row_data in enumerate(team_data):
        for col_idx, text in enumerate(row_data):
            cell = team_table.cell(row_idx + 1, col_idx)
            cell.text = text
            p = cell.paragraphs[0]
            if col_idx == 0:
                p.alignment = WD_ALIGN_PARAGRAPH.CENTER
            for r in p.runs:
                r.font.size = Pt(10)

    doc.add_paragraph().paragraph_format.space_after = Pt(16)

    # Helper for adding sections
    def add_heading_1(text):
        p = doc.add_paragraph()
        p.paragraph_format.space_before = Pt(18)
        p.paragraph_format.space_after = Pt(6)
        p.paragraph_format.keep_with_next = True
        run = p.add_run(text)
        run.font.name = "Calibri"
        run.font.size = Pt(15)
        run.font.bold = True
        run.font.color.rgb = COLOR_BRAND
        return p

    def add_heading_2(text):
        p = doc.add_paragraph()
        p.paragraph_format.space_before = Pt(12)
        p.paragraph_format.space_after = Pt(4)
        p.paragraph_format.keep_with_next = True
        run = p.add_run(text)
        run.font.name = "Calibri"
        run.font.size = Pt(12)
        run.font.bold = True
        run.font.color.rgb = COLOR_DARK
        return p

    def add_body(text, bold_prefix=None, space_after=6):
        p = doc.add_paragraph()
        p.paragraph_format.space_after = Pt(space_after)
        p.paragraph_format.line_spacing = 1.15
        if bold_prefix:
            r_pre = p.add_run(bold_prefix)
            r_pre.font.name = "Calibri"
            r_pre.font.size = Pt(10.5)
            r_pre.font.bold = True
            r_pre.font.color.rgb = COLOR_DARK
        r = p.add_run(text)
        r.font.name = "Calibri"
        r.font.size = Pt(10.5)
        r.font.color.rgb = COLOR_DARK
        return p

    def add_image_with_caption(img_path, caption):
        if os.path.exists(img_path):
            p_img = doc.add_paragraph()
            p_img.alignment = WD_ALIGN_PARAGRAPH.CENTER
            p_img.paragraph_format.space_before = Pt(8)
            p_img.paragraph_format.space_after = Pt(4)
            p_img.paragraph_format.keep_with_next = True
            run_img = p_img.add_run()
            run_img.add_picture(img_path, width=Inches(6.0))

            p_cap = doc.add_paragraph()
            p_cap.alignment = WD_ALIGN_PARAGRAPH.CENTER
            p_cap.paragraph_format.space_after = Pt(14)
            r_cap = p_cap.add_run(caption)
            r_cap.font.name = "Calibri"
            r_cap.font.size = Pt(9.5)
            r_cap.font.italic = True
            r_cap.font.color.rgb = COLOR_MUTED

    # ================= BAB 1 =================
    add_heading_1("BAB 1: STATUS MIGRASI DATABASE & LINGKUNGAN SISTEM")
    add_body("Sistem inventaris toko INVENTA.PRO telah berhasil dilakukan instalasi dan migrasi database secara menyeluruh pada lingkungan server lokal Laragon (Apache 2.4, PHP 8.2, dan MySQL 8).")
    
    add_body("inventaris_db (Karakter set utf8mb4_unicode_ci pada host 127.0.0.1:3306).", bold_prefix="• Nama Database: ")
    add_body("Berhasil mengeksekusi 12 tabel relasional lengkap: users, categories, units, locations, suppliers, products, product_batches, inventory_transactions, inventory_transaction_items, stock_opnames, stock_opname_items, dan stock_mutations.", bold_prefix="• Migrasi Skema (schema.sql): ")
    add_body("Berhasil mengisi data master (kategori barang, satuan, data mitra supplier, multi-gudang dan rak), serta data transaksi sampel lengkap dengan variasi tanggal kedaluwarsa batch untuk pengujian alarm cerdas.", bold_prefix="• Seeding Data (seed.sql): ")
    
    # Credential table
    cred_table = doc.add_table(rows=3, cols=3)
    cred_table.alignment = WD_TABLE_ALIGNMENT.CENTER
    c_headers = ["Peran (Role)", "Username / Password", "Hak Akses Utama"]
    c_rows = [
        ("Admin (Pemilik Toko)", "admin / admin123", "Memiliki kendali penuh: hapus data, kelola pengguna, setting, dan laporan keuangan"),
        ("Petugas Gudang", "petugas / petugas123", "Fokus operasional: pencatatan barang masuk, barang keluar, dan hitung fisik opname")
    ]
    for c_idx, h in enumerate(c_headers):
        cell = cred_table.cell(0, c_idx)
        cell.text = h
        set_cell_background(cell, "FEF3C7")
        p = cell.paragraphs[0]
        p.alignment = WD_ALIGN_PARAGRAPH.CENTER
        for r in p.runs:
            r.font.bold = True
            r.font.size = Pt(10)
    for r_idx, r_data in enumerate(c_rows):
        for c_idx, text in enumerate(r_data):
            cell = cred_table.cell(r_idx + 1, c_idx)
            cell.text = text
            for r in cell.paragraphs[0].runs:
                r.font.size = Pt(9.5)

    doc.add_paragraph().paragraph_format.space_after = Pt(10)

    # ================= BAB 2 =================
    base_img = r"C:\laragon\www\Manpro_Inventaris\inventaris\docs\screenshots"
    add_heading_1("BAB 2: DOKUMENTASI FITUR & TAMPILAN SISTEM (BAHASA AWAM)")
    add_body("Penjelasan seluruh fitur di bawah ini menggunakan bahasa non-teknis agar mudah dimengerti oleh pemilik toko, staf gudang, dan pemangku kepentingan bisnis.")

    # 1. Login
    add_heading_2("2.1 Halaman Masuk (Login & Pembagian Peran Pengguna)")
    add_body("Ini adalah pintu gerbang keamanan aplikasi. Toko dapat memisahkan antara akun pemilik toko (Admin) dan staf lapangan (Petugas). Dengan pembagian ini, staf toko hanya dapat menginput transaksi sehari-hari tanpa bisa melihat informasi sensitif seperti total modal dan laba bersih toko, ataupun menghapus data penting.")
    add_image_with_caption(os.path.join(base_img, "01_login.png"), "Gambar 2.1: Halaman Login INVENTA.PRO dengan Tombol Cepat Akun Demo")

    # 2. Dashboard
    add_heading_2("2.2 Dashboard Ringkasan Toko (Pusat Kendali Pemilik)")
    add_body("Layar utama yang langsung menyapa saat pemilik membuka aplikasi. Dalam waktu kurang dari 3 detik, pemilik toko langsung mendapatkan ringkasan menyeluruh:")
    add_body("Menghitung nilai rupiah dari semua stok yang tersimpan di toko secara instan (saat ini Rp 6.893.500). Pemilik tidak perlu menghitung manual modal toko.", bold_prefix="• Total Nilai Aset Modal: ")
    add_body("Alarm warna oranye yang memberitahu barang mana saja yang stoknya di bawah batas aman agar segera kulakan lagi sebelum kosong.", bold_prefix="• Indikator Stok Menipis: ")
    add_body("Alarm warna merah untuk produk yang tanggal masa berlakunya tinggal 30 hari lagi, sehingga bisa cepat diobral atau diretur ke agen sebelum rugi.", bold_prefix="• Indikator Mendekati Kedaluwarsa: ")
    add_body("Menampilkan grafik pergerakan barang masuk vs barang keluar dalam 7 hari terakhir.", bold_prefix="• Grafik Tren Mutasi: ")
    add_image_with_caption(os.path.join(base_img, "02_dashboard.png"), "Gambar 2.2: Tampilan Dashboard Interaktif & Indikator Finansial Toko")

    # 3. Data Barang
    add_heading_2("2.3 Katalog Barang & Lokasi Rak (Tampilan Visual ala Sortly)")
    add_body("Etalase digital seluruh barang dagangan toko. Tampilannya dirancang visual dengan foto produk, harga beli modal, harga jual, dan sisa stok fisik. Keunggulan utamanya adalah pencatatan multi-lokasi rak (misal: Gudang Utama A - Rak A-01), sehingga karyawan baru bisa langsung mengetahui lokasi persis barang tanpa harus bertanya.")
    add_image_with_caption(os.path.join(base_img, "03_data_barang.png"), "Gambar 2.3: Katalog Barang dengan Kartu Visual & Penunjuk Posisi Rak")

    # 4. Inbound
    add_heading_2("2.4 Pencatatan Barang Masuk (Kulakan / Pembelian)")
    add_body("Formulir penerimaan saat barang kiriman dari agen/supplier datang ke toko. Petugas cukup memasukkan tanggal, nama pemasok, nomor faktur/PO, dan tanggal kedaluwarsa batch. Begitu tombol simpan ditekan, saldo stok fisik barang di rak otomatis bertambah tanpa perlu dicatat di buku terpisah.")
    add_image_with_caption(os.path.join(base_img, "04_barang_masuk.png"), "Gambar 2.4: Riwayat Penerimaan Barang Masuk dari Pemasok")

    # 5. Outbound
    add_heading_2("2.5 Pencatatan Barang Keluar (Penjualan & Pemakaian Toko)")
    add_body("Formulir untuk mencatat setiap barang yang keluar dari gudang. Sistem memfasilitasi pilihan alasan keluar: penjualan ke pelanggan, pemakaian internal operasional toko, barang rusak, atau retur ke supplier. Dilengkapi validasi pintar anti-stok-minus yang menolak transaksi jika jumlah yang diminta melebihi sisa fisik di rak.")
    add_image_with_caption(os.path.join(base_img, "05_barang_keluar.png"), "Gambar 2.5: Daftar Transaksi Pengeluaran Barang")

    # 6. Forecasting
    add_heading_2("2.6 Alarm Cerdas & Perkiraan Stok Habis (Forecasting 30 Hari)")
    add_body("Fitur asisten pintar yang meramal masa depan ketersediaan barang berdasarkan rata-rata laju pemakaian 30 hari ke belakang. Jika kopi rata-rata terjual 0,4 unit per hari dan ada stok 38 unit, sistem otomatis memperkirakan bahwa stok akan aman hingga 95 hari lagi. Sebaliknya untuk sirup yang tersisa sedikit, sistem memberikan alarm kritis: 'Habis dalam 15 hari lagi (8 Desember 2026)', sehingga pemilik bisa pesan ke agen tepat waktu.")
    add_image_with_caption(os.path.join(base_img, "06_stok_forecasting.png"), "Gambar 2.6: Analisis Perkiraan Hari Kehabisan Stok & Alarm Kedaluwarsa")

    # 7. Opname
    add_heading_2("2.7 Stock Opname & Koreksi Selisih Otomatis (Cek Fisik Toko)")
    add_body("Alat bantu saat jadwal audit fisik barang di rak. Petugas memasukkan hasil hitungan tangan, dan sistem langsung membandingkannya dengan catatan komputer. Jika ada selisih barang hilang/rusak, sistem langsung menghitung nominal kerugian uangnya. Saat pemilik menyetujui, sistem secara otomatis mengoreksi saldo stok menjadi akurat seketika dan membuat berita acara audit resmi.")
    add_image_with_caption(os.path.join(base_img, "07_stock_opname.png"), "Gambar 2.7: Sesi Stock Opname & Berita Acara Rekonsiliasi Selisih")

    # 8. Laporan
    add_heading_2("2.8 Pusat Laporan Resmi & Ekspor Dokumen (PDF & Excel)")
    add_body("Pusat pencetakan dokumen pertanggungjawaban usaha. Pemilik dapat mengunduh data dalam bentuk Excel (.xlsx) untuk diolah di spreadsheet, ataupun mencetak dokumen PDF resmi ber-kop surat lengkap dengan kolom tanda tangan pembuat laporan dan pemilik toko.")
    add_image_with_caption(os.path.join(base_img, "08_laporan.png"), "Gambar 2.8: Pusat Laporan Valuasi Aset & Pratinjau Cetak PDF Formal")

    # 9. Supplier & Locations
    add_heading_2("2.9 Manajemen Mitra Pemasok & Tata Letak Gudang/Rak")
    add_body("Aplikasi menyediakan buku kontak supplier (nomor WhatsApp, alamat gudang distributor, PIC sales, dan rekap total transaksi kulakan) serta pengaturan zonasi tata letak gudang (Gudang Utama, Gudang Kemasan, Cold Storage) dan nomor rak.")
    add_image_with_caption(os.path.join(base_img, "09_supplier.png"), "Gambar 2.9: Buku Kontak Mitra Supplier & Rekap Belanja")
    add_image_with_caption(os.path.join(base_img, "10_lokasi_rak.png"), "Gambar 2.10: Manajemen Multi-Gudang & Penataan Rak Fisik")

    # ================= BAB 3 =================
    add_heading_1("BAB 3: EVALUASI KESESUAIAN WAKTU vs TIMELINE PROPOSAL PDF")
    add_body("Berdasarkan dokumen resmi Proposal Pengajuan Aplikasi Inventarisasi Toko yang diajukan oleh Tim Kelompok 4, rencana pengerjaan proyek dirancang dalam durasi 5 minggu (9 November s.d. 13 Desember 2026).")
    
    # Timeline Table
    time_table = doc.add_table(rows=6, cols=5)
    time_table.alignment = WD_TABLE_ALIGNMENT.CENTER
    t_headers = ["Minggu", "Periode", "Rencana Kegiatan Proposal", "Target Output Proposal", "Realisasi Nyata (4 Des 2026)"]
    t_rows = [
        ("M1", "09 Nov – 15 Nov", "Menyepakati fitur & lingkup, pembagian tugas tim, jadwal & proposal", "Proposal & rencana proyek", "Selesai 100% (Sesuai Rencana)"),
        ("M2", "16 Nov – 22 Nov", "Perancangan database (ERD), alur sistem, wireframe & mockup", "ERD, flowchart, sketsa mockup", "Selesai 100% (Sesuai Rencana)"),
        ("M3", "23 Nov – 29 Nov", "Pembuatan 1 (Login, data barang, supplier, barang masuk & keluar)", "Pencatatan stok berjalan", "Selesai 100% (Tuntas 23 Nov, Lebih Cepat)"),
        ("M4", "30 Nov – 06 Des", "Pembuatan 2 (Stok & rak, forecasting habis, stock opname, laporan, dashboard)", "Semua fitur inti selesai", "Selesai 100% + UI Polish (Lebih Cepat)"),
        ("M5", "07 Des – 13 Des", "Pengujian menyeluruh, perbaikan, penyusunan laporan akhir, & demo (11 Des)", "Aplikasi final, laporan akhir, bahan demo", "Siap Demo Final (7 hari sebelum demo)")
    ]
    for c_idx, h in enumerate(t_headers):
        cell = time_table.cell(0, c_idx)
        cell.text = h
        set_cell_background(cell, "DCFCE7") # Light green header
        p = cell.paragraphs[0]
        p.alignment = WD_ALIGN_PARAGRAPH.CENTER
        for r in p.runs:
            r.font.bold = True
            r.font.size = Pt(9.5)

    for r_idx, r_data in enumerate(t_rows):
        for c_idx, text in enumerate(r_data):
            cell = time_table.cell(r_idx + 1, c_idx)
            cell.text = text
            p = cell.paragraphs[0]
            if c_idx in [0, 1]:
                p.alignment = WD_ALIGN_PARAGRAPH.CENTER
            for r in p.runs:
                r.font.size = Pt(9)
                if c_idx == 4 and "Lebih Cepat" in text:
                    r.font.bold = True

    doc.add_paragraph().paragraph_format.space_after = Pt(12)

    add_heading_2("Analisis Ketercapaian & Kesimpulan Jadwal:")
    add_body("Per tanggal 4 Desember 2026 (menjelang akhir Minggu ke-4), seluruh fitur yang direncanakan untuk Minggu ke-3 dan Minggu ke-4 telah rampung dibangun secara menyeluruh sejak 23 November 2026, terintegrasi dengan database MySQL aktif, serta telah melalui perbaikan UI dan pembersihan kode uji coba.", bold_prefix="1. Status Ketercapaian: SESUAI & LEBIH CEPAT DARI JADWAL (Ahead of Schedule). ")
    add_body("Sistem telah selesai lebih awal dari tenggat akhir Minggu ke-4 (6 Desember 2026), sehingga periode hingga 4 Desember 2026 dimanfaatkan untuk pengujian dan penyempurnaan tampilan.", bold_prefix="2. Kecepatan Pembuatan: ")
    add_body("Dengan selesainya seluruh modul inti dan perbaikan UI sebelum Minggu ke-5, Kelompok 4 memiliki waktu persiapan yang sangat matang (7 hari) menuju jadwal demo akhir pada 11 Desember 2026.", bold_prefix="3. Keuntungan Strategis Tim: ")

    # Save document
    out_path = r"C:\laragon\www\Manpro_Inventaris\inventaris\docs\Laporan_Inventaris_Kelompok_4.docx"
    doc.save(out_path)
    print(f"Report saved successfully to {out_path} ({os.path.getsize(out_path)} bytes)")

if __name__ == "__main__":
    create_report()
