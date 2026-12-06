// STATE APLIKASI
let currentUser = null;
let productsCache = [];
let cart = [];
let selectedCategory = 'Semua';
let selectedPaymentMethod = 'Tunai';

// FORMATTER RUPIAH
const formatRp = (num) => {
    return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
};

// NOTIFIKASI TOAST
function showToast(message, type = 'success') {
    const container = document.getElementById('toast-container');
    if (!container) return;
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.textContent = message;
    container.appendChild(toast);
    setTimeout(() => toast.remove(), 3500);
}

// HELPER FETCH API
async function apiCall(action, method = 'GET', body = null) {
    const options = {
        method,
        headers: { 'Content-Type': 'application/json' }
    };
    if (body) {
        options.body = JSON.stringify(body);
    }

    const response = await fetch(`api.php?action=${action}`, options);
    const textResponse = await response.text();

    let data;
    try {
        data = JSON.parse(textResponse);
    } catch (e) {
        throw new Error('Respons server bukan JSON valid. Cek konfigurasi PHP/MySQL.');
    }

    if (!response.ok) {
        throw new Error(data.message || 'Terjadi kesalahan pada server.');
    }
    return data;
}

// INISIALISASI SAAT HALAMAN DIMUAT
document.addEventListener('DOMContentLoaded', async () => {
    startClock();
    setupDefaultReportDates();
    bindEvents();

    try {
        const res = await apiCall('check_session');
        if (res.status === 'authenticated') {
            enterApp(res.user);
        }
    } catch (err) {
        console.warn('Sesi belum aktif:', err.message);
    }
});

function startClock() {
    const clockEl = document.getElementById('live-clock');
    if (!clockEl) return;
    const update = () => {
        const now = new Date();
        clockEl.textContent = now.toLocaleDateString('id-ID', {
            weekday: 'short',
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        });
    };
    update();
    setInterval(update, 1000);
}

function setupDefaultReportDates() {
    const startEl = document.getElementById('report-start-date');
    const endEl = document.getElementById('report-end-date');
    if (!startEl || !endEl) return;

    const today = new Date().toISOString().split('T')[0];
    const firstDay = today.slice(0, 8) + '01';
    startEl.value = firstDay;
    endEl.value = today;
}

function fillLogin(u, p) {
    document.getElementById('username').value = u;
    document.getElementById('password').value = p;
}

function enterApp(user) {
    currentUser = user;
    document.getElementById('login-screen').classList.add('hidden');
    document.getElementById('app-shell').classList.remove('hidden');

    document.getElementById('user-display-name').textContent = user.name;
    document.getElementById('user-display-role').textContent = user.role;
    document.getElementById('user-avatar').textContent = user.name.charAt(0).toUpperCase();

    loadProducts();
}

