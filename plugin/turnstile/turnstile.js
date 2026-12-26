// Cloudflare Turnstile 캡챠 (한 화면에 하나)
var g5_turnstile_id = null;

function g5_turnstile_render()
{
    var box = document.getElementById("captcha_turnstile");
    if (!box || !window.turnstile) return;

    if (g5_turnstile_id !== null) turnstile.remove(g5_turnstile_id);

    // 기본 크기는 가로 300px이다. 그보다 많이 좁은 자리에는 작은 것을 넣는다. 숨겨 둔 자리는 너비를 잴 수 없어 기본 크기로 둔다.
    var room = jQuery("#captcha").is(":visible") ? jQuery("#captcha").parent().width() : 0;
    var size = window.innerWidth < 400 && room > 0 && room < 280 ? "compact" : "normal";
    box.style.minWidth = size === "normal" ? "300px" : ""; // 자리가 300px보다 조금만 좁아도 오른쪽이 잘린다.
    g5_turnstile_id = turnstile.render(box, {
        sitekey: box.getAttribute("data-sitekey"),
        language: "ko",
        theme: document.documentElement.getAttribute("data-color") === "dark" ? "dark" : "light",
        size: size
    });
}

// api.js를 다 받으면 불린다. 댓글 칸은 화면이 다 그려진 뒤 자리를 옮기므로 그다음에 그린다.
function g5_turnstile_loaded()
{
    jQuery(g5_turnstile_render);
}

function chk_captcha()
{
    var field = document.querySelector('#captcha_turnstile [name="cf-turnstile-response"]');
    if (field && field.value) return true;

    alert(window.turnstile
        ? "자동등록방지 확인이 아직 끝나지 않았습니다. 확인 표시가 나온 뒤 다시 눌러 주세요."
        : "자동등록방지를 불러오지 못했습니다. 인터넷 연결을 확인하고 새로고침해 주세요.");
    return false;
}

jQuery(document).on("click", "#captcha_reload", g5_turnstile_render);

// 뒤로 가기로 돌아온 화면에는 이미 쓴 값이 남아 있으므로 새로 받는다.
window.addEventListener("pageshow", function(e) {
    if (e.persisted) g5_turnstile_render();
});

// 라이트모드와 다크모드를 바꾸면 캡챠 색도 바꾼다.
if (window.MutationObserver) {
    new MutationObserver(g5_turnstile_render).observe(document.documentElement, {attributes: true, attributeFilter: ["data-color"]});
}
