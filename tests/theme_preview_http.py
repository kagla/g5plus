#!/usr/bin/env python3
"""테마 미리보기가 관리자에게만 실제 화면에 적용되는지 새로 설치한 시험 사본에서 확인한다.

쓰는 법: python tests/theme_preview_http.py <빈 작업 폴더> [DB주소]
지금 커밋하지 않은 내용까지 작업 폴더에 복사하고, 시험용 DB 두 개(g5t_preview_shop, g5t_preview_comm)를 만들어 쓴 뒤 지운다.
DB는 비밀번호 없는 root 로 접속한다. G5_TEST_PHP, G5_TEST_MYSQL 환경 변수로 실행 파일을 정한다. 문자와 메일은 보내지 않는다.
"""
import concurrent.futures, http.cookiejar, os, pathlib, re, shutil, subprocess, sys, time, urllib.error, urllib.parse, urllib.request

ROOT = pathlib.Path(__file__).resolve().parent.parent
WORK = pathlib.Path(sys.argv[1]).resolve()
HOST = sys.argv[2] if len(sys.argv) > 2 else '127.0.0.1:3306'
PHP = os.environ.get('G5_TEST_PHP', 'php')
MYSQL = os.environ.get('G5_TEST_MYSQL', 'mysql')
PASSWORD = 'Test-1234!'
BAR = 'id="g5_theme_preview"'
fails = []


def check(name, ok, detail=''):
    print(('통과 ' if ok else '실패 ') + name + ('' if ok else ' | ' + str(detail)[:500]), flush=True)
    if not ok:
        fails.append(name)


def sql(query, db=''):
    host, port = HOST.split(':')
    return subprocess.run([MYSQL, '--default-character-set=utf8mb4', '-h' + host, '-P' + port, '-uroot', '-N', '-e', query] + ([db] if db else []),
                          check=True, capture_output=True).stdout.decode('utf8').strip()


class Site:
    def __init__(self, name, port, shop):
        self.name, self.dir, self.db, self.base, self.shop = name, WORK / name, 'g5t_preview_' + name, 'http://localhost:%d' % port, shop
        files = subprocess.run(['git', '-C', str(ROOT), 'ls-files', '-co', '--exclude-standard', '-z'], check=True, capture_output=True).stdout.decode('utf8').split('\0')
        for f in files:
            if f and not f.startswith('tests/') and (ROOT / f).is_file():
                (self.dir / f).parent.mkdir(parents=True, exist_ok=True)
                (self.dir / f).write_bytes((ROOT / f).read_bytes())
        for d in ('data', 'scratch'):
            (self.dir / d).mkdir(exist_ok=True)
        sql('drop database if exists %s; create database %s character set utf8mb4' % (self.db, self.db))
        self.log = open(self.dir / 'scratch/server.log', 'wb')
        ini = ['-d', 'display_errors=0', '-d', 'log_errors=1', '-d', 'error_reporting=E_ALL', '-d', 'sendmail_path=', '-d', 'session.save_path=' + str(self.dir / 'scratch')]
        self.server = subprocess.Popen([PHP] + ini + ['-S', 'localhost:%d' % port, '-t', str(self.dir)], stdout=self.log, stderr=self.log)
        self.admin, self.guest = self.opener(), self.opener()

    @staticmethod
    def opener():
        return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))

    def open(self, who, path, data=None, referer='/'):
        body = urllib.parse.urlencode(data).encode() if data is not None else None
        req = urllib.request.Request(self.base + path, body, {'Referer': self.base + referer} if referer else {})
        try:
            res = who.open(req, timeout=60)
        except urllib.error.HTTPError as e:
            res = e
        self.code, self.url = res.status, res.url.replace(self.base, '')
        return res.read().decode('utf8', 'replace')

    def install(self):
        for _ in range(50):
            try:
                self.open(self.guest, '/install/')
                break
            except OSError:
                time.sleep(.2)
        post = dict(mysql_host=HOST, mysql_user='root', mysql_pass='', mysql_db=self.db, table_prefix='g5_', admin_id='admin', admin_pass=PASSWORD,
                    admin_name='관리자', admin_email='admin@example.com', agree='동의함')
        if self.shop:
            post.update(g5_shop_install='1', g5_shop_prefix='g5_shop_')
        out = self.open(self.guest, '/install/install_db.php', post)
        if not (self.dir / 'data/dbconfig.php').is_file():
            sys.exit('설치 실패: ' + re.sub(r'<[^>]+>|\s+', ' ', out)[:600])
        self.login()

    def login(self):
        self.open(self.admin, '/bbs/login_check.php', dict(mb_id='admin', mb_password=PASSWORD, url='/'))

    def theme(self, name, title, edit):
        """기본 테마를 베껴 시험용 테마를 만든다."""
        folder = self.dir / 'theme' / name
        shutil.copytree(self.dir / 'theme/basic', folder)
        readme = (folder / 'readme.txt').read_text('utf8').splitlines()
        readme[0] = 'Theme Name: ' + title
        (folder / 'readme.txt').write_text('\n'.join(readme), 'utf8')
        edit(folder)

    def start(self, name):
        return self.open(self.admin, '/adm/theme_preview.php?theme=' + urllib.parse.quote(name), referer='/adm/theme.php')

    def errors(self):
        self.log.flush()
        lines = (self.dir / 'scratch/server.log').read_text('utf8', 'replace').splitlines()
        return sorted({re.sub(r'^\[.*?\] ', '', x) for x in lines if re.search(r'PHP (Warning|Notice|Deprecated|Fatal|Parse)', x)})

    def close(self):
        self.server.terminate()
        self.server.wait()
        self.log.close()
        sql('drop database if exists ' + self.db)