// BINDING EVENT LISTENER
function bindEvents() {
    // Login Form
    const loginForm = document.getElementById('login-form');
    if (loginForm) {
        loginForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const btnLogin = document.getElementById('btn-login');
            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value;

            btnLogin.disabled = true;

            try {
                const res = await apiCall('login', 'POST', { username, password });
                showToast(`Selamat datang, ${res.user.name}!`);
                enterApp(res.user);
            } catch (err) {
                showToast(err.message, 'error');
            } finally {
                btnLogin.disabled = false;
            }
        });
    }

    // Logout
    document.getElementById('btn-logout').addEventListener('click', async () => {
        await apiCall('logout', 'POST');
        location.reload();
    });

    // Navigasi Sidebar
    document.querySelectorAll('.nav-item').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.nav-item').forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');

            const target = btn.dataset.view;
            document.querySelectorAll('.view-section').forEach((sec) => sec.classList.add('hidden'));
            document.getElementById(target).classList.remove('hidden');

            if (target === 'pos-view' || target === 'products-view') loadProducts();
            if (target === 'reports-view') loadReports();
        });
    });

    // Pencarian & Filter Kategori di POS
    document.getElementById('pos-search').addEventListener('input', () => renderPosCatalog());
    document.querySelectorAll('.cat-chip').forEach((chip) => {
        chip.addEventListener('click', () => {
            document.querySelectorAll('.cat-chip').forEach((c) => c.classList.remove('active'));
            chip.classList.add('active');
            selectedCategory = chip.dataset.cat;
            renderPosCatalog();
        });
    });

    // Kosongkan Keranjang
    document.getElementById('btn-clear-cart').addEventListener('click', () => {
        cart = [];
        renderCart();
    });

    // Pilih Metode Pembayaran
    document.querySelectorAll('.pay-method-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.pay-method-btn').forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');
            selectedPaymentMethod = btn.dataset.method;

            const cashFields = document.getElementById('cash-payment-fields');
            const nonCashInfo = document.getElementById('noncash-payment-info');

            if (selectedPaymentMethod === 'Tunai') {
                cashFields.classList.remove('hidden');
                nonCashInfo.classList.add('hidden');
            } else {
                cashFields.classList.add('hidden');
                nonCashInfo.classList.remove('hidden');
                document.getElementById('selected-noncash-label').textContent = selectedPaymentMethod;
            }
            validateCheckoutState();
        });
    });

    // Input Nominal Tunai & Quick Cash
    document.getElementById('amount-paid').addEventListener('input', validateCheckoutState);
    document.querySelectorAll('.quick-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const total = getCartTotal();
            const val = btn.dataset.cash === 'exact' ? total : Number(btn.dataset.cash);
            document.getElementById('amount-paid').value = val;
            validateCheckoutState();
        });
    });

    // Proses Checkout
    document.getElementById('btn-process-checkout').addEventListener('click', processCheckout);

    // Manajemen Produk & Stok
    document.getElementById('manage-product-search').addEventListener('input', renderManageProductsTable);
    document.getElementById('btn-open-product-modal').addEventListener('click', () => openProductModal());
    document.getElementById('product-form').addEventListener('submit', saveProductForm);

    // Filter Laporan
    document.getElementById('btn-filter-report').addEventListener('click', loadReports);
}

// LOAD DATA PRODUK DARI DATABASE
async function loadProducts() {
    try {
        const res = await apiCall('get_products');
        productsCache = res.data;
        renderPosCatalog();
        renderManageProductsTable();
    } catch (err) {
        showToast(err.message, 'error');
    }
}

// RENDER KATALOG POS
function renderPosCatalog() {
    const grid = document.getElementById('pos-product-grid');
    const keyword = document.getElementById('pos-search').value.toLowerCase();

    const filtered = productsCache.filter((p) => {
        const matchSearch = p.product_name.toLowerCase().includes(keyword) || String(p.product_id).includes(keyword);
        const matchCat = selectedCategory === 'Semua' || p.category === selectedCategory;
        return matchSearch && matchCat;
    });

    if (filtered.length === 0) {
        grid.innerHTML = `<p style="color:var(--text-muted); grid-column:1/-1;">Produk tidak ditemukan.</p>`;
        return;
    }

    grid.innerHTML = filtered.map((p) => {
        const stockNum = Number(p.stock);
        const isOut = stockNum <= 0;
        const stockClass = isOut ? 'empty' : (stockNum <= 5 ? 'low' : '');
        const stockLabel = isOut ? 'Habis' : `Stok: ${stockNum}`;

        return `
            <div class="product-card ${isOut ? 'out-of-stock' : ''}" onclick="${isOut ? '' : `addToCart(${p.product_id})`}">
                <div>
                    <span class="prod-cat-tag">${p.category}</span>
                    <h4>${p.product_name}</h4>
                </div>
                <div class="prod-card-footer">
                    <span class="prod-price">${formatRp(p.price)}</span>
                    <span class="prod-stock ${stockClass}">${stockLabel}</span>
                </div>
            </div>
        `;
    }).join('');
}

