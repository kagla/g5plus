<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

// 테마 미리보기
// 최고관리자가 미리보기를 켜면 그 관리자의 세션에만 고른 테마를 적어 두고, 실제 화면을 그 테마로 보여 준다.
// 방문자가 보는 테마와 환경설정의 cf_theme 은 바뀌지 않는다.

define('G5_THEME_PREVIEW_TIME', 7200); // 끝내지 않아도 이만큼(초) 지나면 꺼진다.

// 켜져 있는 미리보기. 꺼져 있거나 시간이 지났으면 빈 배열이다.
function get_theme_preview()
{
    global $is_admin;

    $preview = get_session('ss_theme_preview');

    if ($is_admin !== 'super' || !is_array($preview)) return array();
    if ($preview['time'] + G5_THEME_PREVIEW_TIME < G5_SERVER_TIME || !is_dir(G5_PATH.'/'.G5_THEME_DIR.'/'.$preview['theme'])) {
        end_theme_preview();
        return array();
    }

    return $preview;
}

// 테마 이름과 표시할 이름은 관리자 화면에서 확인한 값을 넘겨야 한다.
function start_theme_preview($theme, $name)
{
    set_session('ss_theme_preview', array(
        'theme' => $theme,
        'name'  => $name,
        'time'  => G5_SERVER_TIME,
    ));
}

function end_theme_preview()
{
    unset($_SESSION['ss_theme_preview']);
}

// 사용자 화면을 미리보기 테마로 연다. common.php 가 테마 경로를 정하기 전에 부른다.
function open_theme_preview($preview)
{
    define('G5_THEME_PREVIEW', $preview['theme']);

    add_replace('html_process_buffer', 'add_theme_preview_bar', 100, 1);
    set_error_handler('collect_theme_preview_missing', E_WARNING);
    register_shutdown_function('show_theme_preview_error');
}

// 테마가 불러오려다 찾지 못한 파일을 모은다. 경고는 평소처럼 기록되게 둔다.
function collect_theme_preview_missing($no=0, $message='')
{
    static $missing = array();

    if ($no && (error_reporting() & $no) && preg_match("#(?:include|require)(?:_once)?\(\): Failed opening (?:required )?'([^']+)'#", $message, $m)) {
        $file = get_theme_preview_path($m[1]);
        $missing[$file] = $file;
    }

    return $no ? false : $missing;
}

// 서버의 폴더 위치를 뺀 경로
function get_theme_preview_path($text)
{
    return str_replace(str_replace('\\', '/', G5_PATH).'/', '', str_replace('\\', '/', $text));
}

// 미리보기 안에서 옮겨 다닐 화면. 보여 줄 글이나 상품이 없는 화면은 넣지 않는다.
function get_theme_preview_links()
{
    global $g5;

    $links = array(array('첫 화면', G5_URL.'/'));

    $row = sql_fetch(" select bo_table, wr_id from {$g5['board_new_table']} where wr_id = wr_parent order by bn_id desc limit 1 ");
    $board = $row ? $row : sql_fetch(" select bo_table from {$g5['board_table']} order by bo_table limit 1 ");
    if (!empty($board['bo_table'])) $links[] = array('게시판 목록', get_pretty_url($board['bo_table']));
    if (!empty($row['wr_id'])) $links[] = array('게시글 보기', get_pretty_url($row['bo_table'], $row['wr_id']));

    if (defined('G5_USE_SHOP') && G5_USE_SHOP) {
        $links[] = array('쇼핑몰', G5_SHOP_URL.'/');
        $row = sql_fetch(" select ca_id from {$g5['g5_shop_category_table']} where ca_use = '1' order by ca_id limit 1 ");
        if (!empty($row['ca_id'])) $links[] = array('상품 목록', shop_category_url($row['ca_id']));
        $row = sql_fetch(" select it_id from {$g5['g5_shop_item_table']} where it_use = '1' order by it_id desc limit 1 ");
        if (!empty($row['it_id'])) $links[] = array('상품 상세', shop_item_url($row['it_id']));
    }

    return $links;
}

