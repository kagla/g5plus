<?php
if (!defined("_GNUBOARD_")) exit; // 개별 페이지 접근 불가
include_once(G5_LIB_PATH.'/thumbnail.lib.php');

// add_stylesheet('css 구문', 출력순서); 숫자가 작을 수록 먼저 출력됨
add_stylesheet('<link rel="stylesheet" href="'.get_theme_url('board/style.css').'">', 0);
?>

<script src="<?php echo G5_JS_URL; ?>/viewimageresize.js"></script>

<!-- 게시물 읽기 시작 { -->

<article id="bo_v" style="max-width:<?php echo $width; ?>">
    <header>
        <p id="bo_v_where">
            <a href="<?php echo $list_href ?>"><?php echo $board['bo_subject'] ?></a>
            <?php if ($category_name) { ?><span class="sound_only">분류</span> <?php echo $view['ca_name']; ?><?php } ?>
        </p>
        <h2 id="bo_v_title"><?php echo cut_str(get_text($view['wr_subject']), 70); // 글제목 출력 ?></h2>

        <div id="bo_v_info">
            <span class="bo_v_img" aria-hidden="true"><?php echo get_member_profile_img($view['mb_id']) ?></span>
            <div class="bo_v_by">
                <span class="bo_v_name"><span class="sound_only">작성자</span> <?php echo $view['name'] ?><?php if ($is_ip_view) { echo "&nbsp;($ip)"; } ?></span>
                <div class="bo_v_meta">
                    <span><span class="sound_only">작성일</span> <time datetime="<?php echo date('Y-m-d\TH:i:sP', strtotime($view['wr_datetime'])) ?>"><?php echo date('y.m.d H:i:s', strtotime($view['wr_datetime'])) ?></time></span>
                    <span>조회 <?php echo number_format($view['wr_hit']) ?></span>
                    <a href="#bo_vc">댓글 <?php echo number_format($view['wr_comment']) ?></a>
                </div>
            </div>

            <ul class="bo_v_tool">
                <?php if ($scrap_href) { ?><li><a href="<?php echo $scrap_href; ?>" target="_blank" onclick="win_scrap(this.href); return false;"><i class="fa fa-bookmark-o" aria-hidden="true"></i> 스크랩</a></li><?php } ?>
                <li><button type="button" id="btn_copy_url" data-url="<?php echo get_pretty_url($bo_table, $wr_id); ?>"><i class="fa fa-link" aria-hidden="true"></i> <span aria-live="polite">주소 복사</span></button></li>
            </ul>
        </div>
    </header>

    <section id="bo_v_atc">
        <h2 id="bo_v_atc_title">본문</h2>
        <?php
        // 파일 출력
        $v_img_count = count($view['file']);
        if($v_img_count) {
            echo "<div id=\"bo_v_img\">\n";

            foreach($view['file'] as $view_file) {
                echo get_file_thumbnail($view_file);
            }

            echo "</div>\n";
        }
         ?>

        <?php if (function_exists('print_site_view_fields')) print_site_view_fields(); ?>

        <!-- 본문 내용 시작 { -->
        <div id="bo_v_con" class="ed_con is_post"><?php echo get_view_thumbnail($view['content']); ?></div>
        <?php //echo $view['rich_content']; // {이미지:0} 과 같은 코드를 사용할 경우 ?>
        <!-- } 본문 내용 끝 -->

        <?php if ($is_signature) { ?><p><?php echo $signature ?></p><?php } ?>


        <!--  추천 비추천 시작 { -->
        <?php if ($good_href || $nogood_href) { ?>
        <div id="bo_v_act">
            <?php if ($good_href) { ?>
            <span class="bo_v_act_gng">
                <a href="<?php echo $good_href.'&amp;'.$qstr ?>" id="good_button" class="bo_btn line bo_v_good" role="button" aria-pressed="<?php echo $my_good === 'good' ? 'true' : 'false' ?>"><i class="fa fa-thumbs-o-up" aria-hidden="true"></i> 추천 <strong><?php echo number_format($view['wr_good']) ?></strong></a>
                <b id="bo_v_act_good" role="status"></b>
            </span>
            <?php } ?>
            <?php if ($nogood_href) { ?>
            <span class="bo_v_act_gng">
                <a href="<?php echo $nogood_href.'&amp;'.$qstr ?>" id="nogood_button" class="bo_btn line" role="button" aria-pressed="<?php echo $my_good === 'nogood' ? 'true' : 'false' ?>"><i class="fa fa-thumbs-o-down" aria-hidden="true"></i> 비추천 <strong><?php echo number_format($view['wr_nogood']) ?></strong></a>
                <b id="bo_v_act_nogood" role="status"></b>
            </span>
            <?php } ?>
        </div>
        <?php } else if ($board['bo_use_good'] || $board['bo_use_nogood']) {
            // 로그인하지 않았을 때도 같은 단추를 보여주고, 누르면 로그인한 뒤 이 글로 돌아오게 한다.
            $good_login_href = G5_BBS_URL.'/login.php?url='.urlencode(get_pretty_url($bo_table, $wr_id));
        ?>
        <div id="bo_v_act">
            <?php if ($board['bo_use_good']) { ?><a href="<?php echo $good_login_href ?>" class="bo_btn line bo_v_good bo_v_good_login"><i class="fa fa-thumbs-o-up" aria-hidden="true"></i> 추천 <strong><?php echo number_format($view['wr_good']) ?></strong></a><?php } ?>
            <?php if ($board['bo_use_nogood']) { ?><a href="<?php echo $good_login_href ?>" class="bo_btn line bo_v_good_login"><i class="fa fa-thumbs-o-down" aria-hidden="true"></i> 비추천 <strong><?php echo number_format($view['wr_nogood']) ?></strong></a><?php } ?>
        </div>
        <?php } ?>
        <!-- }  추천 비추천 끝 -->

        <?php include_once(G5_SNS_PATH."/view.sns.php"); ?>
    </section>

    <?php
    $cnt = 0;
    if ($view['file']['count']) {
        for ($i=0; $i<count($view['file']); $i++) {
            if (isset($view['file'][$i]['source']) && $view['file'][$i]['source'] && !$view['file'][$i]['view'])
                $cnt++;
        }
    }
	?>

    <?php if($cnt) { ?>
    <!-- 첨부파일 시작 { -->
    <section id="bo_v_file" class="bo_v_sub">
        <h2 class="sound_only">첨부파일</h2>
        <ul>
        <?php
        // 가변 파일
        for ($i=0; $i<count($view['file']); $i++) {
            if (isset($view['file'][$i]['source']) && $view['file'][$i]['source'] && !$view['file'][$i]['view']) {
         ?>
            <li>
                <i class="fa fa-paperclip" aria-hidden="true"></i>
                <a href="<?php echo $view['file'][$i]['href'];  ?>" class="view_file_download" title="<?php echo $view['file'][$i]['datetime'] ?> 등록"><?php echo $view['file'][$i]['source'] ?></a>
                <?php if ($view['file'][$i]['content']) { ?><span><?php echo $view['file'][$i]['content'] ?></span><?php } ?>
                <span class="bo_v_file_cnt"><?php echo $view['file'][$i]['size'] ?>, <?php echo number_format($view['file'][$i]['download']) ?>회 받음</span>
            </li>
        <?php
            }
        }
         ?>
        </ul>
    </section>
    <!-- } 첨부파일 끝 -->
    <?php } ?>

    <?php if(isset($view['link']) && array_filter($view['link'])) { ?>
    <!-- 관련링크 시작 { -->
    <section id="bo_v_link" class="bo_v_sub">
        <h2 class="sound_only">관련링크</h2>
        <ul>
        <?php
        // 링크
        $cnt = 0;
        for ($i=1; $i<=count($view['link']); $i++) {
            if ($view['link'][$i]) {
                $cnt++;
                $link = cut_str($view['link'][$i], 70);
            ?>
            <li>
                <i class="fa fa-link" aria-hidden="true"></i>
                <a href="<?php echo $view['link_href'][$i] ?>" target="_blank"><?php echo $link ?></a>
                <span class="bo_v_link_cnt"><?php echo number_format($view['link_hit'][$i]) ?>회 연결</span>
            </li>
            <?php
            }
        }
        ?>
        </ul>
    </section>
    <!-- } 관련링크 끝 -->
    <?php } ?>
    
    <!-- 게시물 버튼 시작 { -->
    <ul id="bo_v_btn">
        <li><a href="<?php echo $list_href ?>" class="bo_btn line">목록</a></li>
        <?php if ($reply_href) { ?><li><a href="<?php echo $reply_href ?>" class="bo_btn line bo_v_reply">답변</a></li><?php } ?>
        <?php if ($search_href) { ?><li><a href="<?php echo $search_href ?>" class="bo_btn line">검색 목록</a></li><?php } ?>
        <?php if ($update_href || $delete_href || $copy_href || $move_href) { ?>
        <li class="bo_v_manage"><!-- 넓은 화면에서는 단추로 늘어놓고, 좁은 화면에서는 ⋮ 단추를 누르면 메뉴로 보여준다 -->
            <button type="button" class="bo_btn line bo_v_more" aria-expanded="false" aria-controls="bo_v_manage"><i class="fa fa-ellipsis-v" aria-hidden="true"></i><span class="sound_only">글 관리</span></button>
            <ul id="bo_v_manage">
                <?php if ($update_href) { ?><li><a href="<?php echo $update_href ?>" class="bo_btn line">수정</a></li><?php } ?>
                <?php if ($delete_href) { ?><li><a href="<?php echo $delete_href ?>" class="bo_btn line bo_v_del" onclick="del(this.href); return false;">삭제</a></li><?php } ?>
                <?php if ($copy_href) { ?><li><a href="<?php echo $copy_href ?>" class="bo_btn line" onclick="board_move(this.href); return false;">복사</a></li><?php } ?>
                <?php if ($move_href) { ?><li><a href="<?php echo $move_href ?>" class="bo_btn line" onclick="board_move(this.href); return false;">이동</a></li><?php } ?>
            </ul>
        </li>
        <?php } ?>
        <?php if ($write_href) { ?><li class="is_write"><a href="<?php echo $write_href ?>" class="bo_btn"><i class="fa fa-pencil" aria-hidden="true"></i> 글쓰기</a></li><?php } ?>
    </ul>
    <!-- } 게시물 버튼 끝 -->

    <?php
    // 코멘트 입출력
    include_once(G5_BBS_PATH.'/view_comment.php');
    ?>

    <?php if ($prev_href || $next_href) { ?>
    <ul class="bo_v_nb">
        <?php if ($prev_href) { ?><li><span class="nb_tit">이전글</span><a href="<?php echo $prev_href ?>"><?php echo $prev_wr_subject;?></a><span class="nb_date"><?php echo substr($prev_wr_date, 2, 8); ?></span></li><?php } ?>
        <?php if ($next_href) { ?><li><span class="nb_tit">다음글</span><a href="<?php echo $next_href ?>"><?php echo $next_wr_subject;?></a><span class="nb_date"><?php echo substr($next_wr_date, 2, 8); ?></span></li><?php } ?>
    </ul>
    <?php } ?>
</article>
<!-- } 게시판 읽기 끝 -->

