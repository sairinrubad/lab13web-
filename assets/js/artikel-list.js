const $ = (id) => document.getElementById(id);
const input = $('keyword'), list = $('article-list'), pager = $('pagination'), status = $('status');
let timer, controller;
const el = (tag, text) => Object.assign(document.createElement(tag), { textContent: text ?? '' });
async function load(page = 1) {
  controller?.abort();
  controller = new AbortController();
  status.textContent = 'Memuat data...';
  try {
    const res = await fetch(`api/artikel-list.php?${new URLSearchParams({ q: input.value.trim(), page })}`, { signal: controller.signal });
    if (!res.ok) throw new Error(`HTTP ${res.status}`);
    const r = await res.json();
    list.replaceChildren(...r.data.map(row));
    if (!r.data.length) list.textContent = 'Data tidak ditemukan.';
    paginate(r.pagination);
    status.textContent = `${r.pagination.total} data ditemukan.`;
  } catch (err) {
    if (err.name === 'AbortError') return;
    list.textContent = 'Data gagal dimuat.';
    pager.replaceChildren();
    status.textContent = 'Terjadi kesalahan saat mengambil data.';
    console.error(err);
  }
}
function row(item) {
  const a = el('article');
  a.append(el('h3', item.judul), el('p', item.isi));
  if (list.dataset.admin === '1') {
    const edit = Object.assign(el('a', 'Ubah'), { href: `index.php?p=form&id=${item.id}` });
    const del = Object.assign(el('form'), { method: 'post', action: `index.php?p=hapus&id=${item.id}` });
    del.append(Object.assign(el('input'), { type: 'hidden', name: 'csrf', value: list.dataset.csrf }), el('button', 'Hapus'));
    del.onsubmit = () => confirm('Hapus artikel ini?');
    a.append(edit, del);
  }
  return a;
}
function paginate({ current_page: cur, total_pages: total }) {
  pager.replaceChildren();
  if (total <= 1) return;
  const btn = (text, to) => Object.assign(el('button', text), { disabled: to < 1 || to > total, onclick: () => load(to) });
  pager.append(btn('Sebelumnya', cur - 1), el('span', `Halaman ${cur} dari ${total}`), btn('Berikutnya', cur + 1));
}
input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => load(1), 350); });
load();
