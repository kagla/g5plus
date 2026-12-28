// 라이트모드와 다크모드 바꾸기
// 고른 값은 쿠키(ck_color_mode)에 담는다. 기기 설정과 같은 값을 고르면 쿠키를 지워 다시 기기 설정을 따른다.
(function() {
    var html = document.documentElement;
    var system = window.matchMedia ? window.matchMedia("(prefers-color-scheme: dark)") : null;

    function system_mode() {
        return system && system.matches ? "dark" : "light";
    }

    function save(mode) {
        var follow = (mode === system_mode());
        var expires = new Date();
        expires.setTime(expires.getTime() + (follow ? -1 : 365) * 86400000);
        document.cookie = "ck_color_mode=" + mode + "; path=" + (window.g5_cookie_path || "/") + "; expires=" + expires.toUTCString() + "; SameSite=Lax"
            + (location.protocol === "https:" ? "; Secure" : "")
            + (g5_cookie_domain ? "; domain=" + g5_cookie_domain : "");
        html.setAttribute("data-color-follow", follow ? "system" : "user");
    }

    function label() {
        var btn = document.getElementById("btn_color_mode");
        if (!btn) return;
        var text = html.getAttribute("data-color") === "dark" ? "라이트모드로 보기" : "다크모드로 보기";
        btn.setAttribute("title", text);
        btn.setAttribute("aria-label", text);
    }

    document.addEventListener("click", function(e) {
        var btn = e.target.closest ? e.target.closest("#btn_color_mode") : null;
        if (!btn) return;
        var mode = html.getAttribute("data-color") === "dark" ? "light" : "dark";
        html.setAttribute("data-color", mode);
        save(mode);
        label();
    });

    // 기기 설정을 따르는 동안에는 기기 설정이 바뀌면 바로 따라간다.
    if (system && system.addEventListener) {
        system.addEventListener("change", function() {
            if (html.getAttribute("data-color-follow") === "system") {
                html.setAttribute("data-color", system_mode());
                label();
            }
        });
    }

    // 색상 문자열의 밝기 (0 ~ 1). 투명하거나 알 수 없으면 null
    function luminance(color) {
        var m = /rgba?\((\d+)[,\s]+(\d+)[,\s]+(\d+)(?:[,\s\/]+([\d.]+))?/.exec(color);
        if (!m || (m[4] !== undefined && parseFloat(m[4]) < 0.5)) return null;
        var rgb = [m[1], m[2], m[3]].map(function(v) {
            v = v / 255;
            return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
        });
        return 0.2126 * rgb[0] + 0.7152 * rgb[1] + 0.0722 * rgb[2];
    }

    // 본문에 직접 지정한 어두운 글자색과 밝은 바탕색을 표시해 둔다. 색은 CSS가 다크모드에서만 바꾼다.
    function mark_content() {
        var area = "#bo_v_con, .cmt_contents, #ctt_con, .con_inner, #faq_con, #hd_pop, .shop_con";
        var nodes = document.querySelectorAll(area.split(", ").map(function(s) {
            return s + " [style], " + s + " font[color], " + s + " [bgcolor]";
        }).join(", "));

        Array.prototype.forEach.call(nodes, function(el) {
            var bg = el.style.backgroundColor || el.getAttribute("bgcolor") ? luminance(getComputedStyle(el).backgroundColor) : null;
            if (bg !== null && bg > 0.35) el.classList.add("is_light_bg");
        });
        Array.prototype.forEach.call(nodes, function(el) {
            if (!el.style.color && !el.getAttribute("color")) return;
            var color = luminance(getComputedStyle(el).color);
            if (color !== null && color < 0.18 && !(el.closest && el.closest(".is_light_bg"))) el.classList.add("is_dark_text");
        });
    }

    function ready() {
        label();
        mark_content();
    }

    if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", ready);
    else ready();
})();
