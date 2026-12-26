// 차곡 첫 화면: 아침 여덟 시의 옛집에서 저녁 여섯 시의 새집까지. 모양은 town.js, 고르는 판과 카메라는 biz/tour.js, 3D 바탕은 biz/space.js
// 자리(at): 1 트럭 고르기, 1.8~2.7 싸기(2.2 상자 고르기), 2.8~3.8 사다리로 내리기, 4.2부터 달리기, 4.9부터 글마다 한 칸, 마지막 글 다음이 새집
(function() {
    var box = document.querySelector(".s_tour");
    if (box) (function() {
        var m = siteMotion, mix = m.mix, ease = m.ease, clamp = m.clamp, along = siteTour.along, K = siteTown(box.querySelector("canvas")), n = box.querySelectorAll(".log").length;
        if (K) { K.write(getComputedStyle(box.querySelector("h2")).fontFamily); if (document.fonts) document.fonts.ready.then(function() { K.write(getComputedStyle(box.querySelector("h2")).fontFamily); }); }
        var T = 4.9 + Math.max(n, 0.4), STEP = 17, FIRST = 40, NEW = FIRST + STEP * Math.max(n, 0.4) - 2, RIVER = 25.5, TAIL = 5.4, LANE = 4, FLOOR = 5.63;
        var at = K && K.at, times = K && K.times, move = K && K.move, spin = K && K.spin, h = K && K.hex, G = K ? K.GOODS : {};

        // 살림: 이름, 옛집의 자리 [x, z, 돌린 각], 새집의 자리, 몇 톤부터 있는지(0 원룸, 1 투룸, 2 아파트)
        var LIST = [
            ["bed", [-2.9, -3.5, 0], [-2.9, -3.5, 0], 0], ["desk", [0.1, -4.3, 0], [2.7, -4.3, 0], 0], ["fridge", [3.6, -4.2, 0], [3.7, -1.5, -1.57], 0], ["shelf", [-0.95, -0.9, 1.57], [0.65, -4.5, 0], 0],
            ["books", [-0.55, -2.5, 0.4], [1.5, -2.4, 0.3], 0], ["dish", [2.6, -4.2, 0], [2.2, -1.2, 0], 0], ["cloth", [-3.6, -1.6, 0.3], [-3.6, -1.5, 0], 0], ["quilt", [-2.3, -1.4, -0.2], [-2.7, -1.6, 0], 0],
            ["sofa", [1.2, -2.9, 0], [-0.7, -3.0, 0], 1], ["washer", [3.65, -2.9, -1.57], [3.75, -2.7, -1.57], 1], ["table", [2.5, -1.4, 0], [2.4, -1.25, 0], 1], ["plant", [1.6, -4.3, 0], [-1.6, -4.3, 0], 1], ["books", [0.5, -1.2, -0.5], [1.4, -3.2, -0.3], 1],
            ["wardrobe", [-1.5, -4.4, 0], [-3.86, -0.9, 1.57], 2], ["tv", [0.9, -0.7, 3.14], [-0.8, -0.75, 3.14], 2], ["lamp", [-3.9, -2.3, 0], [0.55, -3.2, 0], 2], ["dish", [3.7, -0.9, 0.3], [2.75, -1.35, 0], 2], ["cloth", [-0.4, -3.5, 0], [-3.0, -0.6, 0.2], 2]
        ].map(function(o, i) { return {g: o[0] === "lamp" ? "lamp_s" : o[0], size: G[o[0]], a: o[1], b: o[2], min: o[3], tag: ["books", "dish", "cloth", "quilt"].indexOf(o[0]), no: i}; });
        var RANK = {one: 0, two: 1, apt: 2}, plans = {};
        // 짐칸에 싣는 자리: 큰 것부터 안쪽에, 낮은 데부터 채운다
        var load = function(kind) {
            if (plans[kind]) return plans[kind];
            var L = K.TRUCK[kind] - 0.24, W = 2.0, H = 2.16, put = [], out = {};
            LIST.filter(function(o) { return o.min <= RANK[kind]; }).sort(function(p, q) { return q.size[0] * q.size[1] * q.size[2] - p.size[0] * p.size[1] * p.size[2]; }).forEach(function(o) {
                var best = null, xs = [0].concat(put.map(function(p) { return p.x + p.w; })), zs = [0].concat(put.map(function(p) { return p.z + p.d; }));
                [0, 1].forEach(function(r) {
                    var w = o.size[r ? 2 : 0] + 0.04, d = o.size[r ? 0 : 2] + 0.04; if (d > W) return;
                    xs.forEach(function(x) { zs.concat([W - d]).forEach(function(z) {
                        if (x + w > L + 0.001 || z + d > W + 0.001 || z < 0) return; var y = 0;
                        put.forEach(function(p) { if (x < p.x + p.w - 0.01 && x + w > p.x + 0.01 && z < p.z + p.d - 0.01 && z + d > p.z + 0.01) y = Math.max(y, p.y + p.h); }); if (y + o.size[1] > H) return;
                        var cost = (x + w) * 1.0 + y * 0.8 + z * 0.02; if (!best || cost < best.cost) best = {x: x, y: y, z: z, w: w, d: d, h: o.size[1] + 0.01, r: r, cost: cost};
                    }); });
                });
                if (!best) best = {x: L - 0.7, y: H - o.size[1], z: 0.7, w: 0.6, d: 0.6, h: o.size[1], r: 0}; put.push(best); out[o.no] = [-0.14 - best.x - best.w / 2, 1.06 + best.y, best.z + best.d / 2 - 1, best.r ? 1.5708 : 0];
            });
            return plans[kind] = out;
        };
        var BASE = [2.2, 1.3, 6.5], TOP = [3.1, 5.98, 0.1], REACH = K && [TOP[0] - BASE[0], TOP[1] - BASE[1], TOP[2] - BASE[2]], FLATD = K && K.norm([REACH[0], 0, REACH[2]]), PHI = K && Math.atan2(REACH[1], Math.hypot(REACH[0], REACH[2])), LONG = K && Math.hypot(REACH[0], REACH[1], REACH[2]);
        // d 를 x축으로 삼는 표
        var basis = function(o, d) { var z = K.norm([-d[2], 0, d[0]]), y = [z[1] * d[2] - z[2] * d[1], z[2] * d[0] - z[0] * d[2], z[0] * d[1] - z[1] * d[0]]; return [d[0], d[1], d[2], 0, y[0], y[1], y[2], 0, z[0], z[1], z[2], 0, o[0], o[1], o[2], 1]; };
        var pop = function(t) { t = clamp(t, 0, 1); return t === 1 ? 1 : 1 - Math.pow(1 - t, 3) * Math.cos(t * 5.2); }; // 살짝 넘쳤다가 돌아온다

        var near1 = null; // 트럭을 고르는 자리. 긴 트럭이면 물러나서 본다
        siteTour(box, K, {
            stay: 0.38,
            when: function() { return {size: 1, wrap: 2.2, after: T + 1.35}; },
            card: function(el, i) { return {at: 4.9 + i, kind: +el.getAttribute("data-kind"), spot: [FIRST + STEP * i + 2.6, 4.2, -0.8]}; },
            shots: function(n) {
                var list = [[0, 0.2, [3.8, 4.9, 0.6], -0.44, -0.24, [8.6, 6.1]], [1, 0.24, [6.4, 1.9, 2.4], -0.62, -0.22, [5.6, 2.6]], [2.24, 0.44, [0, 6.6, -2.2], -0.24, -0.46, [4.9, 2.3]], [3.36, 0.24, [4.4, 4.0, 2.4], -0.5, -0.32, [8.2, 5]], [4.0, 0.05, [10, 2.6, 2.4], -0.74, -0.18, [6.2, 3.4]], [4.45, 0, [RIVER + 2, 2.4, 3], -0.4, -0.2, [8.4, 4.6]]];
                for (var i = 0; i < n; i++) list.push([4.9 + i - 0.12, 0.24, [FIRST + STEP * i + 0.9, 3.0, 0.6], -0.34, -0.2, [7.6, 4.2]]);
                near1 = list[1];
                return list.concat([[T + 0.4, 0.28, [NEW + 4.4, 4.0, 2.4], -0.5, -0.32, [8.2, 5]], [T + 1.36, 0.4, [NEW, 6.6, -2.2], -0.24, -0.44, [4.9, 2.3]], [T + 2.12, 0, [NEW + 1, 5.4, 0], -0.5, -0.16, [8, 5.6]]]);
            },
            phone: function(q) { return [q[0], q[1], q[2], q[3], q[4], [q[5][0] * 0.76, q[5][1]]]; },
            first: ["old", "old_roof", "cab", "land", "road", "tree", "lifter", "ladder", "wheel"],
            meter: function(t) {
                if (t.at < 0.62) return null;
                var v = Math.round(along([[0.6, 8], [1.7, 8.5], [2.7, 9.8], [3.9, 11.3], [T - 0.2, 12.7], [T + 0.9, 14.6], [T + 2, 18]], t.at) * 6) / 6, H = Math.floor(v + 0.001), M = Math.round((v - H) * 60);
                return [(H < 12 ? "오전 " : "오후 ") + (H > 12 ? H - 12 : H) + ":" + (M < 10 ? "0" : "") + M, t.at < 1.62 ? "트럭이 왔습니다" : t.at < 2.75 ? "싸는 중" : t.at < 3.9 ? "사다리로 내리는 중" : t.at < T - 0.3 ? "가는 중" : t.at < T + 0.9 ? "올리는 중" : t.at < T + 1.9 ? "푸는 중" : "다 풀었습니다"];
            },
            deep: function(t) { return t.dark; },
            frame: function(t) {
                var a = t.at, parts = [], size = t.look("size"), wrap = t.look("wrap"), after = t.look("after"), kind = size.was || "two", L = K.TRUCK[kind], end = ease(a, T + 1.3, T + 2.1), noon = ease(a, 2.5, T - 1), dark = t.dark;
                var add = function(g, x, o) { parts.push([g, x, o]); }, near = function(x, r) { return Math.abs(x - t.cam.look[0]) < (r || 34); };

                // 트럭이 있는 자리. 짐칸의 앞이 기준이다
                var road = [[3.95, TAIL + L], [4.45, RIVER + 2]]; for (var i = 0; i < n; i++) road.push([4.78 + i, FIRST + STEP * i + 1.3], [5.05 + i, FIRST + STEP * i + 1.3]); road.push([T - 0.1, NEW + TAIL + L]);
                var x = along(road, a), run = a > 3.95 && a < T - 0.1 ? 1 : 0, bump = run ? Math.sin(x * 1.7) * 0.012 : 0, grow = mix(0.86, 1, size.pop), truck = move(x, bump, LANE);
                if (near1) { var more = mix(K.TRUCK[size.old || "two"], K.TRUCK[size.now || "two"], size.e) - K.TRUCK.two; near1[2][0] = 6.4 + more * 0.55; near1[5][0] = 5.6 + Math.max(0, more) * 1.15; }
                if (a < 3.9) truck = times(truck, K.size(grow, grow, grow));

                // 땅과 길, 강
                var grass = dark ? h("#3d5a66") : h("#a9d99a"), cx = Math.round(t.cam.look[0] / 8) * 8;
                add("land", times(move(-120, 0, -140), K.size(RIVER - 7 + 120, 1, 220)), {tint: grass}); add("land", times(move(RIVER + 7, 0, -140), K.size(260, 1, 220)), {tint: grass});
                add("road", times(move(-120, 0.02, 2.1), K.size(RIVER - 7 + 120, 1, 6.2)), {tint: dark ? [0.5, 0.52, 0.7] : null}); add("road", times(move(RIVER + 7, 0.02, 2.1), K.size(260, 1, 6.2)), {tint: dark ? [0.5, 0.52, 0.7] : null});
                add("land", times(move(-120, 0.03, 0.2), K.size(RIVER - 7 + 120, 1, 1.9)), {tint: dark ? h("#6a7590") : h("#f3e9da")}); add("land", times(move(RIVER + 7, 0.03, 0.2), K.size(260, 1, 1.9)), {tint: dark ? h("#6a7590") : h("#f3e9da")});
                if (near(RIVER, 50)) { add("river", times(move(RIVER - 8, -1.3, -140), K.size(16, 1, 220)), {tint: dark ? [0.4, 0.5, 0.8] : null}); add("bridge", move(RIVER, 0.02, 0)); add("road", times(move(RIVER - 7.2, 0.03, 2.3), K.size(14.4, 1, 5.8)), {tint: dark ? [0.5, 0.52, 0.7] : null}); }
                for (i = -7; i < 9; i++) add("line", times(move(cx + i * 4, 0.05, 5.85), K.size(1.7, 1, 0.13)));

                // 나무와 가로등, 먼 산
                for (i = -4; i < 5; i++) {
                    var q = Math.round(t.cam.look[0] / 11) + i, tx = q * 11 + 5.5; if (Math.abs(tx - RIVER) < 8.5) continue;
                    if (q % 2) { if (tx > 9 && Math.abs(tx - NEW) > 6) add("tree", at(tx + 1.2, 0, 1.0, q, 0.9)); } else add("lamp", move(tx + 0.4, 0, 0.9));
                    add("tree", at(tx + 3 * Math.sin(q * 7), 0, -11 - 3 * Math.abs(Math.sin(q * 3)), q * 2, 1.7)); add("bush", at(tx - 2, 0, 9.2 + Math.sin(q) * 0.4, q)); add("bush", at(tx + 3.4, 0, 9.4, q * 3, 0.8));
                    var far = Math.round(t.cam.look[0] * 0.5 / 22) + i, fx = far * 22 + t.cam.look[0] * 0.5; add("hill", times(move(fx, -2, -62 - 8 * Math.abs(Math.sin(far * 5))), K.size(22, 11 + 5 * Math.sin(far * 3), 14)), {tint: dark ? h("#33486a") : h(far % 2 ? "#a8dcc0" : "#bfe6cc"), noshade: 1});
                    fx = far * 22 + 8 + t.cam.look[0] * 0.5; add("tower", at(fx, 0, -40 - 6 * Math.abs(Math.sin(far * 9)), 0.3 * Math.sin(far * 4)), {tint: dark ? h("#5a6a94") : h(["#ffe6cf", "#dfeaff", "#ffdfe4", "#e2f5ea"][((far % 4) + 4) % 4]), noshade: 1});
                }

                // 집 둘과 길가의 집
                var up = ease(a, 0.36, 1.5), down = ease(a, T + 1.72, T + 2.05), last = ease(a, 3.7, 4.0), wall = FLOOR + 2.47;
                if (near(0, 44)) { add("old", null); add("old_roof", move(0, wall + up * (1 - last) * 15, 0)); }
                if (near(NEW, 52)) { add("new", move(NEW, 0, 0)); add("pane", move(NEW, 0, 0)); if (down > 0.001) add("new_roof", move(NEW, wall + (1 - down) * 15, 0)); }
                t.cards.forEach(function(c, i) { var hx = FIRST + STEP * i + 2.6; if (near(hx, 42)) add("home_" + c.kind, move(hx, 0, -0.2)); });

                // 사다리차 둘
                [[0, ease(a, 1.6, 2.1) * (1 - ease(a, 3.72, 3.98))], [NEW, ease(a, T - 0.05, T + 0.25) * (1 - ease(a, T + 1.2, T + 1.5))]].forEach(function(o) {
                    if (!near(o[0], 44)) return;
                    var f = mix(Math.PI - 0.05, PHI, o[1]), d = [FLATD[0] * Math.cos(f), Math.sin(f), FLATD[2] * Math.cos(f)], b0 = [o[0] + BASE[0], BASE[1], BASE[2]];
                    add("lifter", move(o[0] + BASE[0], 0, BASE[2] - 1.3)); add("ladder", times(basis(b0, d), K.size(mix(0.42, LONG / 8 + 0.03, ease(o[1], 0.4, 1)), 1, 1)));
                });

                // 트럭
                add("cab", truck); add("cargo_" + kind, truck);
                [0.98, -L + 0.72].concat(L > 5 ? [-L + 1.66] : []).forEach(function(wx) { // 바퀴
                    [-0.92, 0.92].forEach(function(z) { add("wheel", times(truck, times(move(wx, 0.44, z), times(z < 0 ? spin([0, 1, 0], Math.PI) : move(0, 0, 0), spin([0, 0, 1], (z < 0 ? 1 : -1) * (x - TAIL) / 0.44))))); }); });
                var open = Math.max(ease(a, 0.62, 0.95) * (1 - ease(a, 3.76, 4.0)), ease(a, T - 0.1, T + 0.1) * (1 - ease(a, T + 1.0, T + 1.4)));
                add("wing_" + kind, times(truck, times(move(0, 3.32, 0), spin([1, 0, 0], -open * 1.5)))); add("wing_" + kind, times(truck, times(move(-L, 3.32, 0), spin([0, 1, 0], Math.PI))));
                add("gate_" + kind, times(truck, times(move(0, 1.04, 1.08), spin([1, 0, 0], open * 2.9))));

                // 살림: 싸고, 사다리로 내려, 싣고 가서, 올리고, 푼다
                var slots = load(kind), list = LIST.filter(function(o) { return slots[o.no]; }), N = list.length, looks = ["u_" + (wrap.was || "card")], squash = mix(0.8, 1, wrap.pop), rides = [];
                list.forEach(function(o, k) {
                    var f = k / Math.max(1, N - 1), wrapped = pop((a - (1.82 + f * 0.66)) / 0.16), out = ease(a, 2.82 + f * 0.6, 3.1 + f * 0.6), back = ease(a, T + 0.12 + (1 - f) * 0.6, T + 0.42 + (1 - f) * 0.6), bare = pop((a - (T + 1.0 + (1 - f) * 0.5)) / 0.16), slot = slots[o.no], pos, yaw, big = [o.size[0] + 0.02, o.size[1] + 0.02, o.size[2] + 0.02];
                    if (a < 2.8 || out === 0) { pos = [o.a[0], FLOOR, o.a[1]]; yaw = o.a[2]; }
                    else if (back >= 1) { pos = [NEW + o.b[0], FLOOR, o.b[1]]; yaw = o.b[2]; }
                    else {
                        var going = back === 0, v = going ? out : 1 - back, H0 = going ? 0 : NEW, P0 = going ? o.a : o.b, tx = x + slot[0];
                        var path = [[H0 + P0[0], FLOOR, P0[1]], [H0 + 2.9, FLOOR + 0.5, 0.5], [H0 + 2.55, 3.7, 3.7], [H0 + 2.4, 2.3, 5.9], [mix(H0 + 2.6, tx, 0.7), 2.6, 6.3], [tx, slot[1], LANE + slot[2]]], at0 = K.curve(path)(v);
                        if (v > 0.2 && v < 0.62) rides.push(v); pos = v >= 1 ? [tx, slot[1] + bump, LANE + slot[2]] : at0; yaw = mix(P0[2], slot[3], v);
                    }
                    var M = at(pos[0], pos[1], pos[2], yaw), shown = wrapped * (1 - Math.min(1, Math.max(0, bare)));
                    if (wrapped < 0.5 || bare > 0.5) { var g = Math.max(bare > 0.5 ? bare : 0, a < T ? 1 - wrapped : 0); if (g > 0.03) add(o.g, times(M, K.size(mix(0.6, 1, g), g, mix(0.6, 1, g)))); }
                    if (wrapped > 0.02 && bare < 0.98) { var c = Math.max(0.02, Math.min(wrapped, 1 - bare * 0.98)) * squash; add(looks[0], times(M, K.size(big[0] * mix(0.7, 1, c), big[1] * c, big[2] * mix(0.7, 1, c)))); if (o.tag >= 0 && wrap.was === "card") add("tag" + o.tag, times(M, K.size(big[0] * mix(0.7, 1, c), big[1] * c, big[2] * mix(0.7, 1, c)))); }
                });
                var home0 = a < T - 1 ? 0 : NEW, ride = rides.length ? rides[0] : 0.24; if ((a > 2.1 && a < 3.72) || (a > T + 0.25 && a < T + 1.2)) { var lv = K.curve([[home0 + 2.9, FLOOR + 0.42, 0.5], [home0 + 2.55, 3.62, 3.7], [home0 + 2.4, 2.22, 5.9]])(clamp((ride - 0.2) / 0.4, 0, 1)); add("lift", at(lv[0], lv[1], lv[2], 0.14)); }

                // 고양이: 침대에서 창가로, 가는 동안에는 짐칸 지붕에 앉아 있다
                var hop = function(p, q, v) { return [mix(p[0], q[0], v), mix(p[1], q[1], v) + Math.sin(v * Math.PI) * 1.1, mix(p[2], q[2], v)]; }, seat = [[-2.6, FLOOR + 0.56, -2.9], [-1.9, FLOOR + 0.92, -4.72]], cat = a < 3.7 ? hop(seat[0], seat[1], ease(a, 1.86, 2.0)) : a < T + 1.2 ? null : hop([NEW - 0.3, FLOOR, -1.6], [NEW - 0.2, FLOOR + 0.5, -2.75], ease(a, T + 1.5, T + 1.66));
                if (cat) add("cat", at(cat[0], cat[1], cat[2], a < 3.7 ? 0.5 * Math.sin(t.time * 0.4) * t.live : 0.2, 1.15)); else if (a < T + 1.1) add("cat", times(truck, at(0.5, 2.63, 0, 0.9, 1.15)));

                // 새집에서 해 드리는 일
                var did = ease(a, T + 1.12, T + 1.3); if (did > 0.01 && after.was) { var sc = did * after.pop, spots = {tidy: [NEW + 2.72, FLOOR, -4.66, 0], clean: [NEW + 0.9, FLOOR, -1.2, 0], air: [NEW + 0.62, FLOOR, -4.62, 0]}, p = spots[after.was]; if (p) add("do_" + after.was, at(p[0], p[1] + (after.was === "clean" ? 0 : (1 - sc) * 0.5), p[2], p[3], after.was === "clean" ? [sc * 1.25, sc * 1.25, sc * 1.25] : [1, Math.max(0.02, sc), sc])); }

                // 김과 반짝임: 청소하면 바닥이 빛나고, 에어컨은 바람이 나온다
                var puffs = []; if (did > 0.5 && after.was === "clean") for (i = 0; i < 7; i++) { var tw = Math.max(0, Math.sin(t.time * 2 + i * 1.9)); puffs.push([[NEW - 3 + i * 1.05, FLOOR + 0.02, -0.7 - (i * 1.7 % 3)], [0.2, 0.4], i, tw * 0.9, [1, 1, 0.95], 1]); }
                if (did > 0.5 && after.was === "air") for (i = 0; i < 3; i++) puffs.push([[NEW + 0.4 + i * 0.25, FLOOR + 0.9, -4.3], [0.3, 1.0], i * 3, 0.45, [0.8, 0.95, 1], 0]);
                if (run) for (i = 0; i < 3; i++) puffs.push([[x - L - 0.5 - i * 0.5, 0.1, LANE + 0.6], [0.4 + i * 0.16, 0.7], i * 5 + Math.floor(t.time * 0.4), 0.5 - i * 0.13, [1, 1, 1], 0]);

                // 해: 아침에는 왼쪽 낮은 곳, 저녁에는 오른쪽 낮은 곳
                var day = [mix(-0.62, 0.05, noon), mix(0.72, 1.15, noon), mix(0.62, 0.72, noon)], sun = [mix(day[0], 0.82, end), mix(day[1], 0.42, end), mix(day[2], 0.62, end)], mx = function(p, q, r) { return K.mix(K.mix(p, q, noon), r, end); };
                var s = {parts: parts, puffs: puffs, sun: K.norm(sun), wide: clamp(t.cam.dist * 0.62, 8, 30), fog: 0.0075};
                if (dark) { s.sunC = [0.34, 0.42, 0.72]; s.amb = [0.2, 0.25, 0.46]; s.low = [0.13, 0.14, 0.26]; s.skyA = h("#101a3c"); s.skyB = h("#3a4a86"); s.lampC = [1.0, 0.72, 0.4]; }
                else { s.sunC = mx([1.5, 1.24, 0.94], [1.5, 1.4, 1.22], [1.56, 1.06, 0.7]); s.amb = mx([0.52, 0.6, 0.76], [0.56, 0.66, 0.8], [0.58, 0.54, 0.66]); s.low = mx([0.42, 0.36, 0.34], [0.42, 0.4, 0.36], [0.46, 0.32, 0.32]); s.skyA = mx(h("#74bdf6"), h("#63b6f6"), h("#8fa0ea")); s.skyB = mx(h("#ffe6df"), h("#d8f0ff"), h("#ffc7a6")); s.lampC = [1.0, 0.8, 0.5]; }
                var glow = dark ? 1 : end; s.bulbs = glow > 0.05 ? [[0.5, FLOOR + 2.1, -2, 1.5 * glow * (a < 4 ? 1 : 0)], [NEW - 1.5, FLOOR + 2.1, -2.2, 1.7 * glow], [NEW + 2.4, FLOOR + 2.0, -2, 1.3 * glow], [x + 2.4, 1.0, LANE, dark ? 1.1 : 0]] : [];
                s.feet = [[x + 1, 0, LANE, 1.0], [x - L / 2, 0, LANE, 1.3], [x - L + 0.5, 0, LANE, 1.0]];
                return s;
            }
        });
    })();
})();