def mark(folder):
    with open(folder / 'tail.sub.php', 'r+', encoding='utf8', newline='') as f:
        text = f.read()
        f.seek(0)
        f.write(text.replace('</body>', '<i>시험 테마 꼬리</i></body>'))


def run(site):
    kind = '쇼핑몰' if site.shop else '커뮤니티'
    site.install()
    used = lambda: sql('select cf_theme from g5_config', site.db)
    site.theme('시험 테마.1', '<b>시험</b> 테마', mark)
    site.theme('missing', '빠진 테마', lambda d: (d / 'index.php').write_text("<?php\ninclude_once(G5_THEME_PATH.'/head.php');\ninclude_once(G5_THEME_PATH.'/parts/none.php');\ninclude_once(G5_THEME_PATH.'/tail.php');\n", 'utf8'))
    site.theme('broken', '깨진 테마', lambda d: (d / 'index.php').write_text("<?php\ninclude_once(G5_THEME_PATH.'/head.php');\nno_such_function();\n", 'utf8'))
    before = used()

    out = site.open(site.admin, '/')
    check(kind + ' 켜기 전에는 띠가 없음', BAR not in out)

    # 글과 상품이 없는 사이트
    out = site.start('시험 테마.1')
    check(kind + ' 켜면 사이트 첫 화면이 고른 테마로 열림', site.url == '/' and BAR in out and '시험 테마 꼬리' in out and out.count('</html>') == 1, (site.url, site.code))
    check(kind + ' 띠의 테마 이름은 태그로 쓰이지 않음', '<b>시험</b>' not in out)
    check(kind + ' 글이 없으면 게시글 보기가 목록에 없음', '>게시판 목록<' in out and '>게시글 보기<' not in out and '>상품 상세<' not in out)
    check(kind + ' 쇼핑몰 화면은 쇼핑몰을 쓸 때만', ('>쇼핑몰</option>' in out) == site.shop)
    pages = ['/', '/bbs/board.php?bo_table=free', '/bbs/new.php', '/bbs/write.php?bo_table=free', '/bbs/member_confirm.php?url=register_form.php'] + (['/shop/', '/shop/cart.php'] if site.shop else [])
    for page in pages:
        out = site.open(site.admin, page)
        check('%s %s 링크로 옮겨도 미리보기 유지' % (kind, page), site.code == 200 and BAR in out and '시험 테마 꼬리' in out, (site.code, site.url))
        out = site.open(site.guest, page)
        check('%s %s 방문자는 원래 테마' % (kind, page), BAR not in out and '시험 테마 꼬리' not in out)
    check(kind + ' 저장된 테마는 그대로', used() == before, used())

    # 글과 상품을 넣은 뒤 띠의 모든 화면
    now = "'2027-01-01 00:00:00'"
    sql("set sql_mode=''; insert into g5_write_free set wr_id=1,wr_num=-1,wr_parent=1,wr_subject='시험 글',wr_content='본문',mb_id='admin',wr_name='관리자',wr_datetime=%s,wr_last=%s;"
        "insert into g5_board_new set bo_table='free',wr_id=1,wr_parent=1,bn_datetime=%s,mb_id='admin'; update g5_board set bo_count_write=1 where bo_table='free'" % (now, now, now), site.db)
    if site.shop:
        sql("set sql_mode=''; insert into g5_shop_category set ca_id='10',ca_name='옷',ca_use=1,ca_list_mod=3,ca_list_row=3,ca_img_width=230,ca_img_height=230,ca_stock_qty=99;"
            "insert into g5_shop_item set it_id='1700000001',ca_id='10',it_name='시험 상품',it_use=1,it_price=1000,it_stock_qty=9,it_time=%s,it_update_time=%s" % (now, now), site.db)
    out = site.open(site.admin, '/')
    links = re.findall(r'<option value="([^"]+)">([^<]+)</option>', out[out.index(BAR):])
    check(kind + ' 띠의 화면 수', len(links) == (6 if site.shop else 3), links)
    for url, name in links:
        out = site.open(site.admin, url.replace('&amp;', '&').replace(site.base, ''))
        check('%s 띠에서 %s 열기' % (kind, name), site.code == 200 and BAR in out and '오류안내' not in out, (url, site.code))

    # 관리자 화면과 권한
    out = site.open(site.admin, '/adm/theme.php')
    check(kind + ' 관리자 화면에는 띠 대신 미리보기 안내', BAR not in out and 'id="theme_preview_on"' in out and 'data-theme="시험 테마.1"' in out)
    site.open(site.guest, '/adm/theme_preview.php?theme=broken', referer='/adm/theme.php')
    check(kind + ' 방문자는 켤 수 없음', BAR not in site.open(site.guest, '/'))
    site.open(site.admin, '/adm/theme_preview.php?theme=broken', referer=None)
    check(kind + ' 다른 곳에서 온 링크로는 테마가 바뀌지 않음', '시험 테마 꼬리' in site.open(site.admin, '/'))
    for bad in ('../basic', 'none', ''):
        site.start(bad)
        check('%s 없는 테마 "%s" 거절' % (kind, bad), '시험 테마 꼬리' in site.open(site.admin, '/'))
    site.open(site.admin, '/adm/theme_update.php', {'theme': '시험 테마.1'})
    check(kind + ' 사용자 화면에서 온 요청으로는 적용하지 않음', used() == before and BAR in site.open(site.admin, '/'))

    site.open(site.admin, '/adm/theme_preview.php?end=1')
    check(kind + ' 끝내면 테마설정으로 가고 원래 테마로 보임', site.url.startswith('/adm/theme.php') and BAR not in site.open(site.admin, '/') and used() == before, site.url)

    clean = site.errors()
    check(kind + ' 여기까지 PHP 경고와 오류 없음', not clean, clean[:4])

    # 파일이 빠진 테마와 오류가 나는 테마
    out = site.start('missing')
    check(kind + ' 빠진 파일을 띠에서 알림', site.code == 200 and BAR in out and 'theme/missing/parts/none.php' in out and str(site.dir).replace('\\', '/') not in out, site.code)
    out = site.start('broken')
    check(kind + ' 오류가 나면 까닭과 끝내기 단추', site.code == 500 and 'no_such_function' in out and '미리보기 끝내기' in out and out.count('<html') == 1 and str(site.dir) not in out, (site.code, out[:400]))
    check(kind + ' 오류가 나도 방문자 화면은 정상', BAR not in site.open(site.guest, '/') and site.code == 200)
    site.open(site.admin, '/adm/theme_preview.php?end=1')
    out = site.open(site.admin, '/')
    check(kind + ' 오류 화면에서 끝내기', site.code == 200 and BAR not in out)

    # 적용, 시간 지남, 로그아웃
    site.start('시험 테마.1')
    site.open(site.admin, '/adm/theme_update.php', {'theme': '시험 테마.1'}, referer='/adm/theme.php')
    check(kind + ' 적용하면 방문자도 그 테마', used() == '시험 테마.1' and '시험 테마 꼬리' in site.open(site.guest, '/') and BAR not in site.open(site.admin, '/'), used())
    site.start('basic')
    for f in (site.dir / 'scratch').glob('sess_*'):
        data = f.read_bytes()
        f.write_bytes(re.sub(rb'(ss_theme_preview\|.*?"time";i:)\d+', lambda m: m[1] + b'1700000000', data, flags=re.S))
    check(kind + ' 시간이 지나면 꺼짐', BAR not in site.open(site.admin, '/'))
    check(kind + ' 다시 켜짐', BAR in site.start('basic'))
    site.open(site.admin, '/bbs/logout.php')
    check(kind + ' 로그아웃하면 꺼짐', BAR not in site.open(site.admin, '/'))


    # 공통 부품 폴더를 지운 사이트
    def parts(value):
        def edit(folder):
            for d in ('parts', 'biz'):
                shutil.rmtree(folder / d)
            with open(folder / 'theme.config.php', 'a', encoding='utf8') as f:
                f.write("\nif (!defined('G5_THEME_PARTS')) define('G5_THEME_PARTS', %s);\n" % value)
        return edit

    site.login()
    site.theme('useparts', '부품 테마', parts('true'))
    site.theme('usebiz', '업종 테마', parts("'biz'"))
    (site.dir / 'theme/usebiz/site.php').write_text("<?php return array('name' => '업체', 'pages' => array('about' => array('title' => '소개', 'sections' => array())));", 'utf8')
    apply = lambda name: site.open(site.admin, '/adm/theme_update.php', {'theme': name}, referer='/adm/theme.php')
    check(kind + ' 부품이 있으면 적용됨', apply('usebiz') == '' and used() == 'usebiz', used())
    about = '/bbs/content.php?co_id=about'
    check(kind + ' 부품이 있으면 업종 화면이 열림', '등록된 내용이 없습니다' not in site.open(site.guest, about) and site.code == 200, site.code)
    shutil.rmtree(site.dir / 'theme/basic/biz')
    old = site.errors()
    check(kind + ' biz를 지우면 업종 화면은 없는 내용으로 안내', '등록된 내용이 없습니다' in site.open(site.guest, about), site.code)
    out = apply('usebiz')
    check(kind + ' biz가 없으면 업종 테마는 거절', 'theme/basic/biz' in out and 'theme/basic/parts' not in out, out)
    check(kind + ' biz가 없어도 parts만 쓰는 테마는 적용', apply('useparts') == '' and used() == 'useparts', used())
    shutil.rmtree(site.dir / 'theme/basic/parts')
    check(kind + ' parts가 없으면 거절', 'theme/basic/parts' in apply('useparts'))
    check(kind + ' 둘 다 없어도 기본 테마는 적용', apply('basic') == '' and used() == 'basic', used())
    out = site.open(site.admin, '/adm/theme.php')
    check(kind + ' 테마설정에 없는 폴더 표시', out.count('class="tmli_missing"') == 2, out.count('tmli_missing'))
    for page in pages + [link[0].replace('&amp;', '&').replace(site.base, '') for link in links]:
        out = site.open(site.guest, page)
        check('%s 부품 없이 기본 테마 %s' % (kind, page), site.code == 200 and '</html>' in out, site.code)
    new = [x for x in site.errors() if x not in old]
    check(kind + ' 부품이 없어도 PHP 경고와 오류 없음', not new, new[:4])


WORK.mkdir(parents=True, exist_ok=True)
if any(WORK.iterdir()):
    sys.exit('작업 폴더가 비어 있지 않습니다.')


def work(args):
    site = Site(*args)
    try:
        run(site)
    finally:
        site.close()


with concurrent.futures.ThreadPoolExecutor(2) as pool:
    list(pool.map(work, [('shop', 18861, True), ('comm', 18862, False)]))
print('실패 %d건' % len(fails))
sys.exit(1 if fails else 0)
