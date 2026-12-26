// 밀원 테마 첫 화면의 움직임. 값은 biz/motion.js 가, 3D 양봉장은 hive.js 가 준다.
(function(m) {
    var html = document.documentElement, mix = m.mix, ease = m.ease, clamp = m.clamp, S = Math.sin, C = Math.cos, PI = Math.PI;
    var mix3 = function(a, b, t) { return a.map(function(v, k) { return mix(v, b[k], t); }); };
    var all = function(box, q) { return [].slice.call(box.querySelectorAll(q)); };

    // 1. 벌 한 마리가 벌통에서 나와 꽃에 앉고, 벌집으로 돌아와 꿀을 채우고, 그 꿀이 풀밭 식탁의 병에 담긴다
    var box = document.querySelector(".hn_fly"), K = box && siteHive(box.querySelector("canvas"));
    if (box && !K) html.classList.add("is_flat");
    if (K) {
        var find = function(q) { return box.querySelector(q); }, stage = find(".stage"), hello = find(".hello"), sheet = find(".sheet"), panels = all(box, ".pick"), total = find(".total"), meter = find(".meter"), cards = all(box, ".log"), tie = find(".tie"), got = find(".got");
        var names = panels.map(function(el) { return el.getAttribute("data-part"); }), n = Math.max(1, cards.length), END = n + 4.75, at = 0, WHEN = {flower: 1, jar: n + 3, side: n + 4};
        var HONEY = JSON.parse(box.getAttribute("data-honey")), MONTH = {acacia: "5월", chestnut: "6월", buckwheat: "9월"}, SEASON = {acacia: 0, chestnut: 1, buckwheat: 2}, POLLEN = {acacia: [0.72, 0.6, 0.2], chestnut: [0.85, 0.62, 0.05], buckwheat: [0.6, 0.5, 0.1]};
        var tone = function(id) { return K.hex((HONEY[id] || HONEY.wild || ["", "#d98f1f"])[1]); };
        K.comb(n);

        // 고른 꽃, 그릇, 곁들임
        var chosen = {flower: 0, jar: 0, side: 0}, BASE = {flower: "acacia", jar: "round", side: "rice"};
        Object.keys(BASE).forEach(function(name) { chosen[name] = {now: BASE[name], old: BASE[name], t: 1}; });
        var write = function() { var id = chosen.flower.now; K.label((HONEY[id] || [""])[0], MONTH[id] + "에 뜬 꿀"); };
        panels.forEach(function(panel, i) {
            var buttons = all(panel, "[data-look]"), one = chosen[names[i]];
            if (!buttons.length || !one) return;
            one.button = buttons[0]; one.now = one.old = buttons[0].getAttribute("data-look");
            buttons.forEach(function(b) {
                b.addEventListener("click", function() {
                    if (one.button === b) return;
                    buttons.forEach(function(x) { x.setAttribute("aria-pressed", x === b); });
                    one.old = one.t < 0.5 ? one.old : one.now; one.now = b.getAttribute("data-look"); one.button = b; one.t = m.calm ? 1 : 0;
                    write(); sum(true);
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
            got.textContent = ""; buttons.forEach(function(b) { var li = document.createElement("li"), img = b.querySelector("img"); if (img) li.appendChild(img.cloneNode()); got.appendChild(li); });
        };
        write();

        // 벌의 눈: 빨강은 보지 못하고 자외선을 본다
        var uv = false, look = 0, eyeButton = meter.querySelector("button");
        eyeButton.addEventListener("click", function() { uv = !uv; eyeButton.setAttribute("aria-pressed", uv); eyeButton.textContent = uv ? "사람 눈으로 보기" : "벌의 눈으로 보기"; if (m.calm) look = uv ? 1 : 0; });

        m.scene(box, function(p) {
            at = clamp(p / 0.98, 0, 1) * (END + 0.25);
            hello.classList.toggle("is_off", at > 0.16);
            var any = false;
            panels.forEach(function(el, i) {
                var w = names[i] ? WHEN[names[i]] : END, on = names[i] === "flower" ? at > 0.7 && at < 1.42 : names[i] === "jar" ? at > w - 0.18 && at < w + 0.42 : names[i] ? at > w - 0.36 && at < w + 0.42 : at > END - 0.24;
                el.classList.toggle("is_on", on); any = any || on;
            });
            sheet.classList.toggle("is_on", any); box.classList.toggle("is_in", at > 0.24); box.classList.toggle("is_out", at > 0.24 && at < 2.46);
            sum();
        });

        // 벌이 다니는 길: 문에서 꽃까지, 꽃에서 문까지
        var D = K.DOOR, B = K.BLOOM, T0 = K.TABLE, GAP = K.GAP;
        var landing = function(id) { var l = K.LAND[id]; return [B[0] + l[0][0], B[1] + l[0][1], B[2] + l[0][2]]; };
        var OUT = K.curve([[D[0] + 0.3, D[1], D[2] - 0.2], [0.9, 2.1, 5.4], [5.5, 4.0, 11], [16, 5.2, 17], [31, 5.7, 21], [46, 6.6, 24], [57, 8.4, 27.6], [B[0], B[1] + 0.5, B[2] + 0.8]]);
        var BACK = K.curve([[B[0], B[1] + 0.5, B[2] + 0.8], [57, 8.6, 26.5], [46, 6.4, 22], [30, 5.4, 17], [14, 4.5, 14], [4, 3.2, 11.4], [0.5, 2.1, 7.2], [0, 1.5, 3.6], [0, D[1], 1.2]]);
        var turnTo = function(path, t) { var a = path(clamp(t - 0.05, 0, 1)), b = path(clamp(t + 0.07, 0, 1)); return Math.atan2(b[0] - a[0], -(b[2] - a[2])); };
        var follow = function(path, t, narrow) { var p = path(t), y = turnTo(path, t); return {look: [p[0], p[1] + 0.12, p[2]], yaw: y + 0.12, pitch: -0.13, dist: narrow ? 2.2 : 1.8, x: 0, y: narrow ? 0.1 : -0.08}; };
        var blend = function(a, b, t) { var o = {look: mix3(a.look, b.look, t), dist: Math.exp(mix(Math.log(a.dist), Math.log(b.dist), t))}; ["yaw", "pitch", "x", "y"].forEach(function(q) { o[q] = mix(a[q], b[q], t); }); return o; };
        var combAt = function(i, narrow) { return {look: [GAP * i, 0, 0], yaw: 0.17, pitch: 0.07, dist: narrow ? 9.4 : 9.6, x: narrow ? 0 : -0.28, y: narrow ? 0.34 : 0.02}; };
        var tableAt = function(k, narrow) { var P = T0; return [{look: [P[0], P[1] + 1.0, P[2]], yaw: 0.34, pitch: -0.15, dist: narrow ? 5.6 : 4.6, x: narrow ? 0 : 0.27, y: narrow ? 0.4 : 0}, {look: [P[0] + 0.85, P[1] + 0.62, P[2]], yaw: 0.3, pitch: -0.2, dist: narrow ? 8.2 : 5.6, x: narrow ? 0 : 0.27, y: narrow ? 0.4 : 0}, {look: [P[0] + 0.8, P[1] + 0.9, P[2]], yaw: 0.42, pitch: -0.12, dist: narrow ? 10.5 : 8.2, x: narrow ? 0 : 0.27, y: narrow ? 0.34 : -0.05}][k]; };

        var M = K.move, T = K.times, R = K.spin, Z = K.size, Y = [0, 1, 0], AT = M(T0[0], T0[1], T0[2]);
        var DAY = {sun: [-0.45, 0.72, 0.53], sunC: [1.75, 1.6, 1.3], amb: [0.5, 0.62, 0.78], low: [0.2, 0.23, 0.13], skyT: [0.13, 0.36, 0.78], skyB: [0.66, 0.84, 0.98], haze: 0.0011}, DUSK = {sun: [-0.42, 0.42, 0.72], sunC: [1.5, 0.78, 0.36], amb: [0.2, 0.26, 0.46], low: [0.11, 0.11, 0.1], skyT: [0.03, 0.075, 0.25], skyB: [0.66, 0.34, 0.17], haze: 0.0009};
        // 벌집 위를 걷는 벌들: 저마다 작은 고리를 돈다
        var WALK = []; for (var w = -3; w < (n - 1) * GAP / 3.1 + 3; w++) { var up = w % 2 ? 1 : -1; WALK.push([w * 3.1 + 1.3, up * (2.7 + ((w * 7 + 21) % 5) * 0.42), 0.7 + ((w * 5 + 15) % 4) * 0.22, w * 1.9]); if (w % 3 === 0) WALK.push([w * 3.1 + 0.2, -up * 4.3, 0.8, w + 2]); }
        var FAR = []; for (var f = 0; f < 16; f++) FAR.push([(f % 5 - 2) * 7.5 + S(f * 9) * 1.5, 2.2 + (f * 7 % 5) * 0.8, 6 + (f * 3 % 7), 0.6 + (f % 4) * 0.2, f * 1.7]);
        var time = 5, over = false, sleepy = 0, count = 0, quality = 1, told = {}, step_no = 0;
        var say = function(key, el, text) { if (told[key] !== text) { told[key] = text; el.textContent = text; } };

        m.tick(function(now, step) {
            var rect = box.getBoundingClientRect(), on_top = rect.top < 60 && rect.bottom > 40;
            if (!on_top && over) { over = false; html.classList.remove("is_deep"); }
            if (rect.bottom < 0 || rect.top > window.innerHeight) return;
            if (!m.calm) time += step * 0.0167;
            Object.keys(chosen).forEach(function(name) { if (chosen[name].t < 1) chosen[name].t = Math.min(1, chosen[name].t + step / (name === "flower" ? 100 : 46)); });
            look += ((uv ? 1 : 0) - look) * (1 - Math.pow(0.92, step));

            var vw = stage.offsetWidth, vh = stage.offsetHeight, narrow = window.innerWidth < 769 || vw / Math.max(1, vh) < 0.92, dark = html.getAttribute("data-color") === "dark", live = m.calm ? 0 : 1, mood = dark ? DUSK : DAY, k, c;
            var fl = chosen.flower, ft = ease(fl.t, 0, 1), inside = at > 2.55 && at < n + 2.76, table = at >= n + 2.76, parts = [], focus, wide, near = 0.1, lamp = [0, 0, 4];
            var state = {time: time, inside: inside ? 1 : 0, look: inside || table ? 0 : look, wind: live, season: mix(SEASON[fl.old], SEASON[fl.now], ft), veil: 0, veilC: [0.02, 0.01, 0.004], lampAt: lamp, parts: parts};
            for (k in mood) state[k] = mood[k];
            var add = function(list) { list.forEach(function(p) { parts.push(p); }); };

            if (!inside) {
                // 꽃을 바꾸면 있던 꽃이 지고 새 꽃이 핀다
                var weight = {}; weight[fl.old] = 1 - ft; weight[fl.now] = ft; if (fl.old === fl.now) weight[fl.now] = 1;
                var tree = (weight.acacia || 0) + (weight.buckwheat || 0), nut = weight.chestnut || 0, dry = weight.buckwheat || 0;
                add([["ground"], ["hills"], ["trunks"], ["hives"], ["woods"], ["grass", null, {tint: [1 + 0.1 * dry, 1, 1 - 0.15 * dry]}], ["tufts", null, {tint: [1 + 0.1 * dry, 1, 1 - 0.15 * dry]}]]);
                if (tree) parts.push(["leaves_acacia", null, {grow: Math.sqrt(tree), tint: [1 + 0.15 * dry, 1, 1 - 0.2 * dry]}]); if (nut) parts.push(["leaves_chestnut", null, {grow: Math.sqrt(nut)}]);
                Object.keys(weight).forEach(function(id) { if (!weight[id]) return; parts.push(["field_" + id, null, {grow: weight[id], tint: id === "buckwheat" ? [0.85, 0.83, 0.85] : [1, 1, 1]}]); if (id !== "buckwheat") parts.push(["bloom_" + id, null, {grow: weight[id]}]); });
                if (live) FAR.forEach(function(q) { var a = time * q[3] + q[4], p = [q[0] + S(a) * 3, q[1] + S(a * 1.7) * 0.9, q[2] + C(a * 0.8) * 5], d = [C(a) * 3, C(a * 1.7) * 1.5, -S(a * 0.8) * 4]; parts.push(["bee_far", K.face(p, d, Y, 0.16)]); });
            }

            if (at <= 2.55) {
                var u = clamp((at - 0.07) / 0.79, 0, 1), v = clamp((at - 1.44) / 1.08, 0, 1), id = fl.t < 0.5 ? fl.old : fl.now, land = landing(id), sits = K.LAND[id];
                var first = {look: narrow ? [0.6, 7, 0] : [2, 6.5, 0], yaw: narrow ? -0.6 : 0.1, pitch: narrow ? 0.02 : 0, dist: narrow ? 31 : 27, x: narrow ? 0 : 0.24, y: narrow ? -0.42 : -0.36}, seat = mix(K.LAND[fl.old][0][1], K.LAND[fl.now][0][1], ft), sit = {look: [mix(B[0], land[0], 0.6), B[1] + seat * 0.62 - 0.1, mix(B[2], land[2], 0.6)], yaw: 0.75, pitch: -0.1, dist: narrow ? 3.7 : 2.7, x: narrow ? 0.02 : 0.32, y: narrow ? 0.36 : 0.02};
                if (at < 1.4) { c = blend(first, follow(OUT, u, narrow), ease(at, 0.07, 0.42)); c = blend(c, sit, ease(at, 0.68, 0.94)); } else { c = blend(sit, follow(BACK, v, narrow), ease(at, 1.44, 1.7)); c.dist = mix(c.dist, 1.1, ease(at, 2.3, 2.52)); }
                // 벌의 자리
                var p, dir, top = Y, fly = 1, home = at > 1.44, path = home ? BACK : OUT, s = home ? v : u, rest = home ? 1 - ease(at, 1.44, 1.52) : ease(at, 0.8, 0.9);
                p = path(s); dir = [path(Math.min(1, s + 0.02))[0] - path(Math.max(0, s - 0.02))[0], 0, path(Math.min(1, s + 0.02))[2] - path(Math.max(0, s - 0.02))[2]]; dir[1] = 0.05;
                if (live) { p = [p[0] + S(time * 2.3) * 0.05, p[1] + S(time * 3.1) * 0.07, p[2] + S(time * 1.7) * 0.05]; }
                if (rest > 0) { p = mix3(p, land, rest); dir = mix3(K.norm(dir), sits[1], rest); top = mix3(Y, sits[2], rest); fly = rest < 0.96 ? 1 : 0; }
                if (fl.t < 1) { k = S(fl.t * PI); if (k > 0.02) fly = 1; p = [p[0] - 0.35 * k, p[1] + 0.35 * k, p[2] + 0.5 * k]; }
                add(K.bee(K.face(p, dir, top, 0.17), {fly: fly, pollen: at > 1.05 || home ? POLLEN[id].map(function(q) { return q * (0.4 + 0.6 * ease(at, 1.05, 1.4)); }) : null, step: fly ? 0 : time * 3 * live}));
                // 꽃가지: 바뀔 때 옆으로 물러난다
                if (at > 0.2) Object.keys(weight).forEach(function(name) { if (!weight[name]) return; var off = 1 - ease(weight[name], 0.05, 1), t = name === "buckwheat" ? M(B[0], B[1] - 8 * off, B[2]) : M(B[0] + 5 * off, B[1] + 7 * off, B[2] - 2 * off); if (live) t = T(t, R([0, 0, 1], S(time * 0.9) * 0.012)); parts.push(["twig_" + name, t]); K.BRANCH[name].forEach(function(b) { parts.push([b[0], T(t, b[1])]); }); });
                focus = mix3([2, 2, 4], p, ease(at, 0.1, 0.36)); wide = at < 1.2 ? mix(22, 12, ease(at, 0.1, 0.4)) : 12; wide = mix(wide, 5.5, at < 1.2 ? ease(at, 0.68, 0.9) : 1 - ease(at, 1.44, 1.7));
                state.veil = ease(at, 2.4, 2.53);
            } else if (inside) {
                var i = clamp(Math.floor(at), 2, n + 2), go = i < 3 ? mix(-0.75, 0, ease(at, 2.55, 2.92)) : i >= n + 2 ? n - 1 + 0.42 * ease(at, n + 2.16, n + 2.72) : i - 3 + ease(at - i, 0.18, 0.84);
                c = combAt(go, narrow); if (i >= n + 2) c.dist = mix(c.dist, 11.2, ease(at, n + 2.2, n + 2.7)); near = 0.4; lamp[0] = c.look[0] + (narrow ? 0 : 0.8); lamp[1] = 0;
                // 방에 꿀이 찬다: 물기가 마르면서 짙어진다
                [0, 1, 2, 3].forEach(function(k) { parts.push(["comb_" + k]); }); var many = Math.max(cards.length, 1);
                for (k = 0; k < many; k++) { var full = ease(at, k + 2.5, k + 3.02), col = tone(cards[k] ? cards[k].getAttribute("data-tone") : fl.now), thinC = mix3(col, [0.95, 0.8, 0.45], 0.45); if (Math.abs(go - k) < 1.9) parts.push(["cluster", M(GAP * k, 0, mix(-1.9, -0.3, full)), {tint: mix3(thinC, col, full)}]); }
                var shut = ease(at, n + 2.14, n + 2.62); if (shut > 0) parts.push(["caps", null, {cap: shut}]);
                WALK.forEach(function(q, j) { if (Math.abs(q[0] - c.look[0]) > (narrow ? 5 : 11)) return; var a = time * 0.24 * q[2] * live + q[3], turn = S(a * 0.7) * 1.4 + q[3], p = [q[0] + S(a) * 0.9, q[1] + S(a * 1.3) * 0.35, 0.55]; add(K.bee(K.face(p, [C(turn), S(turn), 0], [0, 0, 1], 1.7), {step: time * 7 * q[2] * live, open: 0.4 + 0.4 * S(a * 2)})); });
                var on = Math.round(go), slide = go - Math.floor(go + 1e-6), busy = S(clamp(slide, 0, 1) * PI), mine = [GAP * go - 1.75 * (1 - busy) - 0.4, 1.5 + 0.5 * busy, 0.55], bow = mix(-0.75, 0, busy); add(K.bee(K.face(mine, [C(bow), S(bow), -0.1], [0, 0, 1], 1.9), {pollen: at < 3.2 ? POLLEN[fl.now] : null, step: go * 60 + time * 2 * live}));
                state.veil = Math.max(1 - ease(at, 2.56, 2.76), 0); if (at > n + 2.6) { state.veil = ease(at, n + 2.62, n + 2.75); state.veilC = mood.skyB; }
                focus = [0, 0, 0]; wide = 10;
            } else {
                // 병에 담는다. 곁들임을 고르고, 물러나서 식탁을 본다
                c = blend(blend(tableAt(0, narrow), tableAt(1, narrow), ease(at, n + 3.4, n + 3.74)), tableAt(2, narrow), ease(at, n + 4.42, n + 4.72));
                var jar = chosen.jar, jt = ease(jar.t, 0, 1), side = chosen.side, st = ease(side.t, 0, 1), sap = mix3(tone(fl.old), tone(fl.now), ft), level = ease(at, n + 2.8, n + 3.56), lid = ease(at, n + 3.56, n + 3.74);
                add([["table", AT], ["tap", AT], ["posy", T(AT, M(-1.55, 0, -1.5))], ["posy_" + fl.now, T(AT, M(-1.55, 0, -1.5))]]);
                [[jar.old, 1 - jt, 1], [jar.now, jt, -1]].forEach(function(q) {
                    if (q[1] <= 0 || jar.old === jar.now && q[2] > 0) return; if (jar.old === jar.now) q[1] = 1;
                    var J = K.JAR[q[0]], t = T(AT, M(q[2] * (1 - q[1]) * 7, 0, (1 - q[1]) * 0.6)), h = Math.max(0.02, J.top * level);
                    add([["jar_" + q[0], t], ["tag_" + q[0], t]]); if (level > 0.01) parts.push(["sap_" + q[0], T(t, T(M(0, 0.05, 0), Z(1, h, 1))), {sapC: sap}]);
                    if (lid > 0) parts.push([q[0] === "pot" ? "lid_pot" : "lid", T(t, T(M(0, (q[0] === "pot" ? 0.96 : 1.0) + (1 - lid) * 2.4, 0), R(Y, lid * 5)))]);
                });
                if (level < 0.995 && lid <= 0) { var thin = (jar.t < 1 ? clamp(jar.t * 5 - 4, 0, 1) : 1) * (1 - ease(at, n + 3.5, n + 3.56)); if (thin > 0.05) { K.pour(2.44, 0.05 + K.JAR[jar.now].top * level, time * live, thin); parts.push(["pour", AT, {sapC: sap}]); } }
                var come = ease(at, n + 3.5, n + 3.78); if (come > 0) [[side.old, 1 - st, 1], [side.now, st, -1]].forEach(function(q) {
                    if (side.old === side.now) { if (q[2] > 0) return; q[1] = 1; } if (q[1] <= 0) return;
                    var t = T(AT, M(1.8 + (1 - come) * 6 + (1 - q[1]) * 6, 0, 0.35 + (q[2] < 0 ? 0 : 0.0))), drop = ease(at, n + 3.8, n + 4.0) * (q[2] < 0 && side.t < 1 ? ease(side.t, 0.8, 1) : 1); add([["board", t], ["side_" + q[0], t]]); if (drop > 0) parts.push(["drip_" + q[0], T(t, Z(drop, 1, drop)), {sapC: sap}]);
                });
                focus = [T0[0] + 0.6, T0[1] + 0.5, T0[2]]; wide = 6; if (at < n + 3) { state.veil = 1 - ease(at, n + 2.78, n + 2.96); state.veilC = mood.skyB; }
            }

            var yaw = c.yaw + (m.mouse.x * 0.09 + S(time * 0.21) * 0.012) * live, pitch = c.pitch - m.mouse.y * 0.04 * live, cp = C(pitch), eye = [c.look[0] - S(yaw) * cp * c.dist, c.look[1] - S(pitch) * c.dist, c.look[2] + C(yaw) * cp * c.dist];
            state.cam = {eye: eye, yaw: yaw, pitch: pitch, lens: 1.9, x: c.x, y: c.y}; state.focus = focus; state.wide = wide; state.near = near;
            state.parts = parts.filter(function(q) { return q[0] !== "bee_far" || Math.hypot(q[1][12] - eye[0], q[1][13] - eye[1], q[1][14] - eye[2]) > 7; }); // 뒤에서 나는 벌은 거칠게 만든 것이라 눈앞에 오면 그리지 않는다
            K.draw(state);
            if (step_no++ % 6 === 5) K.warm(); // 아직 안 쓴 모양을 조금씩 미리 만든다
            // 느린 기기에서는 그림을 조금 작게 그린다
            if (step < 4) { sleepy += step; if (++count === 50) { if (sleepy / count > 1.75 && quality > 0.55) { quality *= 0.84; K.quality(quality); } sleepy = count = 0; } }

            if (box.classList.contains("is_deep") !== inside) box.classList.toggle("is_deep", inside);
            if (on_top) { over = true; html.classList.toggle("is_deep", inside || dark); }

            // 지금 하는 일
            var big = "", low = "", flower = {acacia: "아까시꽃", chestnut: "밤꽃", buckwheat: "메밀꽃"}[fl.now];
            if (at < 0.84) { big = "시속 24킬로"; low = "꽃까지 " + Math.max(0, Math.round((0.84 - at) / 0.77 * 120) * 10).toLocaleString() + "미터"; }
            else if (at < 1.44) { big = "꿀물 " + Math.round(ease(at, 0.84, 1.44) * 40) + "밀리그램"; low = MONTH[fl.now] + ", " + flower + " 백 송이를 돕니다"; }
            else if (at < 2.55) { big = "시속 20킬로"; low = "7번 벌통까지 " + Math.max(0, Math.round((2.52 - at) / 1.08 * 120) * 10).toLocaleString() + "미터"; }
            else if (inside) { var wet = Math.round(mix(70, 18, clamp((at - 2.9) / (n - 0.76), 0, 1))); big = shut > 0.02 ? "뚜껑 덮기" : "수분 " + wet + "퍼센트"; low = shut > 0.02 ? "다 익은 꿀입니다" : "날갯짓으로 말립니다"; }
            else if (level < 0.995) { big = Math.round(level * 50) * 10 + "그램"; low = "체에만 거르고 데우지 않습니다"; }
            else { big = "500그램"; low = (HONEY[fl.now] || [""])[0] + ", 벌 만 이천 마리의 한평생"; }
            say("big", meter.querySelector("b"), big); say("low", meter.querySelector("p span"), low);

            // 회원의 꽃 소식: 그 꽃의 방에 꿀이 차면 나온다
            var linked = false;
            cards.forEach(function(el, j) {
                var on = inside && at > j + 2.84 && at < j + 3.36; el.classList.toggle("is_on", on); el.tabIndex = on ? 0 : -1;
                if (!on) return;
                var spot = K.spot([GAP * j + 0.5, 0, -0.2]), cw = el.offsetWidth, ch = el.offsetHeight; if (!spot) return;
                var cx = narrow ? vw / 2 : clamp(spot[0] + vh * 0.2 + 70 + cw / 2, cw / 2 + 30, vw - cw / 2 - 30), cy = narrow ? vh - ch / 2 - 72 : clamp(spot[1], ch / 2 + 90, vh - ch / 2 - 40);
                var q = meter.getBoundingClientRect(), wall = q.bottom - rect.top + 14; if (!narrow && cx + cw / 2 > q.left - rect.left - 14 && cy - ch / 2 < wall) { if (wall + ch < vh - 16) cy = wall + ch / 2; else cx = Math.max(cw / 2 + 12, q.left - rect.left - cw / 2 - 18); } // 알림판과 겹치지 않게
                el.style.transform = "translate(" + (cx - cw / 2).toFixed(1) + "px," + (cy - ch / 2).toFixed(1) + "px)";
                var dx = cx - spot[0], dy = cy - spot[1], l = Math.sqrt(dx * dx + dy * dy) || 1; linked = true;
                tie.querySelector("path").setAttribute("d", "M" + cx.toFixed(1) + " " + cy.toFixed(1) + "L" + (spot[0] + dx / l * 9).toFixed(1) + " " + (spot[1] + dy / l * 9).toFixed(1)); tie.querySelector("circle").setAttribute("cx", spot[0].toFixed(1)); tie.querySelector("circle").setAttribute("cy", spot[1].toFixed(1));
            });
            tie.classList.toggle("is_on", linked);
        });
    }

    // 2. 꽃 지도: 스크롤한 만큼 날짜가 가고, 꽃이 핀 칸은 희어졌다가 꿀 빛이 된다
    var map = document.querySelector(".hn_map");
    if (map) {
        var cells = all(map, "use").map(function(el) { return {el: el, days: el.getAttribute("data-d").split(",").map(Number), name: el.getAttribute("data-n"), was: ""}; }), tabs = all(map, "[data-long]"), marks = all(map, "li[data-day], circle[data-day]"), which = 0, part = 0, last = "";
        var MONTHS = [31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31], name = function(day) { var k = 0; day = Math.max(1, Math.round(day)); while (day > MONTHS[k]) day -= MONTHS[k++]; return (k + 1) + "월 " + day + "일"; };
        var BLOOM = {acacia: "#ffffff", rape: "#ffee75", chestnut: "#f8f3c4", buckwheat: "#fde9ec"};
        var paint = function() {
            var long = +tabs[which].getAttribute("data-long"), id = tabs[which].getAttribute("data-flower"), lo = 999, hi = 0; cells.forEach(function(c) { lo = Math.min(lo, c.days[which]); hi = Math.max(hi, c.days[which]); });
            var day = Math.round(mix(lo - 5, hi + long + 2, clamp((part - 0.06) / 0.86, 0, 1))), key = which + "/" + day; if (key === last) return; last = key; map.style.setProperty("--bloom", BLOOM[id] || "#ffffff");
            var open = {}, some = 0, done = 0;
            cells.forEach(function(c) { var a = day - c.days[which], now = a < 0 ? (a > -5 ? "b" : "") : a <= long ? "on" : "off"; if (now === "on") { open[c.name] = (open[c.name] || 0) + 1; some++; } if (now === "off") done++; if (now !== c.was) { c.was = now; c.el.setAttribute("class", now); } });
            map.querySelector(".when b").textContent = name(day);
            var list = Object.keys(open).sort(function(a, b) { return open[b] - open[a]; }).slice(0, 3), end = list.length ? list[list.length - 1].charCodeAt(list[list.length - 1].length - 1) : 0;
            map.querySelector(".when p").textContent = some ? list.join(", ") + (some > 3 ? " 쪽에 피었습니다" : "에 피었습니다") : done ? "다 졌습니다. 꿀이 되었습니다" : "아직 피지 않았습니다";
            marks.forEach(function(el) { var mine = el.getAttribute("data-flower") === id; el.classList.toggle("is_mine", mine); el.classList.toggle("is_on", mine && day >= +el.getAttribute("data-day")); });
        };
        tabs.forEach(function(b, i) { b.addEventListener("click", function() { which = i; tabs.forEach(function(x) { x.setAttribute("aria-pressed", x === b); }); paint(); }); });
        m.scene(map, function(p) { part = p; paint(); }); paint(); map.classList.add("is_ready");
    }

    // 3. 꿀의 색: 겨울 부엌에 두면 굳는 꿀이 뿌옇게 된다
    var row = document.querySelector(".hn_tone"), cold = row && row.querySelector("button");
    if (cold) cold.addEventListener("click", function() { var on = row.classList.toggle("is_cold"); cold.setAttribute("aria-pressed", on); cold.textContent = on ? "따뜻한 물에 담그기" : "겨울 부엌에 두기"; });

    // 4. 벌통의 무게: 짚은 곳에서 가까운 날의 일지가 나온다
    var chart = document.querySelector(".hn_scale .chart");
    if (chart) {
        var dots = all(chart, "ul li"), tip = chart.querySelector(".tip"), list = chart.querySelector("ul");
        var pick = function(li) {
            var a = li.querySelector("a"), small = document.createElement("small"), b = document.createElement("b"), em = document.createElement("em"); dots.forEach(function(x) { x.classList.toggle("is_now", x === li); });
            small.textContent = a.getAttribute("data-day") + ", " + a.getAttribute("data-kg") + "킬로"; b.textContent = a.querySelector("b").textContent; em.textContent = a.querySelector("em").textContent; tip.textContent = ""; tip.appendChild(small); tip.appendChild(b); tip.appendChild(em); tip.href = a.href;
            var x = li.offsetLeft / list.offsetWidth, w = tip.offsetWidth, room = chart.offsetWidth; tip.style.left = clamp(x * list.offsetWidth + list.offsetLeft - w * (x > 0.6 ? 1 : 0) + (x > 0.6 ? -18 : 18), 0, Math.max(0, room - w)) + "px";
        };
        var nearest = function(e) { var r = list.getBoundingClientRect(), x = (e.clientX - r.left) / r.width * list.offsetWidth, best = dots[0]; dots.forEach(function(li) { if (Math.abs(li.offsetLeft - x) < Math.abs(best.offsetLeft - x)) best = li; }); if (!best.classList.contains("is_now")) pick(best); };
        chart.addEventListener("pointermove", function(e) { if (!tip.contains(e.target)) nearest(e); }); var before = null, touch = false; chart.addEventListener("pointerdown", function(e) { before = dots.filter(function(x) { return x.classList.contains("is_now"); })[0]; touch = e.pointerType !== "mouse"; if (!tip.contains(e.target)) nearest(e); });
        dots.forEach(function(li) { var a = li.querySelector("a"); a.addEventListener("focus", function() { pick(li); }); a.addEventListener("click", function(e) { if (touch && before !== li) e.preventDefault(); touch = false; }); }); // 손가락으로는 처음 누르면 고르고, 고른 것을 또 누르면 글로 간다
        var again = function() { var li = dots.filter(function(x) { return x.classList.contains("is_now"); })[0]; if (li) pick(li); }; again(); window.addEventListener("resize", again); if (document.fonts) document.fonts.ready.then(again);
    }

    // 5. 마지막: 벌 열두 마리가 차례로 와서 찻숟가락 하나를 채운다
    var end = document.querySelector(".hn_last"), ink = end && end.querySelector("canvas"), pen = ink && ink.getContext("2d");
    if (pen) {
        var W = 0, H = 0, bees = [], fullness = 0, clock = 0, came = 0;
        var fresh = function() { var q = Math.min(2, window.devicePixelRatio || 1); W = end.offsetWidth; H = end.offsetHeight; ink.width = Math.round(W * q); ink.height = Math.round(H * q); pen.setTransform(q, 0, 0, q, 0, 0); };
        var egg = function(x, y, a, b, r, c) { pen.fillStyle = c; pen.beginPath(); pen.ellipse(x, y, Math.max(0, a), Math.max(0, b), r, 0, PI * 2); pen.fill(); };
        var bug = function(x, y, a, s, flap) {
            pen.save(); pen.translate(x, y); pen.rotate(a); pen.scale(s, s);
            pen.globalAlpha = 0.55; [-1, 1].forEach(function(k) { egg(-3, k * (9 + flap * 3), 11, 5, k * (0.7 + flap * 0.4), "#ffffff"); egg(-9, k * (7 + flap * 2), 7, 3.6, k * (0.4 + flap * 0.3), "#ffffff"); }); pen.globalAlpha = 1;
            egg(-11, 0, 12, 6.6, 0, "#e0962a"); pen.save(); pen.beginPath(); pen.ellipse(-11, 0, 12, 6.6, 0, 0, PI * 2); pen.clip(); pen.fillStyle = "#2b190a"; [-23.5, -18.5, -13, -7.5].forEach(function(k) { pen.fillRect(k, -8, 2.7, 16); }); pen.restore();
            egg(3, 0, 6.4, 6, 0, "#a9762f"); egg(10.4, 0, 3.8, 4.8, 0, "#2b190a"); pen.strokeStyle = "#2b190a"; pen.lineWidth = 1; [-1, 1].forEach(function(k) { pen.beginPath(); pen.moveTo(12.5, k * 1.6); pen.quadraticCurveTo(16, k * 2.4, 18, k * 6); pen.stroke(); }); pen.restore();
        };
        m.tick(function(now, step) {
            var r = end.getBoundingClientRect(); if (r.bottom < 0 || r.top > window.innerHeight) return;
            if (W !== end.offsetWidth || H !== end.offsetHeight) fresh();
            var tight = W < 769, big = tight ? Math.min(W * 0.34, 150) : Math.min(W * 0.15, H * 0.3, 260), sx = tight ? W * 0.62 : W * 0.72, sy = tight ? H - big * 1.15 - 62 : H * 0.5, lean = tight ? -0.5 : -0.42, dark = html.getAttribute("data-color") === "dark";
            if (m.calm) { fullness = 12; came = 12; } else { clock += step * 0.0167; if (r.top < window.innerHeight * 0.75 && came < 12 && clock > came * 0.62 + 0.4) { bees.push({t: 0, a: came * 2.4 + 0.7, no: came}); came++; } if (r.top >= window.innerHeight * 0.75 && !came) clock = 0; }
            pen.clearRect(0, 0, W, H);
            // 숟가락
            pen.save(); pen.translate(sx, sy); pen.rotate(lean); var metal = dark ? ["#8fa3ad", "#c5d3da", "#6d808a"] : ["#aebcc3", "#ffffff", "#93a4ad"], g = pen.createLinearGradient(0, -big * 0.7, 0, big * 0.7); g.addColorStop(0, metal[1]); g.addColorStop(0.5, metal[0]); g.addColorStop(1, metal[1]);
            pen.fillStyle = g; pen.beginPath(); pen.moveTo(-big * 0.9, -big * 0.13); pen.bezierCurveTo(-big * 1.5, -big * 0.06, -big * 2.1, -big * 0.1, -big * 3.3, -big * 0.17); pen.arc(-big * 3.3, 0, big * 0.17, -PI / 2, PI / 2, true); pen.bezierCurveTo(-big * 2.1, big * 0.1, -big * 1.5, big * 0.06, -big * 0.9, big * 0.13); pen.closePath(); pen.fill(); egg(0, 0, big, big * 0.68, 0, g);
            var bowl = pen.createLinearGradient(0, -big * 0.6, 0, big * 0.6); bowl.addColorStop(0, metal[2]); bowl.addColorStop(1, metal[1]); egg(0, 0, big * 0.92, big * 0.6, 0, bowl);
            var k = Math.sqrt(fullness / 12); if (k > 0) { var h = pen.createRadialGradient(big * 0.1, big * 0.12, big * 0.05, 0, 0, big * 0.9); h.addColorStop(0, "#f6b93c"); h.addColorStop(1, "#c8791a"); egg(big * 0.04 * (1 - k), 0, big * 0.88 * k, big * 0.56 * k, 0, h); pen.globalAlpha = 0.7; egg(-big * 0.34 * k, -big * 0.26 * k, big * 0.2 * k, big * 0.055 * k, -0.42, "#fff3cf"); pen.globalAlpha = 1; } pen.restore();
            bees = bees.filter(function(b) {
                b.t += step * 0.0167; var IN = 1.5, STAY = 0.9, far = Math.max(W, H) * 0.62, rim = big * (0.42 + 0.16 * (b.no % 3)), q, a, x, y, turn; if (b.t > IN + 0.5 && !b.gave) { b.gave = 1; } if (b.gave && b.gave < 2) { var bit = Math.min(1, step * 0.03); b.sum = Math.min(1, (b.sum || 0) + bit); fullness += Math.min(bit, 1 - (b.sum - bit)); if (b.sum >= 1) b.gave = 2; } fullness = Math.min(12, fullness);
                q = b.t < IN ? 1 - ease(b.t, 0, IN) : b.t < IN + STAY ? 0 : ease(b.t, IN + STAY, IN + STAY + 1.6); a = b.a + (b.t < IN ? q : -q) * 1.1; x = sx + C(a) * (rim + far * q); y = sy + S(a) * (rim * 0.7 + far * q * 0.8); turn = a + (b.t < IN + STAY ? PI : 0) + S(b.t * 7) * 0.12; bug(x, y, turn, tight ? 1.15 : 1.6, S(b.t * 60)); return b.t < IN + STAY + 1.7;
            });
        });
    }
})(siteMotion);
