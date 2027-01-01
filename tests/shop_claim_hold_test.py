"""환불 결과를 확인하는 중인 신청이 있을 때 같은 주문의 다른 처리가 섞이지 않는지 실제 PHP/SQL/HTTP로 확인한다.

토스 전송 파일을 모의 PG로 잠시 바꾸고 주문을 직접 만들므로 전용 시험 설치본에서만 실행한다.
G5_CLAIM_TEST_CONFIG 에 설정 JSON 경로를 지정한다.
  root   : 설치본 폴더. DB 이름은 issue48_ 로 시작해야 한다.
  base   : http://127.0.0.1:포트
  socket : 시험 전용 MySQL 소켓
  admin  : 관리자 아이디(testadmin), password : 그 비밀번호
"""
import base64, concurrent.futures, hashlib, html, io, json, os, re, subprocess, time, urllib.parse, urllib.request, zipfile
from http.cookiejar import CookieJar
from pathlib import Path

C = json.loads(Path(os.environ['G5_CLAIM_TEST_CONFIG']).read_text(encoding='utf-8'))
ROOT = Path(C['root'])
BASE = C['base']
DB = re.search(r"G5_MYSQL_DB', '(\w+)'", (ROOT/'data/dbconfig.php').read_text(encoding='utf-8'))[1]
if not DB.startswith('issue48_') or not BASE.startswith('http://127.0.0.1:'):
    raise SystemExit('시험 전용 설치본이 아닙니다.')
fails = []
count = 0


def sql(q):
    return subprocess.check_output(['mysql', '--no-defaults', '-uroot', '-S', C['socket'], '--default-character-set=utf8mb4', '-N', '-B', '-r', DB],
                                   input="set sql_mode='';\n"+q, text=True, encoding='utf-8').rstrip('\n')


def ck(name, want, got):
    global count
    count += 1
    print('PASS' if want == got else 'FAIL', name, '' if want == got else f'\n     기대 {want}\n     관찰 {got}', flush=True)
    if want != got:
        fails.append(name)


class Session:
    def __init__(self, who=None):
        self.open = urllib.request.build_opener(urllib.request.ProxyHandler({}), urllib.request.HTTPCookieProcessor(CookieJar())).open
        if who:
            self('/bbs/login_check.php', dict(mb_id=who, mb_password=C['password']))
            if '로그아웃' not in self('/'):
                raise SystemExit('로그인하지 못했습니다: '+who)

    def __call__(self, path, data=None, ref=None, files=()):
        head = {'Origin': BASE, 'Referer': BASE+(ref or path), 'User-Agent': 'Mozilla/5.0 Claim-Hold-Test'}
        body = None
        if files:
            mark = 'claimholdtest'
            body = b''
            for k, v in data.items():
                body += f'--{mark}\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{v}\r\n'.encode()
            for name, raw, *box in files:
                body += f'--{mark}\r\nContent-Disposition: form-data; name="{box[0] if box else "photo[]"}"; filename="{name}"\r\nContent-Type: application/octet-stream\r\n\r\n'.encode()+raw+b'\r\n'
            body += f'--{mark}--\r\n'.encode()
            head['Content-Type'] = 'multipart/form-data; boundary='+mark
        elif data is not None:
            body = urllib.parse.urlencode(data).encode()
        with self.open(urllib.request.Request(BASE+path, body, head), timeout=25) as r:
            return r.read().decode('utf-8', 'replace')


def field(page, name):
    m = re.search(r'name="'+re.escape(name)+r'"[^>]*?value="([^"]*)"', page)
    return html.unescape(m[1]) if m else ''


def post(ref, page, action, data, who=None, files=()):
    """관리자 화면을 연 뒤 그 화면의 토큰으로 보낸다. who 는 다른 창(세션)"""
    who = who or admin
    key = re.search('g5_admin_csrf_token_key = "([^"]+)"', page)[1]
    token = json.loads(who('/adm/ajax.token.php', dict(admin_csrf_token_key=key), ref))['token']
    return who('/adm/shop_admin/'+action+'.php', dict(data, token=token), ref, files)


