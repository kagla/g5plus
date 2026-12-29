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
    header('Location: '.(defined('G5_INSTALL_STEP_DIR') ? '../' : './'));
    exit;
}

$tmp_str = isset($_SERVER['SERVER_SOFTWARE']) ? $_SERVER['SERVER_SOFTWARE'] : '';
$ajax_token = md5($tmp_str.$_SERVER['REMOTE_ADDR'].dirname(dirname(__FILE__).'/'));
$is_rewrite_check = stripos($tmp_str, 'apache') !== false && install_make_rewrite_check('../'.G5_DATA_DIR);

$arrow = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 12H5M11 5.5L4.5 12l6.5 6.5"/></svg>';
// 로그인 화면(js/password_eye.js)과 같은 눈 모양
$eye = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="2.8"/><path class="off" d="M4.5 4.5l15 15"/></svg>';

install_page_head('정보 입력', 1, 'wide');
?>
<form id="frm_install" method="post" action="run/" autocomplete="off">
<input type="hidden" name="use_rewrite" value="" id="use_rewrite">
<input type="hidden" name="reset_key" value="" id="reset_key">
<input type="hidden" name="ajax_token" value="<?php echo $ajax_token; ?>">

<section id="ins_input">
    <a class="ins_back" href="./"><?php echo $arrow; ?>뒤로</a>
    <h1>정보를 입력해 주세요</h1>
    <p class="ins_lead">DB 정보는 호스팅 관리 화면에 있습니다. 카페24는 보통 DB 이름과 아이디가 같습니다.</p>

    <div class="ins_card">
        <h2>DB 연결</h2>
        <div class="ins_grid">
            <div class="ins_field">
                <label for="mysql_user">DB 아이디</label>
                <input name="mysql_user" type="text" id="mysql_user" autocapitalize="none" spellcheck="false" required>
            </div>
            <div class="ins_field">
                <label for="mysql_pass">DB 비밀번호</label>
                <div class="ins_pw"><input name="mysql_pass" type="password" id="mysql_pass" autocomplete="off"><button type="button" aria-controls="mysql_pass" aria-label="DB 비밀번호 보기"><?php echo $eye; ?></button></div>
            </div>
            <div class="ins_field">
                <label for="mysql_db">DB 이름</label>
                <input name="mysql_db" type="text" id="mysql_db" autocapitalize="none" spellcheck="false" required>
            </div>
            <div class="ins_field">
                <label for="mysql_host">DB 주소</label>
                <input name="mysql_host" type="text" value="localhost" id="mysql_host" autocapitalize="none" spellcheck="false" required>
            </div>
            <div class="ins_field">
                <label for="table_prefix">테이블 접두사</label>
                <input name="table_prefix" type="text" value="g5_" id="table_prefix" maxlength="20" pattern="[0-9A-Za-z_]+" title="영문자, 숫자, _ 만 쓸 수 있습니다." autocapitalize="none" spellcheck="false" required>
            </div>
        </div>
    </div>

    <div class="ins_card">
        <h2>관리자 계정</h2>
        <div class="ins_grid">
            <div class="ins_field">
                <label for="admin_id">아이디</label>
                <input name="admin_id" type="text" value="admin" id="admin_id" maxlength="20" pattern="[A-Za-z][0-9A-Za-z]{2,19}" title="영문자로 시작하는 영문자와 숫자 3~20자입니다." autocapitalize="none" spellcheck="false" required>
            </div>
            <div class="ins_field">
                <label for="admin_pass">비밀번호</label>
                <div class="ins_pw"><input name="admin_pass" type="password" id="admin_pass" autocomplete="new-password" required><button type="button" aria-controls="admin_pass" aria-label="관리자 비밀번호 보기"><?php echo $eye; ?></button></div>
            </div>
            <div class="ins_field">
                <label for="admin_name">이름</label>
                <input name="admin_name" type="text" value="최고관리자" id="admin_name" required>
            </div>
            <div class="ins_field ins_email">
                <label for="admin_email">이메일</label>
                <input name="admin_email" type="email" id="admin_email" placeholder="name@example.com" required>
            </div>
        </div>
    </div>

    <div class="ins_options">
        <label class="ins_chk"><input name="g5_shop_install" type="checkbox" value="1" id="g5_shop_install" checked><span>쇼핑몰도 설치</span></label>
        <label class="ins_chk"><input type="checkbox" id="want_reset"><span>기존 자료 지우고 새로 설치</span></label>
    </div>

    <p class="ins_error" id="ins_error" role="alert" tabindex="-1" hidden></p>
    <button type="submit" class="ins_btn" id="ins_submit">설치하기</button>
</section>
</form>

<section id="ins_exists" hidden>
    <button type="button" class="ins_back"><?php echo $arrow; ?>뒤로</button>
    <h1 tabindex="-1">이 DB에 다른 자료가 있습니다</h1>
    <p class="ins_lead">아직 아무것도 바꾸지 않았습니다.</p>
    <div class="ins_card">
        <div class="ins_note"><strong id="ins_exists_count"></strong>다른 사이트가 쓰고 있을 수 있어 그대로 두었습니다.</div>
        <div class="ins_field">
            <label for="new_prefix">새 사이트의 테이블 접두사</label>
            <input type="text" id="new_prefix" maxlength="20" autocapitalize="none" spellcheck="false" aria-describedby="new_prefix_hint">
            <p class="ins_hint" id="new_prefix_hint">겹치지 않는 이름을 골라 두었습니다. 기존 자료와 섞이지 않습니다.</p>
        </div>
    </div>
    <p class="ins_error" id="ins_exists_error" role="alert" tabindex="-1" hidden></p>
    <button type="button" class="ins_btn" id="ins_exists_go"></button>
    <button type="button" class="ins_btn sub" id="ins_exists_reset">기존 자료 지우고 새로 설치</button>
