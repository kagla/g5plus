// 꺾쇠 첫 화면: 철판 한 장을 오리고 접고 붙이고 칠한다. 모양은 model.js, 고르는 판과 카메라는 biz/tour.js, 3D 바탕은 biz/space.js
// 자리(at): 1 철판 고르기, 2 만들 것 고르기, CUT 자르기, BEND 접기, WELD 붙이기, 7 색 고르기, 8.1부터 줄에 걸린 만든 것마다 한 칸
(function() {
    var box = document.querySelector(".s_tour");
    if (box) (function() {
        var m = siteMotion, mix = m.mix, ease = m.ease, clamp = m.clamp, K = siteModel(box.querySelector("canvas")), n = box.querySelectorAll(".log").length;
        var font = function() { K.write(getComputedStyle(box.querySelector("h2")).fontFamily); }; if (K) { font(); if (document.fonts) document.fonts.ready.then(font); }
        var CUT = [2.5, 3.4], BEND = [3.72, 5.3], WELD = [5.62, 6.12], GUN = [6.32, 6.78], P0 = 8.1, END = P0 + Math.max(n, 0.4) + 0.15, TOP = 2.02, DIE = [11, 2.2, 0], JIG = [20, 2.0, 0], BOOTH = 29, LINE = 36.5, GAP = 5.4, LONG = LINE + GAP * (n + 1) + 9, RIGHT = Math.PI / 2;
        var at = K && K.at, times = K && K.times, move = K && K.move, spin = K && K.spin, h = K && K.hex, apply = K && K.apply;
        var METAL = K && {sus: [0, h("#aab2b8")], check: [1, h("#b3bac0")], brass: [2, h("#e0ab45")]}, coat = function(v) { return /^#[0-9a-f]{6}$/i.test(v) ? [h(v), 1] : [[1, 1, 1], 0]; };
        var PATH = {}; // 만들 것마다 접는 차례의 자리: 기계에 대는 자리와 다 접은 자리
        var plan = function(name) {
            if (PATH[name]) return PATH[name];
            var g = K.plans[name], ang = [], list = [], flat = move(DIE[0], DIE[1] + 1.1, DIE[2] + 2.2); g.order.forEach(function(k) { var a = K.press(name, ang, k, 0, spotOf(0)), z = K.press(name, ang, k, RIGHT, spotOf(RIGHT)); list.push({k: k, from: a, to: z, ang: ang.slice(), w: g.panels[k].w}); ang[k] = RIGHT; });
            return PATH[name] = {steps: list, all: ang, flat: flat};
        };
        var spotOf = function(a) { return [DIE[0], DIE[1] + 0.035 - 0.15 * Math.tan(a / 2), DIE[2]]; };
        var hang = function(name, x, y, yaw) { var g = K.plans[name]; return times(at(x, y - g.hook[1], 0, yaw), times(move(0, 0, -g.hook[2]), g.stand)); };
        var bays = Math.ceil((LONG + 13) / 8), rand = function(i) { var v = Math.sin(i * 127.1 + 3.7) * 43758.5; return v - Math.floor(v); };

        siteTour(box, K, {
            when: function() { return {plate: 1, thing: 2, coat: 7}; }, stay: 0.34,
            card: function(el, i) { return {at: P0 + i, kind: el.getAttribute("data-kind"), color: el.getAttribute("data-color"), spot: [LINE + GAP * i, 4.0, 0.2]}; },
            shots: function() {
                var list = [[0, 0.2, [5.0, 3.7, -1], 0.72, -0.2, [8.8, 5.6]], [1, 0.26, [0, 1.9, 0], 0.42, -0.5, [3.7, 2.5]], [2, 0.3, [0.2, 2.2, -0.2], 0.12, -0.92, [3.3, 2.1]], [2.95, 0.12, [0, 2.2, 0.1], -0.46, -0.5, [2.6, 1.7]], [3.66, 0, [8.2, 2.8, 0], -0.1, -0.3, [4.4, 2.8]], [4.15, 0.12, [DIE[0], 2.85, 0.4], 0.58, -0.24, [3.3, 2.4]], [5.0, 0.2, [DIE[0], 2.8, 0.4], -0.5, -0.32, [3.1, 2.3]], [5.86, 0.2, [JIG[0], 2.8, 0], 0.4, -0.34, [2.3, 1.8]], [7, 0.32, [BOOTH, 3.7, 0], 0.3, -0.06, [2.5, 2.3]]];
                for (var i = 0; i < n; i++) list.push([P0 + i, 0.24, [LINE + GAP * i, 3.9, 0], [-0.2, 0.16, 0.46, -0.23][i % 4], -0.05, [2.3, 2.1]]);
                return list.concat([[END, 0, [LINE + GAP * n + 0.9, 3.3, -0.4], -0.5, -0.13, [5.4, 3.8]]]);
            },
            phone: function(q) { return [q[0], q[1], q[2], q[3], q[4], [q[5][0] * (q[0] === 0 ? 0.72 : 0.88), q[5][1]]]; },
            first: ["floor", "bay", "bed", "bridge", "head", "press", "ram", "punch", "stack", "pallet", "drum", "man_0"],
            meter: function(t) {
                var a = t.at, name = thing(t), g = K.plans[name], p = plan(name); if (a < 0.62 || a > P0 - 0.5 && a < END - 0.3) return null;
                if (a < 2.42) return ["1.0 × 2.0미터", "한 장에서 시작합니다"]; if (a < CUT[1] + 0.12) return ["자르기", (g.metres * ease(a, CUT[0], CUT[1])).toFixed(1) + "미터"];
                if (a < BEND[1] + 0.14) { var k = clamp((a - BEND[0]) / (BEND[1] - BEND[0]) * p.steps.length, 0, p.steps.length - 0.001), i = Math.floor(k); return ["접기 " + (i + 1) + " / " + p.steps.length, Math.round(turnAt(k - i) * 90) + "도"]; }
                if (a < WELD[1] + 0.12) return ["붙이기", "쇳물 1,500도"]; return a > END - 0.3 ? null : ["칠하기", "190도에서 20분 굽습니다"];
            },
            deep: function(t) { return t.dark; },
            frame: function(t) {
                var a = t.at, dark = t.dark, parts = [], puffs = [], bulbs = [], name = thing(t), g = K.plans[name], p = plan(name), look = t.look("plate"), thg = t.look("thing"), paint = t.look("coat"), metal = METAL[look.was] || METAL.sus, live = t.live, time = t.time, add = function(k, x, o) { parts.push([k, x, o]); };
                var CLEAN = {plate: metal[0], onA: 0, onB: 0, gunx: -999, sweep: 999, cell: [0, 0, 0]};
                // 접은 꼴을 놓는다
                var put = function(name, base, ang, tint, vals) { var g = K.plans[name], F = K.fold(name, ang), o = {tint: tint, vals: {plate: vals.plate, onA: vals.onA, onB: vals.onB, gunx: vals.gunx, sweep: vals.sweep, coatA: vals.coatA || [1, 1, 1], coatB: vals.coatB || [1, 1, 1], cell: g.cell}}, joint = {tint: tint, vals: {cell: [0, 0, 0]}}; F.forEach(function(f, i) { add(name + "_" + i, times(base, f), o); }); F.forEach(function(f, i) { if (g.panels[i].r && ang[i] > 0.12) add(name + "_" + i + "r", times(base, K.fold(name, ang)[g.panels[i].up]), joint); }); };
                var glare = function(p, r, v, tint) { var e = t.eye, d = [e[0] - p[0], e[1] - p[1], e[2] - p[2]], l = Math.hypot(d[0], d[1], d[2]), o = r * 1.1; puffs.push([[p[0] + d[0] / l * o, p[1] + d[1] / l * o - r, p[2] + d[2] / l * o], [r, r * 2], 1, v, tint, 1]); }, fling = function(at, n, wide, power, tint) { for (var i = 0; i < n; i++) { var life = (time * 1.9 + rand(i) * 7) % 1, w = rand(i + 40) * 6.283, v = (1.4 + rand(i + 80) * 2.6) * power, vx = Math.cos(w) * v * wide, vz = Math.sin(w) * v * wide, vy = (1.2 + rand(i + 9) * 2.2) * power - 9 * life * 0.75, x = life * 0.75, pos = [at[0] + vx * x, at[1] + (1.2 + rand(i + 9) * 2.2) * power * x - 4.5 * x * x, at[2] + vz * x]; if (pos[1] < 0.03) continue; add("spark", times(times(move(pos[0], pos[1], pos[2]), times(spin([0, 1, 0], -Math.atan2(vz, vx)), spin([0, 0, 1], Math.atan2(vy, Math.hypot(vx, vz))))), K.size(0.05 + 0.05 * v * (1 - life), 0.55, 0.55)), {noshade: 1, tint: tint.map(function(c) { return c * (1.5 - life); })}); } };

                // 공장
                add("ground", null, {tint: dark ? h("#14171b") : h("#e4e9d4")}); var dim = dark ? [0.5, 0.54, 0.64] : null;
                add("floor", times(move(-9, 0, 0), K.size(LONG + 9, 1, 1)), {tint: dim}); [[3.75, "#d4f032"], [-4.6, "#d4f032"]].forEach(function(l) { add("line", times(move(-8.5, 0, l[0]), K.size(LONG + 8, 1, 1)), {tint: h(l[1]).map(function(v) { return v * (dark ? 0.5 : 0.94); })}); });
                var X = t.cam.look[0], near = function(x, w) { return Math.abs(x - X) < (w || 34); }; for (var i = 0; i < bays; i++) if (near(-5 + i * 8, 46)) { add("bay", move(-5 + i * 8, 0, 0), {tint: dim}); if (dark && near(-9 + i * 8, 16) && bulbs.length < 5) bulbs.push([-9 + i * 8, 6.4, -4.4, 7]); }
                [[-6.5, -4.6, 0.1], [4.7, -5.4, -0.1]].forEach(function(q) { add("pallet", at(q[0], 0, q[1], q[2])); add("stack", at(q[0], 0, q[1], q[2])); }); add("cat", at(4.9, 0.99, -5.3, -2.4, 1.5)); add("drum", move(24.1, 0, -5.4), {tint: h("#3d6cff")}); add("drum", move(25.5, 0, -5.7), {tint: h("#ff4b2e")}); add("drum", move(24.9, 0, -4.3), {tint: h("#d4f032")});
                add("rack", move(15.4, 0, -5.9)); add("rack", move(18.9, 0, -5.9)); add("desk", at(-4.1, 0, 0.9, 0.5)); add("man_0", at(-4.7, 0, 2.3, 0.62, 2.5)); add("man_1", at(23.4, 0, -1.3, -2.9, 2.5)); add("scrap", at(-5.4, 0, -1.6, 0.3));
                if (near(LONG - 8, 40)) { add("pallet", move(LONG - 4.5, 0, -4.3)); add("crate", move(LONG - 4.5, 0, -4.3)); add("pallet", move(LONG - 9.4, 0, -5)); add("crate", move(LONG - 9.4, 0, -5)); add("lift", at(LONG - 3.4, 0, 0.9, -0.5)); add("man_2", at(LONG - 11.6, 0, -1.2, 2.75, 2.5)); }
                add("rail", times(move(24.5, 0, 0), K.size(LONG - 27, 1, 1))); for (i = 0; 24.7 + i * GAP * 2 < LONG - 3; i++) add("post", move([24.7, 33.6][i] || 33.6 + (i - 1) * GAP * 2, 0, 0));

                // 철판과 자르는 다리
                var cut = ease(a, CUT[0], CUT[1]), f = clamp((a - CUT[0]) / (CUT[1] - CUT[0]), 0, 1), head = K.trace(name, f), busy = a > CUT[0] && a < CUT[1], guide = ease(a, 1.5, 1.75) * (1 - ease(a, CUT[1] - 0.02, CUT[1])) * thg.pop, off = a > CUT[1] ? 1 : 0, drop = look.t < 0.5 ? ease(look.t, 0, 0.5) : 1 - ease(look.t, 0.5, 1);
                add("bed"); var hx = busy ? head.u : mix(-2.3, 0, 0), hz = busy ? -head.v : 0; if (!busy) { var parked = -2.3, e = a <= CUT[0] ? ease(a, CUT[0] - 0.16, CUT[0]) : 1 - ease(a, CUT[1], CUT[1] + 0.16), s0 = a <= CUT[0] ? K.trace(name, 0) : K.trace(name, 1); hx = mix(parked, s0.u, e); hz = mix(-1.2, -s0.v, e); }
                add("bridge", move(hx - 0.42, 0, 0)); add("head", move(hx - 0.42, 0, hz));
                add("sheet", move(0, TOP + drop * 1.4, -drop * 1.6), {tint: metal[1], vals: {plate: metal[0], cell: g.cell, cutp: a > CUT[0] ? f + 0.0001 : -1, gone: off, guide: guide * (0.72 + 0.28 * Math.sin(time * 4) * live)}});
                if (busy && !head.air) { var tip = [head.u, TOP + 0.05, -head.v]; glare(tip, 0.62, 0.85, [1, 0.6, 0.22]); glare(tip, 0.18, 1, [1, 0.95, 0.8]); fling(tip, 26, 0.75, 1, [1, 0.62, 0.2]); }

                // 만들 것을 고르는 동안에는 다 만든 꼴이 판 위에 뜬다
                var show = ease(a, 1.55, 1.8) * (1 - ease(a, 2.36, 2.5)) * thg.pop; if (show > 0.02) { var o = {plate: metal[0], onA: 0, onB: 0, gunx: -999, sweep: 999}, S = times(at(1.75, 2.75, -1.0, time * 0.35 * live + 0.5, show * 0.62), g.stand); put(name, S, p.all, metal[1], o); if (K.has(name + "_x")) add(name + "_x", times(S, unstand(g))); }

                // 오려 낸 것: 들어 올려 기계로 가서 한 줄씩 접힌다
                var steps = p.steps, count = steps.length, k = clamp((a - BEND[0]) / (BEND[1] - BEND[0]) * count, 0, count), j = Math.min(count - 1, Math.floor(k)), v = k - j, one = steps[j], ang = one.ang.slice(), base, phi = 0, tipY = 1.1, look2 = {plate: metal[0], onA: 0, onB: 0, gunx: -999, sweep: 999};
                var rest = times(at(JIG[0], JIG[1] + 0.01, JIG[2], 0.32), g.stand), hung = hang(name, 0, 5.0, 0);
                if (a < BEND[0]) { base = K.between(move(0, TOP, 0), p.flat, ease(a, CUT[1], BEND[0]), 1.5, 0); ang = []; }
                else if (a < BEND[1]) { phi = turnAt(v) * RIGHT; ang[one.k] = phi; base = v < 0.42 ? K.between(j ? steps[j - 1].to : p.flat, one.from, ease(v, 0, 0.42), 0.7, j ? 1.1 : 0.2) : K.press(name, one.ang, one.k, phi, spotOf(phi)); tipY = 1.1 * (1 - ease(v, 0.4, 0.52)) + 1.1 * ease(v, 0.88, 1); }
                else ang = p.all.slice();
                add("press", move(DIE[0], 0, DIE[2])); var low = DIE[1] + (a > BEND[0] && a < BEND[1] ? 0.07 - 0.15 * Math.tan(phi / 2) + tipY : 1.17); add("ram", move(DIE[0], low, DIE[2])); add("punch", times(move(DIE[0], low, DIE[2]), K.size((a > BEND[0] - 0.2 && a < BEND[1] ? one.w : 1.7) * 0.96, 1, 1)));

                // 붙이기: 팔이 모서리를 따라간다
                var fly = ease(a, BEND[1], WELD[0] - 0.08), on = a > WELD[0] && a < WELD[1], w = clamp((a - WELD[0]) / (WELD[1] - WELD[0]), 0, 1) * (g.weld ? g.weld.length - 1 : 0), wi = Math.min(g.weld.length - 2, Math.floor(w)), seam = [0, 1, 2].map(function(c) { return mix(g.weld[wi][c], g.weld[wi + 1][c], w - wi); }), aim = apply(times(rest, unstand(g)), seam), lifted = 1 - ease(a, WELD[0] - 0.24, WELD[0] - 0.02) + ease(a, WELD[1] + 0.01, WELD[1] + 0.12); aim = [aim[0], aim[1] + lifted * 1.5, aim[2] - lifted * 0.7];
                if (a >= BEND[1]) base = K.between(steps[count - 1].to, rest, fly, 1.4, 1.2);
                add("jig", move(JIG[0], 0, JIG[2])); arm(add, aim); if (on) { var fl = 0.75 + 0.25 * Math.sin(time * 41) * live; glare(aim, 1.2, 0.8 * fl, [0.55, 0.75, 1]); glare(aim, 0.26, 1, [1, 1, 1]); fling(aim, 24, 0.8, 0.9, [1, 0.72, 0.36]); bulbs.unshift([aim[0], aim[1] + 0.25, aim[2] + 0.35, 1.5 * fl]); }

                // 칠하기: 줄에 걸려 방으로 들어오면서 분을 맞는다
                var hangs = ease(a, WELD[1] + 0.02, GUN[0]), x = mix(mix(JIG[0], BOOTH - 3.3, hangs), BOOTH, ease(a, GUN[0], GUN[1])), sway = Math.sin(time * 1.3) * 0.02 * live, first = coat(paint.old), next = coat(paint.now), span = 1.45;
                if (a > WELD[1]) base = K.between(rest, hang(name, x, 5.0, 0.42 + sway), hangs, 0.6, 0.5);
                look2 = {plate: metal[0], coatA: first[0], onA: first[1], coatB: next[0], onB: next[1], gunx: a > GUN[0] ? BOOTH - 1.7 : 999, sweep: paint.t < 1 ? x - span + ease(paint.t, 0.05, 0.95) * span * 2 : 999}; if (a < WELD[1]) { look2.onA = look2.onB = 0; look2.sweep = 999; }
                if (a > CUT[1]) { put(name, base, ang, metal[1], look2); if (a > BEND[1] + 0.12 && K.has(name + "_x")) { var fall = 1 - ease(a, BEND[1] + 0.14, WELD[0] - 0.06); add(name + "_x", times(move(0, fall * 2.6, 0), times(base, unstand(g)))); } }
                if (near(BOOTH, 30)) {
                    add("booth", move(BOOTH, 0, 0)); if (hangs > 0.3) carry(add, x, g, base, 0.42 + sway, ease(hangs, 0.6, 1));
                    var spray = Math.max((ease(a, GUN[0], GUN[0] + 0.06) * (1 - ease(a, GUN[1] - 0.04, GUN[1] + 0.02))) * next[1], paint.t < 1 && a > 6.6 ? next[1] : 0), gx = paint.t < 1 ? look2.sweep : BOOTH - 1.7, gy = 5.0 - g.hook[1] + g.high * 0.3 + 0.24 * Math.sin(time * 7) * live; gx = clamp(gx, BOOTH - 1.7, BOOTH + 1.6); add("mast", times(move(gx, 0, 2.05), K.size(1, (gy + 0.1) / 5.2, 1))); add("gun", move(gx, gy, 1.5)); if (spray > 0.02) for (i = 0; i < 5; i++) puffs.push([[gx, gy + 0.12 - (0.9 + i * 0.32) / 2, 1.25 - i * 0.28], [0.2 + i * 0.15, 0.9 + i * 0.32], i * 3 + 1, spray * 0.85, next[0].map(function(c) { return Math.pow(c, 0.4545); }), 0]);
                }

                // 줄에 걸린 것: 만든 것 게시판의 새 글
                t.cards.forEach(function(c, i) { var X = LINE + GAP * i; if (!near(X, 30) || a < 6) return; var q = K.plans[c.kind] ? c.kind : "box", yaw = [-0.5, 0.42, -0.36, 0.5][i % 4] + Math.sin(time * 0.9 + i * 2) * 0.05 * live, B = hang(q, X, 5.0, yaw), v = coat(c.color), A = plan(q).all; put(q, B, A, h("#aab2b8"), {plate: 0, coatA: v[0], coatB: v[0], onA: v[1], onB: v[1], gunx: -999, sweep: 999}); if (K.has(q + "_x")) add(q + "_x", times(B, unstand(K.plans[q]))); carry(add, X, K.plans[q], B, yaw, 1); });
                if (near(LINE + GAP * n, 34) && a > 6) { var N = LINE + GAP * n; add("hanger", at(N, 0, 0, -0.42)); [-1, 1].forEach(function(k) { add("wire", times(move(N + k * 0.82, 5.2, k * 0.37), K.size(1, 0.95, 1))); }); add("next", at(N, 4.0, 0, -0.42)); }

                // 빛
                var s = {parts: parts, puffs: puffs, bulbs: bulbs, sun: [-0.45, 1.05, 0.85], sunC: dark ? [0.15, 0.17, 0.25] : [1.2, 1.14, 1.0], amb: dark ? [0.13, 0.15, 0.21] : [0.6, 0.65, 0.71], low: dark ? [0.08, 0.08, 0.1] : [0.44, 0.45, 0.42], skyA: dark ? h("#1a1f2b") : h("#d3e2ea"), skyB: dark ? h("#14171b") : h("#e9edda"), lampC: on ? [0.62, 0.8, 1] : [1, 0.86, 0.62], fog: 0.0035, night: dark ? 1 : 0, plate: metal[0], coatA: [1, 1, 1], coatB: [1, 1, 1], onA: 0, onB: 0, gunx: -999, sweep: 999, cutp: -1, gone: 0, guide: 0, cell: [0, 0, 0]};
                s.steam = [1, 1, 1]; return s;
            }
        });
        function thing(t) { var v = t.look("thing").was; return K.plans[v] ? v : "box"; }
        function turnAt(v) { return ease(v, 0.52, 0.86); }
        // 덧붙이는 것과 붙이는 자리는 다 세운 꼴을 기준으로 적었으므로 세우는 표를 되돌린다
        function unstand(g) { if (!g.un) { var s = g.stand, p = [s[12], s[13], s[14]], r = [s[0], s[4], s[8], 0, s[1], s[5], s[9], 0, s[2], s[6], s[10], 0]; g.un = r.concat([-(s[0] * p[0] + s[1] * p[1] + s[2] * p[2]), -(s[4] * p[0] + s[5] * p[1] + s[6] * p[2]), -(s[8] * p[0] + s[9] * p[1] + s[10] * p[2]), 1]); } return g.un; }
        function carry(add, x, g, base, yaw, v) { if (v < 0.05) return; add("hanger", at(x, 0, 0, yaw)); [-1, 1].forEach(function(k) { var q = apply(times(base, unstand(g)), [k * g.hook[0], g.hook[1], g.hook[2]]); add("wire", times(move(q[0], 5.24, q[2]), K.size(1, Math.max(0.02, 5.24 - q[1]), 1))); }); }
        // 두 마디 팔: 끝이 aim 에 닿게 굽힌다
        function arm(add, aim) { var bx = JIG[0], by = 2.0, bz = -3.0, L = 2.2, M = 2.0, wx = aim[0], wy = aim[1] + 0.92, wz = aim[2] - 0.5, dx = wx - bx, dz = wz - bz, r = Math.hypot(dx, dz), y = wy - by, d = Math.min(L + M - 0.01, Math.hypot(r, y)), yaw = Math.atan2(-dz, dx), up = Math.atan2(y, r) + Math.acos(clamp((L * L + d * d - M * M) / (2 * L * d), -1, 1)), er = L * Math.cos(up), ey = L * Math.sin(up), turn = spin([0, 1, 0], yaw); add("arm_0", move(bx, 0, bz)); add("arm_1", times(times(move(bx, by, bz), turn), spin([0, 0, 1], up))); add("arm_2", times(times(move(bx, by, bz), turn), times(move(er, ey, 0), spin([0, 0, 1], Math.atan2(y - ey, r - er))))); add("torch", move(aim[0], aim[1], aim[2])); }
        if (K) K.group("sheet", function() { K.shape.set(spin([1, 0, 0], -RIGHT)); K.shape.prism([[-2.4, -1.5], [2.4, -1.5], [2.4, 1.5], [-2.4, 1.5]], 0, 0.035, [1, 1, 1], 21, null, true); K.shape.set(); });
    })();

    // 바로 셈하기: 크기를 넣으면 전개도와 무게와 값이 나온다. 단가는 site.php 의 calc 에 있다
    var part = document.querySelector(".fc_calc");
    if (part) (function() {
        var form = part.querySelector("form"), pic = part.querySelector("svg"), told = part.querySelector(".told"), rows = part.querySelector(".bill"), C = JSON.parse(part.getAttribute("data-calc")), now = null, NS = "http://www.w3.org/2000/svg";
        var val = function(name) { var e = form.elements[name]; return e.length && !e.tagName ? [].filter.call(e, function(x) { return x.checked; })[0].value : e.value; }, won = function(v) { return (Math.round(v / 100) * 100).toLocaleString() + "원"; }, mm = function(v) { return (Math.round(v * 10) / 10).toLocaleString(); };
        // 바깥 크기로 받아 접으면서 늘어나는 만큼(두께의 1.77배, 안쪽 둥글기는 두께와 같다고 본다)을 뺀다
        var draft = function(kind, W, D, H, t) {
            var lose = 4 * t - Math.PI / 2 * 1.42 * t, f = H - lose / 2, line = [], bend = [];
            if (kind === "angle") { var X = W + H - lose; line = [[0, 0], [X, 0], [X, D], [0, D]]; bend = [[W - lose / 2, 0, W - lose / 2, D]]; }
            else if (kind === "channel") { X = W + 2 * H - 2 * lose; line = [[0, 0], [X, 0], [X, D], [0, D]]; bend = [[f, 0, f, D], [X - f, 0, X - f, D]]; }
            else { X = W + 2 * H - 2 * lose; var Y = D + 2 * H - 2 * lose; line = [[f, 0], [X - f, 0], [X - f, f], [X, f], [X, Y - f], [X - f, Y - f], [X - f, Y], [f, Y], [f, Y - f], [0, Y - f], [0, f], [f, f]]; bend = [[f, f, X - f, f], [f, Y - f, X - f, Y - f], [f, f, f, Y - f], [X - f, f, X - f, Y - f]]; }
            var w = 0, h = 0, area = 0, long = 0; line.forEach(function(p, i) { var q = line[(i + 1) % line.length]; w = Math.max(w, p[0]); h = Math.max(h, p[1]); area += p[0] * q[1] - q[0] * p[1]; long += Math.hypot(p[0] - q[0], p[1] - q[1]); });
            return {line: line, bend: bend, w: w, h: h, area: Math.abs(area) / 2, cut: long};
        };
        var fits = function(w, h) { var S = C.sheet, g = 8, n = function(a, b) { return Math.floor((S[0] - 10) / (a + g)) * Math.floor((S[1] - 10) / (b + g)); }; return Math.max(n(w, h), n(h, w)); };
        var draw = function() {
            var kind = val("kind"), t = +val("thick"), stuff = C.stuff[val("stuff")], size = ["w", "d", "h"].map(function(k) { var e = form.elements[k]; return m2(+e.value || +e.min, +e.min, +e.max); }), many = m2(Math.round(+form.elements.many.value || 1), 1, 999), g = draft(kind, size[0], size[1], size[2], t), kg = g.area * t * stuff[1] / 1e6, n = fits(g.w, g.h);
            part.querySelectorAll("[data-name]").forEach(function(e) { e.textContent = {box: ["가로", "세로", "높이"], channel: ["너비", "길이", "옆 높이"], angle: ["한 변", "길이", "다른 변"]}[kind][+e.getAttribute("data-name")]; });
            var one = [["재료 " + (kg < 1 ? Math.round(kg * 1000).toLocaleString() + "g" : kg.toFixed(1) + "kg"), kg * stuff[2] * 1.3], ["자르기 " + (g.cut / 1000).toFixed(1) + "미터", g.cut / 1000 * C.cut * (0.6 + t * 0.4)], ["접기 " + g.bend.length + "번", g.bend.length * C.bend]].map(function(r) { return [r[0], Math.round(r[1] * many / 100) * 100]; }), sum = one.reduce(function(v, r) { return v + r[1]; }, C.base);
            told.querySelector("b").textContent = n ? won(sum) : "한 장보다 큽니다"; told.querySelector("span").textContent = n ? many + "개를 만드는 어림값입니다. 한 개에 " + won(sum / many) + "꼴이고, 칠은 따로 셈합니다." : "철판 한 장은 " + C.sheet[0].toLocaleString() + " × " + C.sheet[1].toLocaleString() + "밀리입니다. 두 쪽으로 나눠 붙이는 길을 물어보세요.";
            rows.innerHTML = one.map(function(r) { return "<li>" + r[0] + "<b>" + won(r[1]) + "</b></li>"; }).join("") + "<li>기계에 거는 값 (한 번)<b>" + won(C.base) + "</b></li>"; part.querySelector(".fit").textContent = n ? "철판 한 장에서 " + n.toLocaleString() + "개가 나옵니다." : "";
            // 전개도: 바깥은 자르는 줄, 점선은 접는 줄
            var k = Math.min(760 / g.w, 330 / g.h), x0 = 480 - g.w * k / 2, y0 = 205 - g.h * k / 2, P = function(p) { return (x0 + p[0] * k).toFixed(1) + " " + (y0 + p[1] * k).toFixed(1); }; pic.innerHTML = ""; var put = function(tag, o, text) { var e = document.createElementNS(NS, tag); for (var a in o) e.setAttribute(a, o[a]); if (text !== undefined) e.textContent = text; pic.appendChild(e); };
            put("path", {"class": "cut", d: "M" + g.line.map(P).join("L") + "Z"}); g.bend.forEach(function(q) { put("path", {"class": "bend", d: "M" + P([q[0], q[1]]) + "L" + P([q[2], q[3]])}); });
            var by = y0 + g.h * k + 26, rx = x0 + g.w * k + 26; put("path", {"class": "size", d: "M" + x0.toFixed(1) + " " + by + "h" + (g.w * k).toFixed(1) + "M" + x0.toFixed(1) + " " + (by - 7) + "v14M" + (x0 + g.w * k).toFixed(1) + " " + (by - 7) + "v14M" + rx + " " + y0.toFixed(1) + "v" + (g.h * k).toFixed(1) + "M" + (rx - 7) + " " + y0.toFixed(1) + "h14M" + (rx - 7) + " " + (y0 + g.h * k).toFixed(1) + "h14"}); put("text", {x: 480, y: by + 30, "text-anchor": "middle"}, mm(g.w)); put("text", {x: rx + 14, y: 211}, mm(g.h));
            now = {g: g, name: [kind, size.join("x"), t + "t"].join("_")}; part.querySelector(".save").hidden = !n;
            var ask = part.querySelector(".send"); ask.href = ask.getAttribute("data-href") + "&" + ["fill[1]=" + encodeURIComponent({box: "상자", channel: "ㄷ자 덮개", angle: "ㄱ자 꺾쇠"}[kind] + " " + size.join("×") + "밀리"), "fill[2]=" + encodeURIComponent(stuff[0] + " " + t + "밀리, " + many + "개")].join("&");
        };
        function m2(v, a, b) { return Math.min(b, Math.max(a, v)); }
        // 기계가 읽는 도면(DXF R12, 밀리). CUT 은 자르는 줄, BEND 는 접는 줄
        part.querySelector(".save").addEventListener("click", function() {
            var g = now.g, o = ["0", "SECTION", "2", "TABLES", "0", "TABLE", "2", "LAYER", "70", "2", "0", "LAYER", "2", "CUT", "70", "0", "62", "7", "6", "CONTINUOUS", "0", "LAYER", "2", "BEND", "70", "0", "62", "1", "6", "CONTINUOUS", "0", "ENDTAB", "0", "ENDSEC", "0", "SECTION", "2", "ENTITIES"], line = function(layer, a, b, c, d) { o.push("0", "LINE", "8", layer, "10", a.toFixed(3), "20", (g.h - b).toFixed(3), "30", "0", "11", c.toFixed(3), "21", (g.h - d).toFixed(3), "31", "0"); };
            g.line.forEach(function(p, i) { var q = g.line[(i + 1) % g.line.length]; line("CUT", p[0], p[1], q[0], q[1]); }); g.bend.forEach(function(q) { line("BEND", q[0], q[1], q[2], q[3]); }); o.push("0", "ENDSEC", "0", "EOF");
            var a = document.createElement("a"); a.href = URL.createObjectURL(new Blob([o.join("\r\n") + "\r\n"], {type: "application/dxf"})); a.download = now.name + ".dxf"; document.body.appendChild(a); a.click(); a.remove(); setTimeout(function() { URL.revokeObjectURL(a.href); }, 4000);
        });
        form.addEventListener("input", draw); form.addEventListener("submit", function(e) { e.preventDefault(); }); draw();
    })();
})();
