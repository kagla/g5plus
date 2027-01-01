#!/usr/bin/env python3
"""하단과 내용 페이지의 사업자정보를 새로 설치한 시험 사본에서 확인한다.

쓰는 법: python tests/company_info_http.py <빈 작업 폴더> [DB주소]
지금 커밋하지 않은 내용까지 작업 폴더에 복사하고, 시험용 DB 두 개(g5t_company_shop, g5t_company_comm)를 만들어 쓴 뒤 지운다.
DB는 비밀번호 없는 root 로 접속한다. G5_TEST_PHP, G5_TEST_MYSQL 환경 변수로 실행 파일을 정한다. 문자와 메일은 보내지 않는다.
"""
import concurrent.futures, html.parser, http.cookiejar, os, pathlib, re, subprocess, sys, time, urllib.parse, urllib.request

ROOT = pathlib.Path(__file__).resolve().parent.parent
WORK = pathlib.Path(sys.argv[1]).resolve()
HOST = sys.argv[2] if len(sys.argv) > 2 else '127.0.0.1:3306'
PHP = os.environ.get('G5_TEST_PHP', 'php')
MYSQL = os.environ.get('G5_TEST_MYSQL', 'mysql')
PASSWORD = 'Test-1234!'
EXAMPLES = ['123-45-67890', '02-123-4567', '02-123-4568', '제 OO구 - 123호', 'OO도 OO시', '12345호', '회사명 : 회사명', '대표자명', '정보책임자명', '소유하신 도메인']
fails = []


def check(name, ok, detail=''):
    print(('통과 ' if ok else '실패 ') + name + ('' if ok else ' | ' + str(detail)[:300]))
    if not ok:
        fails.append(name)


def sql(query, db=''):
    host, port = HOST.split(':')
    return subprocess.run([MYSQL, '--default-character-set=utf8mb4', '-h' + host, '-P' + port, '-uroot', '-N', '-e', query] + ([db] if db else []),
                          check=True, capture_output=True).stdout.decode('utf8')


class Form(html.parser.HTMLParser):
    """저장 단추를 눌렀을 때 넘어가는 값을 모은다."""
    def __init__(self, form):
        super().__init__()
        self.form, self.on, self.data, self.files, self.select, self.area = form, False, [], [], None, None

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        if tag == 'form':
            self.on = a.get('name') == self.form
        if not self.on or 'disabled' in a:
            return
        if tag == 'input' and a.get('name'):
            kind = a.get('type', 'text')
            if kind == 'file':
                self.files.append(a['name'])
                return
            if kind in ('submit', 'button') or (kind in ('checkbox', 'radio') and 'checked' not in a):
                return
            self.data.append((a['name'], a.get('value') or ''))
        elif tag == 'select' and a.get('name'):
            self.select = [a['name'], None]
        elif tag == 'option' and self.select and ('selected' in a or self.select[1] is None):
            self.select[1] = a.get('value') or ''
        elif tag == 'textarea' and a.get('name'):
            self.area = [a['name'], '']

    def handle_data(self, text):
        if self.area:
            self.area[1] += text

    def handle_endtag(self, tag):
        if tag == 'select' and self.select:
            self.data.append((self.select[0], self.select[1] or ''))
            self.select = None
        elif tag == 'textarea' and self.area:
            self.data.append(tuple(self.area))
            self.area = None
        elif tag == 'form':
            self.on = False


