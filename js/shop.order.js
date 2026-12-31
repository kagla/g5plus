// 비회원 주문서는 양식 전송으로 열려 reload() 하면 다시 제출할지 묻는다. 같은 주소로 새로 연다.
var order_form_reopen = function() {
    location.replace(location.href.split("#")[0]);
};

var order_checkout_data = function() {
    return $("#forderform").find("input[name=g5_checkout_id], input[name=g5_checkout_nonce]").serialize();
};

var order_stock_check = function() {
    var result = "";
    // 어느 주문서인지 함께 보내, 다른 창에서 연 주문서와 섞이지 않게 한다.
    $.ajax({
        type: "POST",
        data: order_checkout_data(),
        url: g5_url+"/shop/ajax.orderstock.php",
        cache: false,
        async: false,
        success: function(data, textStatus, xhr) {
            result = data;
            // 안내를 확인한 뒤 바뀐 상품으로 주문서를 다시 보여 준다.
            if (data && xhr.getResponseHeader("X-G5-Order-Reopen")) {
                setTimeout(order_form_reopen, 0);
            }
        }
    });
    return result;
};

// 다른 창을 보다가 주문서로 돌아오면 그사이 상품이 바뀌었는지 바로 알려 준다. 이 파일은 jQuery 보다 먼저 읽힐 수 있다.
(function() {
    var checking = false;
    var check = function() {
        if (checking || !window.jQuery || document.visibilityState === "hidden") return;
        var data = order_checkout_data();
        if (!data) return;
        checking = true;
        $.post(g5_url+"/shop/ajax.orderstock.php", data+"&check_only=1", function(msg, textStatus, xhr) {
            if (msg && xhr.getResponseHeader("X-G5-Order-Reopen")) {
                alert(msg);
                order_form_reopen();
            }
        }).always(function() { checking = false; });
    };
    window.addEventListener("focus", check);
    document.addEventListener("visibilitychange", check);
})();
