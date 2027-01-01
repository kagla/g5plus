<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if ($is_comment_write)
    add_javascript('<script src="'.G5_JS_URL.'/write_draft.js"></script>', 0);
?>

<script>
// 글자수 제한
var char_min = parseInt(<?php echo $comment_min ?>); // 최소
var char_max = parseInt(<?php echo $comment_max ?>); // 최대
</script>
<!-- 댓글 시작 { -->
<section id="bo_vc">
    <h2 class="bo_h"><span>댓글 <span class="cnt"><?php echo number_format($view['wr_comment']); ?></span></span></h2>
    <?php
    $cmt_amt = count($list);
    for ($i=0; $i<$cmt_amt; $i++) {
        $comment_id = $list[$i]['wr_id'];
        $is_cmt_reply = $list[$i]['wr_comment_reply'] !== '';
        $comment = $list[$i]['content'];
        // 답글 맨 앞의 @닉네임을 누르면 그 댓글로 간다. 그 댓글이 지워졌으면 색만 넣는다.
        $reply_to = '@'.get_text($list[$i]['reply_to']);
        if ($list[$i]['reply_to_add'])
            $comment = $reply_to.' '.$comment;
        if ($list[$i]['reply_to_id'] && strpos($comment, $reply_to) === 0)
            $comment = '<a href="#c_'.$list[$i]['reply_to_id'].'" class="cmt_to">'.$reply_to.'</a>'.substr($comment, strlen($reply_to));
        else if ($is_cmt_reply)
            $comment = preg_replace('/^@[^\s<&]+/', '<span class="cmt_to">$0</span>', $comment);
        /*
        if (strstr($list[$i]['wr_option'], "secret")) {
            $str = $str;
        }
        */
        $c_reply_href = $comment_common_url.'&amp;c_id='.$comment_id.'&amp;w=c#bo_vc_w';
        $c_edit_href = $comment_common_url.'&amp;c_id='.$comment_id.'&amp;w=cu#bo_vc_w';
        $is_comment_reply_edit = ($list[$i]['is_reply'] || $list[$i]['is_edit'] || $list[$i]['is_del']) ? 1 : 0;
	?>

    <article id="c_<?php echo $comment_id ?>" <?php if ($is_cmt_reply) { ?>class="cmt_reply" data-reply-to="<?php echo get_text($list[$i]['wr_name']) ?>"<?php } ?>>
        <span class="cmt_img" aria-hidden="true"><?php echo get_member_profile_img($list[$i]['mb_id']) ?></span>
        <header>
            <h3 class="sound_only"><?php echo get_text($list[$i]['wr_name']); ?>님의 <?php echo $is_cmt_reply ? '답글' : '댓글' ?></h3>
            <?php echo $list[$i]['name'] ?>
            <?php if ($view['mb_id'] && $view['mb_id'] === $list[$i]['mb_id']) { ?><span class="is_writer">글쓴이</span><?php } ?>
            <?php if ($is_ip_view) { ?>
            <span class="sound_only">아이피</span>
            <span class="cmt_ip">(<?php echo $list[$i]['ip']; ?>)</span>
            <?php } ?>
            <?php include(G5_SNS_PATH.'/view_comment_list.sns.php'); ?>
        </header>

        <!-- 댓글 출력 -->
        <div class="cmt_contents">
            <p>
                <?php if (strstr($list[$i]['wr_option'], "secret")) { ?><i class="fa fa-lock" aria-hidden="true"></i><span class="sound_only">비밀글</span><?php } ?>
                <?php echo $comment ?>
            </p>
            <div class="cmt_foot">
                <span class="sound_only">작성일</span>
                <time datetime="<?php echo date('Y-m-d\TH:i:sP', strtotime($list[$i]['wr_datetime'])) ?>"><?php echo date('y.m.d H:i:s', strtotime($list[$i]['wr_datetime'])) ?></time>
                <?php if ($list[$i]['is_reply']) { ?><a href="<?php echo $c_reply_href; ?>" class="cmt_reply_btn" onclick="comment_box('<?php echo $comment_id ?>', 'c'); return false;">답글쓰기</a><?php } ?>
            </div>
        </div>

        <?php if($is_comment_reply_edit) {
            if($w == 'cu') {
                $sql = " select wr_id, wr_content, mb_id from $write_table where wr_id = '$c_id' and wr_is_comment = '1' ";
                $cmt = sql_fetch($sql);
                if (isset($cmt)) {
                    if (!($is_admin || ((string)$member['mb_id'] === (string)$cmt['mb_id'] && $cmt['mb_id']))) {
                        $cmt['wr_content'] = '';
                    }
                    $c_wr_content = $cmt['wr_content'];
                }
            }
        ?>
        <?php if ($list[$i]['is_edit'] || $list[$i]['is_del']) { ?>
        <button type="button" class="cmt_more" aria-haspopup="dialog" title="더보기" data-id="<?php echo $comment_id ?>"<?php if ($list[$i]['is_edit']) { ?> data-edit="<?php echo $c_edit_href ?>"<?php } ?><?php if ($list[$i]['is_del']) { ?> data-del="<?php echo $list[$i]['del_link'] ?>"<?php } ?>><i class="fa fa-ellipsis-v" aria-hidden="true"></i><span class="sound_only"><?php echo get_text($list[$i]['wr_name']) ?>님의 <?php echo $is_cmt_reply ? '답글' : '댓글' ?> 더보기</span></button>
        <?php } ?>
        <?php } ?>

        <span id="edit_<?php echo $comment_id ?>" class="bo_vc_w"></span><!-- 수정 -->
        <span id="reply_<?php echo $comment_id ?>" class="bo_vc_w"></span><!-- 답변 -->

        <input type="hidden" value="<?php echo strstr($list[$i]['wr_option'],"secret") ?>" id="secret_comment_<?php echo $comment_id ?>">
        <textarea id="save_comment_<?php echo $comment_id ?>" style="display:none"><?php echo get_text($list[$i]['content1'], 0) ?></textarea>
    </article>
    <?php } ?>
    <?php if ($i == 0) { //댓글이 없다면 ?><p id="bo_vc_empty">등록된 댓글이 없습니다.</p><?php } ?>

</section>

<!-- 댓글의 ⋮ 단추를 누르면 그 옆에 뜨는 수정·삭제 메뉴. 모든 댓글이 함께 쓴다. 바깥을 누르거나 Esc, 스크롤로 닫힌다. -->
<dialog id="cmt_menu" aria-label="댓글 관리" tabindex="-1" autofocus>
    <a href="#" class="cmt_menu_edit">수정</a>
    <a href="#" class="cmt_menu_del">삭제</a>
</dialog>
<script>
$(function() {
    var menu = document.getElementById("cmt_menu"), id;

    $("#bo_vc").on("click", ".cmt_more", function() {
        var edit = this.getAttribute("data-edit"), del = this.getAttribute("data-del");

        id = this.getAttribute("data-id");
        $(".cmt_menu_edit", menu).attr("href", edit || "#").toggle(!!edit);
        $(".cmt_menu_del", menu).attr("href", del || "#").toggle(!!del);
        menu.showModal();

        // 단추 아래에 오른쪽 끝을 맞춰 둔다. 화면 아래가 모자라면 단추 위에 둔다.
        var btn = this.getBoundingClientRect(), top = btn.bottom + 2;
        if (top + menu.offsetHeight > window.innerHeight)
            top = btn.top - menu.offsetHeight - 2;
        menu.style.top = Math.max(top, 0) + "px";
        menu.style.left = Math.max(btn.right - menu.offsetWidth, 0) + "px";
    });
    $(menu).on("click", function(e) {
        if (e.target === menu) // 메뉴 바깥
            menu.close();
    });
    $(window).on("scroll resize", function() {
        if (menu.open) menu.close();
    });
    $(".cmt_menu_edit", menu).on("click", function(e) {
        e.preventDefault();
        menu.close();
        comment_box(id, "cu");
        document.getElementById("wr_content").focus();
    });
    $(".cmt_menu_del", menu).on("click", function(e) {
        if (!confirm("이 댓글을 삭제하시겠습니까?"))
            e.preventDefault();
    });
});

// @닉네임을 누르면 그 댓글로 가서 잠깐 표시한다. 주소는 바꾸지 않는다(#c_번호가 남으면 쓰던 댓글을 되살리지 않는다).
$("#bo_vc").on("click", "a.cmt_to", function(e) {
    var $to = $($(this).attr("href"));

    if (!$to.length) return;

    e.preventDefault();
    $("#bo_vc .cmt_on").removeClass("cmt_on");
    $to.attr("tabindex", -1)[0].focus({ preventScroll: true });
    $to[0].scrollIntoView({ block: "center", behavior: matchMedia("(prefers-reduced-motion: reduce)").matches ? "auto" : "smooth" });
    $to.addClass("cmt_on");
    setTimeout(function() { $to.removeClass("cmt_on"); }, 2500);
});
</script>
<!-- } 댓글 끝 -->

<?php if ($is_comment_write) {
    if($w == '')
        $w = 'c';
?>
<!-- 댓글 쓰기 시작 { -->
<aside id="bo_vc_w" class="bo_vc_w">
    <h2 class="sound_only">댓글쓰기</h2>
    <form name="fviewcomment" id="fviewcomment" action="<?php echo $comment_action_url; ?>" onsubmit="return fviewcomment_submit(this);" method="post" autocomplete="off" data-draft="<?php echo get_draft_key($bo_table, 'c', $wr_id) ?>">
    <input type="hidden" name="w" value="<?php echo $w ?>" id="w">
    <input type="hidden" name="bo_table" value="<?php echo $bo_table ?>">
    <input type="hidden" name="wr_id" value="<?php echo $wr_id ?>">
    <input type="hidden" name="comment_id" value="<?php echo $c_id ?>" id="comment_id">
    <input type="hidden" name="sca" value="<?php echo $sca ?>">
    <input type="hidden" name="sfl" value="<?php echo $sfl ?>">
    <input type="hidden" name="stx" value="<?php echo $stx ?>">
    <input type="hidden" name="spt" value="<?php echo $spt ?>">
    <input type="hidden" name="page" value="<?php echo $page ?>">
    <input type="hidden" name="is_good" value="">

    <span class="sound_only">내용</span>
    <?php if ($comment_min || $comment_max) { ?><strong id="char_cnt"><span id="char_count"></span>글자</strong><?php } ?>
    <textarea id="wr_content" name="wr_content" maxlength="10000" required class="required" title="내용" placeholder="댓글을 입력하세요" 
    <?php if ($comment_min || $comment_max) { ?>onkeyup="check_byte('wr_content', 'char_count');"<?php } ?>><?php echo get_text($c_wr_content); ?></textarea>
    <?php if ($comment_min || $comment_max) { ?><script> check_byte('wr_content', 'char_count'); </script><?php } ?>
    <script>
    $(document).on("keyup change", "textarea#wr_content[maxlength]", function() {
        var str = $(this).val()
        var mx = parseInt($(this).attr("maxlength"))
        if (str.length > mx) {
            $(this).val(str.substr(0, mx));
            return false;
        }
    });
    </script>
    <div class="bo_vc_w_wr">
        <div class="bo_vc_w_info">
            <?php if ($is_guest) { ?>
            <label for="wr_name" class="sound_only">이름<strong> 필수</strong></label>
            <input type="text" name="wr_name" value="<?php echo get_cookie("ck_sns_name"); ?>" id="wr_name" required class="frm_input required" size="25" placeholder="이름">
            <label for="wr_password" class="sound_only">비밀번호<strong> 필수</strong></label>
            <input type="password" name="wr_password" id="wr_password" autocomplete="new-password" required class="frm_input required" size="25" placeholder="비번 8자 이상">
            <?php if ($email_required) { ?>
            <input type="email" name="wr_email" id="wr_email" maxlength="100" required class="frm_input required" size="25" placeholder="이메일" title="이메일 (비밀번호 찾기용)">
            <?php } ?>
            <?php
            }
            ?>
            <?php
            if($board['bo_use_sns'] && ($config['cf_facebook_appid'] || $config['cf_twitter_key'])) {
            ?>
            <span class="sound_only">SNS 동시등록</span>
            <span id="bo_vc_send_sns"></span>
            <?php } ?>
            <?php if ($is_guest) { ?>
                <?php echo $captcha_html; ?>
            <?php } ?>
        </div>
        <div class="btn_confirm">
            <span class="chk_box">
                <input type="checkbox" name="wr_secret" value="secret" id="wr_secret" class="selec_chk">
                <label for="wr_secret"><span></span>비밀 댓글</label>
            </span>
            <button type="button" id="btn_cmt_cancel" class="bo_btn line" onclick="comment_box('', 'c');" hidden>취소</button>
            <button type="submit" id="btn_submit" class="bo_btn">댓글 등록</button>
        </div>
    </div>
    </form>
</aside>

<script>
var save_before = '';
var save_html = document.getElementById('bo_vc_w').innerHTML;

function good_and_write()
{
    var f = document.fviewcomment;
    if (fviewcomment_submit(f)) {
        f.is_good.value = 1;
        f.submit();
    } else {
        f.is_good.value = 0;
    }
}

function fviewcomment_submit(f)
{
    var pattern = /(^\s*)|(\s*$)/g; // \s 공백 문자

    f.is_good.value = 0;

    var subject = "";
    var content = "";
    $.ajax({
        url: g5_bbs_url+"/ajax.filter.php",
        type: "POST",
        data: {
            "subject": "",
            "content": f.wr_content.value
        },
        dataType: "json",
        async: false,
        cache: false,
        success: function(data, textStatus) {
            subject = data.subject;
            content = data.content;
        }
    });

    if (content) {
        alert("내용에 금지단어('"+content+"')가 포함되어있습니다");
        f.wr_content.focus();
        return false;
    }

    // 양쪽 공백 없애기
    var pattern = /(^\s*)|(\s*$)/g; // \s 공백 문자
    document.getElementById('wr_content').value = document.getElementById('wr_content').value.replace(pattern, "");
    // @닉네임만 있고 내용이 없는 답글도 막는다.
    if (!f.wr_content.value || f.wr_content.value == get_reply_to(f.comment_id.value, f.w.value).trim())
    {
        alert("댓글을 입력하여 주십시오.");
        f.wr_content.focus();
        return false;
    }
    if (char_min > 0 || char_max > 0)
    {
        check_byte('wr_content', 'char_count');
        var cnt = parseInt(document.getElementById('char_count').innerHTML);
        if (char_min > 0 && char_min > cnt)
        {
            alert("댓글은 "+char_min+"글자 이상 쓰셔야 합니다.");
            return false;
        } else if (char_max > 0 && char_max < cnt)
        {
            alert("댓글은 "+char_max+"글자 이하로 쓰셔야 합니다.");
            return false;
        }
    }

    if (typeof(f.wr_name) != 'undefined')
    {
        f.wr_name.value = f.wr_name.value.replace(pattern, "");
        if (f.wr_name.value == '')
        {
            alert('이름이 입력되지 않았습니다.');
            f.wr_name.focus();
            return false;
        }
    }

    if (typeof(f.wr_password) != 'undefined')
    {
        f.wr_password.value = f.wr_password.value.replace(pattern, "");
        if (f.wr_password.value == '')
        {
            alert('비밀번호가 입력되지 않았습니다.');
            f.wr_password.focus();
            return false;
        }
        if (f.w.value == 'c' && f.wr_password.value.length < 8)
        {
            alert('비밀번호는 8글자 이상 입력해 주십시오.');
            f.wr_password.focus();
            return false;
        }
    }

    <?php if($is_guest) echo chk_captcha_js();  ?>

    if (!set_comment_token(f))
        return false;

    document.getElementById("btn_submit").disabled = "disabled";

    return true;
}

// 답글에 답글을 달 때 본문 앞에 넣는 @닉네임
function get_reply_to(comment_id, work)
{
    var name = comment_id && work == 'c' ? document.getElementById('c_' + comment_id).getAttribute('data-reply-to') : '';

    return name ? '@' + name + ' ' : '';
}

function comment_box(comment_id, work)
{
    var el_id,
        form_el = 'fviewcomment',
        respond = document.getElementById(form_el);

    // 댓글 아이디가 넘어오면 답변, 수정
    if (comment_id)
    {
        if (work == 'c')
            el_id = 'reply_' + comment_id;
        else
            el_id = 'edit_' + comment_id;
    }
    else
        el_id = 'bo_vc_w';

    if (save_before != el_id)
    {
        if (save_before)
        {
            document.getElementById(save_before).style.display = 'none';
        }

        document.getElementById(el_id).style.display = '';
        document.getElementById(el_id).appendChild(respond);
        //입력값 초기화
        document.getElementById('wr_content').value = get_reply_to(comment_id, work);

        // 댓글 수정
        if (work == 'cu')
        {
            document.getElementById('wr_content').value = document.getElementById('save_comment_' + comment_id).value;
            if (typeof char_count != 'undefined')
                check_byte('wr_content', 'char_count');
            if (document.getElementById('secret_comment_'+comment_id).value)
                document.getElementById('wr_secret').checked = true;
            else
                document.getElementById('wr_secret').checked = false;
        }

        document.getElementById('comment_id').value = comment_id;
        document.getElementById('w').value = work;
        // 수정할 때는 댓글을 쓸 때 정한 비밀번호를 넣는다.
        $('#wr_password').attr('placeholder', work == 'cu' ? '비밀번호' : '비번 8자 이상');
        document.getElementById('btn_cmt_cancel').hidden = !comment_id;

        if(save_before)
            $("#captcha_reload").trigger("click");

        save_before = el_id;

        // 답글 칸은 바로 이어서 쓸 수 있게 글 끝에 커서를 둔다.
        if (comment_id && work == 'c') {
            var content = document.getElementById('wr_content');
            content.focus();
            content.setSelectionRange(content.value.length, content.value.length);
        }
    }
}

comment_box('', 'c'); // 댓글 입력폼이 보이도록 처리하기위해서 추가 (root님)
write_draft.watch_comment(document.getElementById('fviewcomment'));

<?php if($board['bo_use_sns'] && ($config['cf_facebook_appid'] || $config['cf_twitter_key'])) { ?>

$(function() {
    // sns 등록
    $("#bo_vc_send_sns").load(
        "<?php echo G5_SNS_URL; ?>/view_comment_write.sns.php?bo_table=<?php echo $bo_table; ?>",
        function() {
            save_html = document.getElementById('bo_vc_w').innerHTML;
        }
    );
});
<?php } ?>
</script>
<?php } ?>
<!-- } 댓글 쓰기 끝 -->