class Site:
    def __init__(self, name, port, shop):
        self.dir, self.db, self.base, self.shop = WORK / name, 'g5t_company_' + name, 'http://localhost:%d' % port, shop
        files = subprocess.run(['git', '-C', str(ROOT), 'ls-files', '-co', '--exclude-standard', '-z'], check=True, capture_output=True).stdout.decode('utf8').split('\0')
        for f in files:
            if f and not f.startswith('tests/') and (ROOT / f).is_file():
                (self.dir / f).parent.mkdir(parents=True, exist_ok=True)
                (self.dir / f).write_bytes((ROOT / f).read_bytes())
        (self.dir / 'data').mkdir(exist_ok=True)
        (self.dir / 'scratch').mkdir(exist_ok=True)
        sql('drop database if exists %s; create database %s character set utf8mb4' % (self.db, self.db))
        self.log = open(self.dir / 'scratch/server.log', 'wb')
        ini = ['-d', 'display_errors=0', '-d', 'log_errors=1', '-d', 'error_reporting=E_ALL', '-d', 'sendmail_path=', '-d', 'session.save_path=' + str(self.dir / 'scratch')]
        self.server = subprocess.Popen([PHP] + ini + ['-S', 'localhost:%d' % port, '-t', str(self.dir)], stdout=self.log, stderr=self.log)
        self.admin = self.opener()
        self.guest = self.opener()

    @staticmethod
    def opener():
        return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))

    def open(self, who, path, data=None, headers=None):
        body = urllib.parse.urlencode(data).encode() if data is not None else None
        req = urllib.request.Request(self.base + path, body, dict({'Referer': self.base + '/'}, **(headers or {})))
        return who.open(req, timeout=60).read().decode('utf8', 'replace')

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
        self.open(self.admin, '/bbs/login_check.php', dict(mb_id='admin', mb_password=PASSWORD, url='/'))

    def save(self, page, form, action, values):
        f = Form(form)
        out = self.open(self.admin, page)
        f.feed(out)
        key = re.search(r'g5_admin_csrf_token_key\s*=\s*"([^"]*)"', out)
        data = [(k, v) for k, v in f.data if k not in values and k != 'token']
        token = re.search(r'"token"\s*:\s*"([^"]+)"', self.open(
            self.admin, '/adm/ajax.token.php', {'admin_csrf_token_key': key.group(1) if key else ''}, {'X-Requested-With': 'XMLHttpRequest', 'Referer': self.base + page}))
        data += list(values.items()) + [('token', token.group(1) if token else '')]
        part = '--g5test\r\nContent-Disposition: form-data; name="%s"%s\r\n\r\n%s\r\n'
        body = ''.join(part % (k, '', v) for k, v in data) + ''.join(part % (k, '; filename=""', '') for k in f.files) + '--g5test--\r\n'
        req = urllib.request.Request(self.base + action, body.encode(), {'Referer': self.base + page, 'Content-Type': 'multipart/form-data; boundary=g5test'})
        return self.admin.open(req, timeout=60).read().decode('utf8', 'replace')

    def footer(self, who, path):
        out = self.open(who, path)
        return out[out.index('id="ft"'):]

    def close(self):
        self.server.terminate()
        self.server.wait()
        self.log.close()
        sql('drop database if exists ' + self.db)


VALUES = {'name': '가나상사 & "친구"', 'saupja_no': '220-81-00001', 'owner': '홍길동', 'tel': '031-555-0101', 'fax': '', 'tongsin_no': '제2027-성남-0001호',
          'buga_no': '', 'zip': '13500', 'addr': '성남시 $1 시험로 1', 'info_name': '김담당', 'info_email': 'info@example.com'}
SHOP_COLUMN = {'tongsin_no': 'de_admin_tongsin_no', 'buga_no': 'de_admin_buga_no', 'info_name': 'de_admin_info_name', 'info_email': 'de_admin_info_email'}
CONTENT = '[{{회사명}}][{{상호}}][{{대표자명}}][{{통신판매업신고번호}}][{{사업장주소}}][{{팩스번호}}][{{정보책임자E-MAIL}}]'


