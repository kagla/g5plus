// 두 솥 테마 첫 화면의 움직임. 값은 biz/motion.js 가, 3D 부엌은 kitchen.js 가 준다.
(function(m) {
    var html = document.documentElement, mix = m.mix, ease = m.ease, clamp = m.clamp, S = Math.sin, PI = Math.PI;
    var mix3 = function(a, b, t) { return a.map(function(v, k) { return mix(v, b[k], t); }); };
    var all = function(box, q) { return [].slice.call(box.querySelectorAll(q)); };
    var along = function(list, x) { if (x <= list[0][0]) return list[0][1]; for (var i = 1; i < list.length; i++) if (x < list[i][0]) return mix(list[i - 1][1], list[i][1], ease(x, list[i - 1][0], list[i][0])); return list[list.length - 1][1]; };

    // 1. 한 화면이 둘로 갈라져 왼쪽은 국밥, 오른쪽은 칼국수가 되고, 상에서 다시 하나로 붙는다
    var box = document.querySelector(".gk_two"), K = box && siteKitchen(box.querySelector("canvas"));
    if (box && !K) html.classList.add("is_flat");
    if (K) {
        var find = function(q) { return box.querySelector(q); }, stage = find(".stage"), hello = find(".hello"), panels = all(box, ".pick"), total = find(".total"), seam = find(".seam"), clock = find(".clock"), caps = [find(".cap.is_l"), find(".cap.is_r")], cards = all(box, ".log"), tie = find(".tie");
        var names = panels.map(function(el) { return el.getAttribute("data-part"); }), n = Math.max(1, cards.length), END = n + 5, at = 0, WHEN = {soup: 1, noodle: 3.04, side: 4.25};
        var M = K.move, T = K.times, R = K.spin, X = [1, 0, 0], Y = [0, 1, 0], Z = [0, 0, 1], H = K.hex, AX = K.AX, BX = K.BX, PZ = K.PZ, TY = K.TY, TZ = K.TZ, SIZE = function(x, y, z) { return [x, 0, 0, 0, 0, y === undefined ? x : y, 0, 0, 0, 0, z === undefined ? x : z, 0, 0, 0, 0, 1]; };
        var guests = cards.map(function(el, i) { return {el: el, at: 5.05 + i, kind: el.getAttribute("data-kind"), left: +el.getAttribute("data-left"), pos: [14 + i * 9, TY, TZ + 0.3]}; });

        // 고른 국밥, 칼국수, 곁들임
        var chosen = {soup: {now: "pork"}, noodle: {now: "clam"}, side: {now: "kkak"}};
        Object.keys(chosen).forEach(function(name) { chosen[name].old = chosen[name].now; chosen[name].t = 1; });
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

        var panelOn = 0; // 고르는 판이 차지한 높이(0~1)
        m.scene(box, function(p) {
            at = clamp(p / 0.98, 0, 1) * (END + 0.25);
            hello.classList.toggle("is_off", at > 0.24);
            var any = false;
            panels.forEach(function(el, i) { var w = names[i] ? WHEN[names[i]] : END, on = at > w - (names[i] === "soup" ? 0.32 : names[i] === "noodle" ? 0.3 : names[i] ? 0.3 : 0.2) && (!names[i] || at < w + (names[i] === "noodle" ? 0.36 : 0.42)); el.classList.toggle("is_on", on); any = any || on; });
            total.classList.toggle("is_on", any); panelOn = any ? 1 : 0;
            sum();
        });

        // 시계: 점심에서 어젯밤 아홉 시로 돌아갔다가 다시 점심이 된다
        var CLOCK = [[0.26, 11.5], [0.72, -3], [1.38, -2], [1.76, 5.4], [2.12, 7.6], [2.62, 10], [3.4, 11.1], [3.95, 12], [END, 12.6]];
        var SPLIT = [[0.26, 0], [0.62, 1], [3.6, 1], [3.95, 0]]; // 갈라진 정도
        var WIDE = [[0.5, 0.5], [0.8, 0.62], [1.42, 0.62], [1.75, 0.5], [2.2, 0.44], [2.7, 0.37], [3.38, 0.37], [3.48, 0.5]], TALL = [[0.5, 0.5], [0.8, 0.56], [1.42, 0.56], [1.75, 0.5], [2.7, 0.44], [3.38, 0.44], [3.48, 0.5]]; // 왼쪽(폰은 위쪽)이 차지하는 몫

        // 보는 곳: [언제, 머무는 동안, 볼 자리, 옆으로, 아래로, 화면에 담을 반폭과 반높이]
        var BOWL = [-12.2, 0, 1.6], NOOD = [11.8, 0, 1.6], ON_L = [-2.45, TY, TZ + 0.5], ON_R = [2.45, TY, TZ + 0.4], BD = [18, 0.2, 0.2];
        var HELLO = [0, 0.2, [0, -0.2, 0.3], 0, -0.4, [10.3, 3.4]], TABLE = [4.28, 0.33, [0, 0.1, TZ - 0.7], 0, -0.52, [5.7, 3.0]];
        var SEATS = guests.map(function(g) { return [g.at, 0.24, [g.pos[0] + 0.5, 0.1, TZ - 0.2], 0.02, -0.5, [3.6, 2.5]]; }), LAST = [END, 0.25, [9, -0.4, TZ + 0.4], 0.92, -0.32, [7.6, 3]];
        var LEFT = [HELLO, [1, 0.42, [AX, 0, 0.2], 0.12, -0.78, [4.1, 3.2]], [1.78, 0.02, [AX, 0, 0.1], -0.1, -0.98, [3.7, 3.4]], [2.3, 0.1, [AX - 0.3, 0, 0.1], -0.28, -0.7, [4, 3]], [2.98, 0.3, [-10.6, 1.0, 1.1], -0.16, -0.46, [3.5, 2.7]], [3.5, 0.07, [BOWL[0], 0.5, BOWL[2]], 0.05, -0.74, [1.9, 1.5]], TABLE].concat(SEATS, [LAST]);
        var RIGHT = [HELLO, [1, 0.42, [BD[0], 0.9, BD[2]], -0.12, -0.5, [2.7, 1.9]], [1.95, 0.18, [BD[0], 0.1, BD[2]], -0.1, -0.74, [4.6, 3.3]], [2.45, 0.12, [BD[0] - 0.2, 0.2, -0.3], -0.32, -0.62, [3.7, 2.1]], [2.78, 0.02, [BX, 1.6, PZ], -0.1, -0.36, [3.8, 3.2]], [3.12, 0.2, [BX, 0, 0.1], -0.12, -0.8, [3.8, 3.1]], [3.5, 0.07, [NOOD[0], 0.5, NOOD[2]], -0.05, -0.74, [2.5, 1.9]], TABLE].concat(SEATS, [LAST]);
        var frame = function(q, r, vw, vh, narrow) { // 화면의 자리 r(왼쪽, 위, 오른쪽, 아래)에 볼 것을 꽉 채우는 거리
            var fit = q[5], w = Math.max(40, r[2] - r[0]) / vw, h = Math.max(40, r[3] - r[1]) / vh, yaw = q[3], pitch = q[4]; if (narrow) { if (q === LAST) { yaw = 1.12; fit = [4.6, 4]; } else if (q === HELLO) { fit = [9.3, 4]; pitch = -0.72; } else if (q === TABLE) { pitch = -0.74; fit = [5.7, 3.3]; } else if (SEATS.indexOf(q) < 0) fit = [fit[0] * 0.86, fit[1] * 0.86]; }
            return {look: q[2], yaw: yaw, pitch: pitch, dist: Math.max(1.9 * fit[0] / (vw / vh) / w, 1.9 * fit[1] / h) + 1.2, x: (r[0] + r[2]) / vw - 1, y: 1 - (r[1] + r[3]) / vh};
        };
        var camera = function(list, x, r, vw, vh, narrow) {
            var i = 0; while (i < list.length - 2 && x > list[i + 1][0] + list[i + 1][1]) i++;
            var p = list[i], q = list[i + 1], t = ease(x, p[0] + p[1], q[0] - q[1]), a = frame(p, r, vw, vh, narrow), b = frame(q, r, vw, vh, narrow), c = {};
            ["yaw", "pitch", "dist", "x", "y"].forEach(function(k) { c[k] = mix(a[k], b[k], t); }); c.look = mix3(a.look, b.look, t); return c;
        };

        // 국물: [빛깔, 기름, 비치지 않는 정도, 기름방울]
        var SOUP = {water: ["#c9cdc6", "#e8e2c8", 0.5, 0.1], pork: ["#efe4d0", "#f1dfb4", 0.97, 0.35], beef: ["#b2401a", "#f07a28", 0.93, 0.75], sprout: ["#dcd2a4", "#efe08a", 0.62, 0.4], clam: ["#dcd6be", "#f0e6b8", 0.72, 0.3], sesame: ["#d3bd98", "#e8d3a8", 0.98, 0.15], jang: ["#bb5426", "#ee8a3a", 0.95, 0.5]};
        Object.keys(SOUP).forEach(function(k) { SOUP[k][0] = H(SOUP[k][0]); SOUP[k][1] = H(SOUP[k][1]); });
        var blend = function(a, b, t) { return [mix3(a[0], b[0], t), mix3(a[1], b[1], t), mix(a[2], b[2], t), mix(a[3], b[3], t)]; };
        var disc = function(s, table, r, boil, seed) { return ["disc", T(table, SIZE(r, 1, r)), {soupA: s[0], soupB: s[1], clear: s[2], oil: s[3], boil: boil, rad: r, seed: seed}]; };
        var KIN = [[0.13, 0.55], [0.18, 0.68], [0.36, 0.96], [0.7, 1.12], [1, 1.14]], NIN = [[0.17, 0.4], [0.2, 0.72], [0.4, 1.17], [0.74, 1.53], [1.03, 1.67]]; // 그릇 안쪽의 높이와 반지름
        var DAY = {sunC: [1.18, 1.1, 0.96], amb: [0.56, 0.6, 0.63], low: [0.34, 0.34, 0.33], wallC: H("#dfe6e2"), skyC: [2.6, 2.8, 3], stripC: [1.5, 1.5, 1.45], lampC: [0, 0, 0], steam: [1, 1, 1]}, DAWN = {sunC: [0.95, 0.56, 0.34], amb: [0.36, 0.37, 0.45], low: [0.2, 0.19, 0.2], wallC: H("#c6c3c1"), skyC: [2.1, 1.5, 1.2], stripC: [1.2, 1.05, 0.85], lampC: [0.42, 0.29, 0.17], steam: [1, 0.96, 0.9]};
        var NIGHT = {sunC: [0.03, 0.04, 0.07], amb: [0.15, 0.18, 0.26], low: [0.09, 0.09, 0.11], wallC: H("#7d8f9c"), skyC: [0.2, 0.3, 0.5], stripC: [0.9, 0.7, 0.45], lampC: [1.2, 0.84, 0.5], steam: [0.9, 0.86, 0.8]}, LATE = {sunC: [0.02, 0.03, 0.05], amb: [0.045, 0.055, 0.085], low: [0.03, 0.03, 0.04], wallC: H("#3d4a54"), skyC: [0.1, 0.15, 0.25], stripC: [0.6, 0.46, 0.3], lampC: [0.86, 0.6, 0.36], steam: [0.8, 0.76, 0.7]}, light = function(a, b, t) { var o = {}; Object.keys(a).forEach(function(k) { o[k] = mix3(a[k], b[k], t); }); return o; };
        var ROOM = [["shell"], ["stove"], ["sot", M(AX, 0, PZ)], ["sot", M(BX, 0, PZ)], ["counter"], ["board"], ["still"]];
        var FIRST = ["dough", "tt", "nb", "ladle", "rice", "cloth", "pin", "slices", "knife", "skein", "noodles", "pork_a", "pork_b", "clam_a", "clam_b", "in_clam", "kkak", "stream", "jeot", "sauce", "spoon", "cup", "saucer"];
        var TOLD = {pork: "뼈에서 뽀얀 물이 나옵니다", beef: "양지와 무를 넣고 끓입니다", sprout: "멸치로 낸 맑은 국물입니다"}, BROTH = {clam: "바지락이 입을 벌립니다", sesame: "들깨를 갈아 풉니다", jang: "고추장과 된장을 풉니다"};
        var time = 5, over = false, sleepy = 0, count = 0, quality = 1, told = {}, wait = 0, views = [null, null], high = 0, turn = 0, last = {};
        var say = function(key, el, text) { if (told[key] !== text) { told[key] = text; el.textContent = text; } };

        // 벽의 차림표: 고르는 판의 상품을 적는다
        var signs = function() { var list = []; all(box, "[data-look]").forEach(function(b) { list.push([b.getAttribute("data-sign"), (+b.getAttribute("data-price")).toLocaleString()]); }); K.signs(list, getComputedStyle(hello).fontFamily); };
        signs(); if (document.fonts && document.fonts.ready) document.fonts.ready.then(signs);

        // 그릇 하나. level 0~1 은 국물이 찬 정도, fall 은 고명이 떨어지는 정도 [건더기, 고명]
        var bowl = function(out, kind, table, level, fall, rice, scale) {
            var round = kind === "clam" || kind === "sesame" || kind === "jang", y = mix(0.2, round ? 0.74 : 0.72, level), s = SOUP[kind], list = round ? NIN : KIN, r = list[list.length - 1][1]; for (var i = 1; i < list.length; i++) if (y < list[i][0]) { r = mix(list[i - 1][1], list[i][1], clamp((y - list[i - 1][0]) / (list[i][0] - list[i - 1][0]), 0, 1)); break; }
            out.push([round ? "nb" : "tt", table]); var L = T(table, M(0, y, 0));
            if (rice > 0.01) out.push(["rice", T(table, M(0, (rice - 1) * 0.5, 0))]);
            if (round && level > 0.3 && scale) { var k = Math.min(1, r / 1.53); out.push(["noodles", T(table, T(M(0, y + (1 - scale) * 4, 0), SIZE(k, 1, k)))]); }
            fall.forEach(function(f, k) { if (f > 0) out.push([kind + (k ? "_b" : "_a"), T(L, M(0, (1 - f) * (1 - f) * 5.5, 0))]); });
            if (level > 0.02) out.push(disc(s, L, r - 0.01, 0, table[12] * 0.37));
        };
        // 국자: 솥에서 떠서 그릇에 붓는다. q 는 0~1 한 번
        var scoop = function(out, q, from, to, s, side) {
            var up = ease(q, 0.06, 0.3), go = ease(q, 0.22, 0.46), pour = ease(q, 0.46, 0.56) * (1 - ease(q, 0.76, 0.86)), back = ease(q, 0.82, 1), t = go * (1 - back), y = mix(-0.35, 3.0, up) * (1 - back) + mix(3.0, 0.4, back) * back, p = [mix(from[0], to[0] + side * 0.95, t), y - pour * 0.75, mix(from[2], to[2], t)];
            var turnY = side > 0 ? 0 : PI, a = pour * 1.15, m0 = T(T(M(p[0], p[1], p[2]), R(Y, turnY)), R(Z, a)); out.push(["ladle", m0]);
            if (q > 0.1 && pour < 0.72 && q < 0.7) out.push(disc(s, T(T(M(p[0], p[1] - 0.05 - pour * 0.25, p[2]), R(Y, turnY)), SIZE(1)), 0.5 * (1 - pour * 0.5), 0, 3));
            if (pour > 0.55) { var lip = [p[0] - side * 0.62 * Math.cos(a), p[1] - 0.62 * S(a) + 0.04, p[2]]; out.push(["stream", T(M(lip[0], lip[1], lip[2]), SIZE(0.9 + pour * 0.5, Math.max(0.1, lip[1] - to[1] - 0.5), 1)), {soupA: s[0], soupB: s[1]}]); }
        };
        var curve = function(a, b, t, lift) { var z = ease(t, 0, 1), y = mix(a[1], b[1], ease(t, 0.35, 0.95)) + S(clamp(t * 1.15, 0, 1) * PI) * lift; return [mix(a[0], b[0], z), y, mix(a[2], b[2], z)]; };

        m.tick(function(now, step) {
            var rect = box.getBoundingClientRect(), on_top = rect.top < 60 && rect.bottom > 40;
            if (!on_top && over) { over = false; html.classList.remove("is_deep"); }
            if (rect.bottom < 0 || rect.top > window.innerHeight) return;
            if (!m.calm) time += step * 0.0167;
            Object.keys(chosen).forEach(function(name) { if (chosen[name].t < 1) chosen[name].t = Math.min(1, chosen[name].t + step / 58); });
            if (--wait < 0 && step < 3) { wait = 3; K.warm(FIRST); }

            var vw = stage.offsetWidth, vh = stage.offsetHeight, narrow = vw < 769 || vw / Math.max(1, vh) < 0.92, dark = html.getAttribute("data-color") === "dark", live = m.calm ? 0 : 1, i, sp = along(SPLIT, at), d = along(narrow ? TALL : WIDE, at);
            var bar = 0; panels.forEach(function(el) { if (el.classList.contains("is_on")) bar = Math.max(bar, el.offsetHeight + (narrow && vw < 769 ? 56 : 0)); }); high += (bar - high) * (m.calm ? 1 : 1 - Math.pow(0.86, step)); if (Math.abs(bar - high) < 0.6) high = bar;

            // 화면의 자리 나누기
            var top = narrow ? 64 : 76, floor = vh - high, helloTop = narrow ? vh * 0.36 : vh * 0.42, T0 = at < 0.7 ? mix(helloTop, top, ease(at, 0.24, 0.62)) : top, whole = [0, T0, vw, at < 0.7 ? mix(vh - (narrow ? 56 : 0), floor, ease(at, 0.24, 0.62)) : floor], cut = narrow ? top + (floor - top) * d : vw * d, capH = narrow ? 58 : 84;
            var part = narrow ? [[0, top + capH - 8, vw, cut], [0, cut + capH - 8, vw, floor]] : [[0, top + 44, cut, floor], [cut, top + 44, vw, floor]], rects = part.map(function(r) { return mix3(whole, r, sp); });
            if (guests.length && !narrow) guests.forEach(function(g) { var near = ease(at, g.at - 0.6, g.at - 0.25) * (1 - ease(at, g.at + 0.25, g.at + 0.6)); rects.forEach(function(r) { r[0] += near * vw * 0.3; }); }); else if (narrow) guests.forEach(function(g) { var near = ease(at, g.at - 0.6, g.at - 0.25) * (1 - ease(at, g.at + 0.25, g.at + 0.6)); rects.forEach(function(r) { r[3] -= near * vh * 0.24; }); });

            // 때와 빛
            var hour = along(CLOCK, at), day = clamp((hour < 0 ? hour + 24 : hour), 0, 24), lit = hour < 0 ? 0 : hour, mood = lit < 5 ? NIGHT : lit < 6.4 ? light(NIGHT, DAWN, (lit - 5) / 1.4) : lit < 9 ? light(DAWN, DAY, ease(lit, 6.4, 9)) : DAY; if (hour < 0) mood = at < 0.75 ? light(DAY, NIGHT, ease(at, 0.3, 0.6)) : NIGHT; else if (at < 0.7) mood = light(DAY, NIGHT, ease(at, 0.3, 0.6)); if (dark) mood = light(mood, LATE, 0.86);
            var sy = mix(0.36, 0.62, ease(lit, 5, 10)), sun = [-0.62, at < 0.7 ? 0.62 : sy, 0.48], base = {time: time, sun: sun, fire: 1, open: 0, pane: [2, 3, 0, 0], puffs: []}; Object.keys(mood).forEach(function(k) { base[k] = mood[k]; });

            // 솥 두 개
            var k1 = chosen.soup, k2 = chosen.noodle, k3 = chosen.side, e1 = ease(k1.t, 0.2, 0.8), e2 = ease(k2.t, 0.2, 0.8), pick1 = k1.t < 0.5 ? k1.old : k1.now, pick2 = k2.t < 0.5 ? k2.old : k2.now, sink1 = S(clamp(k1.t, 0, 1) * PI), sink2 = S(clamp(k2.t, 0, 1) * PI), cook = at < 0.6 ? 1 : mix(0.28, 1, ease(at, 1.2, 2.0)), s1 = blend(SOUP.water, blend(SOUP[k1.old], SOUP[k1.now], e1), cook), s2 = blend(SOUP.water, blend(SOUP[k2.old], SOUP[k2.now], e2), at < 0.6 ? 1 : ease(at, 2.6, 2.9));
            if (live) turn += step * 0.0009; var by = 0.02 * S(time * 5.1) * live, all_ = ROOM.concat(at > 0.24 && at < 3.72 || narrow && at < 1 ? [] : [["lamps"]], at > 0.6 && at < 3.3 || narrow && at < 1 ? [] : [["table"], ["menu"]]), zone = [[], []];
            var A0 = M(AX, -0.22, PZ), B0 = M(BX, -0.22, PZ), done = ease(at, 0.24, 0.6), inB = at < 0.6 ? 1 - done : ease(at, 2.84, 2.96) * (1 - ease(at, 3.34, 3.44) * 0.0);
            all_.push(["in_" + pick1, T(M(AX, -0.24 - sink1 * 0.9 + by, PZ), R(Y, turn))], disc(s1, A0, 2.95, 0.55 + 0.35 * cook, 0.4));
            if (inB > 0.01) all_.push(["in_noodle", T(M(BX, -0.24 - (1 - inB) * 0.7 - by, PZ), R(Y, -turn * 2.2))], ["in_" + pick2, T(M(BX, -0.22 - (1 - inB) * 0.7 - sink2 * 0.9 + by, PZ), R(Y, turn * 1.3))]);
            all_.push(disc(s2, B0, 2.95, at < 0.6 ? 0.8 : 0.25 + 0.65 * ease(at, 1.7, 2.5), 5.1));

            // 왼쪽: 토렴. 밥에 국물을 세 번 부었다 따른다
            var q = (at - 2.62) / 0.225, turnNo = Math.floor(q), qq = q - turnNo, level = 0; if (q > 0) level = q >= 3 ? 1 : turnNo * 0.3 * (1 - ease(qq, 0, 0.3) * 0.4) + ease(qq, 0.5, 0.8) * (turnNo === 2 ? 0.82 : 0.6 - turnNo * 0.12); level = clamp(level, 0, 1);
            var carry = ease(at, 3.6, 3.96), KP = carry > 0 ? curve(BOWL, ON_L, carry, 1.6) : BOWL, NP = carry > 0 ? curve(NOOD, ON_R, carry, 1.6) : NOOD, serve = at < 0.6;
            if (at > 2.2 && at < 5.4 || at > END - 1) {
                var km = T(M(KP[0], KP[1], KP[2]), R(Y, 0.3)); bowl(zone[0], pick1, km, level * (k1.t < 1 && at > 3.6 ? 1 : 1), [ease(at, 3.28, 3.42), ease(at, 3.38, 3.52)], 1 - ease(at, 3.3, 3.4));
                if (q > 0 && q < 3) scoop(zone[0], qq, [AX - 0.4, 0, PZ + 0.5], BOWL, s1, 1);
                var q2 = (at - 3.34) / 0.16, pour2 = clamp(q2, 0, 1), nm = M(NP[0], NP[1], NP[2]); bowl(zone[1], pick2, nm, at > 3.31 ? mix(0.36, 1, ease(q2, 0.5, 0.85)) : 0, [ease(at, 3.42, 3.5), ease(at, 3.48, 3.56)], 0, ease(at, 3.31, 3.38)); if (q2 > 0 && q2 < 1) scoop(zone[1], pour2, [BX + 0.4, 0, PZ + 0.5], NOOD, s2, -1);
            }

            // 오른쪽: 치대고, 재우고, 밀고, 접고, 썰어 솥에 넣는다
            var D = M(BD[0], BD[1], BD[2]), roll = ease(at, 1.72, 2.1), fold = [ease(at, 2.1, 2.17), ease(at, 2.17, 2.24), ease(at, 2.24, 2.31)], chop = clamp((at - 2.34) / 0.26, 0, 1), lift = ease(at, 2.62, 2.8), pushes = at < 1.42 ? time * 2.2 : 0;
            if (at > 0.3 && at < 2.72) {
                var press = at < 1.42 ? 0.5 + 0.5 * S(pushes) : 0, calmD = ease(at, 1.36, 1.5), key = [at < 1.42 && live ? time : 0, at].join(), form = {R: mix(mix(1.75 + press * 0.32, 1.72, calmD), 3.8, roll), h: mix(mix(1.75 - press * 0.45, 1.25, calmD), 0.055, Math.pow(roll, 0.45)), flat: ease(roll, 0.02, 0.4), lump: (1 - calmD) * (0.6 + press * 0.5), turn: Math.floor(pushes / (2 * PI)) * 1.3, folds: fold.map(function(f) { return f * PI; })};
                if (last.key !== key) { last.key = key; K.knead(form); }
                var X0 = BD[0] + 3.7 - chop * 7.5; if (chop < 1) zone[1].push(["dough", D, {cut: chop > 0 ? [X0, 1] : [0, 0]}]);
                if (chop > 0 && lift < 0.55) zone[1].push(["slices", T(D, SIZE(1, Math.max(0.05, 1 - lift * 1.7), 1)), {cut: [X0, -1]}]);
                var hush = ease(at, 1.44, 1.5) * (1 - ease(at, 1.62, 1.7)); if (hush > 0) zone[1].push(["cloth", M(BD[0], BD[1] + (1 - hush) * 2.6, BD[2])]);
                if (roll > 0 && fold[0] < 1) { var away = ease(at, 2.08, 2.13), rz = S(roll * 21) * form.R * 0.74 * (1 - away); zone[1].push(["pin", T(T(M(BD[0], BD[1] + form.h + 0.24, BD[2] + rz + away * 3.3), R(X, rz / 0.23)), R(Z, PI / 2))]); }
                if (at > 2.28) { var hop = chop > 0 && chop < 1 ? Math.abs(S(chop * 7.5 / 0.13 * PI / 4)) : 0, come = 1 - ease(at, 2.28, 2.34) + ease(at, 2.6, 2.66); zone[1].push(["knife", M(X0, BD[1] + 0.02 + hop * 0.62 + come * 2.4, BD[2] - 0.2 + come * 2.6)]); }
            }
            if (lift > 0 && at < 2.98) { // 썬 면을 막대에 걸쳐 솥으로 옮긴다
                var fly = ease(at, 2.66, 2.83), drop = ease(at, 2.84, 2.96), sx = mix(BD[0], BX, fly), syy = mix(mix(0.4, 3.4, lift), 3.1, fly) + S(fly * PI) * 1.2 - drop * 1.9; zone[1].push(["skein", T(T(M(sx, syy, mix(BD[2] - 0.6, PZ, fly)), R(Y, 0.05)), SIZE(1, Math.max(0.03, lift * (1 - drop * 0.97)), 1))]);
            }

            // 상과 옆자리
            if (at > 3.4) {
                var pop = k3.t < 0.5 ? 1 - ease(k3.t, 0, 0.5) : ease(k3.t, 0.5, 1), set = ease(at, 3.7, 3.98), side = k3.t < 0.5 ? k3.old : k3.now, table = zone[2] = [];
                if (at < 5.6 || at > END - 1) table.push(["saucer", M(ON_L[0], TY + 0.02, ON_L[2])], [side, T(M(0, TY + (1 - set) * 3 + (1 - pop) * 1.2, TZ - 2.1), SIZE(Math.max(0.01, pop)))], ["jeot", M(-3.1, TY, TZ - 1.7)], ["sauce", M(-4.2, TY, TZ - 0.6)], ["spoon", M(-4.5, TY, TZ + 1.2)], ["spoon", M(4.7, TY, TZ + 1.1)], ["cup", M(4.4, TY, TZ - 1.7)]);
                guests.forEach(function(g) { if (Math.abs(at - g.at) > 1.3 && at < END - 1) return; var p = g.pos, rest = g.left; bowl(table, g.kind, T(M(p[0], p[1], p[2]), R(Y, p[0])), Math.max(0.02, rest), rest > 0.5 ? [1, 1] : [0, 0], 0, rest > 0.3 ? 1 : 0); table.push(["kkak", T(M(p[0] + 3.1, TY, TZ - 1.5), SIZE(0.72))], ["spoon", M(p[0] + 2.6, TY, TZ + 1)]); });
            }

            // 김
            var steam = function(x, y, z, w, h, seed, power) { return [[x, y, z], [w, h], seed, power * live * (dark ? 0.7 : 1)]; }, hot = [steam(AX - 0.8, 0, PZ, 2.4, 7.5, 0.4, 0.5 * (0.4 + 0.6 * cook)), steam(AX + 1.1, 0.1, PZ - 0.6, 2, 6.2, 2.7, 0.42 * (0.4 + 0.6 * cook)), steam(BX - 0.6, 0, PZ, 2.4, 7, 5.3, 0.5), steam(BX + 1.2, 0.1, PZ - 0.5, 2, 6, 7.9, 0.42)];
            if (at > 3.36 && at < 5.6) hot.push(steam(KP[0], KP[1] + 0.8, KP[2], 0.8, 3.2, 1.3, 0.42), steam(NP[0], NP[1] + 0.8, NP[2], 1.1, 3.2, 3.9, 0.4)); guests.forEach(function(g, j) { if (Math.abs(at - g.at) < 0.9 && g.left > 0.5) hot.push(steam(g.pos[0], TY + 0.8, g.pos[2], 0.9, 3, j + 2.2, 0.36)); }); base.puffs = hot;

            // 두 번 그린다. 갈라지지 않았으면 한 번
            var sway = [m.mouse.x * 0.05 * live, m.mouse.y * 0.025 * live], one = sp < 0.002, px = narrow ? cut / vh : cut / vw, focus = [[LEFT, 0], [RIGHT, 1]].slice(0, one ? 1 : 2);
            focus.forEach(function(f) {
                var c = camera(f[0], at, rects[f[1]], vw, vh, narrow), yaw = c.yaw + sway[0], pitch = c.pitch - sway[1], cp = Math.cos(pitch), eye = [c.look[0] - S(yaw) * cp * c.dist, c.look[1] - S(pitch) * c.dist, c.look[2] + Math.cos(yaw) * cp * c.dist], s = {};
                Object.keys(base).forEach(function(k) { s[k] = base[k]; });
                s.cam = {eye: eye, yaw: yaw, pitch: pitch, lens: 1.9, x: c.x, y: c.y}; s.focus = [c.look[0], Math.max(-0.6, c.look[1] - 0.4), c.look[2]]; s.wide = clamp(c.dist * 0.72, 4, 15);
                s.part = one ? [0, 0, 1, 1] : narrow ? (f[1] ? [0, px, 1, 1] : [0, 0, 1, px]) : (f[1] ? [px, 0, 1, 1] : [0, 0, px, 1]);
                s.parts = all_.concat(zone[f[1]], one || at > 3.55 ? zone[1 - f[1]] : [], zone[2] || []);
                s.spots = [[KP[0], KP[1], KP[2], level > 0 || at > 2.2 ? 0.95 : 0], [NP[0], NP[1], NP[2], at > 2.2 ? 0.85 : 0], [BD[0], BD[1], BD[2], at > 0.3 && at < 1.72 ? 1.5 : 0], [0, TY, TZ - 2.1, at > 3.6 ? 0.85 : 0], [4.4, TY, TZ - 1.7, 0.42]]; var gk = Math.round(at - 5.05), g1 = guests[gk], g2 = guests[gk + 1]; [g1, g2].forEach(function(g) { if (g) s.spots.push([g.pos[0], TY, g.pos[2], 0.9]); });
                views[f[1]] = K.draw(s); if (one) views[1] = views[0];
            });
            // 느린 기기에서는 그림을 조금 작게 그린다
            if (step < 4) { sleepy += step; if (++count === 50) { if (sleepy / count > 1.75 && quality > 0.5) { quality *= 0.84; K.quality(quality); } sleepy = count = 0; } }

            // 가르는 줄과 시계, 양쪽의 설명
            seam.style.cssText = narrow ? "top:" + (cut - 3 * sp).toFixed(1) + "px;left:0;width:100%;height:" + (6 * sp).toFixed(1) + "px" : "left:" + (cut - 3 * sp).toFixed(1) + "px;top:0;height:100%;width:" + (6 * sp).toFixed(1) + "px";
            var hh = Math.floor(day), mm = Math.floor((day - hh) * 6) * 10, ap = hh < 5 || hh >= 21 ? "밤" : hh < 9 ? "아침" : hh < 12 ? "오전" : "낮"; if (hh >= 21) ap = "어젯밤"; if (hh < 5) ap = "새벽"; say("clock", clock, ap + " " + ((hh + 11) % 12 + 1) + ":" + (mm < 10 ? "0" : "") + mm);
            clock.classList.toggle("is_on", at > 0.27 && at < 4.7); clock.style.left = (narrow ? vw - 14 : mix(vw / 2, cut, sp)).toFixed(1) + "px"; if (narrow) clock.style.top = top + 8 + "px"; else clock.style.top = "";
            var hours = Math.max(0, Math.round(hour + 2)), CL = "", LL = "", CR = "", LR = "";
            if (at < 2.62) { CL = hours < 1 ? "불을 올립니다" : "국물 " + hours + "시간째"; LL = at < 1.78 ? TOLD[k1.now] : "불을 줄였습니다"; } else if (q < 3) { CL = ["첫", "두", "세"][turnNo] + " 번째 토렴"; LL = "밥에 국물을 부었다 따릅니다"; } else { CL = "다 됐습니다"; LL = ({sprout: "달걀과 김을 얹습니다", beef: "대파를 듬뿍 얹습니다"})[k1.now] || "고기와 파를 얹습니다"; }
            if (at < 1.44) { CR = "반죽 치대기"; LR = "밀가루 1킬로에 소금물 450그램"; } else if (at < 1.7) { CR = "반죽 재우기"; LR = "젖은 천을 덮고 밤을 넘깁니다"; } else if (at < 2.1) { CR = "반죽 밀기"; var thick = Math.max(0.3, (form ? form.h : 0.03) * 5.4); LR = "두께 " + (thick < 1 ? Math.round(thick * 10) + "밀리" : thick.toFixed(1) + "센티"); } else if (at < 2.33) { CR = "세 번 접기"; LR = "마른 가루를 뿌려 가며"; } else if (at < 2.62) { CR = "썰기"; LR = Math.round(chop * 57) * 6 + "가닥"; } else if (at < 2.9) { CR = "솥에 넣기"; LR = "가루를 털어 냅니다"; } else if (at < 3.34) { CR = "삶기 " + clamp(Math.ceil((at - 2.9) / 0.063), 1, 7) + "분째"; LR = BROTH[k2.now]; } else { CR = "다 됐습니다"; LR = "국물을 붓고 고명을 얹습니다"; }
            say("cl", caps[0].firstElementChild, CL); say("ll", caps[0].lastElementChild, LL); say("cr", caps[1].firstElementChild, CR); say("lr", caps[1].lastElementChild, LR);
            caps.forEach(function(el, j) { el.classList.toggle("is_on", sp > 0.75 && at < 3.72); el.style.transform = narrow ? "translate(12px," + (j ? cut + 10 : top + 8).toFixed(1) + "px)" : "translate(" + (j ? cut + 26 : 0).toFixed(1) + "px,0)"; });
            if (on_top) { over = true; html.classList.toggle("is_deep", dark); }

            // 옆자리 손님의 글
            var linked = false;
            guests.forEach(function(g) {
                var on = at < g.at + 0.4 && at > g.at - 0.4; g.el.classList.toggle("is_on", on); g.el.tabIndex = on ? 0 : -1; if (!on) return;
                var spot = K.spot([g.pos[0] - 1.1, TY + 1, g.pos[2]], views[0]), cw = g.el.offsetWidth, ch = g.el.offsetHeight; if (!spot) return;
                var cx = narrow ? vw / 2 : clamp(vw * 0.09 + cw / 2, cw / 2 + 24, vw - cw / 2 - 24), cy = narrow ? vh - ch / 2 - (vw < 769 ? 72 : 40) : clamp(spot[1] - vh * 0.06, ch / 2 + 90, vh - ch / 2 - 40);
                g.el.style.transform = "translate(" + (cx - cw / 2).toFixed(1) + "px," + (cy - ch / 2).toFixed(1) + "px)";
                var dx = cx - spot[0], dy = cy - spot[1], l = Math.sqrt(dx * dx + dy * dy) || 1; linked = true;
                tie.querySelector("path").setAttribute("d", "M" + cx.toFixed(1) + " " + cy.toFixed(1) + "L" + (spot[0] + dx / l * 9).toFixed(1) + " " + (spot[1] + dy / l * 9).toFixed(1)); tie.querySelector("circle").setAttribute("cx", spot[0].toFixed(1)); tie.querySelector("circle").setAttribute("cy", spot[1].toFixed(1));
            });
            tie.classList.toggle("is_on", linked);
        });
    }

    // 2. 간 맞추기: 숟가락으로 넣은 만큼 국물의 색이 바뀐다
    var mixer = document.querySelector(".gk_mix");
    if (mixer) {
        var spoons = all(mixer, ".jar button"), bowlEl = mixer.querySelector(".mine"), says = mixer.querySelector(".mine_say"), write = mixer.querySelector(".mine_go"), have = {};
        var tint = function() {
            var red = have.red || 0, salt = have.salt || 0, seed = have.seed || 0; bowlEl.style.setProperty("--red", red / 3); bowlEl.style.setProperty("--seed", seed / 3); bowlEl.setAttribute("data-salt", salt);
            var words = spoons.filter(function(b) { return have[b.getAttribute("data-add")]; }).map(function(b) { return b.getAttribute("data-name") + " " + ["", "한", "두", "세"][have[b.getAttribute("data-add")]] + " 숟갈"; });
            says.textContent = words.length ? words.join(", ") : "아무것도 넣지 않은 국물"; if (write) write.hidden = !words.length;
        };
        spoons.forEach(function(b) { b.addEventListener("click", function() { var k = b.getAttribute("data-add"); have[k] = ((have[k] || 0) + 1) % 4; b.querySelector("i").textContent = have[k] ? "한두세"[have[k] - 1] + " 숟갈" : "안 넣음"; b.setAttribute("aria-pressed", have[k] > 0); tint(); }); }); tint();
    }

    // 3. 솥의 하루: 지금 시각에 바늘을 둔다
    var dayBox = document.querySelector(".gk_day .line");
    if (dayBox) { var put = function() { var t = new Date(), v = (t.getHours() + t.getMinutes() / 60 - 21 + 24) % 24; dayBox.style.setProperty("--now", v / 24); }; put(); setInterval(put, 30000); }

    // 4. 마지막: 국물에 뜬 기름방울. 가까이 가면 밀려나고, 닿으면 하나로 붙는다
    var end = document.querySelector(".gk_last"), pan = end && end.querySelector("canvas"), pen = pan && pan.getContext("2d");
    if (pen) {
        var W = 0, HH = 0, drops = [], hand = null, still = 0;
        var fresh = function() { var q = Math.min(2, window.devicePixelRatio || 1); W = end.offsetWidth; HH = end.offsetHeight; pan.width = Math.round(W * q); pan.height = Math.round(HH * q); pen.setTransform(q, 0, 0, q, 0, 0); drops = []; for (var i = 0, c = Math.round(clamp(W * HH / 9000, 40, 130)); i < c; i++) drops.push({x: Math.random() * W, y: Math.random() * HH, r: 6 + Math.pow(Math.random(), 2.4) * 34, vx: 0, vy: 0, k: Math.random() * 9}); };
        end.addEventListener("pointermove", function(e) { var r = end.getBoundingClientRect(); hand = [e.clientX - r.left, e.clientY - r.top]; }); end.addEventListener("pointerleave", function() { hand = null; });
        m.tick(function(now, step) {
            var r = end.getBoundingClientRect(); if (r.bottom < 0 || r.top > window.innerHeight) return; if (W !== end.offsetWidth || HH !== end.offsetHeight) fresh(); else if (m.calm && still) return; still = 1; step = Math.min(2, step); var i, j, a, b, t = now * 0.001;
            for (i = 0; i < drops.length; i++) { a = drops[i]; a.vx += (S(a.y * 0.006 + t * 0.3 + a.k) * 0.012 - a.vx * 0.02) * step; a.vy += (Math.cos(a.x * 0.005 - t * 0.25 + a.k) * 0.012 - a.vy * 0.02) * step;
                if (hand) { var dx = a.x - hand[0], dy = a.y - hand[1], d = Math.sqrt(dx * dx + dy * dy) || 1, reach = 80 + a.r; if (d < reach) { a.vx += dx / d * (1 - d / reach) * 0.5 * step; a.vy += dy / d * (1 - d / reach) * 0.5 * step; } }
                a.x += a.vx * step; a.y += a.vy * step; if (a.x < -a.r) a.x = W + a.r; if (a.x > W + a.r) a.x = -a.r; if (a.y < -a.r) a.y = HH + a.r; if (a.y > HH + a.r) a.y = -a.r; }
            for (i = 0; i < drops.length; i++) for (j = i + 1; j < drops.length; j++) { a = drops[i]; b = drops[j]; if (Math.hypot(a.x - b.x, a.y - b.y) < (a.r + b.r) * 0.94 && a.r < 120 && b.r < 120) { var A2 = a.r * a.r, B2 = b.r * b.r, s = A2 + B2; a.x = (a.x * A2 + b.x * B2) / s; a.y = (a.y * A2 + b.y * B2) / s; a.vx = (a.vx * A2 + b.vx * B2) / s; a.vy = (a.vy * A2 + b.vy * B2) / s; a.r = Math.sqrt(s); drops.splice(j, 1); j--; drops.push({x: Math.random() * W, y: Math.random() * HH, r: 5 + Math.random() * 7, vx: 0, vy: 0, k: Math.random() * 9}); if (drops.length > 140) drops.pop(); } }
            pen.clearRect(0, 0, W, HH);
            drops.forEach(function(p) { var g = pen.createRadialGradient(p.x - p.r * 0.3, p.y - p.r * 0.35, p.r * 0.1, p.x, p.y, p.r); g.addColorStop(0, "rgba(255, 238, 178, 0.75)"); g.addColorStop(0.72, "rgba(240, 208, 128, 0.5)"); g.addColorStop(0.93, "rgba(214, 168, 84, 0.62)"); g.addColorStop(1, "rgba(190, 140, 60, 0.28)"); pen.fillStyle = g; pen.beginPath(); pen.arc(p.x, p.y, p.r, 0, PI * 2); pen.fill(); pen.fillStyle = "rgba(255, 255, 255, 0.72)"; pen.beginPath(); pen.ellipse(p.x - p.r * 0.38, p.y - p.r * 0.46, p.r * 0.19, p.r * 0.09, -0.7, 0, PI * 2); pen.fill(); });
        });
    }
})(siteMotion);
