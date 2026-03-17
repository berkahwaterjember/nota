<?php

declare(strict_types=1);

$dbFile = __DIR__ . '/database.sqlite';
$db = new PDO('sqlite:' . $dbFile);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);


$uploadDir = __DIR__ . '/uploads';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0775, true);
}

$db->exec(
    'CREATE TABLE IF NOT EXISTS payments (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        customer_name TEXT NOT NULL,
        amount REAL NOT NULL,
        payment_method TEXT NOT NULL,
        paid_at TEXT NOT NULL,
        receipt_photo TEXT NOT NULL,
        note TEXT,
        created_at TEXT NOT NULL
    )'
);

$errors = [];
$successMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customerName = trim((string) ($_POST['customer_name'] ?? ''));
    $amount = (float) ($_POST['amount'] ?? 0);
    $paymentMethod = trim((string) ($_POST['payment_method'] ?? ''));
    $paidAt = trim((string) ($_POST['paid_at'] ?? ''));
    $note = trim((string) ($_POST['note'] ?? ''));

    if ($customerName === '') {
        $errors[] = 'Nama pelanggan wajib diisi.';
    }

    if ($amount <= 0) {
        $errors[] = 'Nominal pembayaran harus lebih dari 0.';
    }

    $allowedMethods = ['Transfer Bank', 'QRIS', 'Tunai', 'E-Wallet'];
    if (!in_array($paymentMethod, $allowedMethods, true)) {
        $errors[] = 'Metode pembayaran tidak valid.';
    }

    if ($paidAt === '') {
        $errors[] = 'Tanggal pembayaran wajib diisi.';
    }

    if (!isset($_FILES['receipt_photo']) || (int) $_FILES['receipt_photo']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Foto nota wajib diunggah.';
    }

    $receiptFileName = '';

    if (!$errors) {
        $receiptFile = $_FILES['receipt_photo'];
        $tmpPath = $receiptFile['tmp_name'];
        $mimeType = mime_content_type($tmpPath);
        $allowedMime = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

        if (!array_key_exists($mimeType, $allowedMime)) {
            $errors[] = 'Format foto nota harus JPG, PNG, atau WEBP.';
        } else {
            $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '-', strtolower($customerName));
            $safeName = trim((string) $safeName, '-');
            $safeName = $safeName === '' ? 'pelanggan' : $safeName;

            $receiptFileName = sprintf('%s-%s.%s', $safeName, date('YmdHis'), $allowedMime[$mimeType]);
            $destination = $uploadDir . '/' . $receiptFileName;

            if (!move_uploaded_file($tmpPath, $destination)) {
                $errors[] = 'Gagal menyimpan foto nota.';
            }
        }
    }

    if (!$errors) {
        $stmt = $db->prepare(
            'INSERT INTO payments (customer_name, amount, payment_method, paid_at, receipt_photo, note, created_at)
             VALUES (:customer_name, :amount, :payment_method, :paid_at, :receipt_photo, :note, :created_at)'
        );

        $stmt->execute([
            ':customer_name' => $customerName,
            ':amount' => $amount,
            ':payment_method' => $paymentMethod,
            ':paid_at' => $paidAt,
            ':receipt_photo' => $receiptFileName,
            ':note' => $note,
            ':created_at' => date('Y-m-d H:i:s'),
        ]);

        $successMessage = 'Pembayaran berhasil disimpan.';
    }
}

$payments = $db->query('SELECT * FROM payments ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aplikasi Pembayaran Nota</title>
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f6fb;
            color: #1b1f29;
        }
        .container {
            max-width: 980px;
            margin: 24px auto;
            padding: 16px;
        }
        .card {
            background: #fff;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 8px 20px rgba(18, 38, 63, 0.08);
            margin-bottom: 20px;
        }
        h1 {
            margin-top: 0;
            font-size: 1.6rem;
        }
        .grid {
            display: grid;
            gap: 12px;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
        }
        label {
            display: block;
            font-size: 0.9rem;
            margin-bottom: 4px;
        }
        input, select, textarea, button {
            width: 100%;
            padding: 10px;
            border: 1px solid #ced5e3;
            border-radius: 8px;
            font-size: 0.95rem;
            box-sizing: border-box;
        }
        textarea { min-height: 80px; }
        button {
            background: #2d67f8;
            color: #fff;
            border: none;
            cursor: pointer;
            margin-top: 8px;
        }
        .message {
            padding: 10px 12px;
            border-radius: 8px;
            margin-bottom: 12px;
        }
        .success { background: #e8f8ee; color: #1f8a4c; }
        .error { background: #fdeaea; color: #c53030; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
            font-size: 0.9rem;
        }
        th, td {
            border-bottom: 1px solid #e9edf4;
            padding: 10px;
            text-align: left;
            vertical-align: top;
        }
        th { background: #f8f9fd; }
        .receipt img {
            width: 90px;
            height: 90px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #d9dfeb;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <h1>Input Pembayaran + Upload Foto Nota</h1>

            <?php if ($successMessage !== ''): ?>
                <div class="message success"><?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <?php if ($errors): ?>
                <div class="message error">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <div class="grid">
                    <div>
                        <label for="customer_name">Nama Pelanggan</label>
                        <input id="customer_name" name="customer_name" required>
                    </div>
                    <div>
                        <label for="amount">Nominal (Rp)</label>
                        <input id="amount" name="amount" type="number" min="1" step="500" required>
                    </div>
                    <div>
                        <label for="payment_method">Metode Pembayaran</label>
                        <select id="payment_method" name="payment_method" required>
                            <option value="">Pilih metode</option>
                            <option>Transfer Bank</option>
                            <option>QRIS</option>
                            <option>Tunai</option>
                            <option>E-Wallet</option>
                        </select>
                    </div>
                    <div>
                        <label for="paid_at">Tanggal Bayar</label>
                        <input id="paid_at" name="paid_at" type="date" required>
                    </div>
                    <div>
                        <label for="receipt_photo">Foto Nota</label>
                        <input id="receipt_photo" name="receipt_photo" type="file" accept="image/*" required>
                    </div>
                    <div>
                        <label for="note">Catatan</label>
                        <textarea id="note" name="note" placeholder="Opsional"></textarea>
                    </div>
                </div>
                <button type="submit">Simpan Pembayaran</button>
            </form>
        </div>

        <div class="card">
            <h1>Riwayat Pembayaran</h1>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Pelanggan</th>
                        <th>Nominal</th>
                        <th>Metode</th>
                        <th>Tanggal Bayar</th>
                        <th>Catatan</th>
                        <th>Foto Nota</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$payments): ?>
                        <tr>
                            <td colspan="7">Belum ada data pembayaran.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($payments as $payment): ?>
                            <tr>
                                <td><?= (int) $payment['id'] ?></td>
                                <td><?= htmlspecialchars($payment['customer_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>Rp <?= number_format((float) $payment['amount'], 0, ',', '.') ?></td>
                                <td><?= htmlspecialchars($payment['payment_method'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($payment['paid_at'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string) $payment['note'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="receipt">
                                    <a href="uploads/<?= rawurlencode($payment['receipt_photo']) ?>" target="_blank" rel="noopener noreferrer">
                                        <img src="uploads/<?= rawurlencode($payment['receipt_photo']) ?>" alt="Nota <?= htmlspecialchars($payment['customer_name'], ENT_QUOTES, 'UTF-8') ?>">
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
