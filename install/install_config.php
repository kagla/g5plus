<?php
$gmnow = gmdate('D, d M Y H:i:s').' GMT';
header('Expires: 0'); // rfc2616 - Section 14.21
header('Last-Modified: ' . $gmnow);
header('Cache-Control: no-store, no-cache, must-revalidate'); // HTTP/1.1
header('Cache-Control: pre-check=0, post-check=0, max-age=0'); // HTTP/1.1
header('Pragma: no-cache'); // HTTP/1.0
@header('Content-Type: text/html; charset=utf-8');
@header('X-Robots-Tag: noindex');

$g5_path['path'] = '..';
include_once('install_common.php');
include_once ('../config.php');
include_once ('./install.inc.php');

// 라이선스에 동의하지 않았거나 서버 설정이 남아 있으면 첫 화면으로 보낸다.
if (!isset($_POST['agree']) || $_POST['agree'] !== '동의함' || $data_problem !== '') {
    header('Location: ./');
    exit;
}

$tmp_str = isset($_SERVER['SERVER_SOFTWARE']) ? $_SERVER['SERVER_SOFTWARE'] : '';
$ajax_token = md5($tmp_str.$_SERVER['REMOTE_ADDR'].dirname(dirname(__FILE__).'/'));
$is_rewrite_check = stripos($tmp_str, 'apache') !== false && install_make_rewrite_check('../'.G5_DATA_DIR);

install_page_head('정보 입력', 1);
?>
<form id="frm_install" method="post" action="./install_db.php" autocomplete="off">
<input type="hidden" name="use_rewrite" value="" id="use_rewrite">
<input type="hidden" name="ajax_token" value="<?php echo $ajax_token; ?>">

<section id="ins_input">
    <h1>정보를 입력해 주세요</h1>
    <p class="ins_lead">DB 정보는 호스팅 업체의 관리 화면에서 볼 수 있습니다.</p>

    <div class="ins_card">
        <h2>DB 연결</h2>
        <div class="ins_field">
            <label for="mysql_user">DB 아이디</label>
            <input name="mysql_user" type="text" id="mysql_user" autocapitalize="none" spellcheck="false" required>
        </div>
        <div class="ins_field">
            <label for="mysql_pass">DB 비밀번호</label>
            <div class="ins_pw"><input name="mysql_pass" type="password" id="mysql_pass" autocomplete="off"><button type="button" aria-controls="mysql_pass" aria-label="DB 비밀번호 보기">보기</button></div>
        </div>
        <div class="ins_field">
            <label for="mysql_db">DB 이름</label>
            <input name="mysql_db" type="text" id="mysql_db" autocapitalize="none" spellcheck="false" aria-describedby="mysql_db_hint" required>
            <p class="ins_hint" id="mysql_db_hint">카페24는 보통 DB 아이디와 같습니다.</p>
        </div>
        <details id="ins_more">
            <summary>DB 주소와 테이블 이름 바꾸기</summary>
            <div class="ins_field">
                <label for="mysql_host">DB 주소</label>
                <input name="mysql_host" type="text" value="localhost" id="mysql_host" autocapitalize="none" spellcheck="false" required>
            </div>
            <div class="ins_field">
                <label for="table_prefix">테이블 이름 앞에 붙일 글자</label>
                <input name="table_prefix" type="text" value="g5_" id="table_prefix" maxlength="20" pattern="[0-9A-Za-z_]+" autocapitalize="none" spellcheck="false" aria-describedby="table_prefix_hint" required>
                <p class="ins_hint" id="table_prefix_hint">영문자, 숫자, _ 만 쓸 수 있습니다. 쇼핑몰은 뒤에 shop_ 을 붙여 만듭니다.</p>
            </div>
        </details>
    </div>

    <div class="ins_card">
        <h2>관리자 계정</h2>
        <div class="ins_field">
            <label for="admin_id">아이디</label>
            <input name="admin_id" type="text" value="admin" id="admin_id" maxlength="20" pattern="[A-Za-z][0-9A-Za-z]{2,19}" autocapitalize="none" spellcheck="false" aria-describedby="admin_id_hint" required>
            <p class="ins_hint" id="admin_id_hint">영문자로 시작하는 영문자와 숫자 3~20자입니다.</p>
        </div>
        <div class="ins_field">
            <label for="admin_pass">비밀번호</label>
            <div class="ins_pw"><input name="admin_pass" type="password" id="admin_pass" autocomplete="new-password" required><button type="button" aria-controls="admin_pass" aria-label="관리자 비밀번호 보기">보기</button></div>
        </div>
        <div class="ins_field">
            <label for="admin_name">이름</label>
            <input name="admin_name" type="text" value="최고관리자" id="admin_name" required>
        </div>
        <div class="ins_field">
            <label for="admin_email">이메일</label>
            <input name="admin_email" type="email" id="admin_email" placeholder="name@example.com" required>
        </div>
    </div>

    <div class="ins_card">
        <label class="ins_chk"><input name="g5_shop_install" type="checkbox" value="1" id="g5_shop_install" checked><span>쇼핑몰도 설치<small>상품, 주문, 결제 기능을 함께 설치합니다.</small></span></label>
    </div>

    <p class="ins_error" id="ins_error" role="alert" tabindex="-1" hidden></p>
    <button type="submit" class="ins_btn" id="ins_submit">설치하기</button>
    <a class="ins_btn sub" href="./">이전</a>
</section>
</form>

