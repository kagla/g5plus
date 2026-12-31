// 장바구니에 담아도 보던 화면에 그대로 있고, 담았다는 것과 장바구니로 가는 단추를 아래쪽에 보여 준다.
var shopCart = (function() {
    var box, timer, sending = false;

    // 머리글의 장바구니 주소를 그대로 쓴다. 확장자를 붙일지는 서버가 정해 두었다.
    function cart_url() {
        return jQuery(".hd_cart").attr("href") || g5_shop_url + "/cart.php";
    }

    function hide() {
        clearTimeout(timer);
        if (box) box.className = "";
    }

    function wait() {
        clearTimeout(timer);
        timer = setTimeout(hide, 6000);
    }

    // 머리글의 장바구니 수와 옆에 열리는 장바구니를 새로 고친다.
    function refresh() {
        jQuery.get(g5_shop_url + "/ajax.action.php", {action: "refresh_cart"}, function(html) {
            var $side = jQuery("<div>").html(jQuery.parseHTML(html));
            var count = parseInt($side.find(".cart-count").text(), 10) || 0;
            var $icon = jQuery(".hd_cart");

            jQuery(".qk_con_wr .sbsk").html($side.find(".sbsk").html());
            $icon.find(".count").remove();
            if (count) $icon.append(jQuery('<span class="count">').text(count));
        }, "html");
    }

    function notice() {
        if (!box) {
            box = document.createElement("div");
            box.id = "cart_notice";
            box.setAttribute("role", "status");
            document.body.appendChild(box);
            jQuery(box).on("mouseenter focusin", function() { clearTimeout(timer); })
                .on("mouseleave focusout", wait)
                .on("click", "button", hide);
        }
        box.innerHTML = "";
        // 화면 낭독기가 새로 담은 것마다 읽도록 상자를 먼저 두고 글을 넣는다.
        setTimeout(function() {
            jQuery(box).append("<p>장바구니에 담았습니다.</p>",
                jQuery("<a>장바구니 보기</a>").attr("href", cart_url()),
                '<button type="button"><i class="fa fa-times" aria-hidden="true"></i><span class="sound_only">알림 닫기</span></button>');
            box.className = "on";
            wait();
        }, 30);
        refresh();
    }

    // 담기 양식을 화면을 옮기지 않고 보낸다. 언제나 false 를 돌려주어 양식이 그대로 전송되지 않게 한다.
    function add(form) {
        if (sending) return false;
        sending = true;
        jQuery.ajax({
            type: "POST",
            url: g5_shop_url + "/cartupdate.php",
            data: jQuery(form).serialize() + "&cart_ajax=1",
            dataType: "json",
            cache: false
        }).done(function(data) {
            if (data.error) alert(data.error);
            else notice();
        }).fail(function() {
            // 답을 받지 못했을 때 다시 보내면 두 번 담길 수 있으므로 장바구니에서 확인하게 한다.
            alert("장바구니에 담겼는지 확인하지 못했습니다.\n장바구니를 확인해 주세요.");
        }).always(function() {
            sending = false;
        });
        return false;
    }

    return {add: add, notice: notice};
})();