</section>

<section id="ins_reset" hidden>
    <button type="button" class="ins_back"><?php echo $arrow; ?>뒤로</button>
    <h1 tabindex="-1">기존 자료를 지울까요?</h1>
    <p class="ins_lead">아직 아무것도 지우지 않았습니다.</p>
    <div class="ins_card">
        <div class="ins_note bad"><strong id="ins_reset_count"></strong>회원, 게시글, 주문이 모두 지워지고 되돌릴 수 없습니다. 다른 사이트가 쓰는 테이블이면 그 사이트가 멈춥니다.</div>
        <p class="ins_tables" id="ins_reset_tables" tabindex="0" role="region" aria-label="지울 테이블"></p>
        <label class="ins_chk"><input type="checkbox" id="reset_agree"><span>위 테이블을 모두 지우는 데 동의합니다</span></label>
    </div>
    <button type="button" class="ins_btn danger" id="ins_reset_go" disabled></button>
    <button type="button" class="ins_btn sub" id="ins_reset_other">지우지 않고 다른 접두사로 설치</button>
</section>

<section id="ins_running" hidden>
    <h1 tabindex="-1">설치하고 있습니다</h1>
    <p class="ins_lead" role="status">끝나면 다음 화면으로 넘어갑니다. 창을 닫지 마세요.</p>
    <div class="ins_card"><div class="ins_bar"><i></i></div></div>
</section>

<script>
(function() {
    var f = document.getElementById('frm_install');
    var sections = ['ins_input', 'ins_exists', 'ins_reset', 'ins_running'];
    var steps = document.querySelectorAll('.ins_steps li');
    var checking = false;
    var reset_key = '';

    function el(id) { return document.getElementById(id); }

    function show(id) {
        for (var i = 0; i < sections.length; i++) el(sections[i]).hidden = sections[i] !== id;
        steps[1].className = id === 'ins_running' ? 'done' : 'on';
        steps[2].className = id === 'ins_running' ? 'on' : '';
        window.scrollTo(0, 0);
        var h = el(id).querySelector('h1');
        if (h.hasAttribute('tabindex')) h.focus();
    }

    // 확인 화면마다 주소를 다르게 하고, 뒤로 가기를 누르면 앞 화면을 보여 준다.
    function go(id) {
        show(id);
        history.pushState(null, '', location.pathname + (id === 'ins_input' ? '' : '#' + id.replace('ins_', '')));
    }

    window.addEventListener('popstate', function() {
        var id = 'ins_' + location.hash.slice(1);
        if ((id !== 'ins_exists' && id !== 'ins_reset') || !reset_key) id = 'ins_input';
        error('');
        if (id === 'ins_reset') show_reset(true);
        else show(id);
    });

    // 설치를 시작한 뒤 뒤로 가기로 돌아오면 입력 화면부터 다시 보여 준다.
    window.addEventListener('pageshow', function(e) {
        if (!e.persisted || el('ins_input').hidden === false) return;
        history.replaceState(null, '', location.pathname);
        show('ins_input');
    });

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
                el('ins_reset_count').textContent = f.table_prefix.value + ' 로 시작하는 테이블 ' + r.count + '개를 지웁니다';
                el('ins_reset_tables').textContent = r.tables.join('\n');
                el('ins_reset_go').textContent = r.count + '개 지우고 새로 설치';
                reset_key = r.key;
                if (el('want_reset').checked) show_reset();
                else go('ins_exists');
            } else {
                el('reset_key').value = '';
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

    // 지울 테이블을 보여 주고 다시 동의를 받는다.
    function show_reset(back) {
        error('');
        el('reset_agree').checked = false;
        el('ins_reset_go').disabled = true;
        if (back === true) show('ins_reset');
        else go('ins_reset');
    }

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
    // 브라우저의 뒤로 가기와 똑같이 움직인다.
    var backs = document.querySelectorAll('button.ins_back');
    for (var j = 0; j < backs.length; j++) backs[j].addEventListener('click', function() { history.back(); });
    el('ins_exists_reset').addEventListener('click', show_reset);
    el('ins_reset_other').addEventListener('click', function() {
        el('want_reset').checked = false;
        go('ins_exists');
    });
    el('reset_agree').addEventListener('change', function() { el('ins_reset_go').disabled = !this.checked; });
    el('ins_reset_go').addEventListener('click', function() {
        // 서버는 이 값으로, 화면에 보여 준 테이블과 지금 지울 테이블이 같은지 확인한다.
        el('reset_key').value = reset_key;
        this.disabled = true;
        show('ins_running');
        f.submit();
    });

    var eyes = document.querySelectorAll('.ins_pw button');
    for (var i = 0; i < eyes.length; i++) {
        eyes[i].addEventListener('click', function() {
            var input = this.previousElementSibling, hide = input.type === 'text';
            input.type = hide ? 'password' : 'text';
            this.className = hide ? '' : 'on';
            this.setAttribute('aria-label', this.getAttribute('aria-label').replace(/(보기|가리기)$/, hide ? '보기' : '가리기'));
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