// KERANJANG BELANJA DIGITAL
function addToCart(productId) {
    const product = productsCache.find((p) => Number(p.product_id) === Number(productId));
    if (!product) return;

    const existing = cart.find((item) => Number(item.product_id) === Number(product.product_id));
    if (existing) {
        if (existing.quantity + 1 > Number(product.stock)) {
            showToast(`Stok ${product.product_name} hanya tersisa ${product.stock}!`, 'error');
            return;
        }
        existing.quantity += 1;
    } else {
        cart.push({
            product_id: product.product_id,
            product_name: product.product_name,
            price: Number(product.price),
            max_stock: Number(product.stock),
            quantity: 1
        });
    }
    renderCart();
}

function updateCartQty(productId, delta) {
    const index = cart.findIndex((item) => Number(item.product_id) === Number(productId));
    if (index === -1) return;

    const item = cart[index];
    const newQty = item.quantity + delta;

    if (newQty <= 0) {
        cart.splice(index, 1);
    } else if (newQty > item.max_stock) {
        showToast(`Melebihi stok tersedia (${item.max_stock})`, 'error');
        return;
    } else {
        item.quantity = newQty;
    }
    renderCart();
}

function getCartTotal() {
    return cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
}

function renderCart() {
    const container = document.getElementById('cart-items-container');
    const totalQtyEl = document.getElementById('cart-total-qty');
    const totalAmountEl = document.getElementById('cart-total-amount');

    if (cart.length === 0) {
        container.innerHTML = `
            <div class="empty-cart">
                <span class="material-symbols-rounded empty-icon">shopping_cart</span>
                <p>Belum ada produk dipilih</p>
                <small>Klik kartu produk di sebelah kiri untuk memulai transaksi</small>
            </div>
        `;
        totalQtyEl.textContent = '0 pcs';
        totalAmountEl.textContent = 'Rp 0';
        validateCheckoutState();
        return;
    }

    const totalQty = cart.reduce((sum, i) => sum + i.quantity, 0);
    const totalAmount = getCartTotal();

    totalQtyEl.textContent = `${totalQty} pcs`;
    totalAmountEl.textContent = formatRp(totalAmount);

    container.innerHTML = cart.map((item) => `
        <div class="cart-item-row">
            <div class="cart-item-info">
                <strong>${item.product_name}</strong>
                <small>${formatRp(item.price)} x ${item.quantity} = <b>${formatRp(item.price * item.quantity)}</b></small>
            </div>
            <div class="qty-controls">
                <button class="qty-btn" onclick="updateCartQty(${item.product_id}, -1)">
                    <span class="material-symbols-rounded icon-xs">remove</span>
                </button>
                <span>${item.quantity}</span>
                <button class="qty-btn" onclick="updateCartQty(${item.product_id}, 1)">
                    <span class="material-symbols-rounded icon-xs">add</span>
                </button>
            </div>
        </div>
    `).join('');

    validateCheckoutState();
}

// VALIDASI PEMBAYARAN SEBELUM CHECKOUT
function validateCheckoutState() {
    const btnCheckout = document.getElementById('btn-process-checkout');
    const changeDisplay = document.getElementById('change-amount-display');
    const total = getCartTotal();

    if (cart.length === 0 || total <= 0) {
        btnCheckout.disabled = true;
        changeDisplay.textContent = 'Rp 0';
        return;
    }

    if (selectedPaymentMethod === 'Tunai') {
        const paid = Number(document.getElementById('amount-paid').value || 0);
        const change = paid - total;

        if (paid >= total) {
            changeDisplay.textContent = formatRp(change);
            btnCheckout.disabled = false;
        } else {
            changeDisplay.textContent = 'Nominal kurang';
            btnCheckout.disabled = true;
        }
    } else {
        btnCheckout.disabled = false;
    }
}

// EKSEKUSI TRANSAKSI KE BACKEND
async function processCheckout() {
    const btn = document.getElementById('btn-process-checkout');
    btn.disabled = true;

    const amountPaid = selectedPaymentMethod === 'Tunai'
        ? Number(document.getElementById('amount-paid').value || 0)
        : getCartTotal();

    try {
        const res = await apiCall('checkout', 'POST', {
            cart: cart.map((i) => ({ product_id: i.product_id, quantity: i.quantity })),
            payment_method: selectedPaymentMethod,
            amount_paid: amountPaid
        });

        showToast(res.message, 'success');
        cart = [];
        document.getElementById('amount-paid').value = '';
        renderCart();
        await loadProducts();
        showReceiptModal(res.receipt);
    } catch (err) {
        showToast(err.message, 'error');
    } finally {
        validateCheckoutState();
    }
}