// 모든 화면 위에 미리보기 띠를 붙인다.
function add_theme_preview_bar($buffer)
{
    global $config;

    $preview = get_theme_preview();
    if (!$preview) return $buffer;

    $options = '';
    foreach (get_theme_preview_links() as $link) {
        $options .= '<option value="'.htmlspecialchars($link[1], ENT_QUOTES, 'UTF-8', false).'">'.$link[0].'</option>';
    }

    $apply = $config['cf_theme'] !== $preview['theme'];
    $missing = collect_theme_preview_missing();

    ob_start();
?>
<div id="g5_theme_preview"><template shadowrootmode="open">
<style>
:host {all:initial;position:fixed;top:0;left:0;right:0;z-index:2147483000;display:block}
@media print {:host {display:none}}
* {box-sizing:border-box;font-family:system-ui,"Malgun Gothic",sans-serif;font-size:14px;line-height:1.4}
div {display:flex;flex-wrap:wrap;align-items:center;gap:6px 10px;padding:6px 12px;background:#1c2430;color:#fff}
b {max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
p {flex:1;min-width:240px;margin:0;color:#c9d1dc;font-size:13px}
p.missing {flex-basis:100%;color:#ffd27a;word-break:break-all}
select, a {height:32px;margin:0;padding:0 10px;border:1px solid #66758a;border-radius:4px;background:#2b3646;color:#fff;cursor:pointer}
a {line-height:30px;text-decoration:none}
a.apply {border-color:#2f80ff;background:#1560d4}
select:focus-visible, a:focus-visible {outline:2px solid #fff;outline-offset:1px}
@media (max-width:600px) {
    div {gap:4px 6px;padding:6px 8px}
    b {flex:1;min-width:0}
    p {order:1;flex-basis:100%;font-size:12px;word-break:keep-all}
    select {width:92px}
    select, a {padding:0 8px;font-size:13px}
}
</style>
<div role="region" aria-label="테마 미리보기">
    <b><?php echo get_text($preview['name']); ?> 미리보기</b>
    <p>관리자에게만 보입니다. 글쓰기와 주문은 실제로 저장됩니다.</p>
    <select aria-label="화면 이동"><option value="">화면 이동</option><?php echo $options; ?></select>
    <?php if ($apply) { ?><a class="apply" href="<?php echo G5_ADMIN_URL; ?>/theme.php#preview_apply">테마 적용</a><?php } ?>
    <a href="<?php echo G5_ADMIN_URL; ?>/theme_preview.php?end=1">끝내기</a>
    <?php if ($missing) { ?><p class="missing">이 테마에 없는 파일이 있어 화면이 제대로 나오지 않을 수 있습니다: <?php echo get_text(implode(', ', $missing)); ?></p><?php } ?>
</div>
</template></div>
<script>
(function() {
    var host = document.getElementById("g5_theme_preview"), root = host.shadowRoot, moved = [];
    if (!root) return;

    root.querySelector("select").onchange = function() { if (this.value) location.href = this.value; };

    // 띠의 높이만큼 화면을 내리고, 위에 붙는 머리글도 띠에 가리지 않게 내린다.
    // 스크롤하면 붙는 머리글이 있어 스크롤할 때도 보되, 붙는 방식이 그대로인 것은 다시 건드리지 않는다.
    function put(el, top, priority) {
        var transition = el.style.transition;
        el.style.transition = "none";
        el.style.setProperty("top", top, priority);
        el.offsetHeight;
        el.style.transition = transition;
    }
    function place() {
        var height = host.offsetHeight;
        document.documentElement.style.setProperty("margin-top", height + "px", "important");
        moved = moved.filter(function(item) {
            if (item.height === height && item.el.isConnected && getComputedStyle(item.el).position === item.position) return true;
            put(item.el, item.top, item.priority);
            return false;
        });
        document.querySelectorAll("#hd, header, nav, header *, #hd *").forEach(function(el) {
            var style = getComputedStyle(el), position = style.position, top = parseFloat(style.top), box;
            if (!/^(fixed|sticky|absolute)$/.test(position) || !(top < height) || moved.some(function(item) { return item.el === el; })) return;
            box = el.getBoundingClientRect();
            if (position !== "sticky" && (!box.height || box.top >= height)) return;
            if (position === "absolute" && ((el.offsetParent && el.offsetParent !== document.body) || box.top + window.pageYOffset >= height)) return;
            moved.push({el: el, position: position, height: height, top: el.style.getPropertyValue("top"), priority: el.style.getPropertyPriority("top")});
            put(el, top + height + "px", "important");
        });
    }
    var wait = 0;
    function later() { if (!wait) wait = requestAnimationFrame(function() { wait = 0; place(); }); }
    place();
    addEventListener("load", later);
    addEventListener("resize", later);
    addEventListener("scroll", later, {passive: true});
})();
</script>
<?php
    $bar = ob_get_clean();
    $pos = strripos($buffer, '</body>');

    return $pos === false ? $buffer.$bar : substr($buffer, 0, $pos).$bar.substr($buffer, $pos);
}

// 테마의 오류로 화면이 끊기면 빈 화면 대신 까닭과 돌아갈 곳을 보여 준다.
function show_theme_preview_error()
{
    $error = error_get_last();
    if (!$error || !in_array($error['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR), true)) return;

    $preview = get_theme_preview();
    if (!$preview) return;

    while (ob_get_level() > 0 && @ob_end_clean());
    if (!headers_sent()) {
        header('HTTP/1.1 500 Internal Server Error', true, 500); // 앞에서 header('HTTP/...') 를 쓴 화면도 있다
        header('Content-Type: text/html; charset=utf-8');
    }

    $message = explode("\n", get_theme_preview_path($error['message']));
    $missing = collect_theme_preview_missing();
?>
<!doctype html>
<html lang="ko">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>테마 미리보기 오류</title>
<style>
body {max-width:640px;margin:0 auto;padding:48px 20px;background:#f4f5f7;color:#1c2430;font:16px/1.6 system-ui,"Malgun Gothic",sans-serif}
h1 {margin:0 0 12px;font-size:22px}
code {display:block;margin:16px 0;padding:12px;border-radius:6px;background:#fff;font-size:13px;word-break:break-all}
a {display:inline-block;padding:8px 16px;border-radius:4px;background:#1560d4;color:#fff;text-decoration:none}
</style>
</head>
<body>
<h1><?php echo get_text($preview['name']); ?> 테마로 이 화면을 열지 못했습니다</h1>
<p>테마에 빠진 파일이나 이 버전과 맞지 않는 코드가 있습니다. 방문자가 보는 화면에는 영향이 없습니다.</p>
<code><?php echo get_text($message[0]); ?><br><?php echo get_text(get_theme_preview_path($error['file'])).' '.(int) $error['line']; ?>번째 줄</code>
<?php if ($missing) { ?><p>없는 파일</p><code><?php echo get_text(implode(', ', $missing)); ?></code><?php } ?>
<p><a href="<?php echo G5_ADMIN_URL; ?>/theme_preview.php?end=1">미리보기 끝내기</a></p>
</body>
</html>
<?php
}