def run(site):
    site.install()
    kind = '쇼핑몰' if site.shop else '커뮤니티'
    pages = ['/'] + (['/shop/'] if site.shop else [])
    link = '/adm/shop_admin/configform.php#anc_scf_info' if site.shop else '/adm/config_form.php#anc_cf_company'
    content = '/bbs/content.php?co_id=company'
    sql("update g5_content set co_content='%s' where co_id='company'" % CONTENT, site.db)

    for page in pages + [content]:
        guest, admin = site.footer(site.guest, page), site.footer(site.admin, page)
        check('%s %s 설치 직후 방문자에게 예시 값 없음' % (kind, page), not [x for x in EXAMPLES if x in guest], guest[:900])
        check('%s %s 방문자에게 관리자 안내 없음' % (kind, page), '사업자정보를 입력하세요' not in guest)
        check('%s %s 관리자에게 입력할 곳 안내' % (kind, page), '사업자정보를 입력하세요' in admin and link in admin, admin[:900])
        check('%s %s 회사명이 없으면 저작권에 홈페이지 제목' % (kind, page), re.search(r'&copy; \S', guest) is not None and '&copy; .' not in guest)
    check(kind + ' 내용 페이지의 예시 값은 빈칸', '[][][][][][][]' in site.open(site.guest, content))

    tab = site.open(site.admin, '/adm/config_form.php')
    section = tab[tab.index('<section id="anc_cf_company">'):tab.index('<section id="anc_cf_board">')]
    if site.shop:
        check('쇼핑몰 기본환경설정에는 입력 칸 없이 링크만', '<input' not in section and link in section, section)
        values = {SHOP_COLUMN.get(k, 'de_admin_company_' + k): v for k, v in VALUES.items()}
        out = site.save('/adm/shop_admin/configform.php', 'fconfig', '/adm/shop_admin/configformupdate.php', values)
        saved = sql('select de_admin_company_tel, de_admin_company_name from g5_shop_default', site.db)
    else:
        check('커뮤니티 기본환경설정에 입력 칸 11개', section.count('<input') == 11, section)
        values = {'company_' + k: v for k, v in VALUES.items()}
        out = site.save('/adm/config_form.php', 'fconfigform', '/adm/config_form_update.php', values)
        saved = sql("select group_concat(ce_value separator ' ') from g5_config_extra where ce_name in ('company_tel','company_name')", site.db)
    check(kind + ' 저장', VALUES['tel'] in saved and '가나상사 & "친구"' in saved, saved + ' '.join(re.findall(r'alert\((.*?)\)', out)))

    for page in pages + [content]:
        guest, admin = site.footer(site.guest, page), site.footer(site.admin, page)
        check('%s %s 입력한 값이 나옴' % (kind, page), all(x in guest for x in ['회사명 : 가나상사 & &#034;친구&#034;', '대표 : 홍길동', '220-81-00001', '제2027-성남-0001호', '성남시 $1 시험로 1', '031-555-0101', '김담당']), guest[:1200])
        check('%s %s 빈 항목은 이름까지 숨김' % (kind, page), '팩스 :' not in guest and '부가통신' not in guest, guest[:1200])
        check('%s %s 모두 입력하면 관리자 안내 없음' % (kind, page), 'ft_company_admin' not in admin)
    body = site.open(site.guest, content)
    check(kind + ' 내용 페이지 치환', '[가나상사 & &#034;친구&#034;][가나상사 & &#034;친구&#034;][홍길동][제2027-성남-0001호][성남시 $1 시험로 1][][info@example.com]' in body, body[body.find('[가'):][:400])

    if site.shop:
        out = site.save('/adm/shop_admin/configform.php', 'fconfig', '/adm/shop_admin/configformupdate.php', {'de_admin_company_owner': '', 'de_admin_company_fax': '02-123-4568'})
        guest = site.footer(site.guest, '/')
        check('쇼핑몰 대표자명을 비워도 저장됨', '대표 :' not in guest and '가나상사' in guest, guest[:900])
        check('쇼핑몰 예시 팩스번호만 숨김', '02-123-4568' not in guest and '남은 예시 값을 바꿔 주세요' in site.footer(site.admin, '/'))
        check('쇼핑몰 발신번호로 쓰는 저장값은 그대로', sql('select de_admin_company_tel from g5_shop_default', site.db).strip() == VALUES['tel'])
        site.save('/adm/config_form.php', 'fconfigform', '/adm/config_form_update.php', {'company_name': '몰래넣기'})
        check('쇼핑몰을 쓰면 기본환경설정으로는 저장되지 않음', sql("select count(*) from g5_config_extra where ce_name like 'company%'", site.db).strip() == '0')
    else:
        site.save('/adm/config_form.php', 'fconfigform', '/adm/config_form_update.php', {k: '' for k in values})
        check('커뮤니티 모두 비우면 사업자정보 줄이 없음', 'id="ft_company"' not in site.footer(site.guest, '/'))

    site.log.flush()
    errors = [x for x in (site.dir / 'scratch/server.log').read_text('utf8', 'replace').splitlines() if re.search(r'PHP (Warning|Notice|Deprecated|Fatal|Parse)', x)]
    check(kind + ' PHP 경고와 오류 없음', not errors, '\n'.join(errors[:3]))


if WORK.exists() and any(WORK.iterdir()):
    sys.exit('빈 폴더를 정해 주세요: %s' % WORK)


def work(args):
    site = Site(*args)
    try:
        run(site)
    finally:
        site.close()


with concurrent.futures.ThreadPoolExecutor() as pool:
    list(pool.map(work, (('shop', 18771, True), ('comm', 18772, False))))
print('실패 %d건' % len(fails) if fails else '모두 통과')
sys.exit(1 if fails else 0)
