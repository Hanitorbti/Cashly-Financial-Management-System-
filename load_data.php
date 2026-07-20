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

// اگر فایل داده وجود ندارد، یک فایل جدید ایجاد کنید
if (!file_exists($dataFile)) {
    $defaultData = [
        'accounts' => [
            [
                'id' => 'acc-1',
                'name' => 'حساب اصلی',
                'type' => 'cash',
                'balance' => 0,
                'createdAt' => date('c')
            ]
        ],
        'transactions' => [],
        'categories' => [
            [
                'id' => 'cat-1',
                'name' => 'بدون دسته‌بندی'
            ]
        ],
        'settings' => [
            'defaultAccount' => 'acc-1',
            'theme' => 'system'
        ]
    ];
    
    file_put_contents($dataFile, json_encode($defaultData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

// خواندن داده‌ها از فایل
try {
    $data = file_get_contents($dataFile);
    $decodedData = json_decode($data, true);
    
    // اعتبارسنجی داده‌ها
    if ($decodedData === null || !isset($decodedData['accounts']) || !isset($decodedData['transactions']) || !isset($decodedData['categories']) || !isset($decodedData['settings'])) {
        // اگر فایل خراب است، با داده‌های پیش‌فرض جایگزین شود
        $defaultData = [
            'accounts' => [
                [
                    'id' => 'acc-1',
                    'name' => 'حساب اصلی',
                    'type' => 'cash',
                    'balance' => 0,
                    'createdAt' => date('c')
                ]
            ],
            'transactions' => [],
            'categories' => [
                [
                    'id' => 'cat-1',
                    'name' => 'بدون دسته‌بندی'
                ]
            ],
            'settings' => [
                'defaultAccount' => 'acc-1',
                'theme' => 'system'
            ]
        ];
        
        file_put_contents($dataFile, json_encode($defaultData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        echo json_encode($defaultData);
    } else {
        echo $data;
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'خطا در بارگذاری داده‌ها']);
}
?>