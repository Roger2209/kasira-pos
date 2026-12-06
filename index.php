<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KASIRA POS — Sistem Point of Sale UMKM</title>
    <link rel="icon" type="image/png" href="assets/img/kasira_putih.jpg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <!-- Font Plus Jakarta Sans & Google Material Symbols Rounded -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@20..48,500,0,0" rel="stylesheet" />
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <!-- NOTIFIKASI TOAST -->
    <div id="toast-container" class="toast-container"></div>

    <!-- HALAMAN LOGIN -->
    <section id="login-screen" class="login-wrapper">
        <div class="login-card">
            <div class="brand-badge">
            <img src="assets/img/kasira_pos_logo.png" alt="Logo KASIRA POS" class="brand-logo-img">
            <span>KASIRA POS</span>
        </div>
            <h1>Selamat Datang Kembali</h1>
            <p class="subtitle">Masuk untuk mengelola transaksi penjualan, stok, dan laporan UMKM Anda.</p>

            <form id="login-form">
                <div class="form-group">
                    <label for="username">Username</label>
                    <div class="input-icon-wrap">
                        <span class="material-symbols-rounded">person</span>
                        <input type="text" id="username" placeholder="Masukkan username..." required autocomplete="username">
                    </div>
                </div>
                <div class="form-group">
                    <label for="password">Kata Sandi</label>
                    <div class="input-icon-wrap">
                        <span class="material-symbols-rounded">lock</span>
                        <input type="password" id="password" placeholder="Masukkan kata sandi..." required autocomplete="current-password">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-block" id="btn-login">
                    <span class="material-symbols-rounded">login</span>
                    <span>Masuk ke Sistem</span>
                </button>
            </form>
        </div>
    </section>

    <!-- APLIKASI UTAMA -->
    <div id="app-shell" class="app-shell hidden">
        
        <!-- SIDEBAR NAVIGASI -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="logo-box">
                    <img src="assets/img/kasira_pos_logo.png" alt="Logo KASIRA POS" class="sidebar-logo-img">
                </div>
                <div>
                    <h2>KASIRA POS</h2>
                    <span class="badge-umkm">UMKM Edition</span>
                </div>
            </div>

            <nav class="nav-menu">
                <button class="nav-item active" data-view="pos-view">
                    <span class="material-symbols-rounded">point_of_sale</span>
                    <span>Kasir / Penjualan</span>
                </button>
                <button class="nav-item" data-view="products-view">
                    <span class="material-symbols-rounded">inventory_2</span>
                    <span>Produk & Stok</span>
                </button>
                <button class="nav-item" data-view="reports-view">
                    <span class="material-symbols-rounded">analytics</span>
                    <span>Laporan Penjualan</span>
                </button>
            </nav>

            <div class="sidebar-footer">
                <div class="user-card">
                    <div class="user-avatar" id="user-avatar">K</div>
                    <div class="user-info">
                        <strong id="user-display-name">Kasir</strong>
                        <small id="user-display-role">Role</small>
                    </div>
                </div>
                <button id="btn-logout" class="btn btn-outline-danger btn-block">
                    <span class="material-symbols-rounded">logout</span>
                    <span>Keluar</span>
                </button>
            </div>
        </aside>

        <!-- KONTEN UTAMA -->
        <main class="main-content">

            <!-- VIEW 1: TRANSAKSI KASIR -->
            <section id="pos-view" class="view-section active">
                <div class="pos-layout">
                    
                    <!-- KOLOM KIRI: KATALOG PRODUK -->
                    <div class="pos-catalog">
                        <header class="section-header">
                            <div>
                                <h1>Point of Sale</h1>
                                <p>Pilih produk untuk dimasukkan ke keranjang belanja digital</p>
                            </div>
                            <div class="live-clock">
                                <span class="material-symbols-rounded icon-sm">schedule</span>
                                <span id="live-clock"></span>
                            </div>
                        </header>

                        <div class="filter-bar">
                            <div class="search-box">
                                <span class="material-symbols-rounded">search</span>
                                <input type="text" id="pos-search" placeholder="Cari nama atau kode produk...">
                            </div>
                            <div class="category-tabs" id="pos-categories">
                                <button class="cat-chip active" data-cat="Semua">Semua</button>
                                <button class="cat-chip" data-cat="Makanan">Makanan</button>
                                <button class="cat-chip" data-cat="Minuman">Minuman</button>
                                <button class="cat-chip" data-cat="Snack">Snack</button>
                            </div>
                        </div>

                        <div id="pos-product-grid" class="product-grid"></div>
                    </div>

                    <!-- KOLOM KANAN: KERANJANG & PEMBAYARAN -->
                    <div class="pos-cart-panel">
                        <div class="cart-header">
                            <div class="cart-title-group">
                                <span class="material-symbols-rounded">shopping_bag</span>
                                <h2>Keranjang Belanja</h2>
                            </div>
                            <button id="btn-clear-cart" class="btn-text-danger" title="Kosongkan keranjang">
                                <span class="material-symbols-rounded icon-xs">delete_sweep</span>
                                <span>Kosongkan</span>
                            </button>
                        </div>

                        <div id="cart-items-container" class="cart-items">
                            <div class="empty-cart">
                                <span class="material-symbols-rounded empty-icon">shopping_cart</span>
                                <p>Belum ada produk dipilih</p>
                                <small>Klik kartu produk di sebelah kiri untuk memulai transaksi</small>
                            </div>
                        </div>

                        <div class="checkout-box">
                            <div class="summary-row">
                                <span>Total Item</span>
                                <strong id="cart-total-qty">0 pcs</strong>
                            </div>
                            <div class="summary-row total-highlight">
                                <span>Total Tagihan</span>
                                <strong id="cart-total-amount">Rp 0</strong>
                            </div>

                            <div class="payment-section">
                                <label>Metode Pembayaran</label>
                                <div class="payment-methods">
                                    <button type="button" class="pay-method-btn active" data-method="Tunai">
                                        <span class="material-symbols-rounded icon-sm">payments</span>
                                        <span>Tunai</span>
                                    </button>
                                    <button type="button" class="pay-method-btn" data-method="QRIS">
                                        <span class="material-symbols-rounded icon-sm">qr_code_scanner</span>
                                        <span>QRIS</span>
                                    </button>
                                    <button type="button" class="pay-method-btn" data-method="Kartu Debit">
                                        <span class="material-symbols-rounded icon-sm">credit_card</span>
                                        <span>Debit</span>
                                    </button>
                                </div>

                                <!-- Input Khusus Tunai -->
                                <div id="cash-payment-fields" class="cash-fields">
                                    <label for="amount-paid">Nominal Pembayaran (Rp)</label>
                                    <input type="number" id="amount-paid" placeholder="0" min="0" step="500">
                                    
                                    <div class="quick-cash" id="quick-cash-buttons">
                                        <button type="button" class="quick-btn" data-cash="exact">Uang Pas</button>
                                        <button type="button" class="quick-btn" data-cash="20000">20rb</button>
                                        <button type="button" class="quick-btn" data-cash="50000">50rb</button>
                                        <button type="button" class="quick-btn" data-cash="100000">100rb</button>
                                    </div>

                                    <div class="change-display">
                                        <span>Kembalian:</span>
                                        <strong id="change-amount-display">Rp 0</strong>
                                    </div>
                                </div>

                                <!-- Info Khusus Non-Tunai -->
                                <div id="noncash-payment-info" class="noncash-info hidden">
                                    <span class="material-symbols-rounded">verified</span>
                                    <p>Pembayaran <strong><span id="selected-noncash-label">QRIS</span></strong> akan dicatat sesuai total tagihan setelah konfirmasi pelanggan.</p>
                                </div>
                            </div>

                            <button id="btn-process-checkout" class="btn btn-primary btn-lg btn-block" disabled>
                                <span class="material-symbols-rounded">receipt_long</span>
                                <span>Proses & Terbitkan Struk</span>
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- VIEW 2: KELOLA DATA PRODUK & STOK -->
            <section id="products-view" class="view-section hidden">
                <header class="section-header">
                    <div>
                        <h1>Manajemen Produk & Stok</h1>
                        <p>Kelola katalog barang dagangan dan pantau ketersediaan persediaan toko</p>
                    </div>
                    <button id="btn-open-product-modal" class="btn btn-primary">
                        <span class="material-symbols-rounded">add_circle</span>
                        <span>Tambah Produk Baru</span>
                    </button>
                </header>

                <div class="card-panel">
                    <div class="table-toolbar">
                        <div class="search-box input-sm">
                            <span class="material-symbols-rounded">search</span>
                            <input type="text" id="manage-product-search" placeholder="Filter nama produk...">
                        </div>
                        <span class="stock-legend">
                            <span class="dot dot-low"></span> Stok Menipis (&le; 5)
                        </span>
                    </div>

                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Nama Produk</th>
                                    <th>Kategori</th>
                                    <th>Harga Jual</th>
                                    <th>Stok Tersedia</th>
                                    <th style="text-align:center;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="manage-products-tbody"></tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- VIEW 3: LAPORAN PENJUALAN -->
            <section id="reports-view" class="view-section hidden">
                <header class="section-header">
                    <div>
                        <h1>Laporan & Riwayat Penjualan</h1>
                        <p>Analisis performa penjualan berdasarkan periode transaksi</p>
                    </div>
                    <div class="date-filter-group">
                        <input type="date" id="report-start-date">
                        <span>s/d</span>
                        <input type="date" id="report-end-date">
                        <button id="btn-filter-report" class="btn btn-primary">
                            <span class="material-symbols-rounded">filter_alt</span>
                            <span>Tampilkan</span>
                        </button>
                    </div>
                </header>

                <!-- KPI CARDS -->
                <div class="kpi-grid">
                    <div class="kpi-card">
                        <div class="kpi-icon-box indigo">
                            <span class="material-symbols-rounded">payments</span>
                        </div>
                        <div>
                            <span class="kpi-label">Total Pendapatan</span>
                            <h3 id="kpi-revenue">Rp 0</h3>
                        </div>
                    </div>
                    <div class="kpi-card">
                        <div class="kpi-icon-box emerald">
                            <span class="material-symbols-rounded">receipt_long</span>
                        </div>
                        <div>
                            <span class="kpi-label">Jumlah Transaksi</span>
                            <h3 id="kpi-transactions">0</h3>
                        </div>
                    </div>
                    <div class="kpi-card">
                        <div class="kpi-icon-box amber">
                            <span class="material-symbols-rounded">shopping_basket</span>
                        </div>
                        <div>
                            <span class="kpi-label">Total Produk Terjual</span>
                            <h3 id="kpi-items">0 pcs</h3>
                        </div>
                    </div>
                </div>

                <div class="report-split">
                    <!-- RIWAYAT TRANSAKSI -->
                    <div class="card-panel">
                        <h3>Riwayat Transaksi</h3>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>ID Trx</th>
                                        <th>Waktu</th>
                                        <th>Kasir</th>
                                        <th>Metode</th>
                                        <th>Total</th>
                                        <th>Struk</th>
                                    </tr>
                                </thead>
                                <tbody id="report-transactions-tbody"></tbody>
                            </table>
                        </div>
                    </div>

                    <!-- PRODUK TERLARIS -->
                    <div class="card-panel">
                        <h3>Top 5 Produk Terlaris</h3>
                        <div id="top-products-list" class="top-products-list"></div>
                    </div>
                </div>
            </section>

        </main>
    </div>

    <!-- MODAL TAMBAH / EDIT PRODUK -->
    <div id="product-modal" class="modal-backdrop hidden">
        <div class="modal-box">
            <div class="modal-header">
                <h3 id="product-modal-title">Tambah Produk Baru</h3>
                <button class="modal-close" onclick="closeProductModal()">
                    <span class="material-symbols-rounded">close</span>
                </button>
            </div>
            <form id="product-form">
                <input type="hidden" id="prod-id">
                <div class="form-group">
                    <label for="prod-name">Nama Produk</label>
                    <input type="text" id="prod-name" required placeholder="Contoh: Es Kopi Susu">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="prod-category">Kategori</label>
                        <select id="prod-category" required>
                            <option value="Makanan">Makanan</option>
                            <option value="Minuman">Minuman</option>
                            <option value="Snack">Snack</option>
                            <option value="Sembako">Sembako</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="prod-price">Harga Jual (Rp)</label>
                        <input type="number" id="prod-price" required min="100" step="100" placeholder="15000">
                    </div>
                </div>
                <div class="form-group">
                    <label for="prod-stock">Stok Awal / Tersedia</label>
                    <input type="number" id="prod-stock" required min="0" placeholder="25">
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeProductModal()">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <span class="material-symbols-rounded">save</span>
                        <span>Simpan Produk</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL STRUK TRANSAKSI -->
    <div id="receipt-modal" class="modal-backdrop hidden">
        <div class="modal-box receipt-modal-box">
            <div class="receipt-paper" id="receipt-printable">
                <div class="receipt-header">
                    <h2>KASIRA POS</h2>
                    <p>Solusi Kasir Digital UMKM</p>
                    <small>================================</small>
                </div>
                <div class="receipt-meta" id="receipt-meta"></div>
                <div class="receipt-divider">--------------------------------</div>
                <div class="receipt-items" id="receipt-items"></div>
                <div class="receipt-divider">--------------------------------</div>
                <div class="receipt-totals" id="receipt-totals"></div>
                <div class="receipt-footer">
                    <small>================================</small>
                    <p>Terima kasih atas kunjungan Anda!</p>
                    <small>Barang yang sudah dibeli tidak dapat ditukar</small>
                </div>
            </div>
            <div class="modal-actions no-print">
                <button type="button" class="btn btn-secondary" onclick="closeReceiptModal()">Tutup</button>
                <button type="button" class="btn btn-primary" onclick="window.print()">
                    <span class="material-symbols-rounded">print</span>
                    <span>Cetak Struk</span>
                </button>
            </div>
        </div>
    </div>

    <script src="app.js"></script>
</body>
</html>