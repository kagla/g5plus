"""화면에서 보내지 않아도 되는 값이 빠졌거나 다른 값으로 왔을 때 주문에 저장된 값으로 처리하는지 실제 HTTP로 확인한다.

shop_claim_hold_test.py 와 같은 설정(G5_CLAIM_TEST_CONFIG)을 쓰고, 설정의 log 에 PHP 오류 기록 경로를 더 적는다.
결제사를 부르지 않는 주문(무통장)만 쓴다.
"""
import html, json, os, re, subprocess, time, urllib.parse, urllib.request
from http.cookiejar import CookieJar
from pathlib import Path

C = json.loads(Path(os.environ['G5_CLAIM_TEST_CONFIG']).read_text(encoding='utf-8'))
BASE, LOG = C['base'], Path(C['log'])
DB = re.search(r"G5_MYSQL_DB', '(\w+)'", (Path(C['root'])/'data/dbconfig.php').read_text(encoding='utf-8'))[1]
if not DB.startswith('issue48_') or not BASE.startswith('http://127.0.0.1:'):
    raise SystemExit('시험 전용 설치본이 아닙니다.')
fails, count = [], 0


def sql(q):
    return subprocess.check_output(['mysql', '--no-defaults', '-uroot', '-S', C['socket'], '--default-character-set=utf8mb4', '-N', '-B', '-r', DB],
                                   input="set sql_mode='';\n"+q, text=True, encoding='utf-8').rstrip('\n')


def ck(name, want, got):
    global count
    count += 1
    print('PASS' if want == got else 'FAIL', name, '' if want == got else f'\n     기대 {want}\n     관찰 {got}', flush=True)
    if want != got:
        fails.append(name)


opener = urllib.request.build_opener(urllib.request.ProxyHandler({}), urllib.request.HTTPCookieProcessor(CookieJar())).open


def req(path, data=None, ref=None, agent='Mozilla/5.0 Missing-Input-Test'):
    body = None if data is None else urllib.parse.urlencode(data).encode()
    with opener(urllib.request.Request(BASE+path, body, {'Origin': BASE, 'Referer': BASE+(ref or path), 'User-Agent': agent}), timeout=25) as r:
        return r.read().decode('utf-8', 'replace')


def field(page, name):
    m = re.search(r'name="'+re.escape(name)+r'"[^>]*?value="([^"]*)"', page)
    return html.unescape(m[1]) if m else ''


def adm(order, action, data):
    ref = '/adm/shop_admin/orderform.php?od_id='+order
    key = re.search('g5_admin_csrf_token_key = "([^"]+)"', req(ref))[1]
    token = json.loads(req('/adm/ajax.token.php', dict(admin_csrf_token_key=key), ref))['token']
    return req('/adm/shop_admin/'+action+'.php', dict(data, od_id=order, token=token), ref)


def warnings(run):
    """run 을 하는 동안 새로 남은 PHP 경고"""
    start = LOG.stat().st_size
    run()
    time.sleep(.3)
    with LOG.open('rb') as f:
        f.seek(start)
        text = f.read().decode('utf-8', 'replace')
    return sorted(set(re.sub(r' in \S+/(\S+) on line \d+.*', r' (\1)', x) for x in re.findall(r'PHP (?:Warning|Notice|Deprecated|Fatal error):\s+(.*)', text)))


