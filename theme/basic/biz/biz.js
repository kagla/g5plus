// 업종 테마들이 함께 쓰는 동작
jQuery(function($) {
    // 위쪽 메뉴: 조금 내리면 is_stuck 이 붙는다.
    var $hd = $("#hd"), last_top = 0;
    $(window).on("scroll", function() {
        var top = $(window).scrollTop();
        $hd.toggleClass("is_stuck", top > 10).toggleClass("is_down", top > last_top && top > 200);
        $("#top_btn").toggleClass("is_top", top < 400).toggleClass("is_down", top > last_top); // 좁은 화면에서는 위로 올릴 때만 보인다
        last_top = top;
    }).trigger("scroll");
    $("#top_btn").on("click", function() { window.scrollTo({top: 0, behavior: "smooth"}); });

    // 바로 담기: 단추(data-cart 에 상품코드)를 누르면 장바구니에 넣고 화면 아래에 알린다.
    // 여러 상품을 한꺼번에 담을 때는 data-cart 에 상품코드를 쉼표로, data-names 에 이름을 | 로 나눠 적는다.
    $(document).on("click", "[data-cart]", function() {
        var $btn = $(this), ids = $btn.attr("data-cart").split(","), names = ($btn.attr("data-names") || $.trim($btn.find(".sound_only").text())).split("|"), data = {action: "cart_update", sw_direct: 0, it_id: ids};
        if ($btn.hasClass("is_busy") || !ids[0]) return;
        $.each(ids, function(i, id) {
            $.each({io_type: 0, io_id: "", io_value: names[i] || "", io_price: 0, ct_qty: $btn.data("qty") || 1}, function(name, value) { data[name + "[" + id + "][]"] = value; });
        });
        $btn.addClass("is_busy");
        $.post(g5_shop_url + "/ajax.action.php", data, null, "json").done(function(result) {
            if (result.error) return showToast($("<span>").text(result.error));
            showToast($("<span>").text("장바구니에 담았습니다. ").append($("<a>").attr("href", g5_shop_url + "/cart" + g5_php).text("장바구니 보기")));
            $.get(g5_shop_url + "/ajax.action.php", {action: "refresh_cart"}, function(html) {
                var count = $("<div>").html(html).find(".cart-count").first().text(), $cart = $(".hd_cart");
                if (!count) return;
                if (!$cart.find(".count").length) $cart.append('<span class="count"></span>');
                $cart.find(".count").text(count);
            }, "html");
        }).fail(function() {
            showToast($("<span>").text("담지 못했습니다. 잠시 뒤 다시 눌러 주세요."));
        }).always(function() { $btn.removeClass("is_busy"); });
    });
    function showToast($text) {
        var $toast = $("#s_toast");
        if (!$toast.length) $toast = $('<div id="s_toast" role="status"></div>').appendTo("body");
        clearTimeout($toast.data("timer"));
        $toast.empty().append($text);
        $toast.data("timer", setTimeout(function() { $toast.removeClass("is_on"); }, 4000));
        setTimeout(function() { $toast.addClass("is_on"); }, 20);
    }

    // 골라 보기: data-tabs 안의 단추(data-tab)를 누르면 같은 이름의 칸(data-panel)만 보인다.
    $("[data-tabs]").each(function() {
        var $box = $(this), $tabs = $box.find("[data-tab]"), $panels = $box.find("[data-panel]");
        $tabs.on("click", function() {
            var name = $(this).data("tab");
            $tabs.attr("aria-pressed", "false").filter(this).attr("aria-pressed", "true");
            $panels.each(function() { this.hidden = $(this).data("panel") !== name; });
        });
    });

    // 걸러 보기: data-filter 안의 단추(data-key)를 누르면 data-in 에 그 값이 있는 것만 보인다. 값이 비면 모두 보인다.
    $("[data-filter]").each(function() {
        var $box = $(this), $keys = $box.find("[data-key]");
        $keys.on("click", function() {
            var key = String($(this).data("key"));
            $keys.attr("aria-pressed", "false").filter(this).attr("aria-pressed", "true");
            $box.find("[data-in]").each(function() { this.hidden = key !== "" && (" " + $(this).data("in") + " ").indexOf(" " + key + " ") < 0; });
        });
    });

    // 주소 복사
    $(document).on("click", "[data-copy]", function() {
        var button = this, text = $(button).data("copy"), label = button.textContent;
        var done = function() { button.textContent = "복사했습니다"; setTimeout(function() { button.textContent = label; }, 1500); };
        if (navigator.clipboard) navigator.clipboard.writeText(text).then(done, function() { prompt("주소를 복사하세요.", text); });
        else prompt("주소를 복사하세요.", text);
    });

    // 신청서: 고른 것과 적은 것을 한 글로 묶어 비밀글로 보낸다. 제목은 누구나 볼 수 있으므로 고른 것을 적지 않고, 이름은 첫 글자만 남긴다.
    $("form[name=fsite]").on("submit", function(e) {
        var f = this, lines = [];
        $(f).find("[data-label]").each(function() {
            var value = $(this).is("fieldset") ? $(this).find("input:checked").val() : $(this).val();
            if (!value) return;
            lines.push($(this).data("label") + ": " + $.trim(value));
        });
        var name = $.trim($("#s_name").val());
        f.wr_content.value = lines.join("\n");
        f.wr_subject.value = $(f).data("subject") + " 신청합니다";
        f.wr_name.value = name.charAt(0) + new Array(Math.max(name.length, 2)).join("*");

        var token = site_form_check(f) && get_write_token(f.bo_table.value);
        if (!token) { e.preventDefault(); return; }
        if (!f.token) $(f).prepend('<input type="hidden" name="token">');
        f.token.value = token;
        $(f).find("button[type=submit]").prop("disabled", true);
    });
});