// TAMPILKAN STRUK PEMBAYARAN
function showReceiptModal(receipt) {
    document.getElementById('receipt-meta').innerHTML = `
        <div>No. Struk : #TRX-${String(receipt.transaction_id).padStart(5, '0')}</div>
        <div>Waktu     : ${receipt.transaction_date}</div>
        <div>Kasir     : ${receipt.kasir_name}</div>
        <div>Metode    : ${receipt.payment_method}</div>
    `;

    document.getElementById('receipt-items').innerHTML = receipt.items.map((item) => `
        <div style="margin-bottom:6px;">
            <div>${item.product_name}</div>
            <div class="receipt-line">
                <span>${item.quantity} x ${formatRp(item.unit_price)}</span>
                <span>${formatRp(item.subtotal)}</span>
            </div>
        </div>
    `).join('');

    document.getElementById('receipt-totals').innerHTML = `
        <div class="receipt-line"><strong>TOTAL TAGIHAN</strong><strong>${formatRp(receipt.total_amount)}</strong></div>
        <div class="receipt-line"><span>DIBAYAR</span><span>${formatRp(receipt.amount_paid)}</span></div>
        <div class="receipt-line"><span>KEMBALIAN</span><span>${formatRp(receipt.change_amount)}</span></div>
    `;

    document.getElementById('receipt-modal').classList.remove('hidden');
}

function closeReceiptModal() {
    document.getElementById('receipt-modal').classList.add('hidden');
}

