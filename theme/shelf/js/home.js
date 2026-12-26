// 첫 화면의 벽: 아무 쪽으로나 민다. 새것이 가운데에 있고 밀수록 오래된 것이 나온다.
jQuery(function($) {
    var wall = document.getElementById("wall"), all = wall && wall.querySelector(".all");
    if (!all || !window.fetch || !window.PointerEvent) { document.documentElement.classList.remove("is_wall"); return; }

    var panel = document.getElementById("w_open"), box = panel.firstElementChild, paper = document.getElementById("w_paper"), bar = document.getElementById("w_bar");
    var map = document.getElementById("w_map"), canvas = map.querySelector("canvas"), spot = map.querySelector("i"), hint = document.getElementById("w_hint");
    var calm = window.matchMedia("(prefers-reduced-motion: reduce)"), small = window.matchMedia("(max-width: 768px)");
    var home = location.pathname, data = wall.dataset, view = 0, is_more = data.more === "1", loading = false, open_key = "", saved = {};
    var tiles = [].slice.call(all.querySelectorAll(".t"));

    // cx, cy 는 화면 한가운데에 온 벽의 자리, z 는 크기, ox, oy 는 펼친 칸 때문에 가운데가 비켜난 만큼
    var cx = 0, cy = 0, z = 1, ox = 0, oy = 0, lag = 1, vx = 0, vy = 0, wx = 0, wy = 0, tween = null, frame = 0, last = 0, edge = {l: 0, t: 0, r: 0, b: 0};

    function escape(text) { return $("<i>").text(text).html(); }
    function toast(html) {
        var $toast = $("#s_toast");
        if (!$toast.length) $toast = $('<div id="s_toast" role="status"></div>').appendTo("body");
        clearTimeout($toast.data("timer"));
        $toast.html(html).data("timer", setTimeout(function() { $toast.removeClass("is_on"); }, 4000));
        setTimeout(function() { $toast.addClass("is_on"); }, 20);
    }
    function failed() { toast("보내지 못했습니다. 잠시 뒤 다시 눌러 주세요."); }

    /* 붙이기: 가운데에서 가장 가까운 빈자리에 차례로 놓는다 */
    function place(is_moving) {
        var gap = small.matches ? 14 : 28, wide = tiles[0].offsetWidth + gap, cols = {}, reach = 0, shape = Math.max(0.75, Math.min(1.7, innerWidth / innerHeight));
        var shown = tiles.filter(function(tile) { return !tile.classList.contains("is_off"); }), high = shown.map(function(tile) { return tile.offsetHeight; });
        edge = {l: 0, t: 0, r: 0, b: 0};
        all.classList.toggle("is_moving", !!is_moving && !calm.matches);
        shown.forEach(function(tile, n) {
            var best = null, h = high[n] + gap;
            for (var c = -reach - 1; c <= reach + 1; c++) {
                var col = cols[c], start = c % 2 ? -h * 0.32 : -h / 2; // 옆줄은 조금 어긋나게
                [col ? col[1] : start, col ? col[0] - h : start].forEach(function(top) {
                    var far = Math.max(Math.abs(c) * wide / shape, Math.abs(top + h / 2)) + Math.abs(c) * 0.01;
                    if (!best || far < best.far) best = {far: far, c: c, top: top};
                });
            }
            var made = cols[best.c] = cols[best.c] || [best.top, best.top];
            made[0] = Math.min(made[0], best.top);
            made[1] = Math.max(made[1], best.top + h);
            reach = Math.max(reach, Math.abs(best.c));
            tile.at = {x: best.c * wide - (wide - gap) / 2, y: best.top, w: wide - gap, h: high[n]};
            tile.style.transform = "translate(" + tile.at.x.toFixed(1) + "px," + tile.at.y.toFixed(1) + "px)";
            edge.l = Math.min(edge.l, tile.at.x); edge.r = Math.max(edge.r, tile.at.x + tile.at.w);
            edge.t = Math.min(edge.t, tile.at.y); edge.b = Math.max(edge.b, tile.at.y + tile.at.h);
        });
        drawMap(shown);
        draw();
    }

    /* 밀기 */
    function room() { // 화면 가운데가 갈 수 있는 곳
        var w = (innerWidth - ox) / 2 / z, h = (innerHeight - oy) / 2 / z, side = 40 / z, top = 96 / z, low = (oy ? 30 : 110) / z;
        var a = {l: edge.l + w - side, r: edge.r - w + side, t: edge.t + h - top, b: edge.b - h + low};
        if (a.l > a.r) a.l = a.r = (a.l + a.r) / 2;
        if (a.t > a.b) a.t = a.b = (a.t + a.b) / 2;
        return a;
    }
    function draw() {
        var s = z * lag;
        all.style.transform = "translate(" + ((innerWidth - ox) / 2 - cx * s).toFixed(2) + "px," + ((innerHeight - oy) / 2 - cy * s).toFixed(2) + "px) scale(" + s.toFixed(4) + ")";
        var k = map.k;
        if (k) spot.style.cssText = "width:" + ((innerWidth - ox) / z * k).toFixed(1) + "px;height:" + ((innerHeight - oy) / z * k).toFixed(1) + "px;transform:translate(" + (map.x + (cx - (innerWidth - ox) / 2 / z) * k).toFixed(1) + "px," + (map.y + (cy - (innerHeight - oy) / 2 / z) * k).toFixed(1) + "px)";
    }
    function wake() { if (!frame) { last = 0; frame = requestAnimationFrame(tick); } }
    function tick(now) {
        var time = last ? Math.min(40, now - last) : 16, is_on = false, a;
        last = now;
        if (tween) {
            tween.at = Math.min(1, tween.at + time / tween.time);
            var k = 1 - Math.pow(1 - tween.at, 4);
            cx = tween.from[0] + (tween.to[0] - tween.from[0]) * k; cy = tween.from[1] + (tween.to[1] - tween.from[1]) * k; z = tween.from[2] + (tween.to[2] - tween.from[2]) * k;
            ox = tween.from[3] + (tween.to[3] - tween.from[3]) * k; oy = tween.from[4] + (tween.to[4] - tween.from[4]) * k;
            if (tween.at === 1) tween = null;
            is_on = true;
        } else if (!drag) {
            var part = 1 - Math.pow(0.8, time / 16);
            if (wx || wy) { cx += wx * part / z; cy += wy * part / z; wx *= 1 - part; wy *= 1 - part; if (Math.abs(wx) + Math.abs(wy) < 0.4) wx = wy = 0; is_on = true; }
            if (vx || vy) { cx -= vx * time / z; cy -= vy * time / z; var slow = Math.pow(0.995, time); vx *= slow; vy *= slow; if (Math.abs(vx) + Math.abs(vy) < 0.015) vx = vy = 0; is_on = true; }
            a = room(); // 끝을 넘으면 당겨 온다
            var bx = Math.max(a.l, Math.min(a.r, cx)), by = Math.max(a.t, Math.min(a.b, cy));
            if (bx !== cx) { vx *= 0.8; wx *= 0.5; cx += (bx - cx) * Math.min(1, part * 0.8); if (Math.abs(bx - cx) < 0.3) cx = bx; is_on = true; }
            if (by !== cy) { vy *= 0.8; wy *= 0.5; cy += (by - cy) * Math.min(1, part * 0.8); if (Math.abs(by - cy) < 0.3) cy = by; is_on = true; }
        }
        // 빨리 밀면 벽이 조금 물러난다
        var want = calm.matches || (!drag && !vx && !vy) ? 1 : 1 - Math.min(0.045, Math.sqrt(vx * vx + vy * vy) * 0.018);
        if (Math.abs(want - lag) > 0.0004) { lag += (want - lag) * Math.min(1, time / 130); is_on = true; } else lag = want;
        draw();
        if (is_more && !loading) { a = room(); if (cx < a.l + 500 || cx > a.r - 500 || cy < a.t + 500 || cy > a.b - 500) more(); }
        frame = is_on || drag ? requestAnimationFrame(tick) : 0;
    }
    function go(x, y, to_z, time) {
        vx = vy = wx = wy = 0;
        var nx = panel.hidden || small.matches ? 0 : panel.offsetWidth + 24, ny = panel.hidden || !small.matches ? 0 : panel.offsetHeight - 20, old = [ox, oy, z];
        ox = nx; oy = ny; z = to_z || z;
        var a = room(), to = [Math.max(a.l, Math.min(a.r, x)), Math.max(a.t, Math.min(a.b, y)), z, nx, ny];
        ox = old[0]; oy = old[1]; z = old[2];
        tween = {from: [cx, cy, z, ox, oy], to: to, at: 0, time: calm.matches ? 1 : time || 620};
        wake();
    }
    function goTo(tile) {
        var h = (innerHeight - (small.matches && !panel.hidden ? panel.offsetHeight - 20 : 0)) - 120;
        go(tile.at.x + tile.at.w / 2, tile.at.h > h ? tile.at.y + h / 2 - 20 : tile.at.y + tile.at.h / 2, Math.max(1, z));
    }
    function zoom(to, px, py) { // 누른 자리를 붙든 채로 크기를 바꾼다
        to = Math.max(0.35, Math.min(1.6, to));
        var dx = px - (innerWidth - ox) / 2, dy = py - (innerHeight - oy) / 2;
        cx += dx / z - dx / to; cy += dy / z - dy / to; z = to;
        wake();
    }

    var drag = null, points = {}, pinch = 0, is_dragged = false;
    wall.addEventListener("pointerdown", function(e) {
        if (e.button || e.target.closest("input, textarea, select")) return;
        points[e.pointerId] = [e.clientX, e.clientY];
        is_dragged = Math.abs(vx) + Math.abs(vy) > 0.25; // 미끄러지는 벽을 잡으면 누른 것으로 치지 않는다
        tween = null; vx = vy = wx = wy = 0;
        drag = {x: e.clientX, y: e.clientY, sx: e.clientX, sy: e.clientY, log: []};
        pinch = 0;
    });
    window.addEventListener("pointermove", function(e) {
        if (!drag || !points[e.pointerId]) return;
        points[e.pointerId] = [e.clientX, e.clientY];
        var ids = Object.keys(points), x = e.clientX, y = e.clientY;
        if (ids.length > 1) {
            var p = points[ids[0]], q = points[ids[1]], size = Math.hypot(p[0] - q[0], p[1] - q[1]);
            x = (p[0] + q[0]) / 2; y = (p[1] + q[1]) / 2;
            if (pinch) zoom(z * size / pinch, x, y); else { drag.x = x; drag.y = y; }
            pinch = size; is_dragged = true;
        }
        if (!is_dragged) {
            if (Math.hypot(x - drag.sx, y - drag.sy) < 7) return;
            is_dragged = true;
        }
        if (!wall.classList.contains("is_drag")) { wall.classList.add("is_drag"); hint.classList.add("is_gone"); }
        var a = room(), dx = x - drag.x, dy = y - drag.y;
        if ((cx < a.l && dx > 0) || (cx > a.r && dx < 0)) dx *= 0.3;
        if ((cy < a.t && dy > 0) || (cy > a.b && dy < 0)) dy *= 0.3;
        cx -= dx / z; cy -= dy / z; drag.x = x; drag.y = y;
        drag.log.push([e.timeStamp, x, y]);
        while (drag.log.length > 2 && e.timeStamp - drag.log[0][0] > 90) drag.log.shift();
        var first = drag.log[0], span = e.timeStamp - first[0];
        if (span > 0) { vx = (x - first[1]) / span; vy = (y - first[2]) / span; }
        wake();
    });
    function drop(e) {
        if (!points[e.pointerId]) return;
        delete points[e.pointerId];
        pinch = 0;
        var ids = Object.keys(points);
        if (ids.length) { drag.x = points[ids[0]][0]; drag.y = points[ids[0]][1]; drag.log = []; return; }
        var log = drag && drag.log, end = log && log[log.length - 1];
        if (!is_dragged || !end || e.timeStamp - end[0] > 70 || calm.matches) vx = vy = 0;
        drag = null;
        wall.classList.remove("is_drag");
        wake();
    }
    window.addEventListener("pointerup", drop);
    window.addEventListener("pointercancel", drop);
    wall.addEventListener("dragstart", function(e) { e.preventDefault(); });

    wall.addEventListener("wheel", function(e) {
        e.preventDefault();
        if (e.ctrlKey) { tween = null; zoom(z * Math.exp(-Math.max(-40, Math.min(40, e.deltaY)) * 0.01), e.clientX, e.clientY); return; }
        var unit = e.deltaMode === 1 ? 32 : e.deltaMode === 2 ? innerHeight : 1, x = e.deltaX * unit, y = e.deltaY * unit;
        if (e.shiftKey && !x) { x = y; y = 0; }
        tween = null; vx = vy = 0; wx += x; wy += y;
        hint.classList.add("is_gone");
        wake();
    }, {passive: false});

    document.addEventListener("keydown", function(e) {
        if (e.altKey || e.ctrlKey || e.metaKey || !document.getElementById("t_all").hidden) return;
        if (e.key === "Escape") { if (paper && !paper.hidden) hidePaper(); else if (!panel.hidden) shut(); return; }
        if (e.target.closest("input, textarea, select, #w_open, #w_paper")) return;
        var way = {ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1], PageUp: [0, -4], PageDown: [0, 4]}[e.key];
        if (way) { e.preventDefault(); tween = null; wx += way[0] * 160; wy += way[1] * 160; hint.classList.add("is_gone"); wake(); }
        else if (e.key === "Home") { e.preventDefault(); go(0, 0, 1); }
    });
    // 탭으로 옮겨 다니면 그 자리로 간다
    all.addEventListener("focusin", function(e) {
        wall.scrollLeft = wall.scrollTop = 0;
        var tile = e.target.closest(".t"), is_key = false;
        try { is_key = e.target.matches(":focus-visible"); } catch (error) {}
        if (tile && tile.at && is_key && !drag) goTo(tile);
    });
    window.addEventListener("resize", function() {
        clearTimeout(saved.timer);
        saved.timer = setTimeout(function() { place(); var tile = open_key && find(open_key); if (tile && tile.at) goTo(tile); else go(cx, cy, z, 1); }, 120);
    });

    /* 작은 벽: 어디쯤인지 보이고, 눌러서 그리로 간다 */
    new MutationObserver(function() { drawMap(tiles.filter(function(tile) { return !tile.classList.contains("is_off"); })); }).observe(document.documentElement, {attributes: true, attributeFilter: ["data-color"]}); // 밝은 화면과 어두운 화면을 바꾸면 다시 칠한다
    function drawMap(shown) {
        if (!map.offsetWidth) { map.k = 0; return; }
        var w = map.clientWidth, h = map.clientHeight, r = window.devicePixelRatio || 1, pen = canvas.getContext("2d"), style = getComputedStyle(document.documentElement);
        map.k = Math.min((w - 12) / (edge.r - edge.l), (h - 12) / (edge.b - edge.t));
        map.x = w / 2 - (edge.l + edge.r) / 2 * map.k; map.y = h / 2 - (edge.t + edge.b) / 2 * map.k;
        canvas.width = w * r; canvas.height = h * r;
        pen.scale(r, r);
        shown.forEach(function(tile) {
            pen.fillStyle = tile.classList.contains("is_say") ? getComputedStyle(tile).backgroundColor : style.getPropertyValue("--line-strong");
            pen.globalAlpha = tile.classList.contains("is_say") ? 1 : 0.45;
            pen.fillRect(map.x + tile.at.x * map.k, map.y + tile.at.y * map.k, tile.at.w * map.k, Math.max(1, tile.at.h * map.k));
        });
    }
    function jump(e) { var r = map.getBoundingClientRect(); tween = null; vx = vy = 0; var a = room(); cx = Math.max(a.l, Math.min(a.r, (e.clientX - r.left - map.x) / map.k)); cy = Math.max(a.t, Math.min(a.b, (e.clientY - r.top - map.y) / map.k)); wake(); }
    map.addEventListener("pointerdown", function(e) { map.setPointerCapture(e.pointerId); map.is_on = true; hint.classList.add("is_gone"); jump(e); });
    map.addEventListener("pointermove", function(e) { if (map.is_on) jump(e); });
    map.addEventListener("pointerup", function() { map.is_on = false; });

    // 끝까지 밀면 더 오래된 것을 불러와 둘레에 붙인다
    function more() {
        loading = true;
        var says = tiles.filter(function(tile) { return tile.dataset.num; }), nums = says.map(function(tile) { return +tile.dataset.num; });
        fetch(home + "?part=more&num=" + (nums.length ? Math.max.apply(null, nums) : "") + "&skip=" + tiles.filter(function(tile) { return tile.classList.contains("is_item"); }).length, {credentials: "same-origin"}).then(function(answer) { return answer.ok ? answer.text() : Promise.reject(); }).then(function(html) {
            var made = $($.parseHTML(html)).filter(".t").get().filter(function(tile) { return !find(tile.dataset.key); });
            is_more = made.length > 0;
            made.forEach(function(tile) { all.appendChild(tile); tiles.push(tile); });
            if (made.length) { look(); place(); }
            loading = false;
        }).catch(function() { loading = false; is_more = false; });
    }

    /* 전부, 물건만, 쓴 사람 이야기 */
    function look() {
        tiles.forEach(function(tile) { var is_say = tile.classList.contains("is_say"); tile.classList.toggle("is_off", (view === 1 && !tile.classList.contains("is_item")) || (view === 2 && !is_say)); });
        wall.dataset.view = view;
    }
    $(bar).on("click", "button", function() {
        view = +this.dataset.view;
        $(bar).find("button").attr("aria-pressed", function() { return String(+this.dataset.view === view); });
        shut();
        look();
        place(true);
        go(0, 0, 1);
    });

    /* 누르면 그 자리에서 펼친다 */
    function find(key) { for (var i = 0; i < tiles.length; i++) if (tiles[i].dataset.key === key) return tiles[i]; return null; }
    function get(key) { return saved[key] || (saved[key] = fetch(home + "?part=open&o=" + encodeURIComponent(key), {credentials: "same-origin"}).then(function(answer) { return answer.ok ? answer.text() : Promise.reject(); })); }
    function light(tile) { // 이어진 것만 밝게 둔다
        $(all).find(".is_on, .is_near").removeClass("is_on is_near");
        wall.classList.toggle("is_dim", !!tile);
        if (!tile) return;
        tile.classList.add("is_on");
        tiles.forEach(function(one) { if (one !== tile && (one.dataset.of === tile.dataset.key || (tile.dataset.of && (one.dataset.key === tile.dataset.of || one.dataset.of === tile.dataset.of)))) one.classList.add("is_near"); });
    }
    function show(key, is_back) {
        var tile = find(key), was = open_key;
        hidePaper();
        open_key = key;
        if (tile && tile.classList.contains("is_off")) $(bar).find("[data-view=0]").trigger("click"), open_key = key;
        panel.hidden = false;
        panel.offsetWidth;
        document.documentElement.classList.add("is_open");
        light(tile);
        if (tile) goTo(tile); else go(cx, cy);
        box.classList.add("is_wait");
        get(key).then(function(html) {
            if (open_key !== key) return;
            if (!$.trim(html)) { shut(); return toast("지금은 볼 수 없습니다."); }
            box.innerHTML = html;
            box.classList.remove("is_wait");
            panel.scrollTop = box.scrollTop = 0;
            var title = box.querySelector("h2");
            if (title) title.focus({preventScroll: true});
            hint.classList.add("is_gone");
        }).catch(function() { delete saved[key]; if (tile) location.href = tile.href; });
        if (!is_back) history[was ? "replaceState" : "pushState"]({o: key}, "", home + "?o=" + key);
        if (key[0] === "s") { clearTimeout(saved.dwell); saved.dwell = setTimeout(function() { if (open_key === key) page(key); }, 1500); }
    }
    function shut(is_back) {
        if (panel.hidden || !document.documentElement.classList.contains("is_open")) return;
        var tile = find(open_key);
        open_key = "";
        document.documentElement.classList.remove("is_open");
        light(null);
        panel.hidden = true;
        go(cx, cy);
        if (tile && document.activeElement && panel.contains(document.activeElement)) tile.focus({preventScroll: true});
        if (is_back !== true) { if (history.state && history.state.o && history.length > 1) history.back(); else history.replaceState(null, "", home); }
    }
    window.addEventListener("popstate", function(e) { if (e.state && e.state.o) { if (e.state.o !== open_key) show(e.state.o, true); } else shut(true); });

    wall.addEventListener("click", function(e) {
        if (is_dragged) { e.preventDefault(); e.stopPropagation(); is_dragged = false; return; }
        var tile = e.target.closest("a.t");
        if (e.ctrlKey || e.metaKey || e.shiftKey) return;
        if (!tile) { if (!e.target.closest("a, button")) shut(); return; }
        e.preventDefault();
        if (tile.dataset.key === open_key) shut(); else show(tile.dataset.key);
    }, true);
    all.addEventListener("pointerover", function(e) { var tile = e.target.closest("a.t"); if (tile && e.pointerType === "mouse" && !drag) { clearTimeout(saved.hover); saved.hover = setTimeout(function() { get(tile.dataset.key).catch(function() { delete saved[tile.dataset.key]; }); }, 90); } });
    $(box).on("click", ".shut", function() { shut(); }).on("click", "[data-open]", function(e) {
        if (e.ctrlKey || e.metaKey) return;
        e.preventDefault();
        show(this.dataset.open);
    }).on("click", ".stick", function() { write(this.dataset.thing); });

    /* 추천과 댓글: 그누보드의 원래 주소로 보내므로 권한과 금지 규칙이 그대로 지켜진다 */
    // 글 화면을 한 번 읽는다. 조회수가 오르고, 추천 단추에 붙은 확인 값을 받는다
    function page(key) {
        var tile = find(key), button = box.querySelector(".good"), href = tile ? tile.href : button && button.dataset.href;
        if (!href) return Promise.reject();
        return saved["page" + key] || (saved["page" + key] = fetch(href, {credentials: "same-origin"}).then(function(answer) { return answer.ok ? answer.text() : Promise.reject(); }).then(function(html) { return new DOMParser().parseFromString(html, "text/html"); }).catch(function() { delete saved["page" + key]; return null; }));
    }
    $(box).on("click", ".good", function() {
        var button = this, key = open_key, in_link = box.querySelector(".in");
        if (button.classList.contains("is_busy")) return;
        if (in_link) return toast('로그인하면 추천할 수 있습니다. <a href="' + button.dataset.login + '">로그인</a>');
        if (button.getAttribute("aria-pressed") === "true") return toast("이미 추천한 글입니다.");
        button.classList.add("is_busy");
        page(key).then(function(doc) {
            var link = doc && doc.getElementById("good_button");
            if (!link) return Promise.reject();
            return fetch(link.getAttribute("href"), {method: "POST", credentials: "same-origin", headers: {"Content-Type": "application/x-www-form-urlencoded", "X-Requested-With": "XMLHttpRequest"}, body: "js=on"}).then(function(answer) { return answer.json(); });
        }).then(function(result) {
            if (result.error) return toast(escape(result.error));
            button.setAttribute("aria-pressed", "true");
            button.querySelector("b").textContent = result.count;
            delete saved[key];
        }).catch(failed).then(function() { button.classList.remove("is_busy"); });
    });
    // 그누보드가 돌려준 알림 화면에서 까닭을 꺼낸다
    function why(html) { var m = html.match(/alert\((["'])((?:\\.|(?!\1).)*)\1/); return m ? escape(m[2].replace(/\\n/g, " ").replace(/\\(.)/g, "$1")) : ""; }
    $(box).on("submit", ".say", function(e) {
        e.preventDefault();
        var form = this, key = open_key, $button = $(form).find("button"), count = box.querySelectorAll(".talk li").length;
        if (!$.trim(form.wr_content.value) || $button.prop("disabled")) return;
        $button.prop("disabled", true);
        fetch(g5_bbs_url + "/ajax.comment_token.php", {method: "POST", credentials: "same-origin"}).then(function(answer) { return answer.json(); }).then(function(result) {
            var body = new FormData(form);
            body.append("token", result.token);
            return fetch(form.action, {method: "POST", credentials: "same-origin", body: body});
        }).then(function(answer) { return answer.text(); }).then(function(html) {
            delete saved[key];
            return get(key).then(function(fresh) {
                if (open_key !== key) return;
                var $fresh = $("<div>").append($.parseHTML(fresh));
                if ($fresh.find(".talk li").length <= count) return toast(why(html) || "댓글을 남기지 못했습니다.");
                $(box).find(".talk").html($fresh.find(".talk").html());
                $(box).find("h3 b").text($fresh.find("h3 b").text());
                form.wr_content.value = "";
                form.scrollIntoView({block: "nearest"});
            });
        }).catch(failed).then(function() { $button.prop("disabled", false); });
    });

    /* 빈 쪽지에 적어서 붙인다 */
    function write(thing) {
        if (!paper) { location.href = document.getElementById("w_write").href; return; }
        if (!panel.hidden) shut();
        if (thing) paper.wr_1.value = $("<i>").html(thing).text();
        paper.hidden = false;
        paper.offsetWidth;
        document.documentElement.classList.add("is_paper");
        paper.wr_content.focus();
    }
    function hidePaper() { if (paper && !paper.hidden) { paper.hidden = true; document.documentElement.classList.remove("is_paper"); } }
    $("#w_write").on("click", function(e) { if (paper && !e.ctrlKey && !e.metaKey) { e.preventDefault(); if (paper.hidden) write(); else hidePaper(); } });
    if (paper) {
        var photo = paper.querySelector("img");
        $(paper).on("change", "[name=ca_name]", function() { paper.className = $(this).closest("label")[0].className; }).on("click", ".no", hidePaper)
        .on("change", "[type=file]", function() { if (photo.src) URL.revokeObjectURL(photo.src); photo.hidden = !this.files[0]; if (this.files[0]) photo.src = URL.createObjectURL(this.files[0]); })
        .on("submit", function(e) {
            e.preventDefault();
            var text = $.trim(paper.wr_content.value), $button = $(paper).find(".yes");
            if (!text || $button.prop("disabled")) return;
            $button.prop("disabled", true);
            paper.wr_subject.value = text.split(/[.!?\n]/)[0].slice(0, 40) || text.slice(0, 40);
            fetch(g5_bbs_url + "/write_token.php", {method: "POST", credentials: "same-origin", headers: {"X-Requested-With": "XMLHttpRequest"}, body: new URLSearchParams({bo_table: data.board})}).then(function(answer) { return answer.json(); }).then(function(result) {
                if (result.error) { toast(escape(result.error)); return null; }
                var body = new FormData(paper);
                body.append("token", result.token);
                if (!paper.querySelector("[type=file]").files[0]) body.delete("bf_file[]");
                return fetch(paper.action, {method: "POST", credentials: "same-origin", body: body}).then(function(answer) { return answer.text(); });
            }).then(function(html) {
                if (html === null) return;
                var nums = tiles.map(function(tile) { return +tile.dataset.num || 0; });
                return fetch(home + "?part=more&num=-999999999&skip=100000", {credentials: "same-origin"}).then(function(answer) { return answer.text(); }).then(function(fresh) {
                    var made = $($.parseHTML(fresh)).filter(".t.is_say").get().filter(function(tile) { return !find(tile.dataset.key) && +tile.dataset.num < Math.min.apply(null, nums); });
                    if (!made.length) return toast(why(html) || "붙이지 못했습니다.");
                    stick(made);
                });
            }).catch(failed).then(function() { $button.prop("disabled", false); });
        });
    }
    // 새 쪽지는 가운데에 붙고 나머지가 비켜 준다
    function stick(made) {
        var one = made[0];
        paper.reset(); paper.className = "c0"; photo.hidden = true;
        hidePaper();
        made.reverse().forEach(function(tile) { all.insertBefore(tile, all.firstChild); tiles.unshift(tile); tile.classList.add("is_new"); if (tile.dataset.of) delete saved[tile.dataset.of]; });
        $(bar).find("button").attr("aria-pressed", function() { return String(this.dataset.view === "0"); });
        view = 0; look(); place(true); go(0, 0, 1);
        setTimeout(function() { one.classList.remove("is_new"); }, calm.matches ? 0 : 420);
        toast("벽에 붙였습니다.");
    }

    // 담은 물건은 단추에 남긴다. 담는 일은 biz.js 가 한다
    $(document).on("ajaxSuccess", function(e, xhr, settings, result) {
        if (!result || result.error !== "" || !/action=cart_update/.test(settings.data || "")) return;
        var id = (decodeURIComponent(settings.data).match(/it_id\[\]=([^&]+)/) || [])[1];
        $(box).find('[data-cart="' + id + '"]').addClass("is_in").contents().first().replaceWith("담았습니다");
    });

    /* 시작 */
    place();
    all.classList.add("is_ready");
    draw();
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(function() { place(); });
    window.addEventListener("load", function() { $(all).find("img[loading=lazy]").attr("loading", "eager"); });
    if (data.open) { history.replaceState(null, "", home); show(data.open); }
    else if (/[?&]write=1/.test(location.search) && paper) write();
});
