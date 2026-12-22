<h1>Daftar Artikel</h1>
<label for="keyword">Cari artikel</label>
<input type="search" id="keyword" placeholder="Ketik judul artikel..." autocomplete="off">
<p id="status" aria-live="polite"></p>
<div id="article-list" data-admin="<?= (int)$admin ?>" data-csrf="<?= e($_SESSION['csrf']) ?>"></div>
<nav id="pagination" aria-label="Navigasi halaman"></nav>
<script src="assets/js/artikel-list.js"></script>