def order(point=0, used=0):
    o = str(time.time_ns()//1000)
    i = 'M'+o[-12:]
    ct = sql(f"""insert into g5_shop_item set it_id='{i}',ca_id='10',it_name='시험',it_price=10000,it_stock_qty=8,it_use=1,it_sc_type=1,it_option_subject='';
        insert into g5_shop_order set od_id={o},mb_id='testbuyer',od_name='시험',od_hp='',od_time=now(),od_receipt_time=now(),od_invoice_time=now(),od_cart_count=1,od_status='완료',od_settle_case='무통장',od_cart_price=10000,od_receipt_price=10000;
        insert into g5_shop_cart set od_id={o},mb_id='testbuyer',it_id='{i}',it_name='시험',ct_status='완료',ct_price=10000,ct_qty=1,ct_time=now(),ct_complete_time=now(),ct_stock_use=1,ct_select=1,ct_option='시험',io_id='',it_sc_type=1,ct_point={point},ct_point_use={used};
        select last_insert_id()""")
    return o, ct


def points(mb):
    return sql(f"select ifnull(sum(po_point),0) from g5_point where mb_id='{mb}'")


req('/bbs/login_check.php', dict(mb_id=C['admin'], mb_password=C['password']))
if '로그아웃' not in req('/'):
    raise SystemExit('로그인하지 못했습니다.')
sql("""insert ignore into g5_shop_category set ca_id='10',ca_name='시험분류',ca_use=1;
    update g5_config set cf_email_use=0,cf_use_point=1,cf_sms_use='';
    update g5_shop_default set de_send_cost_case='무료',de_sms_use4=0,de_sms_use5=0,de_point_days=7,de_bank_use=1,de_bank_account='시험은행 000000';
    delete from g5_member where mb_id='testbuyer'; insert into g5_member set mb_id='testbuyer',mb_name='시험',mb_nick='시험구매',mb_level=2,mb_datetime=now(),mb_email='buyer@example.invalid';
    delete from g5_point where mb_id='testbuyer'""")

# 1. 적립한 상품을 취소하면 주문한 회원의 포인트를 거둔다. 화면이 보낸 회원 아이디에 기대지 않는다.
for label, extra in (('회원 아이디를 보내지 않음', {}), ('실제 주문서처럼 보냄', dict(mb_id='testbuyer')), ('다른 회원 아이디를 보냄', dict(mb_id=C['admin']))):
    o, ct = order(100, 1)
    sql(f"delete from g5_point where mb_id='testbuyer'; insert into g5_point set mb_id='testbuyer',po_datetime=now(),po_content='{o}',po_point=100,po_rel_table='@delivery',po_rel_id='testbuyer',po_rel_action='{o},{ct}',po_expire_date='9999-12-31'")
    found = warnings(lambda: adm(o, 'orderformcartupdate', dict({'ct_chk[]': 0, 'ct_id[0]': ct, 'ct_qty[0]': 1, 'ct_status': '취소'}, **extra)))
    ck('완료 상품 취소·포인트 회수: '+label, ([], '0', '취소'), (found, points('testbuyer'), sql('select ct_status from g5_shop_cart where ct_id='+ct)))

# 2. 결제·배송 정보 저장에서 연락처는 주문에 저장된 값을 쓴다.
o, ct = order()
found = warnings(lambda: adm(o, 'orderformreceiptupdate', dict(od_deposit_name='시험', od_bank_account='시험은행 000000', od_receipt_time='2027-01-01 10:00:00', od_receipt_price=10000, od_receipt_point=0, od_refund_price=0, od_send_cost=0, od_send_cost2=0)))
ck('결제 정보 저장: 연락처를 보내지 않음', ([], '10000\t시험은행 000000'), (found, sql('select od_receipt_price,od_bank_account from g5_shop_order where od_id='+o)))

# 3. 모바일 주문서에서 배송지 이름은 선택이다.
phone = 'Mozilla/5.0 (Linux; Android 13) AppleWebKit/537.36 Mobile Safari/537.36'
for label, extra in (('보내지 않음', {}), ('입력함', dict(ad_subject="우리집 O'Reilly"))):
    i = order()[0]
    i = 'M'+i[-12:]
    req('/shop/cartupdate.php', {'it_id[0]': i, f'io_id[{i}][0]': '', f'io_type[{i}][0]': 0, f'ct_qty[{i}][0]': 1, 'sw_direct': 1}, agent=phone)
    page = req('/shop/orderform.php?sw_direct=1', agent=phone)
    o = field(page, 'g5_checkout_id')
    sql(f"delete from g5_shop_order_address where mb_id='{C['admin']}'")
    data = dict(g5_checkout_id=o, g5_checkout_nonce=field(page, 'g5_checkout_nonce'), od_email='fake@example.invalid', od_price=10000, od_send_cost=0, od_send_cost2=0, od_send_coupon=0, od_temp_point=0,
                good_mny=10000, od_settle_case='무통장', od_deposit_name='시험', od_bank_account='시험은행 000000', od_memo='', **extra)
    for p in ('od_', 'od_b_'):
        data.update({p+'name': '시험', p+'tel': '000', p+'hp': '000', p+'zip': '00000', p+'addr1': '시험 주소', p+'addr2': '1', p+'addr3': '', p+'addr_jibeon': 'R'})
    found = warnings(lambda: req('/mobile/shop/orderformupdate.php', data, '/shop/orderform.php', phone))
    ck('모바일 주문서 배송지 이름: '+label, ([], '주문', extra.get('ad_subject', '')),
       (found, sql(f"select od_status from g5_shop_order where od_id='{o}'"), sql(f"select ad_subject from g5_shop_order_address where mb_id='{C['admin']}'")))

print(f'검사 {count}건, 실패 {len(fails)}건')
raise SystemExit(bool(fails))
