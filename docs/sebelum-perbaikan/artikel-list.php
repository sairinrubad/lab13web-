<?php
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json; charset=utf-8');
if (empty($_SESSION['user'])) { http_response_code(401); exit(json_encode(['success'=>false,'message'=>'Silakan login.'])); }
try {
    $keyword = trim($_GET['q'] ?? '');
    $page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
    $perPage = 10;
    $page = ($page && $page > 0) ? $page : 1;
    $like = '%' . $keyword . '%';
    $s = db()->prepare('SELECT COUNT(*) AS total FROM artikel WHERE judul LIKE ?');
    $s->execute([$like]);
    $total = (int) $s->get_result()->fetch_assoc()['total'];
    $totalPages = (int) ceil($total / $perPage);
    $offset = ($page - 1) * $perPage;
    $s = db()->prepare('SELECT id, judul, isi FROM artikel WHERE judul LIKE ? ORDER BY id DESC LIMIT ? OFFSET ?');
    $s->bind_param('sii', $like, $perPage, $offset);
    $s->execute();
    echo json_encode(['success'=>true, 'data'=>$s->get_result()->fetch_all(MYSQLI_ASSOC),
        'pagination'=>['current_page'=>$page,'per_page'=>$perPage,'total'=>$total,'total_pages'=>$totalPages]], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500); error_log($e->getMessage());
    echo json_encode(['success'=>false,'message'=>'Terjadi kesalahan saat mengambil data.']);
}