// MANAJEMEN DATA PRODUK & STOK (CRUD DENGAN TOMBOL IKON KOMPAK)
function renderManageProductsTable() {
    const tbody = document.getElementById('manage-products-tbody');
    const keyword = document.getElementById('manage-product-search').value.toLowerCase();

    const filtered = productsCache.filter((p) => p.product_name.toLowerCase().includes(keyword));

    tbody.innerHTML = filtered.map((p) => {
        const stock = Number(p.stock);
        let badgeClass = 'ok';
        if (stock === 0) badgeClass = 'zero';
        else if (stock <= 5) badgeClass = 'low';

        return `
            <tr>
                <td><strong>#PRD-${p.product_id}</strong></td>
                <td>${p.product_name}</td>
                <td>${p.category}</td>
                <td>${formatRp(p.price)}</td>
                <td><span class="badge-stock ${badgeClass}">${stock} pcs</span></td>
                <td>
                    <div class="action-btns">
                        <button type="button" class="icon-action-btn add-stock" title="Tambah Stok" onclick="quickRestock(${p.product_id}, ${stock})">
                            <span class="material-symbols-rounded">add</span>
                        </button>
                        <button type="button" class="icon-action-btn edit-prod" title="Edit Produk" onclick="editProduct(${p.product_id})">
                            <span class="material-symbols-rounded">edit</span>
                        </button>
                        <button type="button" class="icon-action-btn del-prod" title="Hapus Produk" onclick="deleteProduct(${p.product_id}, '${p.product_name.replace(/'/g, "\\'")}')">
                            <span class="material-symbols-rounded">delete</span>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }).join('');
}

function openProductModal(product = null) {
    document.getElementById('product-modal').classList.remove('hidden');
    if (product) {
        document.getElementById('product-modal-title').textContent = 'Edit Data Produk';
        document.getElementById('prod-id').value = product.product_id;
        document.getElementById('prod-name').value = product.product_name;
        document.getElementById('prod-category').value = product.category;
        document.getElementById('prod-price').value = product.price;
        document.getElementById('prod-stock').value = product.stock;
    } else {
        document.getElementById('product-modal-title').textContent = 'Tambah Produk Baru';
        document.getElementById('product-form').reset();
        document.getElementById('prod-id').value = '';
    }
}

function closeProductModal() {
    document.getElementById('product-modal').classList.add('hidden');
}

function editProduct(id) {
    const prod = productsCache.find((p) => Number(p.product_id) === Number(id));
    if (prod) openProductModal(prod);
}

async function saveProductForm(e) {
    e.preventDefault();
    const payload = {
        product_id: document.getElementById('prod-id').value || null,
        product_name: document.getElementById('prod-name').value,
        category: document.getElementById('prod-category').value,
        price: document.getElementById('prod-price').value,
        stock: document.getElementById('prod-stock').value
    };

    try {
        const res = await apiCall('save_product', 'POST', payload);
        showToast(res.message);
        closeProductModal();
        loadProducts();
    } catch (err) {
        showToast(err.message, 'error');
    }
}

async function quickRestock(id, currentStock) {
    const add = prompt(`Stok saat ini: ${currentStock} pcs.\nMasukkan jumlah penambahan stok:`, '10');
    if (add === null) return;
    const addNum = parseInt(add, 10);
    if (isNaN(addNum) || addNum < 0) {
        showToast('Jumlah stok tidak valid.', 'error');
        return;
    }
    try {
        const res = await apiCall('update_stock', 'POST', { product_id: id, stock: currentStock + addNum });
        showToast(res.message);
        loadProducts();
    } catch (err) {
        showToast(err.message, 'error');
    }
}

async function deleteProduct(id, name) {
    if (!confirm(`Yakin ingin menghapus produk "${name}"?`)) return;
    try {
        const res = await apiCall('delete_product', 'POST', { product_id: id });
        showToast(res.message);
        loadProducts();
    } catch (err) {
        showToast(err.message, 'error');
    }
}

// LAPORAN PENJUALAN
async function loadReports() {
    const start = document.getElementById('report-start-date').value;
    const end = document.getElementById('report-end-date').value;

    try {
        const res = await apiCall(`get_reports&start_date=${start}&end_date=${end}`);

        document.getElementById('kpi-revenue').textContent = formatRp(res.summary.total_revenue);
        document.getElementById('kpi-transactions').textContent = res.summary.total_transactions;
        document.getElementById('kpi-items').textContent = `${res.summary.total_items} pcs`;

        const tbody = document.getElementById('report-transactions-tbody');
        if (res.transactions.length === 0) {
            tbody.innerHTML = `<tr><td colspan="6" style="text-align:center;color:var(--text-muted);">Belum ada transaksi pada periode ini.</td></tr>`;
        } else {
            tbody.innerHTML = res.transactions.map((t) => `
                <tr>
                    <td><strong>#TRX-${String(t.transaction_id).padStart(5, '0')}</strong></td>
                    <td>${t.transaction_date}</td>
                    <td>${t.kasir_name}</td>
                    <td>${t.payment_method}</td>
                    <td><strong>${formatRp(t.total_amount)}</strong></td>
                    <td>
                        <button class="btn btn-secondary btn-xs" onclick="viewPastReceipt(${t.transaction_id})">
                            <span class="material-symbols-rounded icon-xs">receipt</span>
                            <span>Struk</span>
                        </button>
                    </td>
                </tr>
            `).join('');
        }

        const topList = document.getElementById('top-products-list');
        if (res.top_products.length === 0) {
            topList.innerHTML = `<p style="color:var(--text-muted); font-size:0.9rem;">Belum ada data penjualan produk.</p>`;
        } else {
            topList.innerHTML = res.top_products.map((tp, idx) => `
                <div class="top-item-row">
                    <div>
                        <strong>#${idx + 1} ${tp.product_name}</strong>
                        <div style="font-size:0.8rem; color:var(--text-muted);">${tp.qty_sold} terjual</div>
                    </div>
                    <strong>${formatRp(tp.revenue)}</strong>
                </div>
            `).join('');
        }
    } catch (err) {
        showToast(err.message, 'error');
    }
}

async function viewPastReceipt(transactionId) {
    try {
        const res = await apiCall(`get_receipt&transaction_id=${transactionId}`);
        showReceiptModal(res.receipt);
    } catch (err) {
        showToast(err.message, 'error');
    }
}