// 남향 첫 화면: 흰 모형 동네에 오늘의 해가 뜨고 진다. 모양은 model.js, 해의 자리는 sun.js, 고르는 판과 카메라는 biz/tour.js, 3D 바탕은 biz/space.js
// 자리(at): 1 들고 갈 것 고르기, 2.2부터 나온 집마다 한 칸, 그다음(T)이 안이 보이는 집. T+0.35 재 보기, T+1.5 창에 다는 것, T+2.5 해가 진 동네
(function() {
    var box = document.querySelector(".s_tour"), today = siteSun(new Date());
    if (box) (function() {
        var m = siteMotion, mix = m.mix, ease = m.ease, clamp = m.clamp, along = siteTour.along, K = siteModel(box.querySelector("canvas")), n = box.querySelectorAll(".log").length;
        var font = function() { K.write(getComputedStyle(box.querySelector("h2")).fontFamily); }; if (K) { font(); if (document.fonts) document.fonts.ready.then(font); }
        var T = 2.2 + Math.max(n, 0.4), END = T + 2.5, at = K && K.at, times = K && K.times, move = K && K.move, spin = K && K.spin, h = K && K.hex, COLORS = K && ["#ffc83d", "#4b82ec", "#f2785c", "#46ab87"].map(h);

        // 동네: 한 칸이 14미터. [동서, 남북, 건물]. 나온 집 넷의 자리와 안이 보이는 집의 자리는 비워 둔다
        var SPOTS = [[-14, 14], [14, 14], [28, 0], [0, 0]], HOME = [0, 0.16, 28], STOPS = [[-14, 21], [14, 21], [28, 7], [0, 7]], FILL = ["low_1", "mid_0", "low_0", "mid_1"];
        var TOWN = [["tall_0", -2, -2], ["tall_1", -1, -2], ["tall_0", 0, -2], ["tall_0", 1, -2], ["tall_1", 2, -2], ["mid_1", -2, -1], ["mid_0", -1, -1], ["park", 0, -1], ["mid_1", 1, -1], ["mid_0", 2, -1], ["mid_0", -2, 0], ["low_1", -1, 0], ["low_0", 1, 0], ["low_0", -2, 1], ["low_2", 0, 1], ["low_1", 2, 1], ["low_1", -2, 2], ["park", -1, 2], ["low_2", 1, 2], ["low_0", 2, 2]];
        var seed = 11, rand = function() { seed = (seed * 16807) % 2147483647; return seed / 2147483647; }, TREES = [], CARS = [];
        [-28, -14, 0, 14, 28].forEach(function(x) { [-28, -14, 0, 14, 28].forEach(function(z) { if (x === HOME[0] && z === HOME[2]) return; [[-4.1, 4.1], [4.1, 4.1], [4.1, -4.1]].forEach(function(o, i) { if (rand() < 0.62) TREES.push([x + o[0], z + o[1], 0.62 + rand() * 0.42, rand() * 6]); }); }); });
        [[-1.6, 1.8], [1.6, 1.5], [-2.9, -0.4], [2.7, -0.2]].forEach(function(o) { TREES.push([o[0], -14 + o[1], 1.0 + rand() * 0.3, rand() * 6]); }); [[-6.3, 32.6, 1], [6.4, 33, 0.9], [-6.2, 25, 0.7]].forEach(function(o) { TREES.push([o[0], o[1], o[2], 1]); });
        [[-24, 8.6, 0], [10, 5.5, 0], [-9, -8.5, 0], [22.6, -12, 1], [-22.5, 18, 1], [8.5, -20, 1], [31, 19.6, 0], [-31, 22.4, 0]].forEach(function(o) { CARS.push(o); });

        // 집을 보러 걷는 길. 나온 집마다 섰다가 안이 보이는 집까지 간다
        var LEGS = [[[-37, 21], [-14, 21]], [[-14, 21], [14, 21]], [[14, 21], [21, 21], [21, 7], [28, 7]], [[28, 7], [0, 7]]], BACK = [[[-37, 21], [0, 21]], [[-14, 21], [0, 21]], [[14, 21], [0, 21]], [[28, 7], [21, 7], [21, 21], [0, 21]], [[0, 7], [-7, 7], [-7, 21], [0, 21]]];
        var road = [], marks = [], long = 0; LEGS.slice(0, n).concat([BACK[Math.min(4, n)]]).forEach(function(leg) { leg.forEach(function(p, i) { if (!road.length) road.push([p[0], p[1], 0]); else if (i) { var q = road[road.length - 1]; long += Math.hypot(p[0] - q[0], p[1] - q[1]); road.push([p[0], p[1], long]); } }); marks.push(long); });
        var walk = function(l) { l = clamp(l, 0, long); for (var i = 1; i < road.length - 1 && road[i][2] < l; i++); var p = road[i - 1], q = road[i], f = (l - p[2]) / Math.max(0.01, q[2] - p[2]); return [mix(p[0], q[0], f), mix(p[1], q[1], f), Math.atan2(-(q[1] - p[1]), q[0] - p[0])]; };
        var steps = [[1.1, 9]]; for (var i = 0; i < n; i++) steps.push([2.06 + i, marks[i]], [2.36 + i, marks[i]]); steps.push([T - 0.1, long]);

        // 오늘의 해: 스크롤한 자리의 시각
        var clock = [[0, today.rise + 1.1], [1, today.rise + 1.6], [T - 0.25, today.noon - 1.9], [T + 0.7, today.noon - 0.2], [T + 1.25, today.noon + 1.3], [T + 1.95, today.noon + 2.3], [END, today.set + 0.75]], DIR = function(o) { var c = Math.cos(o.alt); return [-Math.sin(o.az) * c, Math.sin(o.alt), Math.cos(o.az) * c]; };
        if (K) K.sunPath = function(t) { var d = DIR(today.at(mix(today.rise, today.set, t))); return [d[0] * 47, d[1] * 47, d[2] * 47]; };
        var face = function(el) { var v = siteSun.FACES[el.getAttribute("data-dir")]; return v === undefined ? 0 : -v; }, WALLS = [[2.05, 3.7, 2.24], [-2.8, 1.8, 2.14]];

        siteTour(box, K, {
            when: function() { return {tool: 1, check: T + 0.35, shade: T + 1.5}; },
            card: function(el, i) { var p = SPOTS[i % 4]; return {at: 2.2 + i, kind: +el.getAttribute("data-kind"), turn: face(el), spot: [p[0], 4.6, p[1]]}; },
            shots: function() {
                var list = [[0, 0.2, [0, 6.5, 3], 0.52, -0.42, [37, 22]], [1, 0.26, [0, 3, 6], 0.34, -0.48, [37, 25]]];
                for (var i = 0; i < n; i++) list.push([2.2 + i, 0.24, [SPOTS[i % 4][0], 3.4, SPOTS[i % 4][1] + 2.4], [0.12, -0.28, -0.62, -0.9][i % 4], [-0.45, -0.43, -0.45, -0.47][i % 4], [9.4, 7]]);
                return list.concat([[T + 0.35, 0.3, [0.2, 0.7, 28.4], -2.12, -0.76, [5.9, 4.1]], [T + 1.5, 0.42, [0.9, 0.7, 28.5], -2.3, -0.66, [5.0, 3.5]], [END, 0, [2, 2, 4], -1.72, -0.4, [34, 19]]]);
            },
            phone: function(q) { return [q[0], q[1], q[2], q[3], q[4], [q[5][0] * 0.78, q[5][1]]]; },
            first: ["board", "block", "table", "tall_0", "tall_1", "low_0", "low_1", "low_2", "mid_0", "mid_1", "tree", "kind_0", "kind_1", "kind_2", "kind_3"],
            meter: function(t) { if (t.at < 0.62) return null; var v = along(clock, t.at), a = today.at(v).alt * 57.2958; return [siteSun.clock(Math.round(v * 6) / 6), a > 0 ? "해 높이 " + Math.round(a) + "도" : "해가 졌습니다"]; },
            deep: function(t) { return t.dark || t.at > END - 0.2; },
            frame: function(t) {
                var a = t.at, parts = [], puffs = [], tool = t.look("tool"), check = t.look("check"), shade = t.look("shade"), dark = t.dark, add = function(g, x, o) { parts.push([g, x, o]); };
                var o = today.at(along(clock, a)), up = clamp((o.alt + 0.01) / 0.09, 0, 1), warm = clamp(o.alt / 0.42, 0, 1), night = 1 - clamp((o.alt + 0.1) / 0.17, 0, 1), inside = ease(a, T - 0.5, T - 0.14) * (1 - ease(a, END - 0.42, END - 0.12)), near = a > T - 0.4 && a < END - 0.3;

                // 받침과 길, 흰 집들
                var card = dark ? [0.9, 0.92, 1] : null; add("table", move(0, -1.9, 0), {tint: dark ? h("#1a2033") : mixc(h("#eeece6"), h("#5c6494"), night)}); add("board", null, {tint: card});
                for (var x = -2; x < 3; x++) for (var z = -2; z < 3; z++) add("block", move(x * 14, 0, z * 14), {tint: card});
                TOWN.forEach(function(b, i) { add(b[0], at(b[1] * 14, 0, b[2] * 14, 0), {tint: card}); });
                SPOTS.forEach(function(p, i) { var c = t.cards[i]; if (c) { var on = ease(a, 2.2 + i - 0.75, 2.2 + i - 0.35); add("kind_" + c.kind, at(p[0], 0, p[1], c.turn), {tint: K.mix(K.mix(card || [1, 1, 1], COLORS[c.kind], 0.82), COLORS[c.kind].map(function(v) { return v * 1.12; }), on)}); } else add(FILL[i], move(p[0], 0, p[1]), {tint: card}); });
                TREES.forEach(function(p, i) { add("tree", at(p[0], 0.16, p[1], p[3], p[2]), {tint: h(i % 3 ? "#d3e2c9" : "#c1d6b8")}); }); CARS.forEach(function(p) { add("car", at(p[0], 0, p[1], p[2] ? Math.PI / 2 : 0), {tint: card}); });

                // 길에 놓인 점선과 사람 둘, 강아지
                var gone = along(steps, a), here = walk(gone), draw = ease(a, 0.6, 1.3) * long; if (draw > 0.5 && a < END - 0.15) for (var i = 1; i < road.length; i++) { var p = road[i - 1], q = road[i], l = Math.min(q[2], draw) - p[2]; if (l <= 0) break; add("dash", times(at(p[0], 0.05, p[1], Math.atan2(-(q[1] - p[1]), q[0] - p[0])), K.size(l, 1, 0.2)), {tint: h(dark ? "#7fa9ff" : "#2f6be0"), noshade: 1}); }
                if (a < T + 0.1) [["agent", 0, 0.45, 0], ["guest", 1.1, -0.4, 1.6], ["dog", 2.3, 0.1, 0.4]].forEach(function(w) { var s = walk(gone - w[1]), stride = Math.sin(gone * 3 + w[3]) * 0.06, c = Math.cos(s[2]), d = Math.sin(s[2]); add(w[0], at(s[0] + d * w[2], 0.02 + Math.abs(stride), s[1] + c * w[2], s[2] + (w[0] === "dog" ? 0.2 * Math.sin(t.time) * t.live : 0), 1.35)); });

                // 들고 가는 것: 해 나침반은 해의 길과 방위, 레이저 줄자는 앞집까지의 거리, 밝기계는 볕과 그늘
                var held = ease(a, 0.5, 0.85) * tool.pop, wide = held * (1 - ease(a, 1.45, 1.8)), stop = 0; t.cards.forEach(function(c, i) { stop = Math.max(stop, (1 - ease(Math.abs(a - c.at), 0.3, 0.6)) * tool.pop); });
                if (tool.was === "compass") {
                    if (wide > 0.01) { add("ring", times(move(0, -1.86, 0), K.size(mix(0.8, 1, wide), 1, mix(0.8, 1, wide))), {noshade: 1, tint: dark ? [0.62, 0.7, 0.9] : null}); add("arc", times(move(0, -1.9 - (1 - wide) * 30, 0), K.size(1, 1, 1)), {noshade: 1}); if (o.alt > 0) { var q = DIR(o); puffs.push([[q[0] * 47, q[1] * 47 - 2.6, q[2] * 47], [2.6, 5.2], 1, wide, [1, 0.72, 0.2], 1], [[q[0] * 47, q[1] * 47 - 5.5, q[2] * 47], [5.5, 11], 1, wide * 0.5, [1, 0.7, 0.3], 1]); } }
                    t.cards.forEach(function(c, i) { var v = 1 - ease(Math.abs(a - c.at), 0.35, 0.6); if (v < 0.02) return; var p = STOPS[i], s = v * tool.pop; add("rose", at(p[0] - 5.2, 0.05, p[1] - 0.1, 0, s), {noshade: 1}); add("needle", times(at(p[0] - 5.2, 0.06, p[1] - 0.1, 0.05 * Math.sin(t.time * 1.7) * t.live, s), spin([1, 0, 0], -Math.PI / 2))); });
                }
                if (tool.was === "laser" && a < T) t.cards.forEach(function(c, i) { var v = Math.max(wide, 1 - ease(Math.abs(a - c.at), 0.35, 0.6)) * tool.pop; if (v < 0.02) return; var p = SPOTS[i], l = 7.6 * v; add("beam", times(at(p[0] + 2.2, 1.5, p[1] + 3.1, 0), K.size(1, 1, l)), {noshade: 1}); add("meter_" + (i % 3 + 1), at(p[0] + 2.2, 2.7, p[1] + 3.1 + l * 0.62, -t.cam.yaw * 0.8, v)); });

                // 안이 보이는 집: 볕은 지붕이 있는 것처럼 창으로만 든다
                var lift = inside * 10, H = move(HOME[0], HOME[1], HOME[2]); add("home", H);
                if (near) { add("home_in", H); add("pane", H, {noshade: 1}); add("plant", times(H, at(3.8, 0, 2.55, 0, 1.15))); add("lamp", times(H, move(-0.75, 0, 2.86)), {tint: null}); }
                if (inside > 0.02) ["lid", "lid_wall", "lid_in"].forEach(function(g) { add(g, H, {ghost: 1}); });
                if (inside < 0.98) { var s = 1 - inside; add("lid", times(H, move(0, lift, 0)), {tint: card, noshade: inside > 0.02}); add("lid_wall", times(H, times(move(0, 0, 0), K.size(1, Math.max(0.01, s), 1))), {tint: card, noshade: inside > 0.02}); }

                // 재 보는 것: 열화상, 수압, 층간 소음
                var did = ease(a, T - 0.02, T + 0.16) * (1 - ease(a, T + 0.72, T + 0.88)) * check.pop, prop = {heat: [2.5, 0.5, 0.06], water: [-0.32, -1.5, 1.57], hush: [1.5, 0.5, 0.5]}[check.was];
                if (did > 0.01 && prop) { add("do_" + check.was, times(H, at(prop[0], 0, prop[1], prop[2], did * 1.25))); if (check.was === "water") { add("water", times(H, K.size(1, Math.max(0.02, did), 1))); if (did > 0.7) [[-0.88, 0.9, -1.5], [-3.75, 0.5, -1.75]].forEach(function(p, i) { puffs.push([[HOME[0] + p[0], HOME[1] + p[1], HOME[2] + p[2]], [0.12, 0.3], i * 3, 0.6, [0.6, 0.85, 1], 0]); }); } }

                // 창에 다는 것: 천은 양옆에서 펼쳐지고, 블라인드는 위에서 내려온다
                var hung = ease(a, T + 1.14, T + 1.36) * shade.pop * (1 - ease(a, END - 0.4, END - 0.2)), cloth = {linen: 1, blind: 2, dark: 3}[shade.was] || 0;
                if (near && cloth && ease(a, T + 1.06, T + 1.16) > 0.02) WALLS.forEach(function(w) {
                    var W = w[1] + 0.24, top = w[2] + 0.02, z = 3.02, tall = w[0] > 0 ? 2.2 : 1.55;
                    if (cloth === 2) add("blind", times(H, times(move(w[0] - w[1] / 2 - 0.02, top - 0.02, z + 0.02), K.size(w[1] + 0.04, Math.max(0.06, hung) * (tall - 0.05), 1))), {noshade: 1});
                    else { add("rod", times(H, times(move(w[0] - W / 2 - 0.05, top + 0.02, z), K.size(W + 0.1, 1, 1)))); [-1, 1].forEach(function(k) { add(shade.was, times(H, times(move(w[0] + k * W / 2, top, z), K.size(-k * W * mix(0.1, 0.5, hung), tall, 1))), {noshade: 1}); }); }
                });

                // 빛
                var gold = [2.0, 1.16, 0.62], white = [1.58, 1.46, 1.24], sunC = K.mix(gold, white, warm).map(function(v) { return v * up * (inside > 0.5 ? 1.12 : 1); }), day = K.mix([0.74, 0.74, 0.88], [0.64, 0.68, 0.76], warm), noct = [0.17, 0.21, 0.42];
                if (dark) day = day.map(function(v, k) { return v * [0.5, 0.56, 0.78][k]; });
                var top = dark ? h("#1b2440") : K.mix(h("#bcd3ee"), h("#a9cdf0"), warm), low = dark ? h("#1a2033") : K.mix(h("#fff0df"), h("#f1f5f8"), warm), dusk = clamp(1 - Math.abs(o.alt) / 0.16, 0, 1);
                top = K.mix(top, h("#222e66"), night * 0.94); low = K.mix(low, h(dark ? "#8a5270" : "#f59d84"), Math.max(night * 0.94, dusk * 0.6));
                var amb = K.mix(day, noct, night * 0.9), s = {parts: parts, puffs: puffs, sun: DIR({alt: Math.max(o.alt, 0.035), az: o.az}), sunC: sunC, amb: amb, low: K.mix([0.46, 0.43, 0.4].map(function(v) { return v * (dark ? 0.55 : 1); }), [0.08, 0.09, 0.17], night * 0.9), skyA: top, skyB: low, lampC: [1, 0.7, 0.36], fog: 0.0018, roof: inside, home: HOME, night: clamp(night * 1.1 + (dark ? 0.35 : 0) * (1 - warm), 0, 1), lamps: 0.62};
                s.heat = check.was === "heat" ? did : 0; s.hush = check.was === "hush" ? did : 0; s.lux = tool.was === "lux" ? Math.max(wide, stop) : 0; s.drop = cloth ? hung : 0; s.cloth = cloth;
                if (near) { s.wide = mix(16, 9, inside); s.bulbs = [[HOME[0] - 0.75, HOME[1] + 1.4, HOME[2] + 2.75, 0.9 * ease(a, T + 1.95, END - 0.25)]]; }
                return s;
            }
        });
        function mixc(p, q, v) { return K.mix(p, q, v); }
    })();

    // 볕이 몇 시간 드나: 방향, 층, 앞 건물, 날을 바꾸면 옆에서 본 그림과 하루의 띠가 바뀐다
    var part = document.querySelector(".ry_sun");
    if (part) (function() {
        var form = part.querySelector("form"), pic = part.querySelector("svg"), told = part.querySelector(".told"), band = part.querySelector(".day"), hand = form.elements.when, DAYS = {today: new Date(), winter: new Date(2026, 11, 22), spring: new Date(2026, 2, 21), summer: new Date(2026, 5, 21)}, FLOOR = 2.8;
        var get = function(name) { return pic.querySelector("." + name); }, val = function(name) { var e = form.elements[name]; return e.length && !e.tagName ? [].filter.call(e, function(x) { return x.checked; })[0].value : e.value; };
        var words = function(h) { var m = Math.round(h * 60 / 10) * 10, H = Math.floor(m / 60); m -= H * 60; return (H ? H + "시간" : "") + (m ? (H ? " " : "") + m + "분" : "") || "10분"; };
        var draw = function() {
            var day = siteSun(DAYS[val("day")]), face = siteSun.FACES[val("dir")], floor = +val("floor"), front = +val("front"), far = +val("far"), up = (floor - 1) * FLOOR + 2.3, o = {up: up, high: front * FLOOR, far: far}, list = siteSun.hours(day, face, o), sum = list.reduce(function(s, v) { return s + v[1] - v[0]; }, 0);
            var at = clampTo(+hand.value, day.rise, day.set), sun = day.at(at), rise = siteSun.enters(sun, face, o), side = Math.cos(sun.az - face), lean = Math.atan2(Math.tan(sun.alt), side);
            hand.min = (Math.ceil(day.rise * 6) / 6).toFixed(3); hand.max = (Math.floor(day.set * 6) / 6).toFixed(3);
            told.querySelector("b").textContent = sum < 0.1 ? "볕이 들지 않습니다" : "볕이 " + words(sum) + " 듭니다"; told.querySelector("span").textContent = sum < 0.1 ? "앞 건물이 막거나 해가 등집니다. 밝은 벽지와 조명을 먼저 보세요." : list.map(function(v) { return siteSun.clock(Math.round(v[0] * 6) / 6) + "부터 " + siteSun.clock(Math.round(v[1] * 6) / 6); }).join(", ") + "까지입니다.";
            [["floor", floor + "층"], ["front", front ? front + "층" : "없음"], ["far", far + "미터"], ["when", siteSun.clock(Math.round(at * 6) / 6)]].forEach(function(v) { part.querySelector("[data-for=" + v[0] + "]").textContent = v[1]; });
            band.innerHTML = list.map(function(v) { return "<i style=\"left:" + ((v[0] - 4.5) / 16 * 100).toFixed(2) + "%;width:" + ((v[1] - v[0]) / 16 * 100).toFixed(2) + "%\"></i>"; }).join("") + "<b style=\"left:" + ((at - 4.5) / 16 * 100).toFixed(2) + "%\"></b>";

            // 옆에서 본 그림. 우리 집의 창은 오른쪽 건물의 왼쪽 벽에 있다
            var tall = Math.max(o.high, floor * FLOOR + FLOOR * 1.6, 14), G = 330, X = 640, S = Math.min(276 / tall, (X - 8) / (far + 9), 30), box = function(name, x, w, high) { var e = get(name); e.setAttribute("x", x); e.setAttribute("width", Math.max(0, w)); e.setAttribute("y", G - high * S); e.setAttribute("height", Math.max(0, high * S)); };
            var ours = Math.max(floor + 1, 3) * FLOOR + 0.35, wide = 9 * S, wx = X, wy = G - up * S, base = G - ((floor - 1) * FLOOR + 0.1) * S, sill = G - ((floor - 1) * FLOOR + 0.3) * S; box("ours", X, wide, ours); box("front", X - far * S - 9 * S, 9 * S, o.high); box("room", X, wide, 0); get("room").setAttribute("y", G - (floor * FLOOR - 0.25) * S); get("room").setAttribute("height", (FLOOR - 0.35) * S); get("room").setAttribute("width", 5.4 * S);
            get("glass").setAttribute("d", "M" + X + " " + wy + "V" + sill); var lines = "", f; for (f = 1; f * FLOOR < ours - 0.5; f++) lines += "M" + X + " " + (G - f * FLOOR * S) + "h" + wide; for (f = 1; f < front; f++) lines += "M" + (X - far * S - 9 * S) + " " + (G - f * FLOOR * S) + "h" + 9 * S; get("floors").setAttribute("d", lines);
            // 해와 볕. 해가 창 뒤에 있으면(등진 때) 오른쪽에 그린다
            var R = 520, cx = X - Math.cos(lean) * R, cy = wy - Math.sin(lean) * R, k = Math.min(1, (cy < 40 ? (wy - 40) / Math.max(1, wy - cy) : 1), Math.abs(cx - X) > X - 46 && cx < X ? (X - 46) / (X - cx) : 1, cx > X ? (954 - X) / Math.max(1, cx - X) : 1); cx = X + (cx - X) * k; cy = wy + (cy - wy) * k; get("sun").setAttribute("transform", "translate(" + cx.toFixed(1) + " " + cy.toFixed(1) + ")");
            var beam = "", ray = ""; if (rise > 0) { var tan = Math.tan(rise), deep = function(y) { return Math.min(5.4 * S, (base - y) / tan); }, x1 = deep(wy), x0 = deep(sill), y1 = wy + x1 * tan, y0 = sill + x0 * tan; beam = "M" + X + " " + wy + "L" + (X + x1) + " " + y1 + (y1 < base - 0.5 ? "V" + Math.min(base, y0) : "") + "L" + (X + x0) + " " + y0 + "L" + X + " " + sill + "Z"; ray = "M" + cx + " " + cy + "L" + X + " " + (wy + sill) / 2; }
            else if (side > 0.03 && o.high) { var hx = X - far * S, hy = G - o.high * S; ray = "M" + cx + " " + cy + "L" + hx + " " + Math.max(hy + 6, cy + (hx - cx) / Math.max(1, X - cx) * (wy - cy)); }
            get("beam").setAttribute("d", beam); get("ray").setAttribute("d", ray); pic.classList.toggle("is_lit", rise > 0); part.querySelector(".now").textContent = rise > 0 ? "지금 볕이 방 안으로 " + Math.min(5.4, (up - (floor - 1) * FLOOR - 0.1) / Math.tan(rise)).toFixed(1) + "미터 들어옵니다" : side <= 0.03 ? "해가 집 뒤에 있습니다" : "앞 건물에 가렸습니다";
        };
        var clampTo = function(v, a, b) { return Math.min(b, Math.max(a, v)); };
        part.addEventListener("input", draw); form.addEventListener("submit", function(e) { e.preventDefault(); }); draw();
    })();

    // 나온 집: 집마다 볕이 드는 때를 띠로 그리고, 분류와 한 달 값으로 고른다. 앞 건물은 세 층, 15미터로 셈한다
    var list = document.querySelector(".ry_list");
    if (list) (function() {
        var rows = [].slice.call(list.querySelectorAll("li[data-dir]")), rent = list.querySelector("input[type=range]"), none = list.querySelector(".none"), kind = "";
        rows.forEach(function(li) { var face = siteSun.FACES[li.getAttribute("data-dir")], bar = li.querySelector(".day"); if (face === undefined || !bar) return; var h = siteSun.hours(today, face, {up: (+li.getAttribute("data-floor") - 1) * 2.8 + 2.3, high: 8.4, far: 15}), sum = h.reduce(function(s, v) { return s + v[1] - v[0]; }, 0); bar.innerHTML = h.map(function(v) { return "<i style=\"left:" + ((v[0] - 4.5) / 16 * 100).toFixed(2) + "%;width:" + ((v[1] - v[0]) / 16 * 100).toFixed(2) + "%\"></i>"; }).join(""); li.querySelector(".hours").textContent = sum < 0.1 ? "오늘은 볕이 들지 않습니다" : "오늘 볕 " + (Math.round(sum * 2) / 2) + "시간"; });
        var sift = function() { var top = +rent.value, max = top >= +rent.max, left = 0; list.querySelector("output").textContent = max ? "상관없음" : top + "만 원까지"; rows.forEach(function(li) { var on = (!kind || li.getAttribute("data-kind") === kind) && (max || +li.getAttribute("data-rent") <= top); li.hidden = !on; if (on) left++; }); none.hidden = left > 0; };
        rent.addEventListener("input", sift); list.querySelectorAll("[data-kind-of]").forEach(function(b) { b.addEventListener("click", function() { kind = b.getAttribute("data-kind-of"); list.querySelectorAll("[data-kind-of]").forEach(function(x) { x.setAttribute("aria-pressed", x === b); }); sift(); }); }); sift();
    })();
})();