<script>
<?php if ($board['bo_download_point'] < 0) { ?>
$(function() {
    $("a.view_file_download").click(function() {
        if(!g5_is_member) {
            alert("다운로드 권한이 없습니다.\n회원이시라면 로그인 후 이용해 보십시오.");
            return false;
        }

        var msg = "파일을 다운로드 하시면 포인트가 차감(<?php echo number_format($board['bo_download_point']) ?>점)됩니다.\n\n포인트는 게시물당 한번만 차감되며 다음에 다시 다운로드 하셔도 중복하여 차감하지 않습니다.\n\n그래도 다운로드 하시겠습니까?";

        if(confirm(msg)) {
            var href = $(this).attr("href")+"&js=on";
            $(this).attr("href", href);

            return true;
        } else {
            return false;
        }
    });
});
<?php } ?>

function board_move(href)
{
    window.open(href, "boardmove", "left=50, top=50, width=500, height=550, scrollbars=1");
}
</script>

<script>
$(function() {
    $("a.view_image").click(function() {
        window.open(this.href, "large_image", "location=yes,links=no,toolbar=no,top=10,left=10,width=10,height=10,resizable=yes,scrollbars=no,status=no");
        return false;
    });

    // 추천, 비추천: 다시 누르면 취소, 다른 쪽을 누르면 그쪽으로 옮긴다.
    $("#good_button, #nogood_button").click(function() {
        excute_good(this.href, $(this), $(this.id == "good_button" ? "#bo_v_act_good" : "#bo_v_act_nogood"));
        return false;
    }).keydown(function(e) {
        if (e.key === " ") {
            e.preventDefault();
            $(this).click();
        }
    });

    // 좁은 화면의 글 관리 메뉴. 메뉴 밖을 누르거나 Esc 를 누르면 닫힌다.
    var $more = $(".bo_v_more");
    $more.click(function() {
        $more.attr("aria-expanded", String($more.attr("aria-expanded") !== "true"));
        // 단추의 오른쪽 끝에 맞추되, 화면 왼쪽으로 벗어나면 왼쪽 끝에 맞춘다.
        var $menu = $("#bo_v_manage").css({left: "", right: ""});
        if ($menu[0].getBoundingClientRect().left < 0) $menu.css({left: 0, right: "auto"});
    });
    $(document).on("click", function(e) {
        if (!$(e.target).closest(".bo_v_more").length) $more.attr("aria-expanded", "false");
    }).on("keydown", function(e) {
        if (e.key === "Escape" && $more.attr("aria-expanded") === "true") $more.attr("aria-expanded", "false").focus();
    });

    $(".bo_v_good_login").click(function() {
        return confirm("회원만 추천 또는 비추천 하실 수 있습니다.\n로그인하시겠습니까?");
    });

    // 주소 복사. http 주소에서는 clipboard 를 쓸 수 없어 입력칸을 거쳐 복사한다.
    $("#btn_copy_url").click(function() {
        var url = $(this).data("url"), $text = $(this).find("span");

        function copied(ok) {
            $text.text(ok ? "복사했습니다" : "복사하지 못했습니다");
            setTimeout(function() { $text.text("주소 복사"); }, 2000);
        }

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(url).then(function() { copied(true); }, function() { copied(false); });
            return;
        }

        var $input = $("<input type=\"text\" readonly>").val(url).css({position:"fixed", top:0, opacity:0}).appendTo("body");
        $input[0].select();
        copied(document.execCommand("copy"));
        $input.remove();
    });

    // 이미지 리사이즈
    $("#bo_v_atc").viewimageresize();
});

var is_good_busy = false;

function excute_good(href, $el, $tx)
{
    // 응답이 오기 전에 또 누르면 추천했다가 바로 취소되므로 기다린다.
    if (is_good_busy) return;
    is_good_busy = true;

    $.post(
        href,
        { js: "on" },
        function(data) {
            if(data.error) {
                alert(data.error);
                return false;
            }

            var name = $el.is("#nogood_button") ? "비추천" : "추천";

            $("#good_button").attr("aria-pressed", String(data.flag === "good")).find("strong").text(number_format(data.good));
            $("#nogood_button").attr("aria-pressed", String(data.flag === "nogood")).find("strong").text(number_format(data.nogood));

            $("#bo_v_act_good, #bo_v_act_nogood").stop(true).hide().css("opacity", "");
            $tx.text(data.flag ? "이 글을 " + name + "하셨습니다." : name + "을 취소하셨습니다.").fadeIn(200).delay(2500).fadeOut(200);
        }, "json"
    ).fail(function() {
        alert("보내지 못했습니다. 잠시 뒤 다시 눌러 주십시오.");
    }).always(function() {
        is_good_busy = false;
    });
}
</script>
<!-- } 게시글 읽기 끝 -->