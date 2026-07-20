<?php
header('Content-Type: application/json');

// مسیر فایل کاربران (خارج از public_html)
$usersFile = dirname(__DIR__, 2) . '/fn_users.json';
$dataDir = __DIR__ . '/data/';

// ایجاد پوشه data اگر وجود ندارد
if (!file_exists($dataDir)) {
    mkdir($dataDir, 0755, true);
}

// ایجاد فایل کاربران اگر وجود ندارد
if (!file_exists($usersFile)) {
    file_put_contents($usersFile, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

// خواندن اطلاعات کاربران
$users = json_decode(file_get_contents($usersFile), true) ?? [];

// بررسی حملات Directory Traversal
function sanitizeInput($input) {
    return preg_replace('/[^a-zA-Z0-9_\-]/', '', $input);
}

// تابع تولید شناسه کاربری
function generateUserId() {
    return uniqid('user_', true);
}

// تابع هش کردن رمز عبور
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT);
}

// پردازش درخواست‌ها
$action = $_POST['action'] ?? '';

switch ($action) {
    case 'register':
        $username = sanitizeInput($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        // اعتبارسنجی
        if (empty($username) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'نام کاربری و رمز عبور الزامی است']);
            exit;
        }
        
        // بررسی تکراری نبودن نام کاربری
        foreach ($users as $user) {
            if ($user['username'] === $username) {
                echo json_encode(['success' => false, 'message' => 'نام کاربری قبلا ثبت شده است']);
                exit;
            }
        }
        
        // ایجاد کاربر جدید
        $userId = generateUserId();
        $newUser = [
            'id' => $userId,
            'username' => $username,
            'password' => hashPassword($password),
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        $users[] = $newUser;
        file_put_contents($usersFile, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        // ایجاد فایل داده کاربر
        $userDataFile = $dataDir . 'data_' . $userId . '.json';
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
        
        file_put_contents($userDataFile, json_encode($defaultData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        echo json_encode(['success' => true]);
        break;
        
    case 'login':
        $username = sanitizeInput($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = $_POST['remember'] ?? false;
        
        // پیدا کردن کاربر
        $foundUser = null;
        foreach ($users as $user) {
            if ($user['username'] === $username) {
                $foundUser = $user;
                break;
            }
        }
        
        if (!$foundUser || !password_verify($password, $foundUser['password'])) {
            echo json_encode(['success' => false, 'message' => 'نام کاربری یا رمز عبور نادرست است']);
            exit;
        }
        
        // ایجاد توکن احراز هویت
        $authToken = bin2hex(random_bytes(32));
        
        // ذخیره توکن در فایل کاربران
        foreach ($users as &$user) {
            if ($user['id'] === $foundUser['id']) {
                $user['auth_token'] = $authToken;
                $user['last_login'] = date('Y-m-d H:i:s');
                break;
            }
        }
        
        file_put_contents($usersFile, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        // ذخیره توکن در کوکی و localStorage اگر کاربر خواست
        if ($remember) {
            setcookie('auth_token', $authToken, time() + (30 * 24 * 60 * 60), '/', '', false, true);
        }
        
        // شروع session و ذخیره اطلاعات کاربر
        session_start();
        $_SESSION['user_id'] = $foundUser['id'];
        $_SESSION['username'] = $foundUser['username'];
        $_SESSION['auth_token'] = $authToken;
        
        echo json_encode(['success' => true, 'token' => $authToken]);
        break;
        
    case 'check_token':
        $token = $_POST['token'] ?? '';
        
        foreach ($users as $user) {
            if (isset($user['auth_token']) && $user['auth_token'] === $token) {
                session_start();
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['auth_token'] = $token;
                
                echo json_encode(['success' => true]);
                exit;
            }
        }
        
        echo json_encode(['success' => false]);
        break;
        
    case 'logout':
        session_start();
        
        // پیدا کردن کاربر بر اساس توکن و حذف توکن
        $token = $_SESSION['auth_token'] ?? '';
        foreach ($users as &$user) {
            if (isset($user['auth_token']) && $user['auth_token'] === $token) {
                unset($user['auth_token']);
                break;
            }
        }
        
        // ذخیره تغییرات
        file_put_contents($usersFile, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        // پاک کردن session
        session_unset();
        session_destroy();
        
        // پاک کردن کوکی
        setcookie('auth_token', '', time() - 3600, '/');
        
        echo json_encode(['success' => true]);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'عملیات نامعتبر']);
}
?>