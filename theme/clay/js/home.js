// 한 줌 테마 첫 화면의 움직임. 값은 biz/motion.js 가, 3D 공방은 kiln.js 가 준다.
(function(m) {
    var html = document.documentElement, mix = m.mix, ease = m.ease, clamp = m.clamp, S = Math.sin, PI = Math.PI;
    var mix3 = function(a, b, t) { return a.map(function(v, k) { return mix(v, b[k], t); }); };
    var all = function(box, q) { return [].slice.call(box.querySelectorAll(q)); };

    // 1. 흙 한 줌이 물레에서 그릇이 되고, 마르고, 유약을 입고, 가마를 지나 식탁에 놓인다
    var box = document.querySelector(".cl_make"), K = box && siteKiln(box.querySelector("canvas"));
    if (box && !K) html.classList.add("is_flat");
    if (K) {
        var find = function(q) { return box.querySelector(q); }, stage = find(".stage"), hello = find(".hello"), panels = all(box, ".pick"), total = find(".total"), meter = find(".meter"), cards = all(box, ".log"), tie = find(".tie"), KX = K.KX;
        var names = panels.map(function(el) { return el.getAttribute("data-part"); }), n = Math.max(1, cards.length), END = n + 4.75, at = 0, WHEN = {clay: 1, shape: 2, glaze: 3};
        // 가마 선반의 자리: 가운데가 내 그릇이고, 둘레에 회원의 그릇이 놓인다
        var SLOT = [[-4.4, 0], [4.4, 0], [-0.7, -3], [0.7, 3]], KINDS = {컵: "cup", 찻잔: "tea", 사발: "bowl", 병: "bottle", 접시: "plate", 항아리: "jar"};
        var works = cards.map(function(el, i) { var s = SLOT[i % 4]; return {el: el, at: 4 + i, heat: +el.getAttribute("data-heat"), kind: KINDS[el.getAttribute("data-kind")] || "bowl", clay: el.getAttribute("data-clay"), glaze: el.getAttribute("data-glaze"), pos: [KX + s[0], s[1], -3], side: s[0] < 0 ? -1 : 1}; });
        if (!works.length) works.push({el: null, at: 4, heat: 1240, kind: "bowl", clay: "white", glaze: "white", pos: [KX, 0, -3], side: 1}); // 글이 없으면 내 그릇만 굽는다
        var PEAK = 1280, FIRE = [[3.86, 20], [3.99, works[0].heat]].concat(works.slice(1).map(function(w) { return [w.at, w.heat]; }), [[n + 3.42, PEAK], [n + 3.56, PEAK], [n + 3.72, 700], [n + 3.86, 20]]);
        var heatAt = function(x) { if (x <= FIRE[0][0]) return 20; for (var i = 1; i < FIRE.length; i++) if (x < FIRE[i][0]) { var a = FIRE[i - 1], b = FIRE[i]; return mix(a[1], b[1], (x - a[0]) / (b[0] - a[0])); } return 20; };

        // 고른 흙, 모양, 유약
        var chosen = {}, BASE = {clay: "white", shape: "cup", glaze: "celadon"};
        Object.keys(BASE).forEach(function(name) { chosen[name] = {now: BASE[name], old: BASE[name], t: 1}; });
        panels.forEach(function(panel, i) {
            var buttons = all(panel, "[data-look]"), one = chosen[names[i]];
            if (!buttons.length || !one) return;
            one.button = buttons[0]; one.now = one.old = buttons[0].getAttribute("data-look");
            buttons.forEach(function(b) {
                b.addEventListener("click", function() {
                    if (one.button === b) return;
                    buttons.forEach(function(x) { x.setAttribute("aria-pressed", x === b); });
                    one.old = one.t < 0.5 ? one.old : one.now; one.now = b.getAttribute("data-look"); one.button = b; one.t = m.calm ? 1 : 0;
                    sum(true);
                });
            });
        });
        var shown = -1, sum = function(force) {
            var list = names.filter(function(name) { return name && chosen[name].button && at > WHEN[name] - 0.5; });
            if (!force && list.length === shown) return;
            shown = list.length;
            var buttons = list.map(function(name) { return chosen[name].button; }), cash = 0, sell = buttons.filter(function(b) { return b.getAttribute("data-id"); }), cart = total.querySelector("button");
            buttons.forEach(function(b) { cash += +b.getAttribute("data-price"); });
            total.querySelector("b").textContent = cash.toLocaleString() + "원";
            total.querySelector("span").textContent = buttons.map(function(b) { return b.getAttribute("data-name"); }).join(", ");
            cart.setAttribute("data-cart", sell.map(function(b) { return b.getAttribute("data-id"); }).join(","));
            cart.setAttribute("data-names", sell.map(function(b) { return b.getAttribute("data-name"); }).join("|"));
        };

        // 가마의 공기: 막고 구우면 청자가 푸르고, 넣고 구우면 노랗다
        var open = false, air = 0, vent = meter.querySelector("button");
        vent.addEventListener("click", function() { open = !open; vent.setAttribute("aria-pressed", open); vent.querySelector("span").textContent = open ? "공기 막기" : "공기 넣기"; if (m.calm) air = open ? 1 : 0; });

        m.scene(box, function(p) {
            at = clamp(p / 0.98, 0, 1) * (END + 0.25);
            hello.classList.toggle("is_off", at > 0.28);
            var any = false;
            panels.forEach(function(el, i) { var w = names[i] ? WHEN[names[i]] : END, on = at > w - (names[i] === "glaze" ? 0.3 : names[i] ? 0.4 : 0.2) && (!names[i] || at < w + 0.4); el.classList.toggle("is_on", on); any = any || on; });
            total.classList.toggle("is_on", any); box.classList.toggle("is_in", at > 0.6); box.classList.toggle("is_fire", at > 3.9 && at < n + 3.7 || at > END - 0.2);
            sum();
        });

        // 자리: 물레, 작업대, 유약통 위, 가마, 식탁
        var P0 = [0, 0, 0], P1 = [13.2, 0, -1.6], TUB = [18.4, 0, -1.6], PK = [KX, 0, -3], PD = [47, 0.05, -2.2];
        var TALL = {cup: 1, bowl: 0.82, bottle: 2.18}, LOOK = {cup: [0.62, 5.6], bowl: [0.6, 6], bottle: [2.2, 10.6]}; // 완성된 그릇을 볼 높이와 거리
        var pose = function(i, narrow, tall, look) {
            if (i === 0) return {look: [0, 0.6, 0], yaw: narrow ? -0.3 : 0.05, pitch: narrow ? -0.2 : -0.17, dist: narrow ? 9.4 : 7.6, x: narrow ? 0 : 0.36, y: narrow ? -0.34 : -0.18};
            if (i === 1) return {look: [0, 0.55, 0], yaw: -0.06, pitch: -0.24, dist: narrow ? 7.6 : 6, x: 0, y: narrow ? 0.34 : 0.2};
            if (i === 2) return {look: [0, 0.3 + tall * 0.38, 0], yaw: 0.08, pitch: -0.17, dist: (narrow ? 7.4 : 5.6) + tall * 0.7, x: 0, y: narrow ? 0.34 : 0.22};
            if (i === 3) return {look: narrow ? [15.9, 0.5, -1.7] : [15.6, 0.6, -1.8], yaw: 0, pitch: -0.24, dist: narrow ? 14 : 9.4, x: 0, y: narrow ? 0.36 : 0.24};
            if (i === n + 4) return {look: [PD[0], look[0], PD[2]], yaw: 0.1, pitch: -0.17, dist: look[1] * (narrow ? 1.35 : 1), x: 0, y: narrow ? 0.34 : 0.2};
            var w = works[i - 4], q = w.pos, s = narrow ? 0.9 : 0.55; return {look: [KX + (q[0] - KX) * s, q[1] * 0.62 + (narrow && q[1] > 0 ? 2 : 0.7), -3], yaw: (q[0] - KX) * 0.012, pitch: -0.05, dist: narrow ? 8.6 : 8, x: 0, y: narrow ? 0.3 : 0};
        };
        // 창의 자리: 햇빛이 늘 그릇 위에 떨어지게 한다
        var SUN = [-0.5, 0.44, 0.76], slideFor = function(p) { return 1.35 - (p[0] + SUN[0] / SUN[2] * (14 - p[2])); }, near = function(a, b) { return a + ((b - a + 4.5) % 9 + 9) % 9 - 4.5; };
        var SPOTS = [P0, P0, P0, P1].concat(works.map(function() { return P1; }), [PD]), slides = [slideFor(P0)]; SPOTS.forEach(function(p, i) { if (i) slides.push(near(slides[i - 1], slideFor(p))); });

        // 물레 위에서 바뀌는 모양: 덩이, 가운데 잡기, 구멍 내기, 벽 세우기, 고른 모양
        var THROW = [[1.12, "lump"], [1.24, "cone"], [1.36, "dome"], [1.52, "open"], [1.7, "wall"], [1.94, ""]];
        var shapeNow = function(x) {
            var one = chosen.shape, t = ease(one.t, 0, 1), trim = ease(x, 2.52, 2.7), aim = function(k) { return trim <= 0 ? K.forms[k + "0"] : trim >= 1 ? K.forms[k] : K.blend(K.forms[k + "0"], K.forms[k], trim); }, last = t >= 1 ? aim(one.now) : K.blend(aim(one.old), aim(one.now), t);
            if (x >= 1.94) return last; if (x <= 1.12) return K.forms.lump;
            for (var i = 0; x >= THROW[i + 1][0]; i++); var b = THROW[i + 1][1]; return K.blend(K.forms[THROW[i][1]], b ? K.forms[b] : last, ease((x - THROW[i][0]) / (THROW[i + 1][0] - THROW[i][0]), 0, 1));
        };
        var along = function(list, t) { return K.shape.curve(list)(clamp(t, 0, 1)); };
        // 유약통에 담갔다 빼는 길. k 가 0.48 일 때 가장 깊다
        var dip = function(k, tall) {
            var over = [TUB[0], 0.95, TUB[2]], deep = [TUB[0], -tall - 0.18, TUB[2]];
            if (k < 0.3) return along([P1, [P1[0] + 1.4, 1.1, P1[2]], [TUB[0] - 1.2, 1.4, TUB[2]], over], ease(k, 0, 0.3)); if (k < 0.48) return mix3(over, deep, ease(k, 0.3, 0.48));
            if (k < 0.7) return mix3(deep, over, ease(k, 0.48, 0.7)); return along([over, [TUB[0] - 1.2, 1.4, TUB[2]], [P1[0] + 1.4, 1.1, P1[2]], P1], ease(k, 0.7, 1));
        };

        // 늘 놓여 있는 그릇들
        var M = K.move, T = K.times, R = K.spin, Y = [0, 1, 0], SIZE = function(s) { return [s, 0, 0, 0, 0, s, 0, 0, 0, 0, s, 0, 0, 0, 0, 1]; }, skin = K.skin;
        var REST = [["jar", 3.4, 2.6, -7.9, "white", "celadon"], ["cup", 5.2, 2.6, -7.8, "stone", "temmoku"], ["cup", 6.5, 2.6, -8, "stone", "temmoku"], ["bottle", 8.2, 2.6, -7.9, "white", "copper"], ["bowl", 10.4, 2.6, -7.9, "white", "white"], ["bottle", 3.2, 5.7, -7.9, "white", "white"], ["tea", 4.9, 5.7, -7.8, "white", "celadon"], ["tea", 6.1, 5.7, -8, "white", "celadon"], ["tea", 7.3, 5.7, -7.8, "white", "celadon"], ["jar", 9.2, 5.7, -7.9, "stone", "temmoku"], ["bowl", 11.4, 5.7, -7.9, "stone", "celadon"]].map(function(a) { return [a[0], M(a[1], a[2], a[3]), skin(a[4], a[5])]; });
        var DRY = [["tea", 10.9, 0, -4.1, "stone"], ["tea", 12.1, 0, -4.4, "stone"], ["bowl", 14.6, 0, -4.2, "white"]], FILL = [["jar", -4.6, -3, -3.4, "stone", "temmoku"], ["plate", 4.6, -3, -3, "white", "celadon"], ["bowl", -4.6, 3, -3.2, "white", "white"], ["tea", 3.9, 3, -2.8, "stone", "celadon"], ["tea", 5.3, 3, -3.2, "stone", "celadon"], ["cup", 1.3, 0, -5.6, "white", "white"], ["cup", -1.3, 0, -5.6, "stone", "temmoku"], ["bottle", 5.2, 0, -5.6, "white", "copper"], ["jar", -5.1, 0, -5.6, "white", "celadon"], ["bowl", 1.4, -3, -5.4, "stone", "celadon"]];
        var ROOM = ["shell", "wheel", "side", "rack", "bench", "tub", "kiln", "dine"].map(function(name) { return [name]; }), CONE = [[1165, 1205], [1205, 1245], [1240, 1275]];
        var DAY = {sun: [2.02, 1.62, 1.42], amb: [0.76, 0.81, 0.8], low: [0.3, 0.29, 0.26], wall: K.hex("#bccdbf"), sky: [5, 5.4, 5.8]}, DUSK = {sun: [1.5, 0.78, 0.4], amb: [0.2, 0.235, 0.29], low: [0.12, 0.1, 0.09], wall: K.hex("#8fa698"), sky: [2.6, 1.9, 1.5]};
        var RAW = {celadon: "#d8cbbf", white: "#f3f0ea", copper: "#a7bba6"}; Object.keys(RAW).forEach(function(k) { RAW[k] = K.hex(RAW[k]); });
        var angle = 0, speed = 60, wave = 0, time = 5, over = false, sleepy = 0, count = 0, quality = 1, told = {};
        var say = function(key, el, text) { if (told[key] !== text) { told[key] = text; el.textContent = text; } }, css = function(c) { return "rgb(" + c.map(function(v) { return Math.round(255 * Math.pow(clamp(v, 0, 1), 1 / 2.2)); }).join(",") + ")"; };

        m.tick(function(now, step) {
            var rect = box.getBoundingClientRect(), on_top = rect.top < 60 && rect.bottom > 40;
            if (!on_top && over) { over = false; html.classList.remove("is_deep"); }
            if (rect.bottom < 0 || rect.top > window.innerHeight) return;
            if (!m.calm) time += step * 0.0167;
            Object.keys(chosen).forEach(function(name) { if (chosen[name].t < 1) chosen[name].t = Math.min(1, chosen[name].t + step / (name === "glaze" ? 105 : 42)); });
            air += ((open ? 1 : 0) - air) * (1 - Math.pow(0.93, step));

            var vw = stage.offsetWidth, vh = stage.offsetHeight, narrow = window.innerWidth < 769 || vw / Math.max(1, vh) < 0.92, dark = html.getAttribute("data-color") === "dark", live = m.calm ? 0 : 1, i, k, mood = dark ? DUSK : DAY;
            var sh = chosen.shape, st = ease(sh.t, 0, 1), tall = mix(TALL[sh.old], TALL[sh.now], st), look = mix3(LOOK[sh.old], LOOK[sh.now], st);
            i = Math.min(n + 3, Math.floor(at)); var far = i === n + 3 ? END : i + 1, t = i === n + 3 ? ease(at, n + 3.86, END - 0.12) : ease(at - i, 0.16, 0.86), a = pose(i, narrow, tall, look), b = pose(i + 1, narrow, tall, look), c = {};
            ["yaw", "pitch", "dist", "x", "y"].forEach(function(q) { c[q] = mix(a[q], b[q], t); }); c.look = mix3(a.look, b.look, t);
            if (i === 3) c.dist += 1.6 * S(t * PI); if (i === n + 3) c.dist += 2.2 * S(t * PI);
            var yaw = c.yaw + (m.mouse.x * 0.09 + S(time * 0.21) * 0.012) * live, pitch = c.pitch - m.mouse.y * 0.04 * live, cp = Math.cos(pitch), eye = [c.look[0] - S(yaw) * cp * c.dist, c.look[1] - S(pitch) * c.dist, c.look[2] + Math.cos(yaw) * cp * c.dist];

            // 물레
            var fast = at < 0.9 ? 62 : at < 1.15 ? 90 : at < 1.55 ? 182 : at < 1.95 ? 124 : at < 2.3 ? 84 : 0; speed += (fast - speed) * (1 - Math.pow(0.95, step)); if (live) angle = (angle + speed * step * 0.0167 * PI / 30 * 0.42) % (PI * 2);
            var rough = 1 - ease(at, 1.14, 1.34); if (at < 2.72 || sh.t < 1 || told.at === undefined || told.at < 2.72) K.knead(shapeNow(at), 0.1 * rough, 0.05 * rough); told.at = at;

            // 그릇의 자리와 상태
            var temp = heatAt(at), pos = P0, first = ease(at, 2.74, 2.97), gz = chosen.glaze, dk = at < 2.97 ? first : gz.t, coat = at < 2.97 ? (first > 0.48 ? 9 : -9) : 9, glaze = dk < 0.48 && at >= 2.97 ? gz.old : gz.now, pool = at < 2.97 ? RAW[gz.now] : mix3(RAW[gz.old] || RAW.celadon, RAW[gz.now] || RAW.celadon, ease(gz.t, 0.02, 0.28));
            if (at > 2.36) pos = along([P0, [1.2, 1.7, 0.6], [11.4, 1.5, 0], P1], ease(at, 2.36, 2.6));
            if (at > 2.74) pos = dip(dk, tall);
            if (at > 3.36) pos = along([mix3(pos, P1, ease(at, 3.36, 3.42)), [20, 1.6, 2.2], [27.4, 1.2, 1.8], PK], ease(at, 3.38, 3.76));
            if (at > n + 3.88) pos = along([PK, [KX + 3, 1.0, 1.6], [KX + 10.6, 1.3, 1.6], PD], ease(at, n + 3.88, n + 4.4));
            var dry = ease(at, 2.42, 2.72) + ease(at, 2.76, 2.88) * 0 + (at > 2.72 ? ease(at, 2.72, 2.8) : 0); if (at > 3.9) dry = 2 + (at > n + 3.42 ? 1 : ease(temp, 850, 1200));
            var melt = at > n + 3.42 ? 1 : ease(temp, 1090, 1235), body = at > 2.74 && at < 2.97 && first < 0.48 ? "none" : at < 2.74 ? "none" : glaze;
            var cl = chosen.clay, ck = ease(cl.t, 0, 1), o = {dry: dry, coat: coat, melt: melt, air: air, ridge: mix(1, 0.35, ease(at, 2.52, 2.8))}, mine = skin(cl.now, body, o); if (ck < 1) { var was = skin(cl.old, body, o); mine.clayC = mix3(was.clayC, mine.clayC, ck); mine.more[0] = mix(was.more[0], mine.more[0], ck); }

            // 빛: 마르는 사흘 동안 해가 세 번 지나간다
            var days = ease(at, 2.4, 2.8), u = (0.236 + 3 * days) % 1, sy = mix(-1.1, 1.1, u), lift = S(u * PI), sun = days > 0 && days < 1 ? [S(sy) * 0.92, 0.2 + 0.36 * lift, Math.cos(sy) * 0.92] : SUN, day = days > 0 && days < 1 ? Math.pow(lift, 0.7) / 0.76 : 1, warm = days > 0 && days < 1 ? 1 - ease(lift, 0.2, 0.75) : 0;
            var door = at < 3.9 ? 1 - ease(at, 3.76, 3.96) : ease(at, n + 3.76, n + 3.94), glow = K.glow(temp), hot = ease(temp, 420, 900), ember = [0.62 * hot, 0.24 * hot, 0.05 * hot], blue = [0.16 * hot, 0.22 * hot, 0.42 * hot];
            i = Math.min(n + 3, Math.floor(at)); var slide = mix(slides[i], slides[i + 1], i === 2 ? ease(at, 2.4, 2.78) : ease(at, i + 0.4, i + 0.8));
            var state = {time: time, cam: {eye: eye, yaw: yaw, pitch: pitch, lens: 1.9, x: c.x, y: c.y}, focus: [pos[0], Math.max(0.6, pos[1]), pos[2]], wide: 7.5, sun: sun, slide: slide, sunC: mix3(mood.sun, [1.7, 0.8, 0.36], warm).map(function(v) { return v * day; }), amb: mood.amb.map(function(v) { return v * mix(1, 0.42 + 0.58 * Math.min(1, day), days > 0 && days < 1 ? 1 : 0); }), bounce: mood.low, wallC: mood.wall, skyC: mood.sky.map(function(v) { return v * Math.min(1, day); }), back: [0, 0, 0], air: 0, door: door, glowC: glow, blaze: mix3(ember, blue, air), wave: 0, spots: [], parts: ROOM.slice(), puffs: []};

            // 담글 때 물결
            var diving = dk > 0.28 && dk < 0.74 && at > 2.74 && at < 3.36 ? 1 : 0; wave += (diving - wave) * (1 - Math.pow(diving ? 0.86 : 0.965, step)); state.wave = wave * live;
            var parts = state.parts; parts.push(["head", R(Y, angle)]); REST.forEach(function(r) { parts.push(r); });
            if (at > 1.9 && at < 4) DRY.forEach(function(q) { parts.push([q[0], M(q[1], q[2], q[3]), skin(q[4], "none", {dry: Math.min(1, dry)})]); state.spots.push([q[1], q[2], q[3], 0.32]); });
            parts.push(["pool", M(TUB[0], -0.05, TUB[2]), {tint: pool}]);
            if (at > 3.1 && at < n + 4.6) {
                var burnt = at > n + 3.42; FILL.forEach(function(q) { parts.push([q[0], M(KX + q[1], q[2], q[3]), skin(q[4], q[5], {dry: burnt ? 3 : 2 + ease(temp, 850, 1200), melt: melt, air: air})]); });
                works.forEach(function(w) { if (w.el) parts.push([w.kind, M(w.pos[0], w.pos[1], w.pos[2]), skin(w.clay, w.glaze, {dry: burnt ? 3 : 2 + ease(temp, w.heat - 260, w.heat), melt: burnt ? 1 : ease(temp, w.heat - 150, w.heat - 10), air: air})]); });
                parts.push(["pad", M(KX + 1.25, 0, -2.35)]); CONE.forEach(function(q, j) { parts.push(["cone", T(M(KX + 0.8 + j * 0.45, 0.1, -2.35), SIZE(0.62)), {bow: 2.5 * (burnt ? 1 : ease(temp, q[0], q[1]))}]); });
                state.spots.push([KX, 0, -3, 0.42]);
            } else state.spots.unshift([pos[0], pos[1] > 0.1 ? -99 : pos[1], pos[2], at < 1.5 ? 0.7 : 0.45]);
            parts.push(["mine", T(M(pos[0], pos[1], pos[2]), R(Y, at < 2.4 ? angle : 0.6)), mine]);
            if (hot > 0.01) [[-6.1, -4.2, -3.2, 0.31], [6.1, -4.2, -3.2, 0.73], [-6.2, -4.2, -6, 0.52], [6.2, -4.2, -6, 0.12]].forEach(function(f) { state.puffs.push([[KX + f[0], f[1], f[2]], [mix(1.9, 1.2, air), mix(7.6, 3.6, air)], f[3], hot * mix(0.85, 0.6, air), 0, 0, air]); });

            // 다 된 그릇에 차, 밥, 꽃을 담는다
            var full = ease(at, n + 4.34, n + 4.56) * (sh.t < 1 ? 0 : 1); if (full > 0) { parts.push(["in_" + sh.now, T(M(PD[0], PD[1], PD[2]), sh.now === "bottle" ? T(M(0, (1 - full) * 1.6, 0), R(Y, 0.2)) : SIZE(1))]); state.spots.push([PD[0], 0.04, PD[2], 0.45]); if (sh.now !== "bottle" && live) state.puffs.push([[PD[0], sh.now === "cup" ? 0.95 : 1.15, PD[2]], [0.5, 2.3], 0.3, full * (dark ? 0.3 : 0.5), 1, [1, 1, 1]]); }
            K.draw(state);
            // 느린 기기에서는 그림을 조금 작게 그린다
            if (step < 4) { sleepy += step; if (++count === 50) { if (sleepy / count > 1.75 && quality > 0.55) { quality *= 0.84; K.quality(quality); } sleepy = count = 0; } }

            var deep = at > 3.84 && at < n + 3.84; if (box.classList.contains("is_deep") !== deep) box.classList.toggle("is_deep", deep);
            if (on_top) { over = true; html.classList.toggle("is_deep", deep || dark); }

            // 지금 하는 일
            var big = "", low = "", cm = tall * 10, WEIGHT = {cup: 450, bowl: 600, bottle: 900}[sh.now];
            if (at < 1.14) { big = "흙 " + WEIGHT + "그램"; low = "물레에 올렸습니다"; } else if (at < 1.36) { big = "가운데 잡기"; low = "물레 1분에 180바퀴"; } else if (at < 1.54) { big = "구멍 내기"; low = "물레 1분에 180바퀴"; } else if (at < 1.76) { big = "벽 세우기"; low = "물레 1분에 120바퀴"; }
            else if (at < 2.38) { big = "모양 내기"; low = "키 " + cm.toFixed(1) + "센티, 굽고 나면 " + (cm * 0.88).toFixed(1) + "센티"; } else if (at < 2.72) { big = "말리기 " + Math.min(3, 1 + Math.floor(days * 3)) + "일째"; low = "그늘에서 천천히"; } else if (at < 2.8) { big = "초벌"; low = "800도에 한 번 굽습니다"; }
            else if (at < 3.38) { big = "유약"; low = "통에 담갔다 뺍니다"; } else if (at < 3.88) { big = "가마에 넣기"; low = "선반 아홉 칸을 채웁니다"; } else if (at < n + 3.58) { big = (Math.round(temp / 10) * 10).toLocaleString() + "도"; low = CONE.filter(function(q) { return temp > (q[0] + q[1]) / 2; }).length; low = low ? "온도 추 " + ["", "하나가", "둘이", "셋이"][low] + " 누웠습니다" : open ? "공기를 넣은 불" : "공기를 막은 불"; }
            else if (at < n + 3.9) { big = "식히기"; low = "이틀 뒤에 엽니다"; } else { big = "다 됐습니다"; low = "키 " + (cm * 0.88).toFixed(1) + "센티"; }
            say("big", meter.querySelector("b"), big); say("low", meter.querySelector("p span"), low);
            var chip = css(skin("white", gz.now, {air: air}).gla.map(function(v) { return v * 1.25; })); if (told.chip !== chip) { told.chip = chip; vent.querySelector("i").style.background = chip; }

            // 회원의 그릇: 글에 적은 온도에 이르면 꼬리표가 나온다
            var linked = false;
            works.forEach(function(w, j) {
                if (!w.el) return;
                var on = at < w.at + 0.42 && at > w.at - (j ? 0.42 : 0.14); w.el.classList.toggle("is_on", on); w.el.tabIndex = on ? 0 : -1;
                if (!on) return;
                var spot = K.spot([w.pos[0], w.pos[1] + (w.kind === "bottle" ? 1 : 0.45), w.pos[2]]), cw = w.el.offsetWidth, ch = w.el.offsetHeight; if (!spot) return;
                var out = Math.abs(w.pos[0] - KX) > 2 ? 1 : -1, cx = narrow ? vw / 2 : clamp(spot[0] + w.side * out * (cw * 0.5 + Math.min(vw * 0.13, 190)), cw / 2 + 30, vw - cw / 2 - 30), cy = narrow ? vh - ch / 2 - 72 : clamp(spot[1] - vh * 0.02, ch / 2 + 90, vh - ch / 2 - 40);
                var c = meter.getBoundingClientRect(), wall = c.bottom - rect.top + 14; if (!narrow && cx + cw / 2 > c.left - rect.left - 14 && cy - ch / 2 < wall) { if (wall + ch < vh - 16) cy = wall + ch / 2; else cx = Math.max(cw / 2 + 12, c.left - rect.left - cw / 2 - 18); } // 알림판과 겹치지 않게
                w.el.style.transform = "translate(" + (cx - cw / 2).toFixed(1) + "px," + (cy - ch / 2).toFixed(1) + "px)";
                var dx = cx - spot[0], dy = cy - spot[1], l = Math.sqrt(dx * dx + dy * dy) || 1; linked = true;
                tie.querySelector("path").setAttribute("d", "M" + cx.toFixed(1) + " " + cy.toFixed(1) + "L" + (spot[0] + dx / l * 9).toFixed(1) + " " + (spot[1] + dy / l * 9).toFixed(1)); tie.querySelector("circle").setAttribute("cx", spot[0].toFixed(1)); tie.querySelector("circle").setAttribute("cy", spot[1].toFixed(1));
            });
            tie.classList.toggle("is_on", linked);
        });
    }

    // 2. 흙과 유약의 표: 가마의 공기를 바꾸면 색이 바뀐다
    var tile = document.querySelector(".cl_tile"), flip = tile && tile.querySelector("button");
    if (flip) flip.addEventListener("click", function() { var on = tile.classList.toggle("is_air"); flip.setAttribute("aria-pressed", on); flip.textContent = on ? "가마에 공기 막기" : "가마에 공기 넣기"; });

    // 3. 키 재기: 지나가는 동안 옆으로 밀린다. 직접 밀기 시작하면 손을 뗀다
    var row = document.querySelector(".cl_tall ul");
    if (row && !m.calm) {
        var free = false, let_go = function() { free = true; };
        ["pointerdown", "touchstart", "keydown", "focusin"].forEach(function(name) { row.addEventListener(name, let_go, {passive: true}); });
        row.addEventListener("wheel", function(e) { if (Math.abs(e.deltaX) > Math.abs(e.deltaY)) let_go(); }, {passive: true});
        m.tick(function() {
            if (free) return;
            var r = row.getBoundingClientRect(), long = row.scrollWidth - row.clientWidth; if (long < 2 || r.bottom < 0 || r.top > window.innerHeight) return;
            row.scrollLeft = long * ease((window.innerHeight - r.top) / (window.innerHeight + r.height), 0.44, 0.9);
        });
    }

    // 4. 빚는 날을 고르면 찾는 날이 나온다
    var when = document.querySelector(".cl_when");
    if (when) {
        var days = all(when, ".days button"), plans = all(when, "ol");
        days.forEach(function(b, i) { b.addEventListener("click", function() { days.forEach(function(x, k) { x.setAttribute("aria-pressed", x === b); plans[k].hidden = k !== i; }); }); });
    }

    // 5. 마지막: 보고 있는 동안 유약에 금이 간다. 금은 다른 금을 만나면 멈춘다
    var end = document.querySelector(".cl_last"), ink = end && end.querySelector("canvas"), pen = ink && ink.getContext("2d");
    if (pen) {
        var W = 0, H = 0, taken, cols, live = [], wait = 0, born = 0, MANY = 150, CELL = 5;
        var spot = function(x, y) { return Math.floor(y / CELL) * cols + Math.floor(x / CELL); };
        var fresh = function() { var q = Math.min(2, window.devicePixelRatio || 1); W = end.offsetWidth; H = end.offsetHeight; ink.width = Math.round(W * q); ink.height = Math.round(H * q); pen.setTransform(q, 0, 0, q, 0, 0); pen.strokeStyle = "rgba(74, 62, 44, 0.5)"; pen.lineCap = "round"; cols = Math.ceil(W / CELL) + 1; taken = new Int16Array(cols * (Math.ceil(H / CELL) + 1)); live = []; born = 0; };
        var crack = function() { // 처음 몇은 가장자리에서, 다음부터는 있던 금의 옆구리에서 갈라져 나온다
            born++; var x, y, a, i, id = born;
            if (born < 7) { var side = born % 4, t = 0.15 + Math.random() * 0.7; x = side === 0 ? 1 : side === 1 ? W - 2 : t * W; y = side === 2 ? 1 : side === 3 ? H - 2 : t * H; a = Math.atan2(H / 2 - y, W / 2 - x) + (Math.random() - 0.5) * 0.9; }
            else { for (i = 0; i < 400; i++) { x = Math.random() * W; y = Math.random() * H; if (taken[spot(x, y)]) break; } a = Math.random() * PI * 2; }
            live.push({x: x, y: y, a: a, id: id, bend: (Math.random() - 0.5) * 0.016, w: born < 7 ? 1.5 : 0.7 + Math.random() * 0.6, from: taken[spot(x, y)] || id, n: 0});
            if (born % 5 === 1 && !m.calm) { var el = document.createElement("i"); el.setAttribute("aria-hidden", "true"); el.textContent = "팅"; el.style.left = clamp(x, 20, W - 50) + "px"; el.style.top = clamp(y, 40, H - 50) + "px"; el.addEventListener("animationend", function() { el.remove(); }); end.appendChild(el); }
        };
        var grow = function(c) { // 한 걸음 자란다. 멈추면 false
            var x = c.x + Math.cos(c.a) * 4, y = c.y + Math.sin(c.a) * 4; c.n++; c.a += c.bend + (Math.random() - 0.5) * 0.17;
            pen.lineWidth = c.w; pen.beginPath(); pen.moveTo(c.x, c.y); pen.lineTo(x, y); pen.stroke(); c.x = x; c.y = y; if (x < 0 || y < 0 || x >= W || y >= H) return false;
            var k = spot(x, y), was = taken[k]; if (was && was !== c.id && (was !== c.from || c.n > 6)) return false; taken[k] = c.id; return true;
        };
        m.tick(function(now, step) {
            var r = end.getBoundingClientRect(); if (r.bottom < 0 || r.top > window.innerHeight) return;
            if (W !== end.offsetWidth || H !== end.offsetHeight) fresh();
            if (m.calm) { while (born < 60) { crack(); while (live.length) if (!grow(live[0])) live.shift(); } return; }
            wait -= step; if (wait < 0 && born < MANY) { crack(); wait = born < 7 ? 16 : 8 + Math.random() * 22; }
            for (var j = 0; j < 7 * Math.min(2, step); j++) live = live.filter(grow);
        });
    }
})(siteMotion);
