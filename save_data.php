<?php
header('Content-Type: application/json');

// شروع session
session_start();

// بررسی احراز هویت
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'دسترسی غیرمجاز']);
    exit;
}

$userId = $_SESSION['user_id'];
$dataFile = __DIR__ . '/data/data_' . $userId . '.json';

try {
    $input = file_get_contents('php://input');
    $decoded = json_decode($input, true);

    if ($decoded === null) {
        echo json_encode(['success' => false, 'message' => 'داده‌های ارسالی نامعتبر است']);
        exit;
    }

    // اعتبارسنجی ساختار داده
    if (!isset($decoded['accounts']) || !isset($decoded['transactions']) || !isset($decoded['categories']) || !isset($decoded['settings'])) {
        echo json_encode(['success' => false, 'message' => 'ساختار داده نامعتبر است']);
        exit;
    }

    // ذخیره داده‌ها
    file_put_contents($dataFile, json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>