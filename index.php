<?php
require __DIR__.'/config.php';
$p = $_GET['p'] ?? 'artikel'; $err = '';
$_SESSION['csrf'] ??= bin2hex(random_bytes(16));
if ($_SERVER['REQUEST_METHOD']==='POST' && !hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) { http_response_code(403); exit('Permintaan ditolak.'); }
if ($p==='login' && $_SERVER['REQUEST_METHOD']==='POST') {
    $s=db()->prepare('SELECT username,password,role FROM users WHERE username=?'); $s->execute([$_POST['username']??'']);
    $u=$s->get_result()->fetch_assoc();
    if ($u && password_verify($_POST['password']??'', $u['password'])) { session_regenerate_id(true); $_SESSION['user']=['name'=>$u['username'],'role'=>$u['role']]; header('Location: index.php'); exit; }
    $err='Username atau password salah.';
}
if ($p!=='login' && empty($_SESSION['user'])) { header('Location: index.php?p=login'); exit; }
header('Cache-Control: no-store');
if ($p==='logout' && $_SERVER['REQUEST_METHOD']==='POST') { $_SESSION=[]; session_destroy(); header('Location: index.php?p=login'); exit; }
$admin = ($_SESSION['user']['role'] ?? '')==='admin';
$id = (int)($_GET['id'] ?? 0); $row = ['judul'=>'','isi'=>''];
if (in_array($p,['form','hapus'],true)) {
    if (!$admin) { http_response_code(403); exit('Akses ditolak: khusus administrator.'); }
    if ($id) { $s=db()->prepare('SELECT judul,isi FROM artikel WHERE id=?'); $s->execute([$id]); $row=$s->get_result()->fetch_assoc(); if(!$row){http_response_code(404); exit('Artikel tidak ditemukan.');} }
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        if ($p==='hapus') { db()->prepare('DELETE FROM artikel WHERE id=?')->execute([$id]); header('Location: index.php'); exit; }
        $row=['judul'=>trim($_POST['judul']??''),'isi'=>trim($_POST['isi']??'')];
        if ($row['judul']==='' || $row['isi']==='') $err='Judul dan isi wajib diisi.';
        elseif (!preg_match('/^.{0,150}$/us', $row['judul'])) $err='Judul maksimal 150 karakter.';
        else {
            if ($id) db()->prepare('UPDATE artikel SET judul=?,isi=? WHERE id=?')->execute([$row['judul'],$row['isi'],$id]);
            else db()->prepare('INSERT INTO artikel(judul,isi) VALUES(?,?)')->execute([$row['judul'],$row['isi']]);
            header('Location: index.php'); exit;
        }
    }
}
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="description" content="Lab10Web"><title>Lab10Web</title><link rel="stylesheet" href="assets/css/style.css"><link rel="icon" href="data:,"></head><body>
<header><strong>Lab10Web</strong><?php if(!empty($_SESSION['user'])): ?><nav><a href="index.php">Daftar Artikel</a><?php if($admin): ?><a href="index.php?p=form">Tambah Artikel</a><?php endif ?></nav>
<form method="post" action="index.php?p=logout"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>"><button>Keluar (<?=e($_SESSION['user']['name'])?>)</button></form><?php endif ?></header><main>
<?php if($err): ?><p class="error" role="alert"><?=e($err)?></p><?php endif ?>
<?php if($p==='login'): ?><h1>Masuk</h1><form method="post" class="stack"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>"><label>Username <input name="username" required></label><label>Password <input type="password" name="password" required></label><button>Masuk</button></form>
<?php elseif($p==='form'): ?><h1><?=$id?'Ubah':'Tambah'?> Artikel</h1><form method="post" class="stack" novalidate><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>"><label>Judul <input name="judul" maxlength="150" value="<?=e($row['judul'])?>"></label><label>Isi <textarea name="isi" rows="6"><?=e($row['isi'])?></textarea></label><button>Simpan artikel</button></form>
<?php else: require __DIR__.'/module/artikel/index.php'; endif ?></main></body></html>