<section id="ins_exists" hidden>
    <h1 tabindex="-1">이 DB에 다른 자료가 있습니다</h1>
    <p class="ins_lead">아직 아무것도 바꾸지 않았습니다.</p>
    <div class="ins_card">
        <div class="ins_note"><strong id="ins_exists_count"></strong>다른 사이트가 쓰고 있을 수 있어 그대로 두었습니다.</div>
        <div class="ins_field">
            <label for="new_prefix">새 사이트의 테이블 이름 앞에 붙일 글자</label>
            <input type="text" id="new_prefix" maxlength="20" autocapitalize="none" spellcheck="false" aria-describedby="new_prefix_hint">
            <p class="ins_hint" id="new_prefix_hint">겹치지 않는 이름을 골라 두었습니다. 기존 자료와 섞이지 않습니다.</p>
        </div>
    </div>
    <p class="ins_error" id="ins_exists_error" role="alert" tabindex="-1" hidden></p>
    <button type="button" class="ins_btn" id="ins_exists_go"></button>
    <button type="button" class="ins_btn sub" id="ins_exists_back">DB 정보 다시 입력</button>
</section>

<section id="ins_running" hidden>
    <h1 tabindex="-1">설치하고 있습니다</h1>
    <p class="ins_lead" role="status">끝나면 다음 화면으로 넘어갑니다. 창을 닫지 마세요.</p>
    <div class="ins_card"><div class="ins_bar"><i></i></div></div>
</section>

<script>
(function() {
    var f = document.getElementById('frm_install');
    var sections = ['ins_input', 'ins_exists', 'ins_running'];
    var steps = document.querySelectorAll('.ins_steps li');
    var checking = false;

    function el(id) { return document.getElementById(id); }

    function show(id) {
        for (var i = 0; i < sections.length; i++) el(sections[i]).hidden = sections[i] !== id;
        steps[1].className = id === 'ins_running' ? 'done' : 'on';
        steps[2].className = id === 'ins_running' ? 'on' : '';
        window.scrollTo(0, 0);
        var h = el(id).querySelector('h1');
        if (h.hasAttribute('tabindex')) h.focus();
    }

    function error(message) {
        var box = el(el('ins_exists').hidden ? 'ins_error' : 'ins_exists_error');
        box.textContent = message;
        box.hidden = !message;
        if (message) box.focus();
    }

    function busy(on) {
        checking = on;
        el('ins_submit').disabled = el('ins_exists_go').disabled = on;
        el('ins_submit').textContent = on ? 'DB 확인 중' : '설치하기';
    }

    function label() { el('ins_exists_go').textContent = el('new_prefix').value + ' 로 설치하기'; }

    // DB에 접속되는지, 같은 이름의 테이블이 있는지 먼저 확인하고 설치한다.
    function check() {
        if (checking) return;
        busy(true);
        error('');

        var data = [], names = ['mysql_host', 'mysql_user', 'mysql_pass', 'mysql_db', 'table_prefix', 'ajax_token'];
        for (var i = 0; i < names.length; i++) data.push(names[i] + '=' + encodeURIComponent(f.elements[names[i]].value));

        var xhr = new XMLHttpRequest();
        xhr.open('POST', './ajax.install.check.php');
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onload = function() {
            var r = null;
            try { r = JSON.parse(xhr.responseText); } catch (e) {}
            busy(false);

            if (!r) {
                error('DB를 확인하지 못했습니다. (HTTP ' + xhr.status + ') 입력한 DB 정보를 확인하고, 계속되면 서버의 PHP 오류 로그를 확인해 주세요.');
            } else if (r.error) {
                error(r.error);
            } else if (r.exists) {
                el('ins_exists_count').textContent = f.table_prefix.value + ' 로 시작하는 테이블 ' + r.count + '개';
                el('new_prefix').value = r.suggest;
                label();
                show('ins_exists');
            } else {
                show('ins_running');
                f.submit();
            }
        };
        xhr.onerror = function() {
            busy(false);
            error('서버에 연결하지 못했습니다. 잠시 뒤 다시 눌러 주세요.');
        };
        xhr.send(data.join('&'));
    }

    // 접어 둔 칸에 잘못된 값이 있으면 펼쳐서 보여 준다.
    el('ins_more').addEventListener('invalid', function() { this.open = true; }, true);

    f.addEventListener('submit', function(e) {
        e.preventDefault();
        check();
    });

    el('new_prefix').addEventListener('input', label);
    el('new_prefix').addEventListener('keydown', function(e) {
        if (e.keyCode === 13) el('ins_exists_go').click();
    });
    el('ins_exists_go').addEventListener('click', function() {
        var prefix = el('new_prefix').value;
        if (!/^[0-9A-Za-z_]+$/.test(prefix)) {
            error('영문자, 숫자, _ 만 쓸 수 있습니다.');
            return;
        }
        f.table_prefix.value = prefix;
        check();
    });
    el('ins_exists_back').addEventListener('click', function() {
        error('');
        el('ins_more').open = true;
        show('ins_input');
    });

    var eyes = document.querySelectorAll('.ins_pw button');
    for (var i = 0; i < eyes.length; i++) {
        eyes[i].addEventListener('click', function() {
            var input = this.previousElementSibling, hide = input.type === 'text';
            input.type = hide ? 'password' : 'text';
            this.textContent = hide ? '보기' : '숨기기';
            this.setAttribute('aria-label', this.getAttribute('aria-label').replace(/(보기|숨기기)$/, this.textContent));
        });
    }
<?php if ($is_rewrite_check) { ?>

    // 주소 규칙이 동작하는 서버이면 설치할 때 짧은 주소를 함께 설정한다.
    var rewrite = new XMLHttpRequest();
    rewrite.open('GET', '../<?php echo G5_DATA_DIR; ?>/rewrite_check/check');
    rewrite.onload = function() {
        if (rewrite.status === 200 && rewrite.responseText.replace(/\s/g, '') === 'rewrite-ok') el('use_rewrite').value = '1';
    };
    rewrite.send();
<?php } ?>
})();
</script>
<?php
install_page_tail();