// 아래쪽 구역: 날을 누르면 그날의 값, 물건을 누르면 짐칸에 쌓기
(function() {
    var won = function(n) { return n.toLocaleString() + "원"; };

    var when = document.querySelector(".mv_when");
    if (when) (function() {
        var days = [].slice.call(when.querySelectorAll("[data-date]")), bill = when.querySelector(".bill"), go = bill.querySelector(".b"), page = go.getAttribute("href").split("?")[0];
        var pick = function(day) {
            days.forEach(function(x) { x.setAttribute("aria-pressed", x === day); });
            bill.querySelector("h3").textContent = day.getAttribute("data-day"); bill.querySelector("p").textContent = day.getAttribute("data-why");
            bill.querySelectorAll("li").forEach(function(li) { li.querySelector("b").textContent = won(Math.round(li.getAttribute("data-price") * day.getAttribute("data-by") / 10000) * 10000); });
            go.setAttribute("href", page + "?fill[1]=" + day.getAttribute("data-date"));
        };
        days.forEach(function(day) { day.addEventListener("click", function() { pick(day); }); });
    })();

    var yard = document.querySelector(".mv_load .yard");
    if (yard) (function() {
        var cargo = yard.querySelector(".cargo"), told = yard.querySelector(".told"), cart = yard.querySelector("[data-cart]"), empty = yard.querySelector(".empty"), HIGH = 2.2, list = [], count = 0;
        var trucks = [].slice.call(yard.querySelectorAll(".truck")).map(function(el) { return {name: el.getAttribute("data-name"), long: +el.getAttribute("data-long"), home: el.getAttribute("data-for"), id: el.getAttribute("data-id")}; });
        var goods = [].slice.call(yard.querySelectorAll("[data-size]")).map(function(el) { return {el: el, size: el.getAttribute("data-size").split(",").map(Number), color: el.getAttribute("data-color"), n: 0}; });
        // 옆에서 본 짐칸에 쌓는다. 폭 2미터를 나눠 쓰는 만큼 가로를 줄여 셈한다. 들어가지 않으면 null
        var pile = function(long) {
            var put = [], ok = list.slice().sort(function(a, b) { return b.w * b.h - a.w * a.h || a.no - b.no; }).every(function(o) {
                var best = null; [0].concat(put.map(function(p) { return p.x + p.w; })).forEach(function(x) {
                    if (x + o.w > long + 0.001) return; var y = 0; put.forEach(function(p) { if (x < p.x + p.w - 0.004 && x + o.w > p.x + 0.004) y = Math.max(y, p.y + p.h); });
                    if (y + o.h <= HIGH && (!best || x + o.w + y * 0.5 < best.cost)) best = {x: x, y: y, w: o.w, h: o.h, no: o.no, color: o.color, cost: x + o.w + y * 0.5};
                });
                if (best) put.push(best); return best;
            });
            return ok ? put : null;
        };
        var show = function() {
            var truck = trucks[0], put = [], two = false; for (var i = 0; i < trucks.length; i++) { truck = trucks[i]; put = pile(truck.long); if (put) break; }
            if (!put) { two = true; put = []; var all = list; while (all.length && !put.length) { list = all.slice(0, list.length - 1); put = pile(truck.long) || []; } list = all; }
            yard.style.setProperty("--long", truck.long); yard.classList.toggle("is_big", truck.long > 5);
            var old = {}; [].forEach.call(cargo.children, function(el) { old[el.getAttribute("data-no")] = el; });
            put.forEach(function(p) { var el = old[p.no]; if (el) delete old[p.no]; else { el = document.createElement("i"); el.setAttribute("data-no", p.no); cargo.appendChild(el); } el.style.cssText = "--x:" + (truck.long - p.x - p.w).toFixed(3) + ";--y:" + p.y.toFixed(3) + ";--w:" + p.w.toFixed(3) + ";--h:" + p.h + ";--c:" + p.color; });
            for (var no in old) cargo.removeChild(old[no]);
            var size = list.reduce(function(s, o) { return s + o.w * o.h; }, 0), full = Math.min(100, Math.round(size / (truck.long * HIGH) * 100));
            told.querySelector("b").textContent = !list.length ? "비어 있습니다" : two ? "5톤 한 대로는 모자랍니다" : truck.name + "이면 됩니다";
            told.querySelector("span").textContent = !list.length ? "위에서 물건을 눌러 실어 보세요." : two ? "1톤을 한 대 더 부르셔야 합니다. 전화로 말씀해 주세요." : truck.home + " 이사에 많이 쓰는 트럭입니다. 지금 " + full + "퍼센트 찼습니다.";
            cart.hidden = !list.length || two || !truck.id; empty.hidden = !list.length; cart.setAttribute("data-cart", truck.id); cart.setAttribute("data-names", truck.name + " 트럭");
            goods.forEach(function(g) { g.el.querySelector("span").textContent = g.n ? " " + g.n : ""; g.el.classList.toggle("is_on", !!g.n); });
        };
        var add = function(g) { if (g.n >= 6) return; g.n++; list.push({w: g.size[0] * g.size[2] / 2 * 1.1, h: g.size[1], color: g.color, no: ++count}); };
        goods.forEach(function(g) { g.el.addEventListener("click", function() { add(g); show(); }); });
        empty.addEventListener("click", function() { list = []; goods.forEach(function(g) { g.n = 0; }); show(); });
        [0, 2, 3, 5, 9].forEach(function(i) { if (goods[i]) add(goods[i]); }); show();
    })();
})();
