<?php
if (!defined("_GNUBOARD_")) exit; // 개별 페이지 접근 불가

if (!defined('_SHOP_')) {
    $pop_division = 'comm';
} else {
    $pop_division = 'shop';
}

// PC와 모바일이 같은 소스를 쓰므로 모두 출력하고, 화면 폭에 맞지 않는 팝업은 CSS로 감춘다.
$sql = " select * from {$g5['new_win_table']}
          where '".G5_TIME_YMDHIS."' between nw_begin_time and nw_end_time
            and nw_division IN ( 'both', '".$pop_division."' )
          order by nw_id asc ";
$result = sql_query($sql, false);
?>

<!-- 팝업레이어 시작 { -->
<div id="hd_pop">
    <h2>팝업레이어 알림</h2>

<?php
for ($i=0; $nw=sql_fetch_array($result); $i++)
{
    // 이미 체크 되었다면 Continue
    if (isset($_COOKIE["hd_pops_{$nw['nw_id']}"]) && $_COOKIE["hd_pops_{$nw['nw_id']}"])
        continue;
?>

    <div id="hd_pops_<?php echo $nw['nw_id'] ?>" class="hd_pops hd_pops_<?php echo $nw['nw_device'] ?>" style="top:<?php echo $nw['nw_top']?>px;left:<?php echo $nw['nw_left']?>px">
        <div class="hd_pops_con" style="width:<?php echo $nw['nw_width'] ?>px;height:<?php echo $nw['nw_height'] ?>px">
            <?php echo conv_content($nw['nw_content'], 1); ?>
        </div>
        <div class="hd_pops_footer">
            <button class="hd_pops_reject hd_pops_<?php echo $nw['nw_id']; ?> <?php echo $nw['nw_disable_hours']; ?>"><strong><?php echo $nw['nw_disable_hours']; ?></strong>시간 동안 다시 열람하지 않습니다.</button>
            <button type="button" class="hd_pops_all" hidden>모두 닫기</button>
            <button class="hd_pops_close hd_pops_<?php echo $nw['nw_id']; ?>">닫기 <i class="fa fa-times" aria-hidden="true"></i></button>
        </div>
    </div>
<?php }
if ($i == 0) echo '<span class="sound_only">팝업레이어 알림이 없습니다.</span>';
?>
</div>

<script>
// 같은 자리에 겹친 팝업은 조금씩 비켜 놓는다. 그대로 두면 위의 것을 닫아도 아래 것이 보여 닫히지 않은 것처럼 보인다.
(function() {
    var placed = [];
    $(".hd_pops:visible").each(function() {
        var el = this;
        for (var n = 0; n < 20; n++) {
            var hidden = $.grep(placed, function(p) {
                return Math.abs(p.offsetTop - el.offsetTop) < 20
                    && el.offsetLeft <= p.offsetLeft + 20
                    && el.offsetLeft + el.offsetWidth >= p.offsetLeft + p.offsetWidth - 20;
            });
            if (!hidden.length) break;
            el.style.top = (parseInt(el.style.top, 10) || 0) + 28 + "px";
            el.style.left = (parseInt(el.style.left, 10) || 0) + 28 + "px";
        }
        // 화면 오른쪽 밖으로 나가면 닫기 단추를 누를 수 없으므로 안으로 당긴다.
        var over = el.getBoundingClientRect().right - (document.documentElement.clientWidth - 10);
        if (over > 0) el.style.left = (parseInt(el.style.left, 10) || 0) - over + "px";
        placed.push(el);
    });
})();

$(function() {
    // 두 개 이상 떠 있을 때만 "모두 닫기" 를 보여준다.
    function show_close_all() {
        $(".hd_pops_all").prop("hidden", $(".hd_pops:visible").length < 2);
    }
    show_close_all();
    $(window).on("resize", show_close_all);
    $(".hd_pops_all").click(function() {
        $(".hd_pops").css("display", "none");
    });

    $(".hd_pops_reject").click(function() {
        var id = $(this).attr('class').split(' ');
        var ck_name = id[1];
        var exp_time = parseInt(id[2]);
        $("#"+id[1]).css("display", "none");
        set_cookie(ck_name, 1, exp_time, g5_cookie_domain);
        show_close_all();
    });
    $('.hd_pops_close').click(function() {
        var idb = $(this).attr('class').split(' ');
        $('#'+idb[1]).css('display','none');
        show_close_all();
    });
    $("#hd").css("z-index", 1000);
});
</script>
<!-- } 팝업레이어 끝 -->