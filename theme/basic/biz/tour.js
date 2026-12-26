// 스크롤 3D 테마의 첫 화면을 움직인다. 고르는 판, 합계와 장바구니, 게시판 글의 꼬리표, 카메라를 맡고, 무엇을 그릴지는 테마의 js/home.js 가 정한다.
// siteTour(상자, siteSpace, plan). plan:
//   when(글 수) {판 이름: 나오는 자리}, stay 판이 머무는 길이, shots(글 수) 카메라 [[자리, 그 앞뒤로 머무는 길이, 볼 곳, 옆으로 도는 각, 위아래 각, [가로 절반, 세로 절반]], ...],
//   phone(shot) 좁은 화면에서 다르게 볼 것, card(요소, 순서) → {at: 자리, spot: [x, y, z]}, meter(t) → [큰 글, 작은 글], frame(t) → siteSpace.draw 에 넘길 것, first 미리 만들 묶음
//   beside 첫 글을 왼쪽에 두고 볼 것을 오른쪽에 놓는다, deep(t) 머리의 글자를 희게 할지
// 끝나는 자리는 상자의 data-end 에 있다(biz/tour.php).
// t: at 지금 자리, end, time, step, live(움직임을 줄였으면 0), dark, narrow, look(판 이름) → {now, old, t, e}, cards
function siteTour(box, K, plan) {
    var m = siteMotion, html = document.documentElement, mix = m.mix, ease = m.ease, clamp = m.clamp, S = Math.sin;
    if (!K) { html.classList.add("is_flat"); return null; }

    var all = function(q) { return [].slice.call(box.querySelectorAll(q)); }, find = function(q) { return box.querySelector(q); };
    var stage = find(".stage"), hello = find(".hello"), panels = all(".pick"), total = find(".total"), meter = find(".meter"), tie = find(".tie");
    var cards = all(".log").map(function(el, i) { var o = plan.card(el, i); o.el = el; return o; }), names = panels.map(function(el) { return el.getAttribute("data-part"); });
    var END = +box.getAttribute("data-end"), WHEN = plan.when(cards.length), STAY = plan.stay || 0.36, HELLO = plan.hello || 0.24, shots = plan.shots(cards.length), at = 0, any = false, shown = -1, chosen = {};
    var write = function(el, text) { if (el && el.getAttribute("data-now") !== text) { el.setAttribute("data-now", text); el.textContent = text; } };

    // 고른 상품
    var sum = function(force) {
        var list = names.filter(function(name) { return chosen[name] && chosen[name].button && at > WHEN[name] - 0.5; });
        if (!force && list.length === shown) return;
        shown = list.length;
        var buttons = list.map(function(name) { return chosen[name].button; }), sell = buttons.filter(function(b) { return b.getAttribute("data-id"); }), cash = 0, cart = total.querySelector("button");
        buttons.forEach(function(b) { cash += +b.getAttribute("data-price"); });
        total.querySelector("b").textContent = cash.toLocaleString() + "원";
        total.querySelector("span").textContent = buttons.map(function(b) { return b.getAttribute("data-name"); }).join(", ");
        cart.setAttribute("data-cart", sell.map(function(b) { return b.getAttribute("data-id"); }).join(","));
        cart.setAttribute("data-names", sell.map(function(b) { return b.getAttribute("data-name"); }).join("|"));
    };
    panels.forEach(function(panel, i) {
        var buttons = [].slice.call(panel.querySelectorAll("[data-look]")); if (!buttons.length) return;
        var one = chosen[names[i]] = {button: buttons[0], now: buttons[0].getAttribute("data-look"), t: 1}; one.old = one.now;
        buttons.forEach(function(b) {
            b.addEventListener("click", function() {
                if (one.button === b) return;
                buttons.forEach(function(x) { x.setAttribute("aria-pressed", x === b); });
                one.old = one.t < 0.5 ? one.old : one.now; one.now = b.getAttribute("data-look"); one.button = b; one.t = m.calm ? 1 : 0;
                sum(true);
            });
        });
    });

    m.scene(box, function(p) {
        at = clamp(p / 0.98, 0, 1) * (END + 0.25);
        hello.classList.toggle("is_off", at > HELLO); any = false;
        panels.forEach(function(el, i) { var name = names[i], w = name ? WHEN[name] : END, on = at > w - (name ? STAY : 0.2) && (!name || at < w + STAY); el.classList.toggle("is_on", on); if (on) any = true; });
        total.classList.toggle("is_on", any); sum();
    });

    // 카메라: 볼 것이 화면의 빈자리에 꽉 차도록 거리를 정한다
    var frame = function(q, r, vw, vh, narrow) {
        var o = narrow && plan.phone ? plan.phone(q) || q : q, w = Math.max(40, r[2] - r[0]) / vw, h = Math.max(40, r[3] - r[1]) / vh;
        return {look: o[2], yaw: o[3], pitch: o[4], dist: Math.max(1.9 * o[5][0] / (vw / vh) / w, 1.9 * o[5][1] / h) + (o[6] || 0), x: (r[0] + r[2]) / vw - 1, y: 1 - (r[1] + r[3]) / vh};
    };
    var camera = function(x, r, vw, vh, narrow) {
        var i = 0; while (i < shots.length - 2 && x > shots[i + 1][0] + shots[i + 1][1]) i++;
        var p = shots[i], q = shots[i + 1], t = ease(x, p[0] + p[1], q[0] - q[1]), a = frame(p, r, vw, vh, narrow), b = frame(q, r, vw, vh, narrow), c = {look: a.look.map(function(v, k) { return mix(v, b.look[k], t); })};
        ["yaw", "pitch", "x", "y"].forEach(function(k) { c[k] = mix(a[k], b[k], t); }); c.dist = Math.exp(mix(Math.log(a.dist), Math.log(b.dist), t)); return c;
    };

    var time = 5, over = false, wait = 0, low = 0, left = 0, sleepy = 0, count = 0, quality = 1, view = null;
    m.tick(function(now, step) {
        var rect = box.getBoundingClientRect(), here = rect.top < 60 && rect.bottom > 40;
        if (!here && over) { over = false; html.classList.remove("is_deep"); }
        if (rect.bottom < 0 || rect.top > window.innerHeight) return;
        if (!m.calm) time += step * 0.0167;
        for (var name in chosen) if (chosen[name].t < 1) chosen[name].t = Math.min(1, chosen[name].t + step / 58);
        if (--wait < 0 && step < 3) { wait = 3; K.warm(plan.first); }

        var vw = stage.offsetWidth, vh = stage.offsetHeight, narrow = vw < 769 || vw / Math.max(1, vh) < 0.92, slow = m.calm ? 1 : 1 - Math.pow(0.86, step), bar = 0, wall = 0;
        // 판이 차지한 자리: 폭이 좁은 판은 왼쪽을, 넓은 판은 아래를 비운다
        panels.forEach(function(el) { if (!el.classList.contains("is_on")) return; if (el.offsetWidth < vw * 0.6) wall = Math.max(wall, el.offsetLeft + el.offsetWidth); else bar = Math.max(bar, vh - el.offsetTop); });
        low += (bar - low) * slow; left += (wall - left) * slow; if (Math.abs(bar - low) < 0.6) low = bar; if (Math.abs(wall - left) < 0.6) left = wall;
        var top = narrow ? 66 : 84, open = ease(at, HELLO, HELLO + 0.36), beside = plan.beside && !narrow, words = hello.firstElementChild;
        var r = [Math.max(left, beside ? (1 - open) * (words.offsetLeft + words.offsetWidth) * 0.94 : 0), mix(beside ? top : Math.min(hello.offsetTop + hello.offsetHeight + 10, vh * 0.62), top, open), vw, vh - Math.max(low, narrow && vw < 769 ? 56 : 0)];
        cards.forEach(function(g) { var near = ease(at, g.at - 0.55, g.at - 0.25) * (1 - ease(at, g.at + 0.25, g.at + 0.55)); if (narrow) r[3] -= near * (g.el.offsetHeight + 24); else r[0] += near * vw * 0.3; });

        var t = {at: at, end: END, n: cards.length, time: time, step: step, live: m.calm ? 0 : 1, dark: html.getAttribute("data-color") === "dark", narrow: narrow, cards: cards, look: function(name) { var o = chosen[name] || {now: "", old: "", t: 1}; return {now: o.now, old: o.old, t: o.t, e: ease(o.t, 0.1, 0.9), was: o.t < 0.5 ? o.old : o.now, pop: o.t < 0.5 ? 1 - ease(o.t, 0, 0.5) : ease(o.t, 0.5, 1)}; }};
        var c = camera(at, r, vw, vh, narrow), yaw = c.yaw + m.mouse.x * 0.05 * t.live, pitch = c.pitch - m.mouse.y * 0.025 * t.live, cp = Math.cos(pitch); t.cam = c;
        t.eye = [c.look[0] - S(yaw) * cp * c.dist, c.look[1] - S(pitch) * c.dist, c.look[2] + Math.cos(yaw) * cp * c.dist];
        var s = plan.frame(t); s.time = time;
        if (!s.cam) s.cam = {eye: t.eye, yaw: yaw, pitch: pitch, lens: 1.9, x: c.x, y: c.y};
        if (!s.focus) { s.focus = c.look; s.wide = s.wide || clamp(c.dist * 0.8, 3, 60); }
        view = K.draw(s);
        // 느린 기기에서는 그림을 조금 작게 그린다
        if (step < 4) { sleepy += step; if (++count === 50) { if (sleepy / count > 1.75 && quality > 0.5) { quality *= 0.84; K.quality(quality); } sleepy = count = 0; } }

        if (meter && plan.meter) { var say = plan.meter(t); meter.classList.toggle("is_on", !!say); if (say) { write(meter.querySelector("b"), say[0]); write(meter.querySelector("span"), say[1] || ""); } }
        if (here) { over = true; html.classList.toggle("is_deep", !!(plan.deep && plan.deep(t))); }

        // 게시판 글의 꼬리표와 그것을 잇는 줄
        var linked = false;
        cards.forEach(function(g) {
            var on = at < g.at + 0.4 && at > g.at - 0.4; g.el.classList.toggle("is_on", on); g.el.tabIndex = on ? 0 : -1; if (!on) return;
            var spot = K.spot(typeof g.spot === "function" ? g.spot() : g.spot, view), cw = g.el.offsetWidth, ch = g.el.offsetHeight; if (!spot) return;
            var cx = narrow ? vw / 2 : clamp(vw * 0.09 + cw / 2, cw / 2 + 24, vw - cw / 2 - 24), cy = narrow ? vh - ch / 2 - (vw < 769 ? 72 : 40) : clamp(spot[1] - vh * 0.06, ch / 2 + 90, vh - ch / 2 - 40);
            g.el.style.transform = "translate(" + (cx - cw / 2).toFixed(1) + "px," + (cy - ch / 2).toFixed(1) + "px)";
            if (!tie) return;
            var dx = cx - spot[0], dy = cy - spot[1], l = Math.sqrt(dx * dx + dy * dy) || 1; linked = true;
            tie.querySelector("path").setAttribute("d", "M" + cx.toFixed(1) + " " + cy.toFixed(1) + "L" + (spot[0] + dx / l * 9).toFixed(1) + " " + (spot[1] + dy / l * 9).toFixed(1)); tie.querySelector("circle").setAttribute("cx", spot[0].toFixed(1)); tie.querySelector("circle").setAttribute("cy", spot[1].toFixed(1));
        });
        if (tie) tie.classList.toggle("is_on", linked);
    });
    return {chosen: chosen, at: function() { return at; }};
}
// [자리, 값] 을 이은 줄에서 x 의 값. 사이는 부드럽게 잇는다
siteTour.along = function(list, x) { if (x <= list[0][0]) return list[0][1]; for (var i = 1; i < list.length; i++) if (x < list[i][0]) return siteMotion.mix(list[i - 1][1], list[i][1], siteMotion.ease(x, list[i - 1][0], list[i][0])); return list[list.length - 1][1]; };