def delivery_sheet(orders):
    """엑셀 배송일괄처리 파일. A 는 주문번호, I 는 배송회사, J 는 운송장번호"""
    cell = lambda ref, text: f'<c r="{ref}" t="inlineStr"><is><t>{text}</t></is></c>'
    rows = ''.join(f'<row r="{r}">'+cell(f'A{r}', o)+cell(f'I{r}', '시험')+cell(f'J{r}', '123')+'</row>' for r, o in enumerate(['주문번호']+orders, 1))
    ns, rel = 'http://schemas.openxmlformats.org/', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships'
    out = io.BytesIO()
    with zipfile.ZipFile(out, 'w') as z:
        z.writestr('[Content_Types].xml', f'<Types xmlns="{ns}package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>')
        z.writestr('_rels/.rels', f'<Relationships xmlns="{ns}package/2006/relationships"><Relationship Id="rId1" Type="{rel}/officeDocument" Target="xl/workbook.xml"/></Relationships>')
        z.writestr('xl/workbook.xml', f'<workbook xmlns="{ns}spreadsheetml/2006/main" xmlns:r="{rel}"><sheets><sheet name="a" sheetId="1" r:id="rId1"/></sheets></workbook>')
        z.writestr('xl/_rels/workbook.xml.rels', f'<Relationships xmlns="{ns}package/2006/relationships"><Relationship Id="rId1" Type="{rel}/worksheet" Target="worksheets/sheet1.xml"/></Relationships>')
        z.writestr('xl/worksheets/sheet1.xml', f'<worksheet xmlns="{ns}spreadsheetml/2006/main"><sheetData>{rows}</sheetData></worksheet>')
    return out.getvalue()


MOCK = """<?php
if (!defined('_GNUBOARD_') || strpos(G5_MYSQL_DB, 'issue48_') !== 0) exit;
class TossPayments {
    public $headers = array(), $responseData = array(), $cancelData = array(), $cancelRefused = false, $id;
    public function __construct($a, $b, $c) {}
    public function setPaymentHeader() {}
    public function setCancelData($data) { $this->cancelData = $data; }
    public function getPaymentByOrderId($id) {
        $this->id = $id;
        $row = sql_fetch("select * from claim_test_pg where id = '$id'");
        $this->responseData = array('orderId' => (string)$id, 'paymentKey' => 'local'.$id, 'balanceAmount' => (int)$row['balance'], 'status' => $row['balance'] ? 'DONE' : 'CANCELED');
        return true;
    }
    public function cancelPayment() {
        $row = sql_fetch("select * from claim_test_pg where id = '{$this->id}'");
        $amount = isset($this->cancelData['cancelAmount']) ? $this->cancelData['cancelAmount'] : (int)$row['balance'];
        sql_query("update claim_test_pg set calls = calls + 1 where id = '{$this->id}'");
        usleep(300000);
        if ($row['mode'] === 'refuse') { $this->cancelRefused = true; $this->responseData = array('code' => 'DECLINED', 'message' => '거절'); return false; }
        if ($row['mode'] !== 'lost') sql_query("update claim_test_pg set balance = balance - $amount where id = '{$this->id}'");
        if ($row['mode'] !== 'success') { $this->responseData = array(); return false; }
        $this->getPaymentByOrderId($this->id);
        $left = $this->responseData['balanceAmount'];
        $this->responseData['status'] = $left ? 'PARTIAL_CANCELED' : 'CANCELED';
        $this->responseData['lastTransactionKey'] = 'txn';
        $this->responseData['cancels'] = array(array('transactionKey' => 'txn', 'cancelAmount' => $amount, 'refundableAmount' => $left, 'taxFreeAmount' => 0, 'cancelStatus' => 'DONE'));
        return true;
    }
}
"""


