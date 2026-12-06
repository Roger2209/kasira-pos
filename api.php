<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

// Konfigurasi Koneksi Database MySQL
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'kasira_pos_db';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Gagal terhubung ke database kasira_pos_db. Pastikan file SQL sudah di-import: ' . $e->getMessage()
    ]);
    exit;
}

// Helper membaca JSON Request Body
$input = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $_GET['action'] ?? '';

function requireAuth() {
    if (!isset($_SESSION['kasir'])) {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Sesi berakhir. Silakan login kembali.']);
        exit;
    }
}

switch ($action) {
    // 1. USE CASE: MELAKUKAN LOGIN
    case 'login':
        $username = trim($input['username'] ?? '');
        $password = $input['password'] ?? '';

        $stmt = $pdo->prepare("SELECT * FROM KASIR WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        // Mendukung verifikasi BCRYPT maupun plain text jika user menambah akun manual di phpMyAdmin
        $isValidPassword = $user && (password_verify($password, $user['password']) || $password === $user['password']);

        if ($isValidPassword) {
            $role = ($user['username'] === 'owner') ? 'Owner' : 'Kasir';
            $_SESSION['kasir'] = [
                'kasir_id' => $user['kasir_id'],
                'name' => $user['name'],
                'username' => $user['username'],
                'phone' => $user['phone'],
                'role' => $role
            ];
            echo json_encode(['status' => 'success', 'user' => $_SESSION['kasir']]);
        } else {
            http_response_code(401);
            echo json_encode(['status' => 'error', 'message' => 'Username atau kata sandi salah!']);
        }
        break;

    case 'logout':
        session_destroy();
        echo json_encode(['status' => 'success']);
        break;

    case 'check_session':
        if (isset($_SESSION['kasir'])) {
            echo json_encode(['status' => 'authenticated', 'user' => $_SESSION['kasir']]);
        } else {
            echo json_encode(['status' => 'unauthenticated']);
        }
        break;

    // 2. USE CASE: MENCARI & MEMILIH PRODUK (READ)
    case 'get_products':
        requireAuth();
        $search = '%' . trim($_GET['search'] ?? '') . '%';
        $category = trim($_GET['category'] ?? '');

        if ($category !== '' && $category !== 'Semua') {
            $stmt = $pdo->prepare("SELECT * FROM PRODUCT WHERE (product_name LIKE ? OR product_id LIKE ?) AND category = ? ORDER BY product_id DESC");
            $stmt->execute([$search, $search, $category]);
        } else {
            $stmt = $pdo->prepare("SELECT * FROM PRODUCT WHERE product_name LIKE ? OR product_id LIKE ? ORDER BY product_id DESC");
            $stmt->execute([$search, $search]);
        }
        echo json_encode(['status' => 'success', 'data' => $stmt->fetchAll()]);
        break;

    // 3. USE CASE: MENGELOLA DATA PRODUK & STOK (CREATE, UPDATE, DELETE)
    case 'save_product':
        requireAuth();
        $id = $input['product_id'] ?? null;
        $name = trim($input['product_name'] ?? '');
        $category = trim($input['category'] ?? 'Umum');
        $price = floatval($input['price'] ?? 0);
        $stock = intval($input['stock'] ?? 0);

        if ($name === '' || $price <= 0 || $stock < 0) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Nama produk wajib diisi, harga > 0, dan stok tidak boleh negatif.']);
            exit;
        }

        if ($id) {
            $stmt = $pdo->prepare("UPDATE PRODUCT SET product_name = ?, category = ?, price = ?, stock = ? WHERE product_id = ?");
            $stmt->execute([$name, $category, $price, $stock, $id]);
            echo json_encode(['status' => 'success', 'message' => 'Data produk berhasil diperbarui.']);
        } else {
            $stmt = $pdo->prepare("INSERT INTO PRODUCT (product_name, category, price, stock) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $category, $price, $stock]);
            echo json_encode(['status' => 'success', 'message' => 'Produk baru berhasil ditambahkan.']);
        }
        break;

    case 'update_stock':
        requireAuth();
        $id = intval($input['product_id'] ?? 0);
        $stock = intval($input['stock'] ?? 0);
        if ($id <= 0 || $stock < 0) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Nilai stok tidak valid.']);
            exit;
        }
        $stmt = $pdo->prepare("UPDATE PRODUCT SET stock = ? WHERE product_id = ?");
        $stmt->execute([$stock, $id]);
        echo json_encode(['status' => 'success', 'message' => 'Stok produk berhasil diperbarui.']);
        break;

    case 'delete_product':
        requireAuth();
        $id = intval($input['product_id'] ?? 0);
        try {
            $stmt = $pdo->prepare("DELETE FROM PRODUCT WHERE product_id = ?");
            $stmt->execute([$id]);
            echo json_encode(['status' => 'success', 'message' => 'Produk berhasil dihapus.']);
        } catch (PDOException $e) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Produk tidak dapat dihapus karena sudah tercatat pada riwayat transaksi.']);
        }
        break;

    // 4. USE CASE: MEMPROSES TRANSAKSI PENJUALAN (ATOMIC TRANSACTION FLOW)
    case 'checkout':
        requireAuth();
        $cart = $input['cart'] ?? [];
        $payment_method = trim($input['payment_method'] ?? 'Tunai');
        $amount_paid = floatval($input['amount_paid'] ?? 0);
        $kasir_id = $_SESSION['kasir']['kasir_id'];

        if (empty($cart)) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Keranjang belanja masih kosong!']);
            exit;
        }

        try {
            $pdo->beginTransaction();

            $calculated_total = 0;
            $validated_items = [];

            foreach ($cart as $item) {
                $pid = intval($item['product_id']);
                $qty = intval($item['quantity']);

                $stmtProd = $pdo->prepare("SELECT * FROM PRODUCT WHERE product_id = ? FOR UPDATE");
                $stmtProd->execute([$pid]);
                $prod = $stmtProd->fetch();

                if (!$prod) {
                    throw new Exception("Produk dengan ID #$pid tidak ditemukan.");
                }
                if ($qty <= 0) {
                    throw new Exception("Kuantitas produk {$prod['product_name']} tidak valid.");
                }
                if ($prod['stock'] < $qty) {
                    throw new Exception("Stok '{$prod['product_name']}' tidak mencukupi (Sisa stok: {$prod['stock']}).");
                }

                $subtotal = $prod['price'] * $qty;
                $calculated_total += $subtotal;

                $validated_items[] = [
                    'product_id' => $pid,
                    'product_name' => $prod['product_name'],
                    'quantity' => $qty,
                    'unit_price' => $prod['price'],
                    'subtotal' => $subtotal
                ];
            }

            if ($payment_method === 'Tunai') {
                if ($amount_paid < $calculated_total) {
                    throw new Exception("Nominal pembayaran tunai kurang dari total tagihan (Rp " . number_format($calculated_total, 0, ',', '.') . ").");
                }
                $change_amount = $amount_paid - $calculated_total;
            } else {
                $amount_paid = $calculated_total;
                $change_amount = 0;
            }

            // Simpan TRANSACTION
            $stmtTrx = $pdo->prepare("INSERT INTO `TRANSACTION` (kasir_id, transaction_date, total_amount, payment_method) VALUES (?, NOW(), ?, ?)");
            $stmtTrx->execute([$kasir_id, $calculated_total, $payment_method]);
            $transaction_id = $pdo->lastInsertId();

            // Simpan TRANSACTION_DETAIL & Update Stok PRODUCT
            $stmtDetail = $pdo->prepare("INSERT INTO TRANSACTION_DETAIL (transaction_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)");
            $stmtStock = $pdo->prepare("UPDATE PRODUCT SET stock = stock - ? WHERE product_id = ?");

            foreach ($validated_items as $vItem) {
                $stmtDetail->execute([
                    $transaction_id,
                    $vItem['product_id'],
                    $vItem['quantity'],
                    $vItem['unit_price'],
                    $vItem['subtotal']
                ]);
                $stmtStock->execute([$vItem['quantity'], $vItem['product_id']]);
            }

            // Simpan PAYMENT
            $stmtPay = $pdo->prepare("INSERT INTO PAYMENT (transaction_id, payment_method, payment_date, amount_paid, change_amount) VALUES (?, ?, NOW(), ?, ?)");
            $stmtPay->execute([$transaction_id, $payment_method, $amount_paid, $change_amount]);

            $pdo->commit();

            echo json_encode([
                'status' => 'success',
                'message' => 'Transaksi berhasil diproses!',
                'receipt' => [
                    'transaction_id' => $transaction_id,
                    'kasir_name' => $_SESSION['kasir']['name'],
                    'transaction_date' => date('Y-m-d H:i:s'),
                    'payment_method' => $payment_method,
                    'total_amount' => $calculated_total,
                    'amount_paid' => $amount_paid,
                    'change_amount' => $change_amount,
                    'items' => $validated_items
                ]
            ]);

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
        break;

    // 5. USE CASE: MELIHAT LAPORAN PENJUALAN & CETAK ULANG STRUK
    case 'get_reports':
        requireAuth();
        $start = $_GET['start_date'] ?? date('Y-m-01');
        $end = $_GET['end_date'] ?? date('Y-m-d');

        $stmtSummary = $pdo->prepare("
            SELECT 
                COUNT(t.transaction_id) AS total_transactions,
                COALESCE(SUM(t.total_amount), 0) AS total_revenue
            FROM `TRANSACTION` t
            WHERE DATE(t.transaction_date) BETWEEN ? AND ?
        ");
        $stmtSummary->execute([$start, $end]);
        $summary = $stmtSummary->fetch();

        $stmtItemsSold = $pdo->prepare("
            SELECT COALESCE(SUM(td.quantity), 0) AS total_items
            FROM TRANSACTION_DETAIL td
            JOIN `TRANSACTION` t ON td.transaction_id = t.transaction_id
            WHERE DATE(t.transaction_date) BETWEEN ? AND ?
        ");
        $stmtItemsSold->execute([$start, $end]);
        $summary['total_items'] = $stmtItemsSold->fetchColumn();

        $stmtList = $pdo->prepare("
            SELECT 
                t.transaction_id,
                t.transaction_date,
                t.total_amount,
                t.payment_method,
                k.name AS kasir_name,
                p.amount_paid,
                p.change_amount
            FROM `TRANSACTION` t
            JOIN KASIR k ON t.kasir_id = k.kasir_id
            LEFT JOIN PAYMENT p ON t.transaction_id = p.transaction_id
            WHERE DATE(t.transaction_date) BETWEEN ? AND ?
            ORDER BY t.transaction_date DESC
        ");
        $stmtList->execute([$start, $end]);
        $transactions = $stmtList->fetchAll();

        $stmtTop = $pdo->prepare("
            SELECT 
                pr.product_name,
                pr.category,
                SUM(td.quantity) AS qty_sold,
                SUM(td.subtotal) AS revenue
            FROM TRANSACTION_DETAIL td
            JOIN PRODUCT pr ON td.product_id = pr.product_id
            JOIN `TRANSACTION` t ON td.transaction_id = t.transaction_id
            WHERE DATE(t.transaction_date) BETWEEN ? AND ?
            GROUP BY pr.product_id
            ORDER BY qty_sold DESC
            LIMIT 5
        ");
        $stmtTop->execute([$start, $end]);
        $top_products = $stmtTop->fetchAll();

        echo json_encode([
            'status' => 'success',
            'summary' => $summary,
            'transactions' => $transactions,
            'top_products' => $top_products
        ]);
        break;

    case 'get_receipt':
        requireAuth();
        $id = intval($_GET['transaction_id'] ?? 0);

        $stmt = $pdo->prepare("
            SELECT 
                t.transaction_id,
                t.transaction_date,
                t.total_amount,
                t.payment_method,
                k.name AS kasir_name,
                p.amount_paid,
                p.change_amount
            FROM `TRANSACTION` t
            JOIN KASIR k ON t.kasir_id = k.kasir_id
            LEFT JOIN PAYMENT p ON t.transaction_id = p.transaction_id
            WHERE t.transaction_id = ?
        ");
        $stmt->execute([$id]);
        $trx = $stmt->fetch();

        if (!$trx) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Transaksi tidak ditemukan.']);
            exit;
        }

        $stmtItems = $pdo->prepare("
            SELECT 
                td.quantity,
                td.unit_price,
                td.subtotal,
                pr.product_name
            FROM TRANSACTION_DETAIL td
            JOIN PRODUCT pr ON td.product_id = pr.product_id
            WHERE td.transaction_id = ?
        ");
        $stmtItems->execute([$id]);
        $trx['items'] = $stmtItems->fetchAll();

        echo json_encode(['status' => 'success', 'receipt' => $trx]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Endpoint API tidak valid.']);
        break;
}