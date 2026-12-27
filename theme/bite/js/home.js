// 첫 화면: 글을 한 장씩 넘긴다. 손가락으로는 브라우저의 스크롤이 그대로 움직이고, 휠과 글쇠, 아무거나 단추는 여기서 움직인다.
jQuery(function($) {
    var list = document.getElementById("bt_list");
    if (!list || !window.fetch) return;

    var roll = document.querySelector(".bt_side .roll ol"), data = list.dataset, home = location.pathname;
    var calm = window.matchMedia("(prefers-reduced-motion: reduce)"), narrow = window.matchMedia("(max-width: 768px), (max-width: 1024px) and (max-height: 500px)");
    var slides = [], at = -1, is_more = data.more === "1", loading = null, frame = 0, is_run = false, is_spin = false, dwell = 0, pages = {};

    function read() { slides = [].slice.call(list.querySelectorAll(".bt:not(.is_end)")); }
    function escape(text) { return $("<i>").text(text).html(); }
    function toast(html) {
        var $toast = $("#s_toast");
        if (!$toast.length) $toast = $('<div id="s_toast" role="status"></div>').appendTo("body");
        clearTimeout($toast.data("timer"));
        $toast.html(html).data("timer", setTimeout(function() { $toast.removeClass("is_on"); }, 4000));
        setTimeout(function() { $toast.addClass("is_on"); }, 20);
    }

    /* 넘기기 */
    // 왼쪽의 이름은 넘긴 만큼 굴러간다
    function draw() {
        var p = list.scrollTop / (list.clientHeight || 1), near = Math.round(p), rows = roll ? roll.children : [];
        if (roll) roll.style.setProperty("--p", p.toFixed(3));
        for (var i = Math.max(0, near - 9); i < Math.min(rows.length, near + 10); i++) rows[i].style.setProperty("--d", Math.min(1, Math.abs(i - p)).toFixed(3));
        if (near !== at && !is_spin) show(near);
    }
    function show(i) {
        var slide = slides[i], old = slides[at];
        at = i;
        clearTimeout(dwell);
        if (roll) [].forEach.call(roll.children, function(row, k) { row.classList.toggle("is_on", k === i); });
        slides.forEach(function(one, k) {
            var video = one.querySelector("video"), img = one.querySelector(".fig img");
            if (img && Math.abs(k - i) < 3) img.loading = "eager";
            if (!video) return;
            if (k === i && !calm.matches) { video.preload = "auto"; var play = video.play(); if (play) play.catch(function() {}); }
            else { if (Math.abs(k - i) < 2) video.preload = "auto"; video.pause(); }
        });
        if (old && old !== slide) old.classList.remove("is_talk");
        if (is_more && i > slides.length - 5) load();
        if (!slide) return;
        try { history.replaceState(null, "", home + (i || data.not !== "0" ? "?b=" + slide.dataset.id + (data.ca ? "&ca=" + encodeURIComponent(data.ca) : "") : data.ca ? "?ca=" + encodeURIComponent(data.ca) : "")); } catch (e) {} // 사파리는 너무 자주 바꾸면 막는다
        dwell = setTimeout(function() { page(slide); }, 1500);
    }
    function move(i, time, ease) {
        read();
        i = Math.max(0, Math.min(list.children.length - 1, i));
        var from = list.scrollTop, to = i * list.clientHeight, start = 0;
        cancelAnimationFrame(frame);
        if (calm.matches || Math.abs(to - from) < 2) { list.scrollTop = to; draw(); return Promise.resolve(); }
        is_run = true;
        list.classList.add("is_run");
        return new Promise(function(done) {
            (function step(now) {
                if (now) start = start || now;
                var k = now ? Math.min(1, (now - start) / time) : 0;
                list.scrollTop = from + (to - from) * ease(k);
                if (k < 1) { frame = requestAnimationFrame(step); return; }
                list.classList.remove("is_run");
                is_run = false;
                done();
            })(0);
        });
    }
    function out(k) { return 1 - Math.pow(1 - k, 4); }
    function next(way) { return move((at < 0 ? 0 : at) + way, 520, out); }

    // 이어지는 글을 불러와 마지막 장 앞에 넣는다
    function load() {
        if (loading || !is_more) return loading || Promise.resolve();
        read();
        var last = slides[slides.length - 1], url = home + "?part=1&after=" + last.dataset.num + "&not=" + data.not + (data.ca ? "&ca=" + encodeURIComponent(data.ca) : "");
        return loading = fetch(url, {credentials: "same-origin"}).then(function(answer) { return answer.ok ? answer.text() : Promise.reject(); }).then(function(html) {
            var $new = $($.parseHTML(html)).filter(".bt");
            is_more = $new.length > 0;
            $new.insertBefore(list.querySelector(".is_end"));
            if (roll) $new.each(function() { $(roll).append($("<li>").append($("<a>").attr("href", "#" + this.id).text(this.dataset.name))); });
            read();
            loading = null;
            draw();
        }, function() { loading = null; is_more = false; });
    }

    list.addEventListener("scroll", draw, {passive: true});
    window.addEventListener("resize", function() { if (at >= 0 && !is_run) list.scrollTop = at * list.clientHeight; draw(); });

    // 휠 한 번에 한 장. 트랙패드가 미끄러지며 보내는 나머지는 버린다
    var last_time = 0, last_size = 0, lock = 0, quiet = 0;
    document.addEventListener("wheel", function(e) {
        if (e.ctrlKey || !document.getElementById("t_all").hidden) return;
        var talk = e.target.closest(".talk ul"), way = e.deltaY > 0 ? 1 : -1, size = Math.abs(e.deltaY), now = e.timeStamp;
        if (talk && (way > 0 ? talk.scrollTop + talk.clientHeight < talk.scrollHeight - 1 : talk.scrollTop > 0)) { lock = now + 300; return; }
        if (Math.abs(e.deltaX) > size) return;
        e.preventDefault();
        var is_new = now - last_time > 160 || (size >= last_size && size > 20);
        last_time = now;
        last_size = size;
        if (size < 4 || is_spin || now < lock || (now < quiet && !is_new)) return;
        lock = now + 460;
        quiet = now + 1200;
        next(way);
    }, {passive: false});

    document.addEventListener("keydown", function(e) {
        if (e.altKey || e.ctrlKey || e.metaKey || is_spin || !document.getElementById("t_all").hidden) return;
        if (e.key === "Escape") { closeTalk(); return; }
        if (e.target.closest("input, textarea, select, .talk ul") || (e.key === " " && e.target.closest("a, button"))) return;
        var way = {ArrowDown: 1, PageDown: 1, " ": e.shiftKey ? -1 : 1, ArrowUp: -1, PageUp: -1}[e.key];
        if (way) { e.preventDefault(); next(way); }
        else if (e.key === "Home" || e.key === "End") { e.preventDefault(); move(e.key === "Home" ? 0 : slides.length - 1, 700, out); }
    });
    $(roll).on("click", "a", function(e) {
        e.preventDefault();
        var i = $(this).parent().index();
        move(i, Math.min(1100, 420 + Math.abs(i - at) * 90), out);
    });
    $("#bt_top").on("click", function() { move(0, 900, out); });

    /* 아무거나: 휘리릭 넘어가다가 하나에 멈춘다 */
    $("#bt_pick").on("click", function() {
        var button = this;
        if (is_spin) return;
        closeTalk();
        is_spin = true;
        button.disabled = true;
        list.classList.add("is_spin");
        clearTimeout(dwell);
        var ready = load().then(function() { return slides.length < 24 ? load() : null; });
        ready.then(function() {
            read();
            var now = Math.max(0, Math.min(at, slides.length - 1)), far = [], rest = [];
            slides.forEach(function(one, i) { if (i !== now) (Math.abs(i - now) > 5 ? far : rest).push(i); });
            var pool = far.length ? far : rest, i = pool[Math.floor(Math.random() * pool.length)];
            for (var k = Math.min(i, now); k <= Math.max(i, now); k++) { var img = slides[k].querySelector(".fig img"); if (img) img.loading = "eager"; }
            return move(i, 1700 + Math.min(16, Math.abs(i - now)) * 70, function(k) { return k < 0.18 ? 2.2 * k * k : 1 - 0.92872 * Math.pow((1 - k) / 0.82, 3.4); }).then(function() { return i; });
        }).then(function(i) {
            is_spin = false;
            button.disabled = false;
            list.classList.remove("is_spin");
            at = -1;
            draw();
            if (!slides[i]) return;
            slides[i].classList.add("is_hit");
            setTimeout(function() { slides[i].classList.remove("is_hit"); }, 900);
        });
    });

    /* 추천, 저장, 댓글: 그누보드의 원래 주소로 보내므로 권한과 금지 규칙이 그대로 지켜진다 */
    // 글 화면을 한 번 읽는다. 조회수가 오르고, 추천 단추에 붙은 확인 값을 받는다
    function page(slide) {
        var id = slide.dataset.id;
        return pages[id] || (pages[id] = fetch(slide.querySelector("h2 a").href, {credentials: "same-origin"}).then(function(answer) { return answer.ok ? answer.text() : Promise.reject(); }).then(function(html) {
            return new DOMParser().parseFromString(html, "text/html");
        }).catch(function() { delete pages[id]; return null; }));
    }
    function login(slide, text) {
        if (data.member === "1") return false;
        toast(text + ' <a href="' + slide.dataset.login + '">로그인</a>');
        return true;
    }
    function failed() { toast("보내지 못했습니다. 잠시 뒤 다시 눌러 주세요."); }

    function good(slide) {
        var button = slide.querySelector(".good");
        if (!button || button.classList.contains("is_busy") || login(slide, "로그인하면 추천할 수 있습니다.")) return;
        button.classList.add("is_busy");
        page(slide).then(function(doc) {
            var link = doc && doc.getElementById("good_button");
            if (!link) return Promise.reject();
            return fetch(link.getAttribute("href"), {method: "POST", credentials: "same-origin", headers: {"Content-Type": "application/x-www-form-urlencoded", "X-Requested-With": "XMLHttpRequest"}, body: "js=on"}).then(function(answer) { return answer.json(); });
        }).then(function(result) {
            if (result.error) return toast(escape(result.error));
            button.setAttribute("aria-pressed", String(result.flag === "good")); // 다시 누르면 취소된다
            button.querySelector("b").textContent = result.good;
        }).catch(failed).then(function() { button.classList.remove("is_busy"); });
    }
    function keep(slide) {
        var button = slide.querySelector(".keep"), query = "?bo_table=" + data.board + "&wr_id=" + slide.dataset.id, done = ' <a href="' + g5_bbs_url + '/scrap' + g5_php + '">저장한 글 보기</a>';
        if (button.classList.contains("is_busy") || login(slide, "로그인하면 저장할 수 있습니다.")) return;
        if (button.getAttribute("aria-pressed") === "true") return toast("이미 저장한 글입니다." + done);
        button.classList.add("is_busy");
        fetch(g5_bbs_url + "/scrap_popin.php" + query, {credentials: "same-origin"}).then(function(answer) { return answer.text(); }).then(function(html) {
            var form = new DOMParser().parseFromString(html, "text/html").querySelector("form[action*=scrap_popin_update]");
            if (!form) return /이미 스크랩/.test(html) ? html : Promise.reject();
            return fetch(g5_bbs_url + "/scrap_popin_update.php", {method: "POST", credentials: "same-origin", body: new FormData(form)}).then(function(answer) { return answer.text(); });
        }).then(function(html) {
            if (!/스크랩 하였습니다|스크랩하였습니다|이미 스크랩/.test(html)) return Promise.reject();
            button.setAttribute("aria-pressed", "true");
            toast("저장했습니다." + done);
        }).catch(failed).then(function() { button.classList.remove("is_busy"); });
    }
    function refresh(slide) {
        return fetch(home + "?part=1&id=" + slide.dataset.id, {credentials: "same-origin"}).then(function(answer) { return answer.text(); }).then(function(html) {
            var $new = $($.parseHTML(html)).filter(".bt"), $slide = $(slide);
            if (!$new.length) return -1;
            $slide.find(".talk ul").html($new.find(".talk ul").html());
            $slide.find(".open b, .talk h3 b").text($new.find(".open b").text());
            var $peek = $new.find(".peek");
            if ($peek.length && !$slide.find(".peek").length) $slide.find(".talk").before($peek);
            return parseInt($new.find(".open b").text().replace(/,/g, ""), 10);
        });
    }
    $(list).on("submit", ".talk form", function(e) {
        e.preventDefault();
        var form = this, slide = $(form).closest(".bt")[0], $button = $(form).find("button"), old = parseInt($(slide).find(".open b").text().replace(/,/g, ""), 10);
        if (!$.trim(form.wr_content.value) || $button.prop("disabled")) return;
        $button.prop("disabled", true);
        fetch(g5_bbs_url + "/ajax.comment_token.php", {method: "POST", credentials: "same-origin"}).then(function(answer) { return answer.json(); }).then(function(result) {
            var body = new FormData(form);
            body.append("token", result.token);
            return fetch(form.action, {method: "POST", credentials: "same-origin", body: body});
        }).then(function(answer) { return answer.text(); }).then(function(html) {
            return refresh(slide).then(function(count) {
                if (count <= old) { // 그누보드가 돌려준 까닭을 그대로 알린다
                    var why = html.match(/alert\((["'])((?:\\.|(?!\1).)*)\1\)/);
                    return toast(why ? escape(why[2].replace(/\\n/g, " ").replace(/\\(.)/g, "$1")) : "댓글을 남기지 못했습니다.");
                }
                form.wr_content.value = "";
                var ul = slide.querySelector(".talk ul");
                ul.scrollTo({top: ul.scrollHeight, behavior: "smooth"});
            });
        }).catch(failed).then(function() { $button.prop("disabled", false); });
    });

    /* 댓글 칸: 좁은 화면에서는 아래에서 올라온다 */
    function closeTalk() {
        var $open = $(list).find(".is_talk");
        if (!$open.length) return;
        $open.removeClass("is_talk").find(".open").attr("aria-expanded", "false").trigger("focus");
    }
    $(list).on("click", ".open, .peek", function() {
        var $slide = $(this).closest(".bt");
        if (!narrow.matches) { ($slide.find(".talk input[type=text]")[0] || $slide.find(".talk .in")[0] || this).focus(); return; }
        $slide.addClass("is_talk").find(".open").attr("aria-expanded", "true");
        $slide.find(".talk ul").trigger("focus");
    }).on("click", ".shut", closeTalk).on("click", ".is_talk", function(e) {
        if (!e.target.closest(".talk, .open, .peek")) { e.preventDefault(); closeTalk(); }
    }).on("click", ".good", function() { good($(this).closest(".bt")[0]); }).on("click", ".keep", function() { keep($(this).closest(".bt")[0]); })
    .on("dblclick", ".fig", function() {
        // 두 번 두드리기는 추천만 한다. 취소는 추천 단추로 한다
        var slide = $(this).closest(".bt")[0];
        if (slide.querySelector('.good[aria-pressed="true"]')) toast("이미 추천한 글입니다.");
        else good(slide);
    })
    .on("click", ".fig video", function() { if (this.paused) this.play(); else this.pause(); });

    // 담은 상품은 단추에 남긴다. 담는 일은 biz.js 가 한다
    $(document).on("ajaxSuccess", function(e, xhr, settings, result) {
        if (!result || result.error !== "" || !/action=cart_update/.test(settings.data || "")) return;
        var id = (decodeURIComponent(settings.data).match(/it_id\[\]=([^&]+)/) || [])[1];
        $(list).find('.buy [data-cart="' + id + '"]').addClass("is_in").contents().first().replaceWith("담음");
    });

    read();
    draw();
    window.bt_test = {move: move, next: next, load: load, state: function() { return {at: at, count: slides.length, more: is_more, spin: is_spin, run: is_run}; }};
});