class Order:
    """단가 10,000원 상품 하나를 카드로 결제한 주문. 신청마다 cm_id 를 따로 들고 있는다."""
    def __init__(self, n=2, status='준비', coupon=0, point=0, mode='lost', per_point=0):
        self.o = str(time.time_ns()//1000)
        self.item = 'H'+self.o[-12:]
        self.n = n
        cash = n*10000-coupon-point
        self.ct = sql(f"""insert into g5_shop_item set it_id='{self.item}',ca_id='10',it_name='시험',it_price=10000,it_stock_qty=8,it_use=1,it_sc_type=1,it_option_subject='';
            insert into g5_shop_order set od_id={self.o},mb_id='{C['admin']}',od_name='시험',od_time=now(),od_ip='127.0.0.1',od_receipt_time=now(),od_cart_count=1,od_invoice_time=now(),
                od_status='{status}',od_settle_case='신용카드',od_pg='toss',od_tno='local{self.o}',od_cart_price={n*10000},od_cart_coupon={coupon},od_receipt_price={cash},od_receipt_point={point},od_tax_mny={round(cash/1.1)},od_vat_mny={cash-round(cash/1.1)};
            insert into claim_test_pg values ({self.o},{cash},0,'{mode}');
            insert into g5_shop_cart set od_id={self.o},mb_id='{C['admin']}',it_id='{self.item}',it_name='시험',ct_status='{status}',ct_price=10000,ct_qty={n},ct_time=now(),ct_stock_use=1,ct_select=1,
                ct_option='시험',io_id='',it_sc_type=1,ct_complete_time={'now()' if status == '완료' else 'null'},cp_price={coupon},ct_point={per_point};
            select last_insert_id()""")

    def ask(self, kind='cancel', qty=1, why='mind', files=(), to=''):
        page = admin(f'/shop/claim.php?od_id={self.o}&kind='+('cancel' if kind == 'cancel' else 'return'))
        before = self.claims()
        body = admin('/shop/claimupdate.php', {'ct[]': self.ct, f'qty[{self.ct}]': qty, f'to[{self.ct}]': hashlib.md5(to.encode()).hexdigest(),
                     'token': field(page, 'token'), 'act': 'request', 'od_id': self.o, 'type': kind, 'reason': why, 'text': '시험'}, files=files)
        new = [c for c in self.claims() if c not in before]
        return new[0] if new else body

    def claims(self):
        return sql(f'select cm_id from g5_shop_claim where od_id={self.o} order by cm_id').split()

    def claim(self, cm, cols='cm_status'):
        return sql(f'select {cols} from g5_shop_claim where cm_id={cm}')

    def form(self, cm, who=None):
        ref = '/adm/shop_admin/claimform.php?cm_id='+cm
        return ref, (who or admin)(ref)

    def act(self, cm, act, opened=None, who=None, **extra):
        """opened 를 주면 그때 열어 둔 화면의 값으로 보낸다."""
        ref, page = opened or self.form(cm)
        data = {k: field(page, k) for k in ('was', 'max', 'refund_before', 'fee')}
        return post(ref, page, 'claimformupdate', dict(data, cm_id=cm, act=act, **extra), who)

    def direct(self, cm, was='request', **extra):
        """단추가 보이지 않아도 서버에 직접 환불을 보낸다."""
        ref, page = self.form(cm)
        return post(ref, page, 'claimformupdate', dict(dict(cm_id=cm, act='refund', was=was, max=10000, refund_before=sql(f'select od_refund_price from g5_shop_order where od_id={self.o}'), fee=0), **extra))

    def mode(self, mode):
        sql(f"update claim_test_pg set mode='{mode}' where id={self.o}")

    def qty(self, *status):
        return int(sql(f"select ifnull(sum(ct_qty),0) from g5_shop_cart where od_id={self.o} and ct_status in ('"+"','".join(status)+"')"))

    def state(self):
        """정상 수량, 취소·반품 수량, 환불액, 미수금, 재고, PG 잔액, PG 호출 횟수"""
        return (self.qty('준비', '완료', '배송'), self.qty('취소', '반품'), *map(int, sql(
            f"select od_refund_price,od_misu,(select it_stock_qty from g5_shop_item where it_id='{self.item}'),balance,calls from g5_shop_order join claim_test_pg on id=od_id where od_id={self.o}").split('\t')))

    def raw(self):
        """주문을 이루는 값 전부. 막힌 요청이 아무것도 바꾸지 않았는지 견준다."""
        return sql(f"""select * from g5_shop_order where od_id={self.o}; select * from g5_shop_cart where od_id={self.o} order by ct_id;
            select it_stock_qty,it_sum_qty from g5_shop_item where it_id='{self.item}'; select * from claim_test_pg where id={self.o};
            select cm_id,cm_status,cm_undo,cm_refund from g5_shop_claim where od_id={self.o} order by cm_id;
            select * from g5_shop_coupon_log where od_id={self.o}; select count(*),ifnull(sum(po_point),0) from g5_point where po_content like '%{self.o}%'""")

    def legacy(self, a, b):
        """막기 전 버전에서처럼 A 를 보류한 채 B 환불이 끝난 주문으로 만든다."""
        sql(f"update g5_shop_claim set cm_status='request' where cm_id={a}")
        self.mode('success')
        self.direct(b)
        undo = json.loads(self.claim(a, 'cm_undo'))
        undo.pop('done', None)
        undo.pop('send_after', None)
        text = json.dumps(undo, ensure_ascii=False).replace('\\', '\\\\').replace("'", "''")
        sql(f"update g5_shop_claim set cm_status='check',cm_undo='{text}' where cm_id={a}")


def blocked(a, name, run, tell='먼저 확인해야'):
    """보류 중에 막혀야 하는 요청: 안내가 나오고 주문·PG 호출이 그대로여야 한다."""
    before = a.raw()
    body = run()
    ck(name+' / 안내, PG 호출 0회·변경 0건', (True, True), (tell in body, a.raw() == before))


def main_case(n):
    a = Order(n)
    first = a.state()
    A, B = a.ask(), a.ask()
    opened = a.form(B)  # 보류되기 전에 열어 둔 B 화면
    a.act(A, 'refund')
    ck(f'{n}개: A 무응답이면 확인 필요', ('check', 'request'), (a.claim(A), a.claim(B)))
    a.mode('success')
    ck(f'{n}개: B 화면은 환불 단추 대신 A 를 먼저 확인하라고 안내', (False, True), ('data-open="sure"' in a.form(B)[1], 'cm_id='+A in a.form(B)[1]))
    blocked(a, f'{n}개: B 를 서버에 직접 제출', lambda: a.direct(B))
    blocked(a, f'{n}개: 미리 열어 둔 B 화면 제출', lambda: a.act(B, 'refund', opened))
    a.act(A, 'retry')
    ck(f'{n}개: A 원복 뒤 처음 수량·금액·재고', first[:5]+(n*10000, 1), a.state())
    ck(f'{n}개: 신청 상태', ('request', 'request'), (a.claim(A), a.claim(B)))
    a.act(B, 'refund')
    ck(f'{n}개: 막힘이 풀린 뒤 B 환불', (n-1, 1, 10000, 0, 9, (n-1)*10000, 2), a.state())
    ck(f'{n}개: A 는 신청, B 는 완료', ('request', 'done\t10000'), (a.claim(A), a.claim(B, 'cm_status,cm_refund')))
    a.act(A, 'refund')
    ck(f'{n}개: 이어서 A 환불', (n-2, 2, 20000, 0, 10, (n-2)*10000, 3), a.state())
    ck(f'{n}개: 둘 다 완료', ('done', 'done'), (a.claim(A), a.claim(B)))


def paid_case():
    a = Order(3, mode='dropped')
    A, B = a.ask(), a.ask()
    a.act(A, 'refund')
    ck('승인 뒤 응답 유실: 확인 필요, PG 잔액만 줄어듦', ('check', 20000), (a.claim(A), a.state()[5]))
    a.mode('success')
    blocked(a, 'A 확인 전 B 제출', lambda: a.direct(B))
    a.act(A, 'paid')
    ck('A 지급 확인', ('done', (2, 1, 10000, 0, 9, 20000, 1)), (a.claim(A), a.state()))
    a.act(B, 'refund')
    ck('이어서 B 환불', ('done', (1, 2, 20000, 0, 10, 10000, 2)), (a.claim(B), a.state()))


def return_case():
    a = Order(3, '완료', per_point=100)
    A, B = a.ask('return', why='broken'), a.ask('return', why='broken')
    for cm in (A, B):
        a.act(cm, 'approve')
        a.act(cm, 'receive')
    first = a.raw().split('\n')[:3]
    a.act(A, 'refund', restock=1)
    sql('update g5_shop_default set de_point_days=0')
    admin('/adm/shop_admin/orderform.php?od_id='+a.o)  # 주문서를 열면 밀린 적립을 처리한다
    ck('확인 중에는 줄어든 수량으로 적립하지 않음', '0', sql(f"select count(*) from g5_point where po_rel_table='@delivery' and po_rel_action like '{a.o},%'"))
    a.mode('success')
    blocked(a, '부분 반품 보류 중 B 반품 제출', lambda: a.direct(B, was='receive', restock=1))
    a.act(A, 'retry')
    ck('부분 반품 원복: 물건 받음 상태로, 주문·상품 그대로', ('receive', 'receive', first), (a.claim(A), a.claim(B), a.raw().split('\n')[:3]))
    a.act(B, 'refund', restock=1)
    ck('이어서 B 반품 환불', ('done', (2, 1, 10000, 0, 9, 20000, 2)), (a.claim(B), a.state()))


def other_paths():
    a = Order(2)
    A, B = a.ask(), a.ask()
    a.act(A, 'refund')
    a.mode('success')
    ref = '/adm/shop_admin/orderform.php?od_id='+a.o
    page = admin(ref)
    new = {'ct_chk[]': 0, 'ct_id[0]': a.ct, 'ct_qty[0]': 1, 'od_id': a.o}
    blocked(a, '주문서에서 상품 취소 + PG 취소', lambda: post(ref, page, 'orderformcartupdate', dict(new, ct_status='취소', pg_cancel=1)))
    blocked(a, '주문서에서 배송으로 변경', lambda: post(ref, page, 'orderformcartupdate', dict(new, ct_status='배송')))
    blocked(a, '주문서에서 결제 금액·송장 저장', lambda: post(ref, page, 'orderformreceiptupdate', dict(od_id=a.o, od_receipt_price=20000, od_refund_price=10000, od_delivery_company='시험', od_invoice='1')))
    part = '/adm/shop_admin/orderpartcancel.php?od_id='+a.o
    ck('부분취소 창은 열리지 않음', True, '먼저 확인해야' in admin(part))
    blocked(a, '부분취소 직접 제출', lambda: post(ref, page, 'orderpartcancelupdate', dict(od_id=a.o, mod_tax_mny=10000, mod_free_mny='', mod_memo='시험', refund_before=0)))
    other = Order(1, mode='success')
    listing = {'od_status': '배송', 'chk[0]': 0, 'chk[1]': 1, 'od_id[0]': a.o, 'od_id[1]': other.o}
    for i in (0, 1):
        listing.update({f'od_invoice[{i}]': '123', f'od_invoice_time[{i}]': '2027-01-01 10:00:00', f'od_delivery_company[{i}]': '시험'})
    blocked(a, '주문 목록에서 한꺼번에 배송 변경', lambda: post(ref, page, 'orderlistupdate', listing), '바꾸지 않았습니다')
    ck('같이 고른 다른 주문은 배송으로 바뀜', '배송', sql('select od_status from g5_shop_order where od_id='+other.o))
    other, held = Order(1, mode='success'), Order(2)
    held.act(held.ask(), 'refund')
    sheet = delivery_sheet([held.o, other.o])
    blocked(held, '엑셀 배송일괄처리', lambda: post('/adm/shop_admin/orderdelivery.php', page, 'orderdeliveryupdate', {}, files=[('a.xlsx', sheet, 'excelfile')]), held.o)
    ck('엑셀에 같이 있는 다른 주문은 배송으로 바뀜', '배송', sql('select od_status from g5_shop_order where od_id='+other.o))
    other = Order(2, mode='success')
    X = other.ask()
    other.act(X, 'refund')
    ck('다른 주문의 환불은 그대로 됨', ('done', (1, 1, 10000, 0, 9, 10000, 1)), (other.claim(X), other.state()))
    blocked(a, '주문이 그대로인데 직접 맞추기', lambda: a.act(A, 'manual'), '직접 맞추지 않아도')
    a.act(A, 'retry')
    post(ref, page, 'orderformcartupdate', dict(new, **{'ct_qty[0]': 2}, ct_status='배송'))
    ck('확인이 끝나면 주문서에서 바꿀 수 있음', (2, '배송'), (a.qty('배송'), sql('select od_status from g5_shop_order where od_id='+a.o)))


def exchange_case():
    a = Order(3, '완료')
    A, B = a.ask('return', why='broken'), a.ask('exchange', why='broken')
    for cm in (A, B):
        a.act(cm, 'approve')
        a.act(cm, 'receive')
    a.act(A, 'refund', restock=1)
    send = dict(company='직접 전달', invoice='1')
    blocked(a, '반품 보류 중 교환품 발송', lambda: a.act(B, 'ship', **send))
    a.act(A, 'retry')
    a.act(B, 'ship', **send)
    ck('원복 뒤 교환품 발송', ('receive', 'done'), (a.claim(A), a.claim(B)))


def no_account_case():
    """무통장 주문의 교환이 품절로 환불로 바뀌면 받아 둔 계좌가 없다."""
    a = Order(1, '완료')
    sql(f"update g5_shop_order set od_settle_case='무통장',od_pg='',od_tno='' where od_id={a.o}")
    X = a.ask('exchange', why='broken')
    a.act(X, 'approve')
    a.act(X, 'receive')
    sql(f"update g5_shop_item set it_stock_qty=0 where it_id='{a.item}'")
    a.act(X, 'toreturn')
    page = a.form(X)[1]
    ck('품절로 환불로 바뀐 무통장 신청은 계좌가 없다고 알림', ('return', 'receive', True), (*a.claim(X, 'cm_type,cm_status').split('\t'), '환불 계좌가 없습니다' in page))
    sql(f"update g5_shop_claim set cm_bank='시험은행',cm_bank_account='123456',cm_bank_holder='시험' where cm_id={X}")
    page = a.form(X)[1]
    ck('계좌가 있으면 그 계좌를 보여 줌', (False, True), ('환불 계좌가 없습니다' in page, '시험은행 123456 시험' in page))
    a.act(X, 'refund')
    ck('직접 보냈다고 기록하면 PG 호출 없이 끝남', ('done', '10000\t0', '0'), (a.claim(X), sql('select od_refund_price,od_misu from g5_shop_order where od_id='+a.o), sql('select calls from claim_test_pg where id='+a.o)))


def together(a, todo):
    """todo 의 (신청, 동작)을 서로 다른 로그인 창에서 미리 열어 두었다가 한꺼번에 보낸다."""
    opened = [(cm, act, who, a.form(cm, who)) for (cm, act), who in zip(todo, windows)]
    with concurrent.futures.ThreadPoolExecutor(len(todo)) as pool:
        return list(pool.map(lambda t: a.act(t[0], t[1], t[3], t[2]), opened))


def click_case():
    a = Order(2, mode='success')
    A, B = a.ask(), a.ask()
    together(a, [(A, 'refund'), (A, 'refund'), (B, 'refund')])
    done = [a.claim(A), a.claim(B)].count('done')
    ck('같은 환불 두 번 + 다른 창 B 동시 제출: 완료한 신청만큼만 환불', (2-done, done, done*10000, 0, 8+done, 20000-done*10000, done), a.state())
    ck('적어도 하나는 완료, 보류 없음', (True, 0), (done >= 1, [a.claim(A), a.claim(B)].count('check')))
    a = Order(2)
    A, B = a.ask(), a.ask()
    together(a, [(A, 'refund'), (B, 'refund')])
    ck('두 창에서 A·B 동시 환불, 둘 다 무응답: 하나만 보류하고 PG 는 1회', (['check', 'request'], 1), (sorted([a.claim(A), a.claim(B)]), a.state()[6]))
    held = A if a.claim(A) == 'check' else B
    together(a, [(held, 'retry'), (held, 'retry')])
    ck('원복 두 번 눌러도 한 번만', (2, 0, 0, 0, 8, 20000, 1), a.state())


def legacy_case(n, act):
    a = Order(n)
    A, B = a.ask(), a.ask()
    a.act(A, 'refund')
    a.legacy(A, B)
    ck(f'예전 버전 재현 {n}개: A 확인 중, B 완료', ('check', 'done', 10000), (a.claim(A), a.claim(B), a.state()[2]))
    page = a.form(A)[1]
    ck(f'{act}: 화면에 직접 맞추라고 안내, 자동 처리 단추 없음', (True, False, False), ('직접 맞춰 주세요' in page, 'value="retry"' in page, 'value="paid"' in page))
    before = a.state()
    blocked(a, f'{act}: 자동으로 처리하지 않음', lambda: a.act(A, act, was='check'), '직접 맞춰 주십시오')
    ck(f'{act}: 처리 기록에 남음', True, '자동으로 처리하지 않음' in a.claim(A, 'cm_history'))
    a.act(A, 'manual', was='check')
    ck(f'{act}: 직접 맞추기로 닫아도 주문·B 그대로', ('close', 'done\t10000', before), (a.claim(A), a.claim(B, 'cm_status,cm_refund'), a.state()))
    return a


def legacy_repair():
    a = legacy_case(2, 'retry')
    ref = '/adm/shop_admin/orderform.php?od_id='+a.o
    page = admin(ref)
    post(ref, page, 'orderpartcancelupdate', dict(od_id=a.o, mod_tax_mny=10000, mod_free_mny='', mod_memo='시험', refund_before=10000))
    ck('닫은 뒤 주문서 부분취소로 마무리', (0, 2, 20000, 0, 10, 0, 3), a.state())


def legacy_clean():
    a = Order(2)
    A = a.ask()
    a.act(A, 'refund')
    undo = json.loads(a.claim(A, 'cm_undo'))
    undo.pop('done', None)
    undo.pop('send_after', None)
    text = json.dumps(undo, ensure_ascii=False).replace('\\', '\\\\').replace("'", "''")
    sql(f"update g5_shop_claim set cm_undo='{text}' where cm_id={A}")
    a.act(A, 'retry')
    ck('예전 버전에서 보류했지만 주문이 그대로면 원복', ('request', (2, 0, 0, 0, 8, 20000, 1)), (a.claim(A), a.state()))


def ledger_case():
    a = Order(2, coupon=1000, point=3000)
    code = 'H'+a.o
    sql(f"insert into g5_shop_coupon_log set cp_id='{code}',mb_id='{C['admin']}',od_id={a.o},cp_price=1000,cl_datetime=now()")
    money = lambda: sql(f"select ifnull(sum(po_point),0) from g5_point where po_rel_table='@shop_claim' and po_rel_id in ({','.join(a.claims())})")
    A, B = a.ask(), a.ask()
    first = a.raw().split('\n')[:3]
    a.act(A, 'refund')
    a.mode('success')
    ck('보류 중 쿠폰·포인트 원장 그대로', ('0', '1'), (money(), sql(f"select count(*) from g5_shop_coupon_log where cp_id='{code}'")))
    blocked(a, '쿠폰·포인트 주문에서 B 제출', lambda: a.direct(B, max=field(a.form(B)[1], 'max')))
    a.act(A, 'retry')
    ck('쿠폰·포인트 주문 원복', first, a.raw().split('\n')[:3])
    for cm in (B, A):
        a.act(cm, 'refund')
    ck('둘 다 환불: 카드 16,000원 + 포인트 3,000점, 쿠폰 반환', ('done', 'done', '3000', f'cancel:{a.o}:{code}', 0, 16000, 0),
       (a.claim(A), a.claim(B), money(), sql(f'select cp_id from g5_shop_coupon_log where od_id={a.o}'), a.state()[5], a.state()[2], a.state()[3]))


def photo_case():
    png = base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')
    gif = base64.b64decode('R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==')
    box = ROOT/'data/claim'
    files = lambda: {p: p.read_bytes() for p in box.glob('*/*') if p.name != 'index.php'}
    text = ('memo.txt', b'memo')
    for kind in ('return', 'exchange'):
        for n in (1, 2, 3, 4):
            a = Order(1, '완료')
            before = files()
            cm = a.ask(kind, why='broken', files=[('a.png', png)]*n)
            saved = json.loads(a.claim(cm, 'cm_photos')) if a.claims() else []
            ck(f'{kind} 사진 {n}장 정상 저장', (min(n, 3), min(n, 3), True), (len(saved), len(files())-len(before), all((ROOT/'data'/p).read_bytes() == png for p in saved)))
        for name, up in (('PNG 1장 뒤 문서', [('a.png', png), text]), ('GIF 2장 뒤 문서', [('a.gif', gif)]*2+[text]), ('문서만', [text])):
            a = Order(1, '완료')
            before = files()
            body = a.ask(kind, why='broken', files=up)
            ck(f'{kind} {name}: 신청 0건, 남은 사진 0장, 앞선 사진 보존', ([], True, True), (a.claims(), files() == before, '사진은 JPG' in body))
    # 저장 폴더에 쓸 수 없을 때
    month = max(p for p in box.iterdir() if p.is_dir())
    a = Order(1, '완료')
    before = files()
    away = month.with_name(month.name+'-off')
    month.rename(away)
    month.write_text('')
    try:
        body = a.ask('return', why='broken', files=[('a.png', png)]*2)
    finally:
        month.unlink()
        away.rename(month)
    ck('사진을 옮기지 못하면 신청 0건, 앞선 사진 보존', ([], True, True), (a.claims(), files() == before, '사진을 저장하지 못했습니다' in body))
    # 신청을 DB에 저장하지 못할 때
    a = Order(1, '완료')
    sql(f"delimiter //\ncreate trigger claim_test_stop before insert on g5_shop_claim for each row begin if new.od_id={a.o} then signal sqlstate '45000'; end if; end//\ndelimiter ;")
    try:
        body = a.ask('return', why='broken', files=[('a.png', png)]*3)
    finally:
        sql('drop trigger claim_test_stop')
    ck('신청을 저장하지 못하면 이번 사진만 지움', ([], True, True), (a.claims(), files() == before, '신청을 저장하지 못했습니다' in body))


admin = Session(C['admin'])
windows = [Session(C['admin']) for _ in range(3)]
sql("""create table if not exists claim_test_pg (id bigint primary key, balance int, calls int, mode varchar(20));
    insert ignore into g5_shop_category set ca_id='10',ca_name='시험분류',ca_use=1;
    update g5_config set cf_email_use=0,cf_use_point=1,cf_sms_use='';
    update g5_shop_default set de_send_cost_case='무료',de_sms_use4=0,de_sms_use5=0,de_point_days=7;
    replace into g5_config_extra (ce_name,ce_value) values ('shop_claim_address','시험 회수지'),('shop_claim_use','1')""")
adapter = ROOT/'shop/toss/toss.inc.php'
original = adapter.read_bytes()
only = os.environ.get('G5_CLAIM_TEST_ONLY', '')
try:
    adapter.write_text(MOCK, encoding='utf-8')
    time.sleep(2.2)  # opcache 가 바뀐 파일을 다시 읽을 때까지
    for name, run in (('main', lambda: [main_case(n) for n in (2, 3)]), ('paid', paid_case), ('return', return_case), ('paths', other_paths), ('exchange', exchange_case), ('account', no_account_case),
                      ('click', click_case), ('legacy', lambda: (legacy_repair(), legacy_case(3, 'paid'), legacy_clean())), ('ledger', ledger_case), ('photo', photo_case)):
        if only and name not in only.split(','):
            continue
        try:
            run()
        except Exception as e:  # 한 묶음이 멈춰도 나머지를 본다
            ck(name+' 묶음을 끝까지 실행', '', repr(e))
finally:
    adapter.write_bytes(original)
print(f'검사 {count}건, 실패 {len(fails)}건')
raise SystemExit(bool(fails))
