import json,sys
from playwright.sync_api import sync_playwright
B='http://localhost:8000/'; S='screenshot/'; tag=sys.argv[1]; R={}
with sync_playwright() as p:
    br=p.chromium.launch(); pg=br.new_page(viewport={'width':900,'height':650})
    pg.on('dialog',lambda d:d.accept())
    def shot(n): pg.screenshot(path=S+n+'.png')
    def wait(): pg.wait_for_timeout(700)
    def go(u): pg.goto(B+u); wait()
    def rec(i,ok,a): R[i]=[bool(ok),a]
    def login(pw,u='admin'):
        go('index.php?p=login'); pg.fill('[name=username]',u); pg.fill('[name=password]',pw); pg.click('main button'); wait()
    def api(q):
        r=pg.request.get(B+'api/artikel-list.php?'+q); return r.status,r.json()
    st=lambda:pg.inner_text('#status'); n=lambda:pg.locator('article').count()
    def search(k): pg.fill('#keyword',k); wait()
    def lbl(): return pg.inner_text('#pagination span') if pg.locator('#pagination span').count() else '-'
    go('index.php'); rec('TC-03','p=login' in pg.url,'Diarahkan ke '+pg.url.split('/')[-1]); shot('tc03')
    login('salah'); m=pg.inner_text('.error'); rec('TC-02','salah' in m,m); shot('tc02')
    login('Admin#123'); rec('TC-01',n()==10,f'Masuk, {n()} artikel tampil'); shot('tc01-aj01')
    rec('AJ-01',n()==10 and '1 dari 4' in lbl(),f'{n()} data, {lbl()}')
    pg.evaluate('window.m=1'); pg.click('text=Berikutnya'); wait(); rec('AJ-02','2 dari' in lbl() and pg.evaluate('window.m')==1,lbl()+', tanpa reload'); shot('aj02')
    pg.click('text=Sebelumnya'); wait(); rec('AJ-03','1 dari' in lbl(),lbl())
    search('MySQL'); rec('AJ-04',st().startswith('7 '),st()); shot('aj04')
    search('zzqx'); rec('AJ-05',n()==0,pg.inner_text('#article-list')); shot('aj05')
    search('')
    for _ in range(3): pg.click('text=Berikutnya'); wait()
    search('Belajar P'); rec('AJ-06','1 dari' in lbl() or lbl()=='-',f'{st()} {lbl()}')
    search(''); rec('AJ-07',st().startswith('35 '),st())
    pg.click('text=Tambah Artikel'); pg.click('text=Simpan artikel'); wait(); rec('TC-05','wajib' in pg.inner_text('main'),pg.inner_text('.error')); shot('tc05')
    pg.fill('[name=judul]','Data uji <b>aman</b>'); pg.fill('[name=isi]','Isi data uji'); pg.click('text=Simpan artikel'); wait()
    if 'p=form' in pg.url:
        shot('tc06'); rec('TC-06',False,'HTTP 500, data tidak tersimpan'); rec('TC-07',False,'Terblokir oleh kegagalan TC-06'); rec('TC-08',False,'Terblokir oleh kegagalan TC-06'); go('index.php')
    else:
        f=lambda:pg.locator('article h3').first.inner_text()
        rec('TC-06',f()=='Data uji <b>aman</b>','Data tersimpan di urutan teratas; tag HTML tampil sebagai teks'); shot('tc06')
        pg.locator('text=Ubah').first.click(); pg.fill('[name=judul]','Data uji diubah'); pg.click('text=Simpan artikel'); wait(); rec('TC-07',f()=='Data uji diubah','Judul menjadi "'+f()+'"'); shot('tc07')
        pg.locator('text=Hapus').first.click(); wait(); rec('TC-08',f()!='Data uji diubah',st()); shot('tc08')
    s,j=api('q=PHP&page=1'); rec('TC-09',s==200 and j['success'],f"HTTP {s}, JSON, total {j['pagination']['total']}")
    go('api/artikel-list.php?q=PHP&page=1'); shot('tc09-json')
    s,j=api('q[]=x'); rec('TC-10',s==400 and not j['success'],f"HTTP {s}: {j['message']}")
    s,j=api('q=%25'); rec('X-01 karakter %',j['pagination']['total']==0,f"total {j['pagination']['total']}")
    s,j=api('page=999'); rec('X-02 halaman 999',j['pagination']['current_page']==4 and len(j['data'])>0,f"current_page {j['pagination']['current_page']}, {len(j['data'])} data")
    go('index.php'); pg.route('**/artikel-list.php*',lambda r:r.abort()); search('x'); rec('AJ-08','gagal' in pg.inner_text('#article-list'),st()); shot('aj08'); pg.unroute('**/artikel-list.php*')
    pg.click('text=Keluar'); wait(); pg.go_back(); wait(); rec('TC-04','p=login' in pg.url,'Setelah Back: '+pg.url.split('/')[-1]); shot('tc04')
    login('User#123','user'); r=pg.goto(B+'index.php?p=form'); rec('X-03 akses role',r.status==403,f'HTTP {r.status}'); shot('x03-403')
    perf={}
    for name,u,auth in [('login','index.php?p=login',False),('daftar','index.php',True)]:
        c=br.new_context(); q=c.new_page()
        if auth:
            q.goto(B+'index.php?p=login'); q.fill('[name=username]','admin'); q.fill('[name=password]','Admin#123'); q.click('main button'); q.wait_for_load_state('networkidle'); c.new_cdp_session(q).send('Network.clearBrowserCache')
        q.goto(B+u,wait_until='networkidle')
        e=q.evaluate("performance.getEntries().filter(e=>e.entryType==='navigation'||e.entryType==='resource').map(e=>[e.name.split('8000/')[1],e.transferSize,Math.round(e.duration)])")
        perf[name]={'request':len(e),'bytes':sum(x[1] for x in e),'terbesar':max(e,key=lambda x:x[1]),'terlambat':max(e,key=lambda x:x[2])}; c.close()
    br.close()
json.dump({'tes':R,'perf':perf},open(f'docs/hasil-{tag}.json','w'))
for k,v in R.items(): print(k,'PASS' if v[0] else 'FAIL',v[1])
print(perf)
