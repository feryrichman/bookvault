<?php

session_start();
header('Content-Type: application/json');
require_once '../config/database.php';

function sendResponse(int $statusCode, array $data): void {
    http_response_code($statusCode);
    echo json_encode($data);
    exit;
}

// 1. AUTHENTICATION GUARD (Wajib Login untuk semua endpoint buku)
if (!isset($_SESSION['user_id'])) {
    sendResponse(401, [
        'status' => 'error',
        'message' => 'Unauthorized: Silahkan login terlebih dahulu'
    ]);
}

$userId = (int) $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];
$bookId = isset($_GET['id']) ? (int) $_GET['id'] : null;
$input = json_decode(file_get_contents('php://input'), true) ?? [];


// Daftar status buku yang diperbolehkan sesuai ENUM di database
$allowedStatus = ['Belum Dibaca', 'Sedang Dibaca', 'Selesai'];

/*
================================================================
2. READ: Ambil Daftar Buku User (GET)
================================================================
*/

if ($method === 'GET') {
    $stmt = $pdo->prepare("SELECT id, title, author, year, status, created_at FROM books WHERE user_id = ? ORDER BY id DESC");
    $stmt->execute([$userId]);
    $books = $stmt->fetchAll();

    sendResponse(200, [
        'status' => 'success',
        'data' => $books
    ]);
}

/*
================================================================
3. CREATE: Tambah Buku Baru (POST)
================================================================
*/

if ($method === 'POST') {
    $title = trim($input['title'] ?? '');
    $author = trim($input['author'] ?? '');
    $year = isset($input['year']) && $input['year'] !== '' ? (int) $input['year'] : null;
    $status = $input['status'] ?? 'Belum Dibaca';

    if ($title === '' || $author === '') {
        sendResponse(400, [
            'status' => 'error',
            'message'=> 'Status buku tidak valid'
        ]);
    }

    $stmt = $pdo->prepare("INSERT INTO books (user_id, title, author, year, status) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$userId, $title, $author, $year, $status]);

    sendResponse(201, [
        'status' => 'created',
        'message' => 'Buku berhasil ditambahkan',
        'id' => $pdo->lastInsertId()
    ]);
}

/*
=============================================================
4. UPDATE (PUT) & DELETE (DELETE)
=============================================================
*/

if ($method === 'PUT' || $method === 'DELETE') {
    if (!$bookId) {
        sendResponse(400, [
            'status' => 'error',
            'message' => 'Parameter ?id buku wajib disertakan'
        ]);
    }

    // Cek apakah buku ada di database & siapa pemiliknya
    $stmt = $pdo->prepare("SELECT id, user_id FROM books WHERE id = ?");
    $stmt->execute([$bookId]);
    $book = $stmt->fetch();

    if (!$book) {
        sendResponse(404, [
            'status' => 'error',
            'message' => 'Buku tidak ditemukan'
        ]);
    }

    // AUTHORIZATION GUARD: Cegah user mengedit/menghapus buku milik orang lain!
    if ((int) $book['user_id'] !== $userId) {
        sendResponse(403, [
            'status' => 'error',
            'message' => 'Forbidden: Anda tidak punya akses ke buku ini'
        ]);
    }

    if ($method === 'DELETE') {
        $stmt = $pdo->prepare("DELETE FROM books WHERE id = ?");
        $stmt->execute([$bookId]);

        sendResponse(200, [
            'status' => 'success',
            'message' => 'Buku berhasil dihapus'
        ]);
    }

    if ($method === 'PUT') {
        $title = trim($input['title'] ?? '');
        $author = trim($input['author'] ?? '');
        $year = isset($input['year']) && $input['year'] !== '' ? (int) $input['year'] : null;
        $status = $input['status'] ?? 'Belum Dibaca';

        if ($title === '' || $author === '' || !in_array($status, $allowedStatus, true)) {
            sendResponse(400, [
                'status' => 'error',
                'message' => 'Data update tidak valid'
            ]);
        }

        $stmt = $pdo->prepare("UPDATE books SET title = ?, author = ?, year = ?,  status = ? WHERE id = ?");
        $stmt->execute([$title, $author, $year, $status, $bookId]);

        sendResponse(200, [
            'status' => 'success',
            'message' => 'Buku berhasil diperbarui'
        ]);
    }
} 

sendResponse(405, [
    'status' => 'error',
    'message' => 'Method Not Allowed'
]);

