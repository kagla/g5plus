// 꺾쇠 첫 화면의 3D. 바탕은 biz/space.js. 공장은 동쪽(+x)으로 이어진다: 자르는 상, 접는 기계, 붙이는 상, 칠하는 방, 걸어 두는 줄
// 만드는 것은 전개도(PLANS)에 적는다. 철판에서 오려 낸 꼴 그대로 한 줄씩 접어서 입체가 된다. 1 이 40센티쯤이다
function siteModel(canvas) {
    var K = siteSpace(canvas, {
        far: 280, flat: ["ground", "line"], nums: ["plate", "onA", "onB", "gunx", "sweep", "cutp", "gone", "guide", "night"], vecs: ["coatA", "coatB", "cell"],
        sky: "vec3 sky(vec3 r) { return mix(skyB, skyA, pow(clamp(r.y * 1.3, 0.0, 1.0), 0.7)); }",
        // 쇠에 비치는 천장의 긴 등
        room: "vec3 room(vec3 r, float s) { vec3 c = r.y > 0.0 ? mix(skyB, skyA, r.y) : mix(skyB, low, min(1.0, -r.y * 3.0)); float b = abs(fract(r.x * 1.1 + r.z * 0.7) - 0.5); return c * (0.42 + 0.46 * smoothstep(0.1, 0.42, b)) + 0.6 * (1.0 - 0.7 * night) * (1.0 - smoothstep(0.04, 0.1 + 0.3 * s, b)) * smoothstep(0.05, 0.5, r.y); }",
        extra: "vec2 cellAt(vec2 f) { return cell.xy + vec2((f.x / 4.8 + 0.5) * 0.5, (f.y / 3.0 + 0.5) * 0.3125); }" +
            // plate 0 결을 낸 스테인리스, 1 체크판, 2 황동
            " vec3 grain(vec2 f, vec3 a) { if (plate < 0.5) a *= 0.9 + 0.16 * noise(vec2(f.x * 1.4, f.y * 85.0)); else if (plate < 1.5) { vec2 c = f * 6.5, id = floor(c), r = fract(c) - 0.5; float s = mod(id.x + id.y, 2.0) > 0.5 ? 1.0 : -1.0; vec2 k = vec2(r.x + s * r.y, r.y - s * r.x) * 0.7071; float e = length(vec2(k.x / 0.46, k.y / 0.15)); a *= 1.0 - 0.36 * (1.0 - smoothstep(1.05, 1.6, e)) + 0.62 * (1.0 - smoothstep(0.7, 1.05, e)); } else a *= 0.93 + 0.12 * fbm(f * 2.2); return a; }",
        paint: " else if (m > 19.5 && m < 20.5) { vec2 f = mm.yz; if (cell.z > 0.5 && texture2D(ink, cellAt(f)).r < 0.5) discard; bool late = w.x < sweep; float on = (late ? onB : onA) * smoothstep(-0.2, 0.16, w.x - gunx); a = mix(grain(f, a), (late ? coatB : coatA) * (0.97 + 0.05 * noise(q * 30.0)), on); metal = 0.6 * (1.0 - on); gloss = 0.42 * on; blur = mix(0.34, 0.42, on); }" +
            // 상 위의 철판: 자를 줄은 붉은 빛으로 비치고, 지나간 자리는 까맣게 탄다
            " else if (m > 20.5 && m < 21.5) { vec2 f = mm.yz; vec4 t = texture2D(ink, cellAt(f)); if (gone > 0.5 && t.r > 0.5) discard; a = grain(f, a); metal = 0.6; blur = 0.34; if (t.b > 0.4) { float d = t.g / t.b; if (d < cutp) { a *= 0.12; metal = 0.0; add += vec3(1.0, 0.4, 0.07) * 2.4 * exp(-(cutp - d) * 30.0); } else if (guide > 0.01) { a = mix(a, vec3(1.0, 0.13, 0.06), guide); metal *= 1.0 - guide; shine = 0.85 * guide; } } }" +
            " else if (m > 21.5 && m < 22.5) { a = mix(mix(vec3(0.66, 0.82, 0.95), vec3(0.93, 0.97, 1.0), smoothstep(3.0, 8.0, w.y)), vec3(0.05, 0.07, 0.14), night); shine = 0.85; gloss = 0.4; }" +
            " else if (m > 22.5 && m < 23.5) { a *= 0.93 + 0.1 * fbm(w.xz * 0.6) + 0.03 * noise(w.xz * 14.0); gloss = 0.3; blur = 0.55; }",
        glow: " if (m > 24.5 && m < 25.5) c = mix(c, sky(normalize(vec3(ray.x, 0.02, ray.z))), smoothstep(26.0, 110.0, length(w.xz - eye.xz)));"
    });
    if (!K) return null;

    var P = K.shape, h = K.hex, WHITE = h("#f3f4ee"), PALE = h("#dfe2da"), GRAY = h("#aeb4b2"), DARK = h("#23272d"), LIME = h("#cfee2c"), STEEL = h("#a9b1b8"), RED = h("#ff4b2e"), BLUE = h("#3d6cff"), WOOD = h("#d9b27e"), SKIN = h("#e6b48e");
    var b = function(x, y, z, w, t, d, c, m) { P.box(x, y + t / 2, z, w, t, d, c || WHITE, m === undefined ? 0 : m); }, s = function(x, y, z, w, t, d, r, c, m) { P.slab(x, y + t / 2, z, w, t, d, r, c || WHITE, m === undefined ? 3 : m); }; // y 는 바닥
    var turned = function(m, fn) { P.set(m); fn(); P.set(); }, about = function(x, y, z, axis, a) { return K.times(K.move(x, y, z), K.spin(axis, a)); };

    // ------------------------------------------------------------------ 전개도. 자리는 [u, v], 가운데가 0. 철판은 4.8 x 3
    // panels: p 꼴, up 붙어 있는 면, a 접는 줄의 가운데, r 접히는 쪽, w 접는 줄의 길이. order 접는 차례, holes 뚫는 구멍, out 바깥 줄
    var T = 0.035, R = function(x0, y0, x1, y1) { return [[x0, y0], [x1, y0], [x1, y1], [x0, y1]]; };
    var round = function(x, y, r, n) { var o = []; for (var i = 0; i < (n || 18); i++) { var a = i / (n || 18) * 6.283185; o.push([x + Math.cos(a) * r, y + Math.sin(a) * r]); } return o; };
    var slot = function(x, y, w, t) { var r = Math.min(w, t) / 2, o = [], wide = w > t, l = Math.max(w, t) / 2 - r; for (var i = 0; i < 20; i++) { var a = i / 20 * 6.283185 + 0.001, c = Math.cos(a), k = Math.sin(a); o.push(wide ? [x + c * r + (c > 0 ? l : -l), y + k * r] : [x + c * r, y + k * r + (k > 0 ? l : -l)]); } return o; };
    var dots = []; for (var i = 0; i < 11; i++) for (var j = 0; j < 8; j++) dots.push(round(-0.8 + i * 0.16, -0.56 + j * 0.16, 0.048, 12));
    var PLANS = K.plans = {
        box: { // 공구함
            panels: [{p: R(-0.85, -0.45, 0.85, 0.45)}, {p: R(-0.85, -1.07, 0.85, -0.45), up: 0, a: [0, -0.45], r: [0, -1], w: 1.7}, {p: R(-0.85, 0.45, 0.85, 1.07), up: 0, a: [0, 0.45], r: [0, 1], w: 1.7}, {p: R(-1.47, -0.45, -0.85, 0.45), up: 0, a: [-0.85, 0], r: [-1, 0], w: 0.9}, {p: R(0.85, -0.45, 1.47, 0.45), up: 0, a: [0.85, 0], r: [1, 0], w: 0.9}, {p: R(-0.78, -1.2, 0.78, -1.07), up: 1, a: [0, -1.07], r: [0, -1], w: 1.56}, {p: R(-0.78, 1.07, 0.78, 1.2), up: 2, a: [0, 1.07], r: [0, 1], w: 1.56}],
            order: [5, 6, 1, 2, 3, 4], holes: [slot(-1.2, 0, 0.1, 0.36), slot(1.2, 0, 0.1, 0.36)], stand: K.move(), hook: [0.62, 1.24, 0], high: 1.24,
            out: [[-0.85, -0.45], [-0.85, -1.07], [-0.78, -1.07], [-0.78, -1.2], [0.78, -1.2], [0.78, -1.07], [0.85, -1.07], [0.85, -0.45], [1.47, -0.45], [1.47, 0.45], [0.85, 0.45], [0.85, 1.07], [0.78, 1.07], [0.78, 1.2], [-0.78, 1.2], [-0.78, 1.07], [-0.85, 1.07], [-0.85, 0.45], [-1.47, 0.45], [-1.47, -0.45]],
            weld: [[0.86, 0.1, 0.46], [0.86, 0.6, 0.46], [0.86, 0.6, -0.46], [0.86, 0.1, -0.46], [-0.86, 0.1, -0.46], [-0.86, 0.6, -0.46], [-0.86, 0.6, 0.46], [-0.86, 0.1, 0.46]]
        },
        shelf: { // 벽 선반
            panels: [{p: R(-1.1, -0.4, 1.1, 0.4)}, {p: R(-1.1, 0.4, 1.1, 1.15), up: 0, a: [0, 0.4], r: [0, 1], w: 2.2}, {p: R(-1.1, -0.56, 1.1, -0.4), up: 0, a: [0, -0.4], r: [0, -1], w: 2.2}, {p: [[-1.1, -0.36], [-1.1, 0.39], [-1.7, 0.39], [-1.7, 0.2]], up: 0, a: [-1.1, 0], r: [-1, 0], w: 0.75}, {p: [[1.1, -0.36], [1.7, 0.2], [1.7, 0.39], [1.1, 0.39]], up: 0, a: [1.1, 0], r: [1, 0], w: 0.75}],
            order: [2, 3, 4, 1], holes: [round(-0.85, 0.98, 0.05), round(0.85, 0.98, 0.05), slot(0, 0.86, 0.7, 0.16)], stand: K.move(), hook: [0.85, 0.7, -0.4], high: 0.78,
            out: [[-1.1, -0.36], [-1.1, -0.56], [1.1, -0.56], [1.1, -0.36], [1.7, 0.2], [1.7, 0.39], [1.1, 0.39], [1.1, 1.15], [-1.1, 1.15], [-1.1, 0.39], [-1.7, 0.39], [-1.7, 0.2]],
            weld: [[-1.11, 0.05, -0.39], [-1.11, 0.58, -0.39], [-1.11, 0.4, 0.1], [1.11, 0.4, 0.1], [1.11, 0.58, -0.39], [1.11, 0.05, -0.39]]
        },
        stool: { // 걸상: 다 접으면 뒤집어 세운다
            panels: [{p: R(-0.6, -0.45, 0.6, 0.45)}, {p: R(-1.85, -0.45, -0.6, 0.45), up: 0, a: [-0.6, 0], r: [-1, 0], w: 0.9}, {p: R(0.6, -0.45, 1.85, 0.45), up: 0, a: [0.6, 0], r: [1, 0], w: 0.9}, {p: R(-2.06, -0.45, -1.85, 0.45), up: 1, a: [-1.85, 0], r: [-1, 0], w: 0.9}, {p: R(1.85, -0.45, 2.06, 0.45), up: 2, a: [1.85, 0], r: [1, 0], w: 0.9}],
            order: [3, 4, 1, 2], holes: [slot(0, 0, 0.38, 0.11), slot(-1.3, 0, 0.62, 0.5), slot(1.3, 0, 0.62, 0.5)], stand: K.times(K.move(0, 1.25 + T, 0), K.spin([1, 0, 0], Math.PI)), hook: [0.18, 1.27, 0], high: 1.27,
            out: [[-2.06, -0.45], [2.06, -0.45], [2.06, 0.45], [-2.06, 0.45]],
            weld: [[-0.58, 0.95, 0.4], [-0.58, 0.95, 0.42], [0.58, 0.95, 0.4], [0.58, 0.95, 0.42]]
        },
        panel: { // 타공판
            panels: [{p: R(-1, -0.76, 1, 0.76)}, {p: R(-1, -0.88, 1, -0.76), up: 0, a: [0, -0.76], r: [0, -1], w: 2}, {p: R(-1, 0.76, 1, 0.88), up: 0, a: [0, 0.76], r: [0, 1], w: 2}, {p: R(-1.12, -0.76, -1, 0.76), up: 0, a: [-1, 0], r: [-1, 0], w: 1.5}, {p: R(1, -0.76, 1.12, 0.76), up: 0, a: [1, 0], r: [1, 0], w: 1.5}],
            order: [1, 2, 3, 4], holes: dots, stand: K.times(K.move(0, 0.76, 0), K.spin([1, 0, 0], -Math.PI / 2)), hook: [0.8, 1.5, 0], high: 1.52, out: [[-1, -0.76], [-1, -0.88], [1, -0.88], [1, -0.76], [1.12, -0.76], [1.12, 0.76], [1, 0.76], [1, 0.88], [-1, 0.88], [-1, 0.76], [-1.12, 0.76], [-1.12, -0.76]]
        },
        cover: { // 덮개
            panels: [{p: R(-1.05, -0.42, 1.05, 0.42)}, {p: R(-1.05, -1, 1.05, -0.42), up: 0, a: [0, -0.42], r: [0, -1], w: 2.1}, {p: R(-1.05, 0.42, 1.05, 1), up: 0, a: [0, 0.42], r: [0, 1], w: 2.1}],
            order: [1, 2], holes: [-0.7, -0.35, 0, 0.35, 0.7].reduce(function(l, x) { return l.concat([slot(x, -0.7, 0.1, 0.34), slot(x, 0.7, 0.1, 0.34)]); }, [round(-0.9, 0, 0.05), round(0.9, 0, 0.05)]), stand: K.times(K.move(0, 0.58 + T, 0), K.spin([1, 0, 0], Math.PI)), hook: [0.9, 0.6, 0], high: 0.6, out: R(-1.05, -1, 1.05, 1)
        }
    }, NAMES = Object.keys(PLANS), CELLS = [[0, 0], [512, 0], [0, 320], [512, 320], [0, 640]];
    NAMES.forEach(function(name, i) {
        var g = PLANS[name], C = CELLS[i]; g.cell = [C[0] / 1024, 1 - (C[1] + 320) / 1024, 1]; g.px = C;
        // 자르는 길: 구멍을 먼저, 바깥을 나중에. 사이는 빛을 끄고 건너간다
        var at = 0, last = null; g.path = []; g.holes.concat([g.out]).forEach(function(loop) { var l = loop.concat([loop[0]]); if (last) l.unshift(last); l.forEach(function(p, k) { if (!k) return; var q = l[k - 1], air = last && k === 1, d = Math.hypot(p[0] - q[0], p[1] - q[1]); if (d < 1e-6) return; var len = air ? d * 0.35 : d; g.path.push([at, at + len, q, p, air]); at += len; }); last = loop[0]; }); g.long = at;
        g.metres = g.path.reduce(function(v, e) { return v + (e[4] ? 0 : e[1] - e[0]); }, 0) * 0.4;
        g.panels.forEach(function(q, k) {
            K.group(name + "_" + k, function() { P.set(K.spin([1, 0, 0], -Math.PI / 2)); P.prism(q.p, 0, T, [1, 1, 1], 20, null, true); P.set(); });
            if (q.r) K.group(name + "_" + k + "r", function() { var e = [-q.r[1], q.r[0]], l = q.w / 2 - 0.004; P.pipe([q.a[0] + e[0] * l, T, -(q.a[1] + e[1] * l)], [q.a[0] - e[0] * l, T, -(q.a[1] - e[1] * l)], T * 0.98, T * 0.98, [1, 1, 1], 20, 10); });
        });
    });
    K.trace = function(name, f) { var g = PLANS[name], d = f * g.long, i = 0; while (i < g.path.length - 1 && g.path[i][1] < d) i++; var e = g.path[i], t = K.clamp((d - e[0]) / (e[1] - e[0]), 0, 1); return {u: e[2][0] + (e[3][0] - e[2][0]) * t, v: e[2][1] + (e[3][1] - e[2][1]) * t, air: e[4]}; };
    // ang[k] 만큼 접었을 때 면마다의 자리
    var hinge = function(q) { return {a: [q.a[0], T, -q.a[1]], r: [q.r[0], 0, -q.r[1]]}; }, cross = function(a, b) { return [a[1] * b[2] - a[2] * b[1], a[2] * b[0] - a[0] * b[2], a[0] * b[1] - a[1] * b[0]]; };
    K.fold = function(name, ang) {
        var L = PLANS[name].panels, o = [], get = function(i) { if (o[i]) return o[i]; var q = L[i]; if (q.up === undefined) return o[i] = K.move(); var g = hinge(q); return o[i] = K.times(get(q.up), K.times(K.times(K.move(g.a[0], g.a[1], g.a[2]), K.spin(cross(g.r, [0, 1, 0]), ang[i] || 0)), K.move(-g.a[0], -g.a[1], -g.a[2]))); };
        L.forEach(function(q, i) { get(i); }); return o;
    };
    var back = function(m) { var o = [m[0], m[4], m[8], 0, m[1], m[5], m[9], 0, m[2], m[6], m[10], 0], p = [m[12], m[13], m[14]]; return o.concat([-(m[0] * p[0] + m[1] * p[1] + m[2] * p[2]), -(m[4] * p[0] + m[5] * p[1] + m[6] * p[2]), -(m[8] * p[0] + m[9] * p[1] + m[10] * p[2]), 1]); };
    var frame = function(x, y, z, p) { return [x[0], x[1], x[2], 0, y[0], y[1], y[2], 0, z[0], z[1], z[2], 0, p[0], p[1], p[2], 1]; };
    // 접는 기계에 물린 자리: k 번 면을 a 만큼 접을 때, 접는 줄이 D 에 오고 양쪽이 똑같이 들린다. 작은 쪽이 기계 안으로 들어간다
    K.press = function(name, ang, k, a, D) { var g = hinge(PLANS[name].panels[k]), up = K.fold(name, ang)[PLANS[name].panels[k].up], c = Math.cos(a / 2), n = Math.sin(a / 2), r = [0, -n, -c], y = [0, c, -n]; return K.times(frame(cross(r, y), r, y, D), back(K.times(up, frame(cross(g.r, [0, 1, 0]), g.r, [0, 1, 0], g.a)))); };
    // 두 자리의 사이: 돌아간 각도까지 잇는다
    var quat = function(m) { var t = m[0] + m[5] + m[10], q; if (t > 0) { var v = Math.sqrt(t + 1) * 2; q = [(m[6] - m[9]) / v, (m[8] - m[2]) / v, (m[1] - m[4]) / v, v / 4]; } else if (m[0] > m[5] && m[0] > m[10]) { v = Math.sqrt(1 + m[0] - m[5] - m[10]) * 2; q = [v / 4, (m[1] + m[4]) / v, (m[8] + m[2]) / v, (m[6] - m[9]) / v]; } else if (m[5] > m[10]) { v = Math.sqrt(1 + m[5] - m[0] - m[10]) * 2; q = [(m[1] + m[4]) / v, v / 4, (m[6] + m[9]) / v, (m[8] - m[2]) / v]; } else { v = Math.sqrt(1 + m[10] - m[0] - m[5]) * 2; q = [(m[8] + m[2]) / v, (m[6] + m[9]) / v, v / 4, (m[1] - m[4]) / v]; } return q; };
    K.between = function(a, b, t, lift, out) {
        var p = quat(a), q = quat(b), d = p[0] * q[0] + p[1] * q[1] + p[2] * q[2] + p[3] * q[3], k = d < 0 ? -1 : 1, w = Math.acos(Math.min(1, Math.abs(d))), s = Math.sin(w), u = s < 1e-4 ? 1 - t : Math.sin((1 - t) * w) / s, v = (s < 1e-4 ? t : Math.sin(t * w) / s) * k, x = p[0] * u + q[0] * v, y = p[1] * u + q[1] * v, z = p[2] * u + q[2] * v, e = p[3] * u + q[3] * v, l = Math.sqrt(x * x + y * y + z * z + e * e), arc = Math.sin(t * Math.PI); x /= l; y /= l; z /= l; e /= l;
        return [1 - 2 * (y * y + z * z), 2 * (x * y + z * e), 2 * (x * z - y * e), 0, 2 * (x * y - z * e), 1 - 2 * (x * x + z * z), 2 * (y * z + x * e), 0, 2 * (x * z + y * e), 2 * (y * z - x * e), 1 - 2 * (x * x + y * y), 0, a[12] + (b[12] - a[12]) * t, a[13] + (b[13] - a[13]) * t + arc * (lift || 0), a[14] + (b[14] - a[14]) * t + arc * (out || 0), 1];
    };

    // 다 접은 뒤에 붙이는 것
    K.group("box_x", function() { var y = 1.18, x = 0.8; [-1, 1].forEach(function(k) { P.pipe([k * x, 0.42, 0], [k * x, y, 0], 0.045, 0.045, STEEL, 10, 12); P.orb(k * x, y, 0, 0.05, 0.05, 0.05, 6, 10, STEEL, 10); }); P.pipe([-x, y, 0], [x, y, 0], 0.045, 0.045, STEEL, 10, 12); P.pipe([-0.34, y, 0], [0.34, y, 0], 0.075, 0.075, DARK, 0, 14); });
    K.group("shelf_x", function() { P.pipe([-1.1, 0.4, 0.1], [1.1, 0.4, 0.1], 0.035, 0.035, STEEL, 10, 12); });
    K.group("stool_x", function() { [-0.4, 0.4].forEach(function(z) { P.pipe([-0.6, 0.95, z], [0.6, 0.95, z], 0.04, 0.04, STEEL, 10, 12); }); });

    // ------------------------------------------------------------------ 글씨와 전개도 그림
    var INK = {sign: [512, 640, 512, 160], ton: [512, 800, 256, 112], temp: [768, 800, 256, 112], next: [512, 912, 512, 112], mm: [0, 960, 512, 64]};
    var sign = function(name, x, y, z, w, t, lean) { var q = INK[name]; P.patch(function(i, j) { return [x + (i - 0.5) * w, y + (j - 0.5) * t, z - (lean || 0) * (j - 0.5)]; }, 1, 1, [1, 1, 1], 18, true, function(i, j) { return [(q[0] + i * q[2]) / 1024, 1 - (q[1] + (1 - j) * q[3]) / 1024]; }); };
    K.write = function(font) {
        K.ink(function(g) {
            g.setTransform(1, 0, 0, 1, 0, 0); g.fillStyle = "#000"; g.fillRect(0, 0, 1024, 1024); g.lineJoin = "round"; g.lineCap = "round";
            NAMES.forEach(function(name) {
                var p = PLANS[name], X = function(u) { return p.px[0] + (u / 4.8 + 0.5) * 512; }, Y = function(v) { return p.px[1] + (0.5 - v / 3) * 320; }, loop = function(l, c) { g.beginPath(); l.forEach(function(q, i) { g[i ? "lineTo" : "moveTo"](X(q[0]), Y(q[1])); }); g.closePath(); g.fillStyle = c; g.fill(); };
                loop(p.out, "#f00"); p.holes.forEach(function(l) { loop(l, "#000"); }); g.lineWidth = 3;
                p.path.forEach(function(e) { if (e[4]) return; var n = Math.max(1, Math.ceil((e[1] - e[0]) / p.long * 255)); for (var i = 0; i < n; i++) { var a = i / n, z = (i + 1) / n, f = Math.max(1, Math.round((e[0] + (e[1] - e[0]) * (a + z) / 2) / p.long * 255)); g.strokeStyle = "rgb(255," + f + ",255)"; g.beginPath(); g.moveTo(X(e[2][0] + (e[3][0] - e[2][0]) * a), Y(e[2][1] + (e[3][1] - e[2][1]) * a)); g.lineTo(X(e[2][0] + (e[3][0] - e[2][0]) * z), Y(e[2][1] + (e[3][1] - e[2][1]) * z)); g.stroke(); } });
            });
            var text = function(name, word, px, bg, color) { var q = INK[name]; g.fillStyle = bg; g.fillRect(q[0], q[1], q[2], q[3]); g.fillStyle = color; g.font = "500 " + px + "px " + font; g.textAlign = "center"; g.textBaseline = "middle"; g.fillText(word, q[0] + q[2] / 2, q[1] + q[3] * 0.54); };
            text("sign", "꺾쇠", 122, "#23272d", "#d9f53c"); text("ton", "100톤", 76, "#23272d", "#f3f4ee"); text("temp", "190℃", 76, "#23272d", "#ff8f5c"); text("next", "다음은 이 자리", 66, "#d4f032", "#1a1d12"); text("mm", "", 40, "#fff", "#23272d");
        });
    };

    // ------------------------------------------------------------------ 공장
    K.group("ground", function() { [[-1, 1], [1, 1], [1, -1], [-1, 1], [1, -1], [-1, -1]].forEach(function(q) { P.push([q[0] * 280, -0.5, q[1] * 280], [0, 1, 0], [1, 1, 1], 25); }); });
    K.group("floor", function() { P.box(0.5, -0.25, -0.6, 1, 0.5, 13.6, h("#c6cabf"), 23); P.box(0.5, -0.56, -0.6, 1, 0.14, 13.8, DARK, 0); });
    K.group("line", function() { P.box(0.5, 0.006, 0, 1, 0.012, 0.16, [1, 1, 1], 0); });
    // 벽 한 칸(폭 8): 창과 톱니지붕
    K.group("bay", function() {
        b(0, 0, -7.2, 8, 3.2, 0.3, WHITE, 5); b(0, 8.2, -7.2, 8, 0.6, 0.3, WHITE, 5); [-3.65, 3.65].forEach(function(x) { b(x, 3.2, -7.2, 0.7, 5, 0.3, WHITE, 5); }); b(0, 0, -7.02, 8, 1.5, 0.06, h("#c9d4c6"), 5);
        b(0, 3.2, -7.25, 6.6, 5, 0.05, WHITE, 22); for (var i = 0; i < 5; i++) b(-3.3 + i * 1.65, 3.2, -7.12, 0.1, 5, 0.16, DARK, 0); for (i = 0; i < 4; i++) b(0, 3.15 + i * 1.65, -7.12, 6.7, 0.1, 0.16, DARK, 0); b(0, 3.08, -6.96, 7.0, 0.12, 0.4, GRAY, 0);
        P.set(K.move(0, 8.8, -7.35)); P.prism([[-4, 0], [4, 0], [4, 2.7]], 0, 0.3, WHITE, 5); P.set(); turned(about(0, 10.2, -7.0, [0, 0, 1], Math.atan2(2.7, 8)), function() { b(0, 0, 0, 8.6, 0.12, 0.9, GRAY, 0); });
        b(-4, 0, -6.95, 0.42, 8.8, 0.24, DARK, 0);
        P.tube(K.curve([[-4, 7.4, -6.9], [-4, 7.9, -6.4], [-4, 7.8, -5.9], [-4, 7.3, -5.7]]), 0.05, 12, 8, DARK, 3); P.set(K.move(-4, 6.98, -5.7)); P.turn([[0.02, 0.32], [0.16, 0.3], [0.5, 0.02], [0.52, 0]], 20, LIME, 3); P.orb(0, 0.06, 0, 0.17, 0.14, 0.17, 8, 12, h("#fff2cf"), 7); P.set();
    });
    K.group("shade", function() { P.turn([[0.05, 0.34], [0.17, 0.3], [0.52, 0.02], [0.54, 0]], 22, h("#cfee2c"), 3); P.orb(0, 0.06, 0, 0.2, 0.16, 0.2, 8, 12, h("#fff2cf"), 7); });
    K.group("rail", function() { P.box(0.5, 6.4, 0, 1, 0.34, 0.12, DARK, 3); P.box(0.5, 6.24, 0, 1, 0.06, 0.34, DARK, 3); });
    K.group("post", function() { b(0, 0, -2.5, 0.3, 7.2, 0.3, DARK, 3); b(0, 6.9, -1.2, 0.24, 0.24, 2.8, DARK, 3); b(0, 6.56, 0, 0.12, 0.4, 0.12, DARK, 3); b(0, 0, -2.5, 0.8, 0.08, 0.8, DARK, 3); });
    K.group("hanger", function() { [-0.25, 0.25].forEach(function(x) { P.pipe([x, 6.3, -0.22], [x, 6.3, 0.22], 0.11, 0.11, STEEL, 10, 14); }); b(0, 5.95, 0, 0.66, 0.3, 0.1, LIME, 3); P.pipe([0, 5.95, 0], [0, 5.3, 0], 0.04, 0.04, DARK, 3, 8); b(0, 5.2, 0, 2.1, 0.12, 0.12, DARK, 3); });
    K.group("wire", function() { P.pipe([0, 0, 0], [0, -1, 0], 0.022, 0.022, DARK, 3, 6); });
    K.group("next", function() { sign("next", 0, 0, 0.02, 2.1, 0.46); b(0, -0.24, 0, 2.18, 0.52, 0.03, DARK, 3); });

    // 자르는 상과 그 위를 오가는 다리
    K.group("bed", function() {
        s(0, 0.24, 0, 6.2, 1.5, 4.3, 0.12, WHITE); b(0, 0.0, 0, 5.8, 0.3, 3.9, DARK); b(0, 1.2, 2.17, 6.2, 0.16, 0.02, LIME, 3); sign("sign", -1.9, 0.78, 2.18, 1.9, 0.6);
        for (var i = 0; i < 26; i++) b(-2.6 + i * 0.208, 1.72, 0, 0.03, 0.26, 3.4, GRAY, 2); [-1, 1].forEach(function(k) { b(0, 1.74, k * 1.95, 6.2, 0.34, 0.26, DARK, 3); b(0, 2.08, k * 1.95, 6.2, 0.06, 0.12, STEEL, 10); }); [-1, 1].forEach(function(k) { b(k * 2.9, 1.74, 0, 0.3, 0.26, 3.7, WHITE, 3); });
    });
    K.group("bridge", function() { [-1, 1].forEach(function(k) { s(0, 2.1, k * 1.95, 0.7, 0.95, 0.34, 0.06, WHITE); }); s(0, 2.9, 0, 0.52, 0.5, 4.3, 0.07, WHITE); b(0.27, 3.02, 0, 0.02, 0.24, 4.1, LIME, 3); b(-0.27, 3.02, 0, 0.02, 0.24, 4.1, LIME, 3); });
    K.group("head", function() { s(0.42, 2.62, 0, 0.36, 0.86, 0.42, 0.06, DARK); P.turn([[0.02, 2.1], [0.05, 2.14], [0.12, 2.34], [0.14, 2.62]], 16, STEEL, 10); b(0.21, 2.62, 0, 0.42, 0.08, 0.2, DARK, 3); P.tube(K.curve([[0.42, 3.46, 0], [0.5, 3.9, 0.1], [0.2, 4.0, 0.3], [0, 3.4, 0.4]]), 0.045, 14, 8, DARK, 0); });
    K.group("desk", function() { s(0, 0, 0, 1.0, 2.5, 0.8, 0.08, WHITE); turned(about(0, 2.9, 0.1, [1, 0, 0], -0.25), function() { s(0, -0.35, 0, 1.3, 0.95, 0.12, 0.05, DARK); b(0, -0.26, 0.062, 1.1, 0.76, 0.01, h("#0f2a3a"), 0); b(-0.2, -0.05, 0.07, 0.5, 0.03, 0.01, LIME, 7); b(-0.1, 0.1, 0.07, 0.7, 0.03, 0.01, LIME, 7); b(0.3, 0.25, 0.07, 0.24, 0.12, 0.01, RED, 7); }); P.pipe([0.42, 2.5, -0.2], [0.42, 3.7, -0.2], 0.03, 0.03, DARK, 3, 8); [[3.7, RED], [3.86, LIME]].forEach(function(q) { P.pipe([0.42, q[0], -0.2], [0.42, q[0] + 0.15, -0.2], 0.07, 0.07, q[1], 7, 12); }); });

    // 접는 기계: 아래 홈에 판을 걸치고 위의 날이 누른다
    K.group("press", function() {
        [-1, 1].forEach(function(k) { turned(K.times(K.move(k * 2.95, 0, 0), K.spin([0, 1, 0], -Math.PI / 2)), function() { P.prism([[0.42, 0], [0.42, 1.95], [-1.5, 1.95], [-1.9, 2.4], [-1.9, 3.6], [-1.5, 4.1], [0.42, 4.1], [0.42, 5.7], [-2.9, 5.7], [-2.9, 0]], -0.16, 0.16, WHITE, 3); }); });
        s(0, 4.4, -0.3, 6.1, 1.5, 0.9, 0.1, WHITE); sign("sign", -1.5, 5.2, 0.16, 2.2, 0.68); sign("ton", 2.0, 5.2, 0.16, 1.1, 0.48); b(0, 4.5, 0.16, 6.1, 0.12, 0.02, LIME, 3);
        b(0, 0, 0, 5.7, 1.95, 0.34, WHITE, 3); b(0, 1.95, 0, 5.4, 0.06, 0.5, DARK, 3); b(0, 0.0, -2.5, 5.7, 4.4, 0.5, h("#4d565e"), 3); b(0, 3.5, -2.24, 5.6, 0.05, 0.02, LIME, 3); [-2, -1, 0, 1, 2].forEach(function(x) { b(x, 2.3, -2.24, 0.04, 1.1, 0.02, h("#6a747d"), 0); });
        turned(K.times(K.move(0, 2.0, 0), K.spin([0, 1, 0], -Math.PI / 2)), function() { P.prism([[-0.2, 0], [0.2, 0], [0.2, 0.2], [0.15, 0.2], [0, 0.02], [-0.15, 0.2], [-0.2, 0.2]], -2.6, 2.6, STEEL, 10); });
        b(3.5, 2.3, 0.5, 0.5, 0.9, 0.2, DARK, 3); b(3.5, 2.45, 0.61, 0.36, 0.5, 0.01, LIME, 7); P.pipe([3.25, 4.6, 0.3], [3.5, 3.2, 0.5], 0.04, 0.04, DARK, 3, 8);
    });
    K.group("ram", function() { b(0, 1.16, 0, 5.5, 2.4, 0.26, DARK, 3); b(0, 1.02, 0, 5.4, 0.16, 0.34, STEEL, 2); }); // 0 이 날의 끝
    K.group("punch", function() { turned(K.spin([0, 1, 0], -Math.PI / 2), function() { P.prism([[0, 0], [0.09, 0.14], [0.09, 1.04], [-0.09, 1.04], [-0.09, 0.14]], -0.5, 0.5, h("#6f7880"), 10); }); });

    // 붙이는 상과 팔
    K.group("jig", function() { b(0, 1.8, 0, 3.8, 0.2, 2.6, h("#4a525b"), 2); for (var i = 0; i < 9; i++) for (var j = 0; j < 6; j++) P.pipe([-1.7 + i * 0.425, 2.0, -1.06 + j * 0.425], [-1.7 + i * 0.425, 2.003, -1.06 + j * 0.425], 0.055, 0.055, DARK, 0, 10); [[-1.7, -1.1], [1.7, -1.1], [-1.7, 1.1], [1.7, 1.1]].forEach(function(q) { b(q[0], 0, q[1], 0.24, 1.8, 0.24, WHITE, 3); }); b(0, 0.5, 0, 3.4, 0.08, 2.2, GRAY, 3); b(0, 1.52, 1.3, 3.8, 0.14, 0.02, LIME, 3); });
    K.group("arm_0", function() { P.turn([[0.75, 0], [0.75, 0.16], [0.5, 0.2], [0.46, 1.7], [0.6, 1.8], [0.6, 2.1], [0, 2.1]], 28, WHITE, 3); P.turn([[0.5, 1.2], [0.51, 1.2], [0.51, 1.36], [0.5, 1.36]], 28, LIME, 3); });
    K.group("arm_1", function() { P.pipe([0, 0, -0.42], [0, 0, 0.42], 0.4, 0.4, LIME, 3, 24); s(1.1, -0.22, 0, 2.2, 0.44, 0.44, 0.14, WHITE); P.pipe([2.2, 0, -0.34], [2.2, 0, 0.34], 0.32, 0.32, LIME, 3, 24); });
    K.group("arm_2", function() { s(1.0, -0.15, 0, 2.0, 0.3, 0.3, 0.12, WHITE); P.orb(2, 0, 0, 0.22, 0.22, 0.22, 10, 14, DARK, 3); });
    K.group("torch", function() { P.pipe([0, 0.92, -0.5], [0, 0.3, -0.16], 0.08, 0.07, DARK, 3, 12); P.pipe([0, 0.3, -0.16], [0, 0.03, -0.016], 0.06, 0.03, h("#c97a3d"), 10, 12); });

    // 칠하는 방: 앞은 트였고 양옆으로 줄이 지나간다
    K.group("booth", function() {
        b(0, 0, -2.6, 6.4, 6.0, 0.2, WHITE, 3); for (var i = 0; i < 12; i++) b(-2.75 + i * 0.5, 0.5, -2.48, 0.24, 5.0, 0.06, h("#d9ddd4"), 0); [-1, 1].forEach(function(k) { b(k * 3.1, 0, -1.9, 0.2, 6.0, 1.4, WHITE, 3); b(k * 3.1, 0, 1.6, 0.2, 6.0, 0.2, WHITE, 3); b(k * 3.1, 5.8, -0.4, 0.2, 0.2, 4.2, WHITE, 3); });
        b(0, 5.8, 1.6, 6.4, 0.5, 0.2, WHITE, 3); b(0, 5.98, 1.71, 6.4, 0.12, 0.02, LIME, 3); sign("temp", 2.3, 5.4, 1.72, 1.1, 0.48); b(0, 0, -0.4, 6.4, 0.06, 4.4, h("#c4cbc0"), 2); [-2, 0, 2].forEach(function(x) { b(x, 5.3, -2.42, 1.4, 0.16, 0.08, h("#fffbe8"), 7); });
    });
    K.group("gun", function() { P.pipe([0, 0, 0.12], [0, 0, 0.55], 0.07, 0.1, DARK, 3, 14); P.pipe([0, 0, 0], [0, 0, 0.12], 0.03, 0.05, STEEL, 10, 12); b(0, -0.3, 0.45, 0.1, 0.34, 0.14, DARK, 3); P.tube(K.curve([[0, -0.3, 0.45], [0, -0.7, 0.7], [0, -1.6, 0.8]]), 0.035, 12, 8, DARK, 0); });
    K.group("mast", function() { b(0, 0, 0, 0.16, 5.2, 0.16, STEEL, 2); b(0, 0, 0, 0.7, 0.1, 0.7, DARK, 3); });

    // 둘레의 것
    K.group("pallet", function() { for (var i = 0; i < 5; i++) b(0, 0.24, -0.9 + i * 0.45, 2.6, 0.07, 0.3, WOOD, 1); [-1.1, 0, 1.1].forEach(function(x) { b(x, 0.07, 0, 0.16, 0.17, 2.1, WOOD, 1); b(x, 0, 0, 0.3, 0.07, 2.1, WOOD, 1); }); });
    K.group("stack", function() { for (var i = 0; i < 9; i++) b(P.rand(-0.04, 0.04), 0.31 + i * 0.075, P.rand(-0.04, 0.04), 2.5, 0.055, 1.9, i === 3 || i === 7 ? h("#d6a64e") : STEEL, 2); });
    K.group("crate", function() { b(0, 0.31, 0, 1.9, 1.3, 1.5, h("#c99f6c"), 11); b(0, 1.0, 0, 1.92, 0.12, 1.52, h("#ead9b8"), 0); b(0, 0.31, 0, 0.12, 1.31, 1.52, h("#ead9b8"), 0); });
    K.group("drum", function() { P.turn([[0, 0], [0.6, 0], [0.6, 0.6], [0.64, 0.64], [0.6, 0.68], [0.6, 1.28], [0.64, 1.32], [0.6, 1.36], [0.6, 2.0], [0.56, 2.0], [0.56, 1.92], [0, 1.92]], 26, [1, 1, 1], 3); });
    K.group("rack", function() { [-1.5, 1.5].forEach(function(x) { [-0.5, 0.5].forEach(function(z) { b(x, 0, z, 0.12, 5, 0.12, DARK, 3); }); }); [0.5, 2, 3.5, 4.9].forEach(function(y) { b(0, y, 0, 3.1, 0.1, 1.1, GRAY, 2); }); [[-1, 0.6, RED], [0, 0.6, BLUE], [1, 0.6, LIME], [-0.9, 2.1, BLUE], [0.5, 2.1, LIME], [-0.4, 3.6, RED], [0.9, 3.6, WHITE]].forEach(function(q) { s(q[0], q[1], 0, 0.8, 0.6, 0.8, 0.06, q[2]); }); });
    K.group("lift", function() { // 지게차. 앞이 -x
        s(0.5, 0.5, 0, 2.6, 1.3, 1.9, 0.2, LIME); s(1.5, 0.9, 0, 0.9, 1.5, 1.8, 0.2, DARK); b(0.5, 1.8, 0, 0.9, 0.2, 1.0, DARK); b(0.95, 1.9, 0, 0.2, 0.9, 1.0, DARK); [[-0.5, 0.85], [-0.5, -0.85], [1.6, 0.85], [1.6, -0.85]].forEach(function(q) { P.pipe([q[0], 1.7, q[1]], [q[0] * 0.86 + 0.1, 4.2, q[1]], 0.06, 0.06, DARK, 3, 8); }); b(0.55, 4.2, 0, 2.2, 0.1, 1.9, DARK, 3);
        [[-0.5, 0.95, 0.52], [-0.5, -0.95, 0.52], [1.6, 0.9, 0.42], [1.6, -0.9, 0.42]].forEach(function(q) { P.pipe([q[0], q[2], q[1] - 0.18], [q[0], q[2], q[1] + 0.18], q[2], q[2], DARK, 0, 24); P.pipe([q[0], q[2], q[1] - 0.2], [q[0], q[2], q[1] + 0.2], q[2] * 0.45, q[2] * 0.45, WHITE, 3, 16); }); [-0.45, 0.45].forEach(function(z) { b(-1.05, 0.1, z, 0.16, 4.6, 0.16, STEEL, 2); b(-2.0, 0.18, z, 1.9, 0.08, 0.24, STEEL, 2); }); b(-1.12, 0.3, 0, 0.1, 1.2, 1.5, STEEL, 2);
    });
    K.group("scrap", function() { b(0, 0, 0, 2.2, 0.1, 1.6, BLUE, 3); [[0, 0.78, 2.2, 0.08], [0, -0.78, 2.2, 0.08]].forEach(function(q) { b(q[0], 0.1, q[1], q[2], 1.1, q[3], BLUE, 3); }); [-1.08, 1.08].forEach(function(x) { b(x, 0.1, 0, 0.08, 1.1, 1.6, BLUE, 3); }); for (var i = 0; i < 26; i++) turned(K.times(K.move(P.rand(-0.85, 0.85), P.rand(0.8, 1.35), P.rand(-0.55, 0.55)), K.spin([P.rand(-1, 1), P.rand(-1, 1), P.rand(-1, 1)], P.rand(0, 3))), function() { P.box(0, 0, 0, P.rand(0.2, 0.7), 0.025, P.rand(0.08, 0.3), STEEL, 2); }); });
    K.group("spark", function() { P.box(0.5, 0, 0, 1, 0.022, 0.022, [1, 1, 1], 7); });
    // 사람(키 4.3). 앞이 +x
    var person = function(top, low, cap, reach) {
        [-0.11, 0.11].forEach(function(z) { P.tube(K.curve([[0, 0.86, z], [0.03, 0.46, z * 1.2], [0, 0.08, z * 1.25]]), 0.085, 6, 10, low, 0); P.slab(0.05, 0.05, z * 1.25, 0.27, 0.1, 0.13, 0.04, DARK, 0); });
        P.turn([[0, 1.48], [0.09, 1.46], [0.18, 1.38], [0.215, 1.1], [0.21, 0.82], [0, 0.8]], 18, top, 0); P.turn([[0.216, 1.0], [0.22, 1.0], [0.22, 1.07], [0.216, 1.07]], 18, LIME, 0);
        [-1, 1].forEach(function(k) { P.tube(K.curve([[0, 1.38, k * 0.18], [0.06, 1.14, k * 0.26], [0.18 + reach, 1.0 + reach * 0.4, k * 0.2]]), 0.06, 8, 9, top, 0); P.orb(0.2 + reach, 1.0 + reach * 0.4, k * 0.2, 0.065, 0.06, 0.06, 6, 9, h("#e9e2cf"), 0); });
        P.pipe([0, 1.44, 0], [0, 1.56, 0], 0.06, 0.06, SKIN, 0, 10); P.orb(0.01, 1.65, 0, 0.13, 0.15, 0.13, 10, 14, SKIN, 0); P.orb(0, 1.7, 0, 0.15, 0.13, 0.15, 10, 14, cap, 3); P.slab(0.1, 1.69, 0, 0.26, 0.025, 0.24, 0.01, cap, 3);
    };
    K.group("man_0", function() { person(h("#2f3a55"), h("#2f3a55"), LIME, 0.12); }); K.group("man_1", function() { person(h("#3f4a45"), h("#59635d"), WHITE, 0.2); }); K.group("man_2", function() { person(h("#c84a2e"), h("#2f3a55"), LIME, 0.0); });
    K.group("cat", function() { P.orb(0, 0.15, 0, 0.34, 0.17, 0.22, 10, 16, h("#e8a55a"), 0); P.orb(0.28, 0.17, 0.13, 0.14, 0.12, 0.13, 8, 12, h("#e8a55a"), 0); [-0.07, 0.07].forEach(function(z) { P.pipe([0.27, 0.26, 0.13 + z], [0.27, 0.36, 0.13 + z], 0.05, 0.005, h("#e8a55a"), 0, 6); }); P.tube(K.curve([[-0.3, 0.1, 0.02], [-0.3, 0.08, 0.24], [0, 0.07, 0.3], [0.2, 0.07, 0.3]]), 0.05, 12, 8, h("#f3e0c2"), 0); });

    // ------------------------------------------------------------------ 규격품
    K.group("p_plate", function() { P.set(K.spin([1, 0, 0], -Math.PI / 2)); [0, 1, 2].forEach(function(k) { P.prism(R(-1.15 + k * 0.12, -0.8 + k * 0.1, 1.15 + k * 0.12, 0.8 + k * 0.1), 0.08 - k * 0.04, 0.115 - k * 0.04, [1, 1, 1], 20, null, true); }); P.set(); });
    K.group("p_angle", function() { [[-0.75, 0, 0.3, 0.2], [0.62, 0, -0.35, -0.5], [0.1, 0, 0.85, 0.9]].forEach(function(q) { turned(K.at(q[0], q[1], q[2], q[3]), function() { b(0, 0, 0.24, 0.5, 0.06, 0.62, STEEL, 2); b(0, 0, -0.06, 0.5, 0.66, 0.06, STEEL, 2); P.pipe([0, 0.058, 0.34], [0, 0.066, 0.34], 0.08, 0.08, DARK, 0, 18); P.pipe([0, 0.44, -0.034], [0, 0.44, -0.026], 0.08, 0.08, DARK, 0, 18); turned(K.move(0.2, 0.05, -0.03), function() { P.prism([[0, 0], [0.012, 0], [0.012, 0.3]], 0, 0.3, STEEL, 2); }); }); }); });
    K.group("p_bolts", function() { [[0, 0, -0.62, 2.2, 0.06], [0, 0, 0.62, 2.2, 0.06]].forEach(function(q) { b(q[0], 0, q[2], q[3], 0.4, q[4], BLUE, 3); }); b(0, 0, 0, 2.2, 0.05, 1.28, BLUE, 3); [-1.08, -0.36, 0.36, 1.08].forEach(function(x) { b(x, 0, 0, 0.06, 0.4, 1.28, BLUE, 3); }); for (var i = 0; i < 48; i++) { var c = i % 3; turned(K.times(K.move(-0.72 + c * 0.72 + P.rand(-0.2, 0.2), P.rand(0.14, 0.34), P.rand(-0.44, 0.44)), K.spin([P.rand(-0.4, 0.4), 1, P.rand(-0.4, 0.4)], P.rand(0, 6))), function() { if (c === 1) { P.turn([[0.045, -0.04], [0.095, -0.04], [0.095, 0.04], [0.045, 0.04], [0.045, -0.04]], 6, STEEL, 10); } else { P.pipe([-0.15, 0, 0], [0.1, 0, 0], 0.036, 0.036, c ? h("#d6a64e") : STEEL, 10, 8); P.pipe([0.1, 0, 0], [0.16, 0, 0], 0.085, 0.085, c ? h("#d6a64e") : STEEL, 10, 6); } }); } });
    K.group("p_ruler", function() { b(0, 0, 0, 2.7, 0.03, 0.34, STEEL, 2); for (var i = 0; i <= 60; i++) b(-1.28 + i * 0.0427, 0.03, 0.17 - (i % 10 ? i % 5 ? 0.03 : 0.05 : 0.075), 0.008, 0.003, i % 10 ? i % 5 ? 0.06 : 0.1 : 0.15, DARK, 0); P.pipe([1.24, 0.028, -0.02], [1.24, 0.034, -0.02], 0.05, 0.05, DARK, 0, 16); });
    K.group("p_caliper", function() { b(0.1, 0, 0, 2.5, 0.07, 0.2, STEEL, 2); turned(K.spin([1, 0, 0], -Math.PI / 2), function() { P.prism([[-1.15, 0.1], [-1.15, -0.72], [-1.06, -0.72], [-0.9, -0.1], [-0.9, 0.1]], 0, 0.07, STEEL, 2); P.prism([[-1.05, 0.1], [-1.1, 0.42], [-0.98, 0.1]], 0, 0.07, STEEL, 2); P.prism([[-0.35, 0.16], [-0.35, -0.72], [-0.44, -0.72], [-0.6, -0.16], [0.42, -0.16], [0.42, 0.16]], 0, 0.11, STEEL, 2); P.prism([[-0.45, 0.16], [-0.4, 0.42], [-0.52, 0.16]], 0, 0.11, STEEL, 2); }); b(0.02, 0.11, 0, 0.62, 0.05, 0.26, DARK, 3); b(0.0, 0.16, 0, 0.42, 0.004, 0.16, h("#cddcc4"), 0); for (var i = 0; i < 30; i++) b(0.5 + i * 0.026, 0.07, 0.06, 0.006, 0.002, i % 5 ? 0.05 : 0.09, DARK, 0); P.pipe([0.36, 0.11, -0.2], [0.36, 0.2, -0.2], 0.06, 0.06, DARK, 3, 14); });
    K.group("p_chips", function() { ["#ff5c39", "#ffb52e", "#d4f032", "#38b48b", "#3d6cff", "#8d6bff", "#f3f4ee", "#23272d"].forEach(function(c, i) { turned(K.times(K.move(-0.1, 0.02 + i * 0.022, 0.75), K.spin([0, 1, 0], 0.95 - i * 0.27)), function() { P.slab(0, 0, -0.75, 0.42, 0.018, 1.5, 0.008, h(c), 3); }); }); P.pipe([-0.1, 0, 0.7], [-0.1, 0.24, 0.7], 0.06, 0.06, STEEL, 10, 16); });
    K.group("p_pegs", function() { b(0, 0, 0, 2.3, 0.04, 1.6, WHITE, 3); });
    return K;
}
