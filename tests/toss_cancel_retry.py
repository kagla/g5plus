"""토스 취소가 한 번 거절된 뒤에도 다시 할 수 있고, 두 번 취소되지는 않는지 확인한다. 실행: python tests/toss_cancel_retry.py [php]"""
from http.server import BaseHTTPRequestHandler, HTTPServer
from pathlib import Path
from tempfile import TemporaryDirectory
from threading import Thread
import json, subprocess, sys

root = Path(__file__).resolve().parents[1]
php = sys.argv[1] if len(sys.argv) > 1 else 'php'


class Toss(BaseHTTPRequestHandler):
    def reply(self, status, data):
        self.send_response(status); self.end_headers(); self.wfile.write(json.dumps(data).encode())

    def do_GET(self):
        self.reply(200, dict(orderId='od1', paymentKey='key1', balanceAmount=self.server.balance))

    def do_POST(self):
        self.rfile.read(int(self.headers['Content-Length']))
        s, key = self.server, self.headers['Idempotency-Key']
        s.posts.append(key)
        if key not in s.saved:  # 실제 토스처럼 같은 키에는 처음 답을 되풀이한다.
            if s.mode == 'refuse': s.saved[key] = 403, dict(code='NOT_CANCELABLE_AMOUNT', message='거절')
            elif s.mode == 'error': s.saved[key] = 500, dict(code='FAILED_INTERNAL_SYSTEM_PROCESSING', message='오류')
            else:
                s.balance -= 1000
                s.saved[key] = 200, dict(status='PARTIAL_CANCELED', balanceAmount=s.balance)
            if s.mode == 'moved': s.balance -= 1000; s.saved[key] = 403, dict(code='X', message='거절')
        self.reply(*s.saved[key])

    def log_message(self, *args): pass


code = """<?php
require $argv[1];
$t = new TossPayments('c', 's', '');
$t->setPaymentHeader();
$t->getPaymentByOrderId('od1');
$t->headers[] = 'Idempotency-Key: k1';
$t->setCancelData(array('paymentKey' => 'key1', 'cancelReason' => 'x', 'cancelAmount' => 1000));
echo json_encode(array($t->cancelPayment(), $t->cancelRefused));
"""

with TemporaryDirectory() as tmp, HTTPServer(('127.0.0.1', 0), Toss) as s:
    Thread(target=s.serve_forever, daemon=True).start()
    lib, run = Path(tmp) / 'toss.php', Path(tmp) / 'run.php'
    lib.write_text((root / 'shop/toss/toss.inc.php').read_text(encoding='utf-8').replace('https://api.tosspayments.com', 'http://127.0.0.1:%d' % s.server_port), encoding='utf-8')
    run.write_text(code, encoding='utf-8')

    def cancel(mode):
        s.mode, s.posts = mode, []
        out = subprocess.run([php, '-d', 'error_reporting=8191', str(run), str(lib)], capture_output=True, text=True).stdout
        return json.loads(out[out.rindex('['):])

    def reset(): s.balance, s.saved = 3000, {}

    reset(); assert cancel('ok') == [True, False] and len(s.posts) == 1 and s.balance == 2000
    reset(); assert cancel('refuse') == [False, True] and len(s.posts) == 2 and s.balance == 3000
    s.saved = {'k1': s.saved['k1']}  # 1분이 지나 두 번째 키가 바뀐 상태
    assert cancel('ok') == [True, False] and s.balance == 2000, '거절된 뒤 다시 취소'
    reset(); assert cancel('error') == [False, False] and len(s.posts) == 1, '토스 쪽 오류는 다시 요청하지 않음'
    reset(); assert cancel('moved') == [False, False] and len(s.posts) == 1, '남은 금액이 달라졌으면 다시 요청하지 않음'
    s.shutdown()
print('통과: 취소, 거절, 거절 뒤 다시 취소, 토스 오류, 금액 달라짐')
