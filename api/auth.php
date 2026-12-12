<?php
// Wajib dipanggil sebelum ada output apapun

session_start();

header('Content-Type: application/json');
require_once '../config/database.php';

// helper function untuk mengirim response JSON + HTTP status code
function sendResponse(int $statusCode, array $data): void {
    http_response_code($statusCode);
    echo json_encode($data);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// ambil body JSON dari request (jika method POST)
$input = json_decode(file_get_contents('php://input'), true) ?? [];

// 1. Endpoint CEK SESSION USER (GET ?action=me)
if ($method === 'GET' && $action === 'me') {
    if (!isset($_SESSION['user_id'])) {
        sendResponse(401, [
            'status' => 'error',
            'message' => 'Belum login'
        ]);
        
    }
    sendResponse(200, [
        'status' => 'success',
        'user' => [
            'id' => $_SESSION['user_id'],
            'username' => $_SESSION['username']
        ]
    ]);
}

// Semua aksi dibawah ini wajib menggunakan method POST
if ($method !== 'POST') {
    sendResponse(405, [
        'status' => 'error',
        'message' => 'Method Not Allowed'
    ]);
}

// 2. ENDPOINT REGISTER (POST ?action-register)
if ($action === 'register') {
    $username = trim($input['username'] ?? '');
    $password = $input['password'] ?? '';

    if ($username === '' || strlen($password) < 6) {
        sendResponse(400, [
            'status' => 'error',
            'message' => 'Username wajib diisi dan password minimal 6 karakter'
        ]);
    }

    // Cek apakah username sudah trerdaftar
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        sendResponse(409, [
            'status' => 'error',
            'message' => 'Username sudah digunakan'
        ]);
    }

    // Simpan user baru
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)');
    $stmt->execute([$username, $hash]);

    sendResponse(201, [
        'status' => 'created', 
        'message' => 'Registrasi berhasil, Silahkan login'
    ]);
                
}

// 3. ENDPOINT LOGIN (POST ?actiion=login)
if ($action === 'login') {
    $username = trim($input['username'] ?? '');
    $password = $input['password'] ?? '';

    if ($username === '' || $password === '') {
        sendResponse(400, [
            'status' => 'error',
            'message' => 'Username dan password wajib diisi'
        ]);
    }

    $stmt = $pdo->prepare('SELECT id, username, password_hash FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        sendResponse(401, [
            'status' => 'error',
            'message' => 'Username atau password salah'
        ]);
    }

    // Regenerasi ID session demi keamanan setelah login
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];

    sendResponse(200, [
        'status' => 'success',
        'message' => 'Login berhasil',
        'user' => [
            'id' => $user['id'],
            'username' => $user['username']
            ]
    ]);
}

// 4. ENDPOINT LOGOUT (POST ?action=logout)
if ($action === 'logout') {
    $_SESSION = [];
    session_destroy();
    sendResponse(200, [
        'status' => 'success',
        'message' => 'Logout berhasil'
    ]);
}

// Jika parameter ?action tidak dikenali
sendResponse(400, ['status' => 'error', 'message' => 'Action tidak valid']);