// 볕드는교회 첫 화면의 3D. 바탕은 biz/space.js, 색유리 그림은 glass.js. 1 이 70센티쯤이다
// 예배당은 안쪽 폭이 12, 제단이 동쪽(-z)이고 문이 서쪽(+z)이다. 해는 아침에 제단 창으로, 낮에 남쪽(+x) 옆 창으로, 저녁에 문 위의 둥근 창으로 든다
function siteModel(canvas) {
    // 그림 한 장(1024)에 창과 글씨를 모아 둔다: [왼쪽, 위, 폭, 높이]
    var CELL = {main: [8, 8, 480, 611], side: [500, 8, 120, 236], rose: [640, 256, 232, 232], board: [884, 256, 128, 160], sign: [0, 640, 512, 112], next: [512, 640, 512, 112], book: [0, 768, 256, 160]};
    var V = function(l) { return "vec4(" + l.map(function(v) { return (v / 1024).toFixed(5); }).join(", ") + ")"; }, up = function(c) { return V([c[0], 1024 - c[1] - c[3], c[2], c[3]]); }, STEPS = window.innerWidth < 769 ? 9 : 15;
    var K = siteSpace(canvas, {
        far: 320, paper: 2, flat: ["ground"], glass: ["cupglass"], nums: ["day", "lit", "beam", "openb", "wick"], vecs: [],
        sky: "vec3 sky(vec3 r) { float h = clamp(r.y, 0.0, 1.0); vec3 c = mix(skyB, skyA, pow(h, 0.5)); float g = max(0.0, dot(r, sun)); c += sunC * (0.16 * pow(g, 7.0) + 0.5 * smoothstep(0.9988, 0.9994, g)); vec2 q = r.xz / max(0.08, r.y + 0.14); float k = smoothstep(0.5, 0.86, fbm(q * vec2(0.4, 0.9) + time * 0.004)) * smoothstep(0.02, 0.22, r.y) * day; c = mix(c, skyB + sunC * 0.16, k * 0.6); vec2 s = floor(q * 26.0); float z = hash(s); return c + max(0.0, 0.8 - day) * step(0.986, z) * smoothstep(0.42, 0.0, length(fract(q * 26.0) - 0.5)) * smoothstep(0.03, 0.2, r.y) * (0.6 + 0.4 * sin(time * 1.4 + z * 60.0)); }",
        extra: "",
        gate:
            // 창의 그림. 창 밖은 까맣다
            "vec3 cell(vec4 c, vec2 u) { u = clamp(u, 0.0, 1.0); vec3 t = texture2D(ink, c.xy + u * c.zw).rgb; return t * t; }" +
            " float arch(vec2 p, float w, float y0, float y1) { float h = w * 0.5; return p.y < y0 ? 0.0 : p.y < y1 ? step(abs(p.x), h) : step(length(vec2(p.x, p.y - y1)), h); }" +
            " vec3 front(vec2 p) { return arch(p, 4.4, 2.0, 5.4) * cell(" + up(CELL.main) + ", vec2(p.x / 4.4 + 0.5, (p.y - 2.0) / 5.6)); }" +
            " vec3 flank(vec2 p) { float k = floor((p.x + 12.6) / 4.2); if (k < 0.0 || k > 4.5) return vec3(0.0); float x = p.x + 10.5 - k * 4.2; vec4 c = " + up(CELL.side) + "; c.x += mod(k, 4.0) * 0.125; if (k > 3.5) c.y -= 0.2422; return arch(vec2(x, p.y), 1.5, 1.7, 3.9) * cell(c, vec2(x / 1.5 + 0.5, (p.y - 1.7) / 2.95)); }" +
            " vec3 west(vec2 p) { vec3 c = step(length(p - vec2(0.0, 6.9)), 1.2) * cell(" + up(CELL.rose) + ", vec2(p.x / 2.4 + 0.5, (p.y - 5.7) / 2.4)); return c + openb * arch(p, 2.4, 0.0, 2.6) * vec3(0.8); }" +
            " bool inner(vec3 p) { return abs(p.x) < 6.0 && p.z > -14.0 && p.z < 9.0 && p.y < 10.6; }" +
            // 안의 한 점에 드는 빛: 해 쪽으로 가서 만나는 벽의 창을 본다
            " vec3 pane(vec3 p) { vec3 c = vec3(0.0); if (sun.z < -0.03) c += front((p + sun * ((-14.0 - p.z) / sun.z)).xy); if (sun.z > 0.03) c += west((p + sun * ((9.0 - p.z) / sun.z)).xy); if (sun.x > 0.03) c += flank((p + sun * ((6.0 - p.x) / sun.x)).zy); return c * 1.5; }" +
            " vec3 gate(vec3 w) { return inner(w) ? pane(w) : vec3(1.0); }" +
            // 밤에 안의 등이 창을 지나 마당에 비친 것
            " vec3 spill(vec3 w) { vec3 L = vec3(0.0, 8.4, -2.5), d = w - L; float far = length(d); vec3 c = vec3(0.0); if (abs(w.x) > 6.0) { float t = (sign(w.x) * 6.0 - L.x) / d.x; c += flank((L + d * t).zy); } if (w.z > 9.0) c += west((L + d * ((9.0 - L.z) / d.z)).xy); if (w.z < -14.0) c += front((L + d * ((-14.0 - L.z) / d.z)).xy); return c * 260.0 / (120.0 + far * far); }",
        room: "vec3 room(vec3 r, float s) { vec3 c = r.y > 0.0 ? mix(low, amb, r.y) : low * 0.8; return c * 1.1 + 0.4 * sunC * day * smoothstep(0.55, 0.9, abs(r.x)) * step(0.0, r.y); }",
        paint:
            // 20 색유리: 안에서 보면 바깥의 빛으로, 밖에서 보면 안의 등으로 빛난다
            " else if (m > 19.5 && m < 20.5) { vec3 t = texture2D(ink, mm.yz).rgb; t *= t; bool ins = abs(w.x) > 6.0 ? eye.x * sign(w.x) < 6.1 : w.z < -13.9 ? eye.z > -14.0 : eye.z < 9.0; float k = ins ? day * (0.62 + 1.5 * max(0.0, dot(-n, sun)) * min(1.0, sunC.r)) + (1.0 - day) * 0.12 : lit * 1.35 + day * 0.16; a = t * k * 1.15 + (ins ? vec3(0.0) : 0.1 * day * sky(reflect(ray, n))); shine = 1.0; }" +
            // 21 창이 뚫린 벽
            " else if (m > 20.5 && m < 21.5) { float o = mm.y < 0.5 ? arch(w.xy, 4.4, 2.0, 5.4) : mm.y < 1.5 ? max(arch(w.xy, 2.4, 0.0, 2.6), step(length(w.xy - vec2(0.0, 6.9)), 1.2)) : 0.0; if (mm.y > 1.5) { float k = floor((w.z + 12.6) / 4.2); if (k >= 0.0 && k < 4.5) o = arch(vec2(w.z + 10.5 - k * 4.2, w.y), 1.5, 1.7, 3.9); } if (o > 0.5) discard; a *= 0.95 + 0.07 * fbm(q * 1.1); }" +
            // 23 나무 바닥, 25 마당, 26 초
            " else if (m > 22.5 && m < 23.5) { float b = floor(w.x / 0.62), s = fract(w.x / 0.62), e = fract(w.z / 3.1 + hash(vec2(b, 2.0))); a *= 0.86 + 0.16 * hash(vec2(b, floor(w.z / 3.1 + hash(vec2(b, 2.0))))) + 0.08 * fbm(vec2(w.x * 6.0, w.z * 0.7)); a *= 0.8 + 0.2 * smoothstep(0.0, 0.03, min(s, 1.0 - s)) * smoothstep(0.0, 0.008, min(e, 1.0 - e)); gloss = 0.42; blur = 0.4; }" +
            " else if (m > 24.5 && m < 25.5) { a *= 0.86 + 0.2 * fbm(w.xz * 0.5) + 0.08 * noise(w.xz * 5.0); add += a * spill(w) * lit * 0.95; }" +
            " else if (m > 25.5 && m < 26.5) { wrap = 0.6; gloss = 0.2; blur = 0.6; add += a * vec3(1.0, 0.62, 0.3) * wick * (0.1 + 0.95 * mm.y * mm.y); }",
        glow: " if (beam > 0.001) { vec3 d = w - eye, u = (vec3(-6.0, 0.0, -14.0) - eye) / d, o = (vec3(6.0, 10.0, 9.0) - eye) / d, x0 = min(u, o), x1 = max(u, o); float t0 = max(max(x0.x, x0.y), max(x0.z, 0.0)), t1 = min(min(x1.x, x1.y), min(x1.z, 1.0)); if (t1 > t0) { float j = fract(52.9829189 * fract(dot(floor(gl_FragCoord.xy), vec2(0.06711056, 0.00583715)))), l = (t1 - t0) * length(d); vec3 g = vec3(0.0); for (int i = 0; i < " + STEPS + "; i++) g += pane(eye + d * mix(t0, t1, (float(i) + j) / " + STEPS + ".0)); add += g * (l / " + STEPS + ".0) * beam * sunC; } }" +
            " if (m > 24.5 && m < 25.5) c = mix(c, sky(normalize(vec3(ray.x, 0.02, ray.z))), smoothstep(40.0, 130.0, length(w.xz - eye.xz)));"
    });
    if (!K) return null;

    var P = K.shape, h = K.hex, WHITE = h("#f6f2ea"), STONE = h("#d9d3c6"), OAK = h("#d2a672"), DARKOAK = h("#8f6440"), SLATE = h("#5a5f7c"), INK = h("#2a2636"), BRASS = h("#d6a545"), LINEN = h("#fbf8f0"), IRON = h("#33313c"), TAU = 6.283185;
    var b = function(x, y, z, w, t, d, c, m, e) { P.box(x, y + t / 2, z, w, t, d, c || WHITE, m === undefined ? 0 : m, e); }, s = function(x, y, z, w, t, d, r, c, m) { P.slab(x, y + t / 2, z, w, t, d, r, c || WHITE, m === undefined ? 0 : m); }; // y 는 바닥
    var turned = function(m, fn) { P.set(m); fn(); P.set(); }, about = function(x, y, z, axis, a) { return K.times(K.move(x, y, z), K.spin(axis, a)); }, QUARTER = Math.PI / 2;
    K.sides = [["#ffd257", "#ffab4a", "#ffe9a0"], ["#6fce8c", "#3fa86e", "#c4ecb0"], ["#ff8fa8", "#f0567e", "#ffc9b8"], ["#5fb4f2", "#2f6fe0", "#b5e0fb"], ["#a884f0", "#6a3bb5", "#dccbff"]];

    // ------------------------------------------------------------------ 창: 틀과 유리. 창의 왼쪽 아래가 [가로, 높이] 의 기준
    var uv = function(c, i, j) { return [(c[0] + i * c[2]) / 1024, 1 - (c[1] + (1 - j) * c[3]) / 1024]; };
    var rib = function(w, y0, y1, fn, r, c) { var H = w / 2, o = [[-H, y0], [-H, (y0 + y1) / 2], [-H, y1]]; for (var i = 1; i < 12; i++) { var a = Math.PI - i / 12 * Math.PI; o.push([Math.cos(a) * H, y1 + Math.sin(a) * H]); } o.push([H, y1], [H, (y0 + y1) / 2], [H, y0]); P.tube(K.curve(o.map(function(q) { return fn(q[0], q[1]); })), r, 34, 8, c, 0); };
    // 벽의 두께: 창 둘레를 안팎으로 잇는다
    var deep = function(w, y0, y1, fn) { var H = w / 2, o = [[-H, y0]]; for (var i = 0; i <= 14; i++) { var a = Math.PI - i / 14 * Math.PI; o.push([Math.cos(a) * H, y1 + Math.sin(a) * H]); } o.push([H, y0], [-H, y0]); P.patch(function(u, v) { var k = Math.min(o.length - 2, Math.floor(u * (o.length - 1))), t = u * (o.length - 1) - k; return fn(o[k][0] + (o[k + 1][0] - o[k][0]) * t, o[k][1] + (o[k + 1][1] - o[k][1]) * t, v * 0.36 - 0.18); }, (o.length - 1), 1, WHITE, 0); };
    var fz = function(z) { return function(x, y, d) { return [x, y, z + (d || 0)]; }; }, fx = function(x, c) { return function(u, y, d) { return [x + (d || 0), y, c + u]; }; };
    var CZ = [-10.5, -6.3, -2.1, 2.1, 6.3];
    K.group("win_front", function() { P.patch(function(i, j) { return [(i - 0.5) * 4.4, 2 + j * 5.6, -14.08]; }, 1, 1, [1, 1, 1], 20, true, function(i, j) { return uv(CELL.main, i, j); }); });
    [["win_north", -6], ["win_south", 6]].forEach(function(row) { K.group(row[0], function() { var x = row[1]; CZ.forEach(function(z, k) { var c = [CELL.side[0] + (k % 4) * 128, CELL.side[1] + (k > 3 ? 248 : 0), 120, 236]; P.patch(function(i, j) { return [x * 1.018, 1.7 + j * 2.95, z + (i - 0.5) * 1.5]; }, 1, 1, [1, 1, 1], 20, false, function(i, j) { return uv(c, i, j); }); }); }); });
    K.group("win_rose", function() { P.patch(function(i, j) { return [(i - 0.5) * 2.4, 5.7 + j * 2.4, 9.09]; }, 1, 1, [1, 1, 1], 20, false, function(i, j) { return uv(CELL.rose, i, j); }); });
    var one = function(w, y0, y1, fn, sill) { deep(w, y0, y1, fn); [-0.2, 0.2].forEach(function(d) { rib(w + 0.12, y0, y1, function(a, y) { return fn(a, y, d); }, 0.075, STONE); }); if (sill) sill(); };
    [["frames_north", -6], ["frames_south", 6]].forEach(function(row) { K.group(row[0], function() { CZ.forEach(function(z) { one(1.5, 1.7, 3.9, fx(row[1], z), function() { b(row[1], 1.58, z, 0.62, 0.13, 1.86, STONE); }); }); }); });
    K.group("frames", function() {
        one(4.4, 2, 5.4, fz(-14), function() { b(0, 1.86, -14, 4.9, 0.16, 0.7, STONE); });
    });
    K.group("frames_west", function() {
        P.patch(function(u, v) { var a = u * TAU; return [Math.cos(a) * 1.2, 6.9 + Math.sin(a) * 1.2, 9 + v * 0.36 - 0.18]; }, 32, 1, WHITE, 0); [-0.2, 0.2].forEach(function(d) { P.tube(function(u) { return [Math.cos(u * TAU) * 1.27, 6.9 + Math.sin(u * TAU) * 1.27, 9 + d]; }, 0.085, 36, 7, STONE, 0); }); deep(2.4, 0, 2.6, fz(9)); [-0.2, 0.2].forEach(function(d) { rib(2.56, 0, 2.6, function(a, y) { return [a, y, 9 + d]; }, 0.11, STONE); });
    });

    // ------------------------------------------------------------------ 벽과 지붕. 해를 가리는 셈은 gate 가 하므로 안을 볼 때는 그림자를 만들지 않는다
    var tag = {wall_east: 0, wall_west: 1};
    ["wall_east", "wall_west"].forEach(function(name) { K.group(name, function() { (name === "wall_east" ? [-14.18, -13.82] : [8.82, 9.18]).forEach(function(z) { [[[-6.18, 0], [6.18, 0], [6.18, 5.6]], [[-6.18, 0], [6.18, 5.6], [-6.18, 5.6]], [[-6.18, 5.6], [6.18, 5.6], [0, 10.6]]].forEach(function(t) { t.forEach(function(q) { P.push([q[0], q[1], z], [0, 0, 1], WHITE, 21, tag[name]); }); }); }); }); });
    [["wall_north", -1], ["wall_south", 1]].forEach(function(row) { K.group(row[0], function() { [5.82, 6.18].forEach(function(x) { [[0, -14.18], [0, 9.18], [5.6, 9.18], [0, -14.18], [5.6, 9.18], [5.6, -14.18]].forEach(function(q) { P.push([x * row[1], q[0], q[1]], [1, 0, 0], WHITE, 21, 2); }); }); b(6.0 * row[1], 5.52, -2.5, 0.5, 0.14, 23.4, STONE); }); });
    K.group("roof", function() {
        [-1, 1].forEach(function(k) { var a = Math.atan2(5, 6.18), L = Math.hypot(5, 6.18) + 0.9; turned(about(0, 10.72, 0, [0, 0, 1], k * -a), function() { b(k * L / 2, 0, -2.5, L, 0.22, 24.6, SLATE, 11); }); });
        b(0, 10.72, -2.5, 0.4, 0.2, 24.7, SLATE);
    });
    K.group("beams", function() {
        [-1, 1].forEach(function(k) { var a = Math.atan2(5, 6.18), L = Math.hypot(5, 6.18); turned(about(0, 10.56, 0, [0, 0, 1], k * -a), function() { b(k * L / 2, -0.06, -2.5, L, 0.1, 23, h("#e2c293"), 1); }); CZ.map(function(z) { return z + 2.1; }).concat([-12.6]).forEach(function(z) { turned(about(0, 10.4, z, [0, 0, 1], k * -a), function() { b(k * L / 2, -0.24, 0, L, 0.34, 0.3, DARKOAK, 1); }); P.tube(K.curve([[k * 5.8, 3.9, z], [k * 5.3, 5.0, z], [k * 4.2, 5.8, z], [k * 2.6, 6.3, z]]), 0.13, 10, 8, DARKOAK, 1); }); });
        CZ.map(function(z) { return z + 2.1; }).concat([-12.6]).forEach(function(z) { b(0, 8.75, z, 4.3, 0.26, 0.24, DARKOAK, 1); });
    });
    var HANG = []; [-3.35, 3.35].forEach(function(x) { [-8.4, -4.2, 0, 4.2].forEach(function(z) { HANG.push([x, z]); }); });
    [["l", 0], ["r", 4]].forEach(function(side) { var some = HANG.slice(side[1], side[1] + 4);
    K.group("lamps_" + side[0], function() { some.forEach(function(q) { P.pipe([q[0], 5.5, q[1]], [q[0], 7.6, q[1]], 0.014, 0.014, IRON, 0, 5); P.set(K.move(q[0], 0, q[1])); P.turn([[0.03, 5.55], [0.08, 5.5], [0.1, 5.38], [0, 5.38]], 14, BRASS, 10); P.set(); }); });
    K.group("lights_" + side[0], function() { some.forEach(function(q) { P.orb(q[0], 5.2, q[1], 0.23, 0.23, 0.23, 12, 16, h("#ffe9bd"), 7); }); });
    K.group("globes_" + side[0], function() { some.forEach(function(q) { P.orb(q[0], 5.2, q[1], 0.23, 0.23, 0.23, 12, 16, h("#f6f1e6"), 3); }); });
    });
    K.group("floor", function() { P.patch(function(u, v) { return [-6 + u * 12, 0, -14 + v * 23]; }, 1, 1, h("#c9a980"), 23, true); b(0, 0, -12.1, 11.6, 0.34, 3.6, h("#cfae84"), 23); b(0, 0, -9.95, 11.6, 0.17, 0.8, h("#cfae84"), 23); });

    // 제단: 흰 천을 씌운 상, 나무 십자가, 말씀 드리는 상, 찬송 판
    K.group("altar", function() {
        s(0, 1.52, -11.9, 3.0, 0.12, 1.1, 0.03, OAK, 1); [-1.25, 1.25].forEach(function(x) { b(x, 0.34, -11.9, 0.22, 1.2, 0.8, OAK, 1); }); s(0, 1.63, -11.9, 3.12, 0.05, 0.62, 0.02, LINEN, 9); [-1.57, 1.57].forEach(function(x) { b(x, 0.95, -11.9, 0.03, 0.72, 0.62, LINEN, 9); });
        s(0, 1.68, -11.8, 0.62, 0.06, 0.42, 0.02, h("#7a3040"), 3); b(0, 1.74, -11.8, 0.56, 0.02, 0.38, LINEN); [-1.1, 1.1].forEach(function(x) { P.turn([[0, 0], [0.14, 0], [0.05, 0.08], [0.04, 0.24], [0.1, 0.3], [0, 0.3]].map(function(q) { return [q[0], q[1]]; }), 1, BRASS, 10); P.pipe([x, 1.68, -11.95], [x, 1.76, -11.95], 0.14, 0.05, BRASS, 10, 14); P.pipe([x, 1.76, -11.95], [x, 1.96, -11.95], 0.045, 0.1, BRASS, 10, 14); P.pipe([x, 1.96, -11.95], [x, 2.5, -11.95], 0.055, 0.05, LINEN, 0, 12); });
        b(4.3, 0.34, -12.9, 0.24, 3.9, 0.2, OAK, 1); b(4.3, 3.0, -12.9, 1.9, 0.24, 0.2, OAK, 1); b(4.3, 0.34, -12.9, 0.9, 0.16, 0.7, OAK, 1);
        s(-3.7, 0.34, -10.9, 0.95, 1.5, 0.6, 0.05, OAK, 1); turned(about(-3.7, 1.92, -10.85, [1, 0, 0], 0.32), function() { s(0, -0.03, 0, 1.15, 0.08, 0.8, 0.03, DARKOAK, 1); b(0, 0.05, 0.02, 0.62, 0.03, 0.44, LINEN); }); b(-3.7, 0.9, -10.58, 0.08, 0.6, 0.03, BRASS, 10); b(-3.7, 1.2, -10.58, 0.34, 0.08, 0.03, BRASS, 10);
        b(-5.72, 2.7, -8.4, 0.08, 1.5, 1.2, DARKOAK, 1); P.patch(function(i, j) { return [-5.67, 2.8 + j * 1.3, -8.4 + (0.5 - i) * 1.04]; }, 1, 1, [1, 1, 1], 18, false, function(i, j) { return uv(CELL.board, i, j); });
    });
    K.group("bench", function() { // 앉는 쪽이 -z. 가운데가 0
        s(0, 0.62, 0, 3.8, 0.08, 0.66, 0.03, OAK, 1); turned(about(0, 0.74, 0.3, [1, 0, 0], 0.13), function() { s(0, 0, 0, 3.8, 0.74, 0.07, 0.03, OAK, 1); s(0, 0.72, 0.0, 3.9, 0.08, 0.14, 0.03, DARKOAK, 1); }); [-1.9, 1.9].forEach(function(x) { P.set(K.times(K.move(x, 0, 0), K.spin([0, 1, 0], -QUARTER))); P.prism([[-0.38, 0], [0.46, 0], [0.46, 1.4], [0.3, 1.52], [0.2, 1.4], [0.12, 0.86], [-0.38, 0.72]], -0.05, 0.05, OAK, 1); P.set(); }); b(0, 0.9, 0.52, 3.6, 0.05, 0.2, OAK, 1);
    });
    K.group("piano", function() { s(0, 0, 0, 2.3, 1.75, 0.62, 0.04, h("#3b2b2a"), 3); s(0, 0.92, 0.42, 2.2, 0.12, 0.42, 0.03, h("#3b2b2a"), 3); b(0, 1.04, 0.46, 1.96, 0.03, 0.28, LINEN); for (var i = 0; i < 24; i++) if ([1, 2, 4, 5, 6].indexOf(i % 7) >= 0) b(-0.96 + i * 0.083, 1.07, 0.4, 0.04, 0.03, 0.16, INK); [-0.95, 0.95].forEach(function(x) { b(x, 0, 0.54, 0.12, 0.92, 0.12, h("#3b2b2a"), 3); }); b(0, 1.3, 0.36, 0.7, 0.42, 0.03, LINEN); s(0, 0.6, 1.25, 1.1, 0.12, 0.45, 0.04, h("#5a3a34"), 9); [-0.4, 0.4].forEach(function(x) { b(x, 0, 1.25, 0.08, 0.6, 0.34, h("#3b2b2a"), 3); }); });

    // ------------------------------------------------------------------ 강단 꽃: 항아리와 다발. 바닥이 0
    var vase = function(c, m) { P.turn([[0, 0], [0.22, 0], [0.34, 0.2], [0.32, 0.46], [0.18, 0.66], [0.22, 0.78], [0.19, 0.78], [0.14, 0.66], [0, 0.6]], 24, c, m); }, stem = function(a, r, y) { return [Math.cos(a) * r, y, Math.sin(a) * r]; };
    var leafs = function(n, r, y, c) { for (var i = 0; i < n; i++) { var a = i / n * TAU + P.rand(-0.2, 0.2), p = stem(a, r * P.rand(0.7, 1.1), y + P.rand(-0.1, 0.35)); P.tube(K.curve([[0, 0.7, 0], [p[0] * 0.5, y * 0.9, p[2] * 0.5], p]), function(u) { return [0.012 + 0.09 * Math.sin(u * 3.1), 0.012]; }, 8, 6, c, 8); } };
    K.group("bloom_lily", function() { vase(h("#e6e0f5"), 3); leafs(12, 0.72, 1.1, h("#5f9a5c")); for (var i = 0; i < 11; i++) { var a = i * 2.4, r = 0.16 + 0.06 * i, p = stem(a, r, 1.75 - i * 0.055); P.tube(K.curve([[0, 0.7, 0], [p[0] * 0.4, 1.2, p[2] * 0.4], [p[0], p[1] - 0.05, p[2]]]), 0.018, 6, 5, h("#6fae62"), 0); turned(K.times(K.move(p[0], p[1] - 0.05, p[2]), K.times(K.spin([0, 1, 0], -a), K.spin([0, 0, 1], -0.5 - r * 0.5))), function() { for (var k = 0; k < 6; k++) { var t = k / 6 * TAU; P.tube(K.curve([[0, 0, 0], [Math.cos(t) * 0.07, 0.14, Math.sin(t) * 0.07], [Math.cos(t) * 0.17, 0.26, Math.sin(t) * 0.17], [Math.cos(t) * 0.26, 0.25, Math.sin(t) * 0.26]]), function(u) { return [0.01 + 0.055 * Math.sin(u * 2.9), 0.01]; }, 7, 5, h("#fffdf6"), 8); } [0, 2, 4].forEach(function(k) { P.pipe([0, 0.1, 0], [Math.cos(k) * 0.05, 0.28, Math.sin(k) * 0.05], 0.008, 0.016, h("#f0b23c"), 0, 5); }); }); } });
    K.group("bloom_sun", function() { vase(h("#4f7fd0"), 3); leafs(10, 0.66, 1.0, h("#4f8c4a")); for (var i = 0; i < 8; i++) { var a = i * 2.4, r = 0.12 + 0.09 * i, p = stem(a, r, 1.78 - i * 0.075); P.tube(K.curve([[0, 0.7, 0], [p[0] * 0.4, 1.2, p[2] * 0.4], p]), 0.024, 6, 5, h("#5f9a4c"), 0); turned(K.times(K.move(p[0], p[1], p[2]), K.times(K.spin([0, 1, 0], -a), K.spin([0, 0, 1], -0.75 - r * 0.6))), function() { P.orb(0, 0.02, 0, 0.13, 0.05, 0.13, 8, 14, h("#6b3f22"), 8); for (var k = 0; k < 16; k++) { var t = k / 16 * TAU; P.tube(K.curve([[Math.cos(t) * 0.1, 0, Math.sin(t) * 0.1], [Math.cos(t) * 0.2, 0.04, Math.sin(t) * 0.2], [Math.cos(t) * 0.3, 0.02, Math.sin(t) * 0.3]]), function(u) { return [0.008 + 0.034 * Math.sin(u * 2.9), 0.008]; }, 5, 5, h(k % 2 ? "#ffc62e" : "#ffb01e"), 8); } }); } });
    K.group("bloom_cotton", function() { vase(h("#c96f5a"), 0); for (var i = 0; i < 12; i++) { var a = i * 2.4, r = 0.16 + 0.055 * i, top = 2.15 - i * 0.06, p = stem(a, r, top); P.tube(K.curve([[0, 0.7, 0], [p[0] * 0.35, 1.3, p[2] * 0.35], p]), 0.016, 7, 5, h("#8a6a4a"), 0); if (i % 3 === 2) { for (var k = 0; k < 5; k++) P.orb(p[0] * (1 + k * 0.06), top - 0.02 + k * 0.1, p[2] * (1 + k * 0.06), 0.05 - k * 0.006, 0.09, 0.05 - k * 0.006, 6, 7, h("#d9bd8a"), 9); } else [0.0, -0.36].forEach(function(d, e) { for (var k = 0; k < 4; k++) { var t = k / 4 * TAU + i; P.orb(p[0] * (1 + d * 0.3) + Math.cos(t) * 0.055, top + d + (e ? 0.05 : 0), p[2] * (1 + d * 0.3) + Math.sin(t) * 0.055, 0.082, 0.078, 0.082, 7, 9, h("#fffaf0"), 9); } }); } });
    K.group("plinth", function() { b(0, 0, 0, 0.7, 1.0, 0.7, WHITE); b(0, 1.0, 0, 0.84, 0.08, 0.84, STONE); b(0, 0, 0, 0.84, 0.1, 0.84, STONE); });

    // ------------------------------------------------------------------ 초: 바닥이 0. 불꽃은 flame 을 심지 끝에 놓는다. 26 은 덧붙는 값이 높이(0~1)
    var wax = function(r, t, c, y) { P.patch(function(u, v) { var a = v * TAU; return [Math.cos(a) * r, (y || 0) + u * t, Math.sin(a) * r]; }, 6, 24, c, 26, false, function(u) { return u; }); P.patch(function(u, v) { var a = v * TAU, k = 1 - u; return [Math.cos(a) * r * k, (y || 0) + t - 0.02 * Math.sin(k * 0 + u * 1.57), Math.sin(a) * r * k]; }, 3, 24, c, 26, false, function() { return 1; }); P.pipe([0, (y || 0) + t - 0.02, 0], [0.008, (y || 0) + t + 0.05, 0], 0.01, 0.008, INK, 0, 5); };
    K.wicks = {cup: 0.44, tall: 0.95, comb: 0.62, tea: 0.13};
    K.group("candle_cup", function() { wax(0.17, 0.36, [1, 1, 1], 0.03); }); K.group("cupglass", function() { P.turn([[0, 0], [0.2, 0], [0.225, 0.04], [0.225, 0.62], [0.205, 0.62], [0.2, 0.06]], 28, [1, 1, 1], 4); });
    K.group("candle_tall", function() { P.turn([[0, 0], [0.24, 0], [0.24, 0.025], [0.08, 0.06], [0.05, 0.14], [0.09, 0.19], [0.09, 0.22], [0, 0.2]], 24, BRASS, 10); wax(0.062, 0.71, h("#fffaf0"), 0.19); });
    K.group("candle_comb", function() { wax(0.17, 0.55, h("#f0b445"), 0.02); for (var j = 0; j < 7; j++) for (var i = 0; i < 12; i++) { var a = (i + (j % 2) * 0.5) / 12 * TAU, y = 0.06 + j * 0.075; for (var k = 0; k < 6; k++) { var t = k / 6 * TAU + 0.52, u = t + TAU / 6, q = function(e) { var g = a + Math.cos(e) * 0.24; return [Math.cos(g) * 0.173, y + Math.sin(e) * 0.045, Math.sin(g) * 0.173]; }; P.pipe(q(t), q(u), 0.007, 0.007, h("#d8942c"), 0, 4); } } });
    K.group("tea", function() { P.turn([[0, 0], [0.085, 0], [0.09, 0.02], [0.09, 0.085], [0.082, 0.085], [0.078, 0.06], [0, 0.06]], 16, h("#cfcbd8"), 10); wax(0.078, 0.055, h("#fffaf0"), 0.01); });
    K.group("flame", function() { P.turn([[0.001, 0], [0.026, 0.03], [0.036, 0.07], [0.026, 0.13], [0.01, 0.185], [0.001, 0.215]], 12, h("#ffdc8a"), 7); });
    // 초 놓는 상: 세 층. 길이 7, 벽을 등진다(-x)
    K.group("stand", function() { [[0, 0.95, 0.62], [-0.62, 1.3, 0.62], [-1.24, 1.65, 0.62]].forEach(function(q) { s(q[0], q[1], 0, q[2], 0.07, 7, 0.03, IRON, 3); b(q[0] + 0.32, q[1] + 0.05, 0, 0.03, 0.09, 7, BRASS, 10); }); [-3.3, 0, 3.3].forEach(function(z) { b(0.1, 0, z, 0.09, 0.95, 0.09, IRON, 3); b(-0.62, 0, z, 0.09, 1.3, 0.09, IRON, 3); b(-1.4, 0, z, 0.09, 1.65, 0.09, IRON, 3); b(-0.65, 0.5, z, 1.6, 0.06, 0.06, IRON, 3); }); });
    K.group("next", function() { P.patch(function(i, j) { return [0, 0.05 + j * 0.24, (0.5 - i) * 1.1]; }, 1, 1, [1, 1, 1], 18, false, function(i, j) { return uv(CELL.next, i, j); }); b(-0.02, 0.03, 0, 0.03, 0.28, 1.14, INK); });

    // ------------------------------------------------------------------ 사람. 앞이 +x. sit 이면 앉은 꼴(엉덩이가 0.46)
    var SKIN = h("#e9b996"), person = function(top, low, hair, sit, skirt, long) {
        if (sit) { [-0.1, 0.1].forEach(function(z) { P.tube(K.curve([[-0.02, 0.5, z], [0.2, 0.52, z], [0.42, 0.5, z], [0.45, 0.28, z], [0.45, 0.06, z]]), 0.082, 12, 8, low, 0); P.slab(0.5, 0.05, z, 0.24, 0.09, 0.11, 0.04, INK, 0); }); if (skirt) P.slab(0.2, 0.5, 0, 0.56, 0.2, 0.4, 0.09, low, 9); }
        else { [-0.1, 0.1].forEach(function(z, i) { P.tube(K.curve([[0, 0.86, z], [i ? 0.06 : -0.06, 0.46, z], [i ? 0.14 : -0.16, 0.08, z]]), 0.078, 6, 8, low, 0); P.slab(i ? 0.18 : -0.12, 0.05, z, 0.24, 0.09, 0.11, 0.04, INK, 0); }); if (skirt) P.turn([[0.3, 0.36], [0.2, 0.86], [0, 0.88]], 16, low, 9); }
        var y = sit ? -0.36 : 0; P.turn([[0, 1.46], [0.09, 1.44], [0.17, 1.36], [0.2, 1.1], [0.2, 0.84], [0, 0.8]].map(function(q) { return [q[0], q[1] + y]; }), 18, top, 9); P.pipe([0, 1.42 + y, 0], [0.01, 1.56 + y, 0], 0.055, 0.055, SKIN, 0, 9);
        [-1, 1].forEach(function(k) { P.tube(K.curve([[0, 1.36 + y, k * 0.17], [0.04, 1.12 + y, k * 0.25], sit ? [0.26, 0.98 + y, k * 0.12] : [0.1, 0.88 + y, k * 0.24]]), 0.055, 7, 8, top, 9); P.orb(sit ? 0.3 : 0.12, (sit ? 0.98 : 0.84) + y, k * (sit ? 0.07 : 0.24), 0.052, 0.05, 0.05, 6, 8, SKIN, 0); });
        P.orb(0.015, 1.64 + y, 0, 0.125, 0.145, 0.125, 10, 14, SKIN, 0); P.orb(-0.022, 1.685 + y, 0, 0.143, 0.14, 0.145, 10, 14, hair, 0); if (long) P.orb(-0.09, 1.55 + y, 0, 0.09, 0.2, 0.14, 9, 12, hair, 0);
    };
    K.folk = [["#e2725b", "#4a4f6a", "#2b2220", 0, 0], ["#f1eadb", "#6c4f8f", "#5a3a28", 1, 1], ["#4f7fd0", "#3c4256", "#8a8a92", 0, 0], ["#e9b44c", "#7c4a3a", "#241d22", 1, 1], ["#6aa37c", "#d8cdb8", "#d9d6d2", 1, 0], ["#7a6bb5", "#33384c", "#3a2a22", 0, 0], ["#f2a7b5", "#fbf4e6", "#1f1a20", 1, 1]];
    K.folk.forEach(function(q, i) { [0, 1].forEach(function(sit) { K.group((sit ? "sit_" : "walk_") + i, function() { person(h(q[0]), h(q[1]), h(q[2]), sit, q[3], q[4]); }); }); });
    K.group("speaker", function() { person(INK, INK, h("#6e6a6e"), 0, 0, 0); b(0.1, 1.38, 0, 0.12, 0.06, 0.08, LINEN); });

    // ------------------------------------------------------------------ 바깥: 문, 종탑, 마당, 나무, 언덕
    K.group("door", function() { var o = [[0.03, 0.04], [1.18, 0.04]]; for (var i = 8; i >= 0; i--) { var a = i / 8 * QUARTER; o.push([1.2 - 1.17 * Math.cos(a) - (i === 8 ? 0.02 : 0), 2.6 + 1.17 * Math.sin(a)]); } P.prism(o, -0.06, 0.06, h("#8a4f7a"), 1); [0.7, 2.2].forEach(function(y) { b(0.5, y, 0.08, 0.9, 0.09, 0.03, IRON, 3); }); P.orb(1.02, 1.5, 0.13, 0.07, 0.07, 0.05, 8, 10, BRASS, 10); }); // 경첩이 0, 여는 쪽이 +x
    K.group("tower", function() {
        var X = 8.2, Z = 6.2, r = 1.7; b(X, 0, Z, 2 * r, 9.6, 2 * r, WHITE, 5); b(X, 9.5, Z, 2 * r + 0.3, 0.25, 2 * r + 0.3, STONE); [[-1, -1], [1, -1], [-1, 1], [1, 1]].forEach(function(q) { b(X + q[0] * (r - 0.28), 9.7, Z + q[1] * (r - 0.28), 0.56, 2.9, 0.56, WHITE, 5); }); b(X, 12.5, Z, 2 * r + 0.3, 0.25, 2 * r + 0.3, STONE);
        [[1, 1, 1, -1], [1, -1, -1, -1], [-1, -1, -1, 1], [-1, 1, 1, 1]].forEach(function(q) { var t = [X, 18.6, Z], p = [X + q[0] * (r + 0.25), 12.74, Z + q[1] * (r + 0.25)], u = [X + q[2] * (r + 0.25), 12.74, Z + q[3] * (r + 0.25)], n = K.norm([(p[0] + u[0]) / 2 - X, 0.55, (p[2] + u[2]) / 2 - Z]); [p, u, t].forEach(function(v) { P.push(v, n, SLATE, 11); }); });
        P.pipe([X, 18.4, Z], [X, 20.4, Z], 0.05, 0.05, BRASS, 10, 8); b(X, 19.5, Z, 0.8, 0.1, 0.1, BRASS, 10); b(X, 12.2, Z, 2.6, 0.16, 0.16, DARKOAK, 1); [2.4, 5.6].forEach(function(y) { b(X, y, Z + r + 0.01, 0.5, 1.5, 0.02, h("#3d466e"), 3); b(X - r - 0.01, y, Z, 0.02, 1.5, 0.5, h("#3d466e"), 3); });
    });
    K.group("bell", function() { P.turn([[0, 0], [0.16, -0.02], [0.3, -0.16], [0.36, -0.6], [0.46, -0.96], [0.62, -1.16], [0.56, -1.18], [0.4, -0.94], [0.3, -0.6], [0, -0.2]], 28, BRASS, 10); P.pipe([0, -0.3, 0], [0, -1.12, 0], 0.03, 0.03, IRON, 3, 6); P.orb(0, -1.16, 0, 0.11, 0.11, 0.11, 8, 10, IRON, 3); });
    K.group("porch", function() { b(0, 0, 10.2, 3.6, 0.1, 2.2, STONE, 0); b(0, -0.1, 11.6, 4.4, 0.12, 1.6, STONE, 0); b(-5.3, 0, 10.5, 0.12, 1.6, 0.1, DARKOAK, 1); b(-3.3, 0, 10.5, 0.12, 1.6, 0.1, DARKOAK, 1); [-1, 1].forEach(function(k) { P.pipe([k * 2.1, 0, 9.9], [k * 2.1, 0.42, 9.9], 0.26, 0.34, h("#c96f5a"), 0, 16); P.orb(k * 2.1, 0.85, 9.9, 0.5, 0.52, 0.5, 10, 14, h("#6fae62"), 8); for (var i = 0; i < 9; i++) P.orb(k * 2.1 + Math.cos(i * 2.4) * 0.42, 0.85 + Math.sin(i * 1.7) * 0.34, 9.9 + Math.sin(i * 2.4) * 0.42, 0.08, 0.08, 0.08, 5, 7, h(i % 2 ? "#ffd257" : "#fffaf0"), 0); }); b(-4.3, 1.5, 10.6, 2.5, 0.62, 0.08, INK); P.patch(function(i, j) { return [-5.48 + i * 2.36, 1.55 + j * 0.52, 10.65]; }, 1, 1, [1, 1, 1], 18, false, function(i, j) { return uv(CELL.sign, i, j); }); });
    K.group("ground", function() { P.patch(function(u, v) { return [(u - 0.5) * 420, -0.12, (v - 0.5) * 420]; }, 1, 1, [1, 1, 1], 25, true); });
    K.group("path", function() { P.patch(function(u, v) { var z = 11 + v * 34, x = Math.sin(v * 2.6) * -7 * v; return [x + (u - 0.5) * (2.6 + v * 1.6), -0.1, z]; }, 1, 24, h("#e9e2d2"), 25, true); });
    K.group("tree", function() { P.pipe([0, 0, 0], [0.05, 1.7, 0], 0.13, 0.08, h("#8a6a4a"), 0, 8); [[0, 2.7, 0, 1.15], [0.6, 2.2, 0.3, 0.8], [-0.55, 2.3, -0.2, 0.85], [0.1, 3.5, 0.1, 0.8]].forEach(function(q) { P.orb(q[0], q[1], q[2], q[3], q[3] * 0.95, q[3], 9, 13, [1, 1, 1], 8); }); });
    K.group("fir", function() { P.pipe([0, 0, 0], [0, 0.8, 0], 0.13, 0.12, h("#8a6a4a"), 0, 8); [[0.5, 1.25, 2.2], [1.5, 0.98, 1.9], [2.5, 0.7, 1.7]].forEach(function(q) { P.pipe([0, q[0], 0], [0, q[0] + q[2], 0], q[1], 0.02, [1, 1, 1], 8, 14); }); });
    K.group("hill", function() { P.orb(0, 0, 0, 1, 1, 1, 14, 28, [1, 1, 1], 25); });
    K.group("shell", function() { b(0, 0, -2.5, 12.4, 5.6, 23.4, WHITE); P.set(K.move(0, 0, -14.2)); P.prism([[-6.4, 5.5], [6.4, 5.5], [0, 10.7]], 0, 23.4, WHITE, 0); P.set(); });

    // ------------------------------------------------------------------ 가게의 물건
    K.group("p_glass", function() { var top = function(i) { var x = (i - 0.5) * 1.1; return 0.85 + Math.sqrt(Math.max(0, 0.3025 - x * x)); }; P.patch(function(i, j) { return [(i - 0.5) * 1.1, 0.12 + j * top(i), 0]; }, 40, 1, [1, 1, 1], 18, false, function(i, j) { return uv(CELL.main, i, j * top(i) / 1.4); }); });
    K.group("p_glassrim", function() { rib(1.13, 0.12, 0.97, function(x, y) { return [x, y, 0]; }, 0.035, BRASS); b(0, 0.08, 0, 1.2, 0.07, 0.07, BRASS, 10); P.tube(function(u) { return [Math.cos(u * TAU) * 0.06, 1.62 + Math.sin(u * TAU) * 0.06, 0]; }, 0.014, 16, 6, BRASS, 10); b(0, 0, 0, 0.9, 0.09, 0.34, OAK, 1); });
    K.group("p_jar", function() { P.turn([[0, 0], [0.32, 0], [0.36, 0.05], [0.36, 0.72], [0.28, 0.84], [0, 0.84]], 28, h("#c9d94f"), 3); for (var i = 0; i < 9; i++) P.orb(Math.cos(i * 2.4) * 0.2, 0.16 + i * 0.06, Math.sin(i * 2.4) * 0.2, 0.1, 0.1, 0.1, 6, 8, h("#8aa336"), 3); P.patch(function(u, v) { var a = v * TAU, k = u < 0.5 ? u * 0.64 : 0.32 + (u - 0.5) * 0.26 * (1 + 0.22 * Math.cos(a * 14)); return [Math.cos(a) * k, u < 0.5 ? 1.0 - u * 0.06 : 0.97 - (u - 0.5) * 0.4, Math.sin(a) * k]; }, 12, 84, h("#e2725b"), 9); P.tube(function(u) { return [Math.cos(u * TAU) * 0.335, 0.9, Math.sin(u * TAU) * 0.335]; }, 0.016, 40, 6, LINEN, 9); P.patch(function(u, v) { var a = -0.55 + u * 1.1; return [Math.sin(a) * 0.366, 0.24 + v * 0.34, Math.cos(a) * 0.366]; }, 8, 1, LINEN, 0, false); });
    K.group("p_knit", function() { [["#e2725b", 0, 0, 0], ["#f3d27a", 0.42, 0.06, -0.22], ["#7fae9a", 0.1, 0.12, -0.5], ["#8b7fd0", -0.42, 0.06, -0.24]].forEach(function(q) { for (var r = 0; r < 6; r++) P.tube(function(u) { var a = u * TAU, k = 0.05 + r * 0.056 + (r === 5 ? Math.abs(Math.sin(a * 6)) * 0.05 : 0); return [q[1] + Math.cos(a) * k, q[2] + 0.03 + 0.006 * Math.sin(a * 24 + r), q[3] + 0.3 + Math.sin(a) * k]; }, 0.032, 48, 6, h(q[0]), 9); }); });
    K.group("p_bread", function() { b(0, 0, 0, 1.5, 0.07, 1.0, OAK, 1); [[-0.34, 0, 0.1], [0.3, -0.12, -0.25], [0.12, 0.28, 0.35], [-0.42, -0.3, -0.2]].forEach(function(q) { P.orb(q[0], 0.2, q[1], 0.27, 0.17, 0.25, 12, 18, h("#c98238"), 8); [-1, 1].forEach(function(k) { turned(K.times(K.move(q[0], 0.355, q[1]), K.spin([0, 1, 0], q[2] + k * 0.78)), function() { b(0, 0, 0, 0.3, 0.02, 0.035, h("#f3dfb5")); }); }); }); });
    K.group("p_book", function() { turned(K.spin([0, 1, 0], 0.3), function() { s(0, 0, 0, 1.0, 0.2, 1.36, 0.04, h("#6a4fb0"), 3); b(0.03, 0.03, 0.02, 0.98, 0.14, 1.32, LINEN, 11); s(0, 0.17, 0, 1.02, 0.04, 1.38, 0.015, h("#6a4fb0"), 3); b(0, 0.212, 0.0, 0.05, 0.004, 0.62, BRASS, 10); b(0, 0.212, -0.1, 0.32, 0.004, 0.05, BRASS, 10); b(0.2, 0.05, 0.78, 0.06, 0.01, 0.3, h("#e2725b"), 9); }); });
    K.group("p_bell", function() { P.set(K.move(0, 0.86, 0)); P.turn([[0, 0], [0.1, -0.01], [0.2, -0.1], [0.24, -0.42], [0.31, -0.66], [0.44, -0.8], [0.4, -0.82], [0.26, -0.64], [0.18, -0.4], [0, -0.16]], 30, BRASS, 10); P.pipe([0, 0, 0], [0, 0.12, 0], 0.05, 0.05, BRASS, 10, 12); P.turn([[0, 0.12], [0.08, 0.14], [0.11, 0.36], [0.07, 0.58], [0, 0.62]], 18, DARKOAK, 1); P.orb(0, -0.8, 0, 0.08, 0.08, 0.08, 8, 10, IRON, 3); P.set(); });
    K.group("p_cross", function() { b(0, 0, 0, 0.62, 0.1, 0.4, DARKOAK, 1); b(0, 0.1, 0, 0.15, 1.35, 0.12, OAK, 1); b(0, 0.95, 0, 0.82, 0.15, 0.12, OAK, 1); });

    // ------------------------------------------------------------------ 글씨와 창의 그림
    K.write = function(font, name, colors, words) {
        K.ink(function(g) {
            g.fillStyle = "#000"; g.fillRect(0, 0, 1024, 1024); siteGlass.draw(g, name, CELL.main[0], CELL.main[1], CELL.main[2], colors);
            K.sides.forEach(function(c, k) { siteGlass.side(g, CELL.side[0] + (k % 4) * 128, CELL.side[1] + (k > 3 ? 248 : 0), 120, 236, c); }); siteGlass.rose(g, CELL.rose[0] + 116, CELL.rose[1] + 116, 116);
            var say = function(cell, text, back, ink, size, y) { g.save(); g.beginPath(); g.rect(cell[0], cell[1], cell[2], cell[3]); g.clip(); if (back) { g.fillStyle = back; g.fillRect(cell[0], cell[1], cell[2], cell[3]); } g.fillStyle = ink; g.textAlign = "center"; g.textBaseline = "middle"; g.font = size + "px " + font; var w = g.measureText(text).width, k = Math.min(1, cell[2] * 0.9 / w); g.translate(cell[0] + cell[2] / 2, cell[1] + (y === undefined ? cell[3] / 2 : y)); g.scale(k, 1); g.fillText(text, 0, 0); g.restore(); };
            say(CELL.sign, words.sign, "#2a2636", "#fff4d6", 74); say(CELL.next, words.next, "#2a2636", "#ffe6a3", 64); say(CELL.board, "찬송", "#5b3d28", "#ffe9bd", 34, 24); words.hymn.slice(0, 3).forEach(function(v, i) { say(CELL.board, String(v), "", "#ffffff", 42, 66 + i * 38); });
        });
    };
    return K;
}
