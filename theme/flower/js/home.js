// 꽃집 테마 첫 화면의 움직임. 값은 biz/motion.js 가 준다.
(function(m) {
    // 1. 오늘 받을 수 있는 시간이 얼마나 남았는지
    var until = document.querySelector("[data-until]");
    if (until) {
        var time = until.getAttribute("data-until").split(":"), off = until.getAttribute("data-off").split(",");
        var say = function() {
            var now = new Date(), end = new Date();
            end.setHours(+time[0], +time[1], 0, 0);
            var left = Math.floor((end - now) / 60000), closed = off.indexOf(String(now.getDay())) >= 0, next = off.indexOf(String((now.getDay() + 1) % 7)) >= 0;
            if (!closed && left > 0) until.innerHTML = "<b>" + (left >= 60 ? Math.floor(left / 60) + "시간 " : "") + left % 60 + "분</b> 안에 주문하시면 오늘 저녁에 받으십니다";
            else until.textContent = next ? "지금 주문하시면 모레 받으십니다" : "지금 주문하시면 내일 받으십니다";
        };
        say();
        setInterval(say, 20000);
    }

    // 2. 스크롤하면 피는 장미. 꽃잎은 식 하나로 그린다(폴 나일랜더의 장미 곡면).
    var box = document.querySelector(".fl_bloom");
    if (!box) return;
    var canvas = box.querySelector("canvas"), hello = box.querySelector(".hello"), picks = [].slice.call(box.querySelectorAll(".picks li"));
    var gl = canvas.getContext("webgl", {alpha: true, antialias: true});
    var hex = function(s) { var n = parseInt(s.replace("#", ""), 16); return [(n >> 16 & 255) / 255, (n >> 8 & 255) / 255, (n & 255) / 255]; };
    var blend = function(a, b, t) { return a.map(function(v, i) { return v + (b[i] - v) * t; }); };
    var css = function(c) { return "rgb(" + c.map(function(v) { return Math.round(v * 255); }).join(",") + ")"; };
    var tones = picks.map(function(li) {
        var c = (li.getAttribute("data-color") || "").split(",").map(function(s) { return s.trim(); });
        var tone = (c.length > 2 && c.slice(0, 3).every(function(s) { return /^#[0-9a-f]{6}$/i.test(s); }) ? c.slice(0, 3) : ["#ff9bb4", "#cf3f6b", "#ffeef0"]).map(hex);
        tone.push([c[3] === "튤립" ? 1 : 0]);
        return tone;
    });
    if (!tones.length) tones = [["#ff9bb4", "#cf3f6b", "#ffeef0"].map(hex).concat([[0]])];
    var count = Math.max(1, picks.length), at = 0, tone = tones[0], page = [1, 1, 1];
    var readPage = function() { var c = getComputedStyle(document.body).backgroundColor.match(/[\d.]+/g); page = [c[0] / 255, c[1] / 255, c[2] / 255]; };
    readPage();

    var FROM = 0.13, TO = 0.88; // 상품이 나오는 구간
    m.scene(box, function(p) {
        at = p;
        var spot = m.clamp((p - FROM) / (TO - FROM), 0, 0.9999) * count, i = Math.floor(spot), t = m.ease(spot - i, 0.78, 1), next = Math.min(count - 1, i + 1);
        tone = [0, 1, 2, 3].map(function(k) { return blend(tones[i][k], tones[next][k], t); });
        var out = m.ease(p, 0.05, FROM);
        hello.style.opacity = 1 - out;
        hello.style.transform = "translateY(" + -out * 60 + "px)";
        hello.style.visibility = out > 0.99 ? "hidden" : "visible";
        picks.forEach(function(li, no) { li.classList.toggle("is_on", p > FROM - 0.01 && p < 0.93 && no === (spot - i > 0.88 ? next : i)); });
        box.style.setProperty("--paper", css(blend(tone[2], page, m.ease(p, 0.93, 1))));
        box.style.setProperty("--tone", css(blend(tone[0], page, m.ease(p, 0.93, 1))));
    });
    new MutationObserver(function() { setTimeout(readPage, 50); }).observe(document.documentElement, {attributes: true, attributeFilter: ["data-color"]});
    if (!gl) { box.classList.add("is_flat"); return; }

    var HEAD = "precision highp float; uniform mat3 turn; uniform vec3 at; uniform float size, ratio; varying vec3 n, q; varying float edge;" +
        "void put(vec3 p, vec3 normal) { q = turn * p * size + at; n = turn * normal; gl_Position = vec4(q.x * 2.4 / ratio, q.y * 2.4, (-q.z * 40.5 - 20.0) / 39.5, -q.z); }";
    var ROSE = HEAD + "attribute vec2 a; uniform float bloom, tulip;" +
        "vec3 rose(float x, float t) {" +
        " float in_ = (t + 6.2832) / 53.4, open = smoothstep(0.0, 1.0, clamp(bloom * 1.8 - in_ * 0.8, 0.0, 1.0));" +
        " float f = 1.5708 * exp(-t / 25.1327) * mix(0.45, 1.0, open);" +
        " float w = 1.0 - mod(3.6 * t, 6.2831853) / 3.14159265, k = 1.25 * w * w - 0.25, X = 1.0 - 0.5 * k * k;" +
        " float s = 1.27689 * x - 1.0, y = 1.95653 * x * x * s * s * sin(f), r = X * (x * sin(f) + y * cos(f));" +
        " vec3 full = vec3(r * sin(t), X * (x * cos(f) - y * sin(f)), r * cos(t));" +
        // 오므린 모양: 달걀처럼 겹친 껍질. 봉오리와 튤립에 쓴다.
        " float o = mix(0.44, 0.62, tulip) * sin(mix(2.95, 2.36, tulip) * pow(x, 0.72)) * (1.0 - in_ * 0.72) * (1.0 + 0.07 * (1.0 - w * w));" +
        " vec3 shut = vec3(o * sin(t), x * mix(1.15, 1.42, tulip) * (1.0 - mix(0.12, 0.3, tulip) * w * w) * (1.0 - in_ * 0.12), o * cos(t));" +
        " return mix(full, shut, max(1.0 - open, tulip)); }" +
        "void main() { vec3 p = rose(a.x, a.y); vec3 c = cross(rose(a.x + 0.01, a.y) - p, rose(a.x, a.y + 0.01) - p); edge = a.x; put(p, length(c) > 0.0 ? normalize(c) : vec3(0.0, 1.0, 0.0)); }";
    var FORM = HEAD + "attribute vec3 p, d; attribute float e; void main() { edge = e; put(p, d); }";
    var PAINT = "precision highp float; varying vec3 n, q; varying float edge; uniform vec3 light, deep; uniform float shade;" +
        "void main() { vec3 v = normalize(-q), k = normalize(n); if (dot(k, v) < 0.0) k = -k;" +
        " float sun = dot(k, normalize(vec3(-0.45, 0.85, 0.6))) * 0.5 + 0.5, back = pow(1.0 - max(dot(k, v), 0.0), 2.5);" +
        " float body = smoothstep(0.1, 1.0, edge);" +
        " vec3 c = mix(deep, light, body * 0.72 + sun * 0.42 - 0.2 * shade);" +
        " c *= mix(1.0, 0.5 + sun * 0.58, shade); c += light * back * 0.16;" +
        " gl_FragColor = vec4(min(c, 1.0), 1.0); }";
    var make = function(vs) {
        var pr = gl.createProgram();
        [[gl.VERTEX_SHADER, vs], [gl.FRAGMENT_SHADER, PAINT]].forEach(function(row) {
            var s = gl.createShader(row[0]);
            gl.shaderSource(s, row[1]); gl.compileShader(s);
            if (!gl.getShaderParameter(s, gl.COMPILE_STATUS)) console.error(gl.getShaderInfoLog(s));
            gl.attachShader(pr, s);
        });
        gl.linkProgram(pr);
        var u = {};
        ["turn", "at", "size", "ratio", "bloom", "tulip", "light", "deep", "shade"].forEach(function(name) { u[name] = gl.getUniformLocation(pr, name); });
        return {pr: pr, u: u};
    };
    // 가로세로로 나눈 판의 점과 삼각형
    var sheet = function(nx, ny, fn, width) {
        var v = [], f = [];
        for (var y = 0; y <= ny; y++) for (var x = 0; x <= nx; x++) fn(x / nx, y / ny, v);
        for (y = 0; y < ny; y++) for (x = 0; x < nx; x++) { var o = y * (nx + 1) + x; f.push(o, o + 1, o + nx + 1, o + 1, o + nx + 2, o + nx + 1); }
        return {v: v, f: f, w: width};
    };
    var upload = function(mesh) {
        mesh.vb = gl.createBuffer(); gl.bindBuffer(gl.ARRAY_BUFFER, mesh.vb); gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(mesh.v), gl.STATIC_DRAW);
        mesh.fb = gl.createBuffer(); gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, mesh.fb); gl.bufferData(gl.ELEMENT_ARRAY_BUFFER, new Uint16Array(mesh.f), gl.STATIC_DRAW);
        mesh.n = mesh.f.length;
        return mesh;
    };
    var sub = function(a, b) { return [a[0] - b[0], a[1] - b[1], a[2] - b[2]]; };
    var cross = function(a, b) { return [a[1] * b[2] - a[2] * b[1], a[2] * b[0] - a[0] * b[2], a[0] * b[1] - a[1] * b[0]]; };
    var unit = function(a) { var l = Math.hypot(a[0], a[1], a[2]) || 1; return [a[0] / l, a[1] / l, a[2] / l]; };
    // 식으로 만든 면에 수직인 방향까지 넣는다
    var solid = function(nx, ny, fn, edge) {
        return sheet(nx, ny, function(x, y, v) {
            var p = fn(x, y), d = unit(cross(sub(fn(x + 0.01, y), fn(x - 0.01, y)), sub(fn(x, y + 0.01), fn(x, y - 0.01))));
            v.push(p[0], p[1], p[2], d[0], d[1], d[2], edge(x, y));
        }, 7);
    };
    var join = function(list) { var v = [], f = []; list.forEach(function(one) { var o = v.length / 7; v = v.concat(one.v); f = f.concat(one.f.map(function(i) { return i + o; })); }); return {v: v, f: f, w: 7}; };
    var bend = function(y) { return [0.32 * y * y * 0.35, -y * 3.4, 0.12 * Math.sin(y * 3)]; }; // 줄기가 휜 모양
    var leaf = function(from, angle, long, wide, rise, fall) {
        var c = Math.cos(angle), s = Math.sin(angle);
        return solid(8, 16, function(x, y) {
            var side = (x - 0.5) * 2, w = wide * Math.pow(Math.max(0, Math.sin(Math.PI * Math.min(1, Math.max(0, y)))), 0.8) * (1 - y * 0.35) * side, out = y * long, up = rise * y - fall * y * y + Math.abs(side) * wide * 0.35 * Math.sin(Math.PI * y);
            return [from[0] + c * out - s * w, from[1] + up, from[2] + s * out + c * w];
        }, function(x, y) { return 0.45 + 0.4 * y + (Math.abs(x - 0.5) < 0.07 ? 0.25 : 0); });
    };
    var greens = [solid(9, 26, function(x, y) { var o = bend(y), a = x * Math.PI * 2, r = 0.045 + 0.05 * Math.exp(-y * 40); return [o[0] + Math.cos(a) * r, o[1], o[2] + Math.sin(a) * r]; }, function(x, y) { return 0.35 + y * 0.3; })];
    for (var i = 0; i < 5; i++) greens.push(leaf([0, 0.02, 0], i * 1.2566 + 0.3, 0.62, 0.1, 0.1, 0.42));
    greens.push(leaf(bend(0.3), 0.5, 1.15, 0.26, 0.75, 0.75), leaf(bend(0.46), 3.4, 1.25, 0.28, 0.8, 0.7), leaf(bend(0.66), 1.7, 1.1, 0.26, 0.7, 0.8));
    var green = upload(join(greens));
    var petal = upload(solid(8, 10, function(x, y) { var a = (x - 0.5) * 2, w = Math.sqrt(Math.max(0, 1 - Math.pow(Math.min(1, Math.max(0, y)) * 1.5 - 0.6, 2))) * 0.7 * a; return [w, (y - 0.5) * 1.5, 0.4 * a * a + 0.5 * (y - 0.4) * (y - 0.4)]; }, function(x, y) { return 0.3 + y * 0.8; }));
    var rose = upload(sheet(22, 31 * 20, function(x, y, v) { v.push(0.015 + x * 0.985, -6.2832 + y * 53.4); }, 2));
    var A = make(ROSE), B = make(FORM);
    gl.enable(gl.DEPTH_TEST);

    var use = function(one, mesh) {
        gl.useProgram(one.pr);
        gl.bindBuffer(gl.ARRAY_BUFFER, mesh.vb); gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, mesh.fb);
        (mesh.w === 2 ? [["a", 2, 0]] : [["p", 3, 0], ["d", 3, 12], ["e", 1, 24]]).forEach(function(row) {
            var loc = gl.getAttribLocation(one.pr, row[0]);
            gl.enableVertexAttribArray(loc); gl.vertexAttribPointer(loc, row[1], gl.FLOAT, false, mesh.w * 4, row[2]);
        });
        gl.uniform1f(one.u.ratio, canvas.width / canvas.height);
    };
    // 돌리기: 세로축(spin), 앞으로 숙이기(tilt), 옆으로 기울이기(roll). 세로로 적는다.
    var turn = function(spin, tilt, roll) {
        var a = Math.cos(spin), b = Math.sin(spin), c = Math.cos(tilt), d = Math.sin(tilt), e = Math.cos(roll), f = Math.sin(roll);
        return [e * a - f * d * b, f * a + e * d * b, -c * b, -f * c, e * c, d, e * b + f * d * a, f * b - e * d * a, c * a];
    };
    var put = function(one, t, pos, size, light, deep, shade) {
        gl.uniformMatrix3fv(one.u.turn, false, t); gl.uniform3fv(one.u.at, pos); gl.uniform1f(one.u.size, size);
        gl.uniform3fv(one.u.light, light); gl.uniform3fv(one.u.deep, deep); gl.uniform1f(one.u.shade, shade);
    };
    var resize = function() { var r = Math.min(window.innerWidth < 769 ? 2 : 1.5, window.devicePixelRatio || 1); canvas.width = canvas.offsetWidth * r; canvas.height = canvas.offsetHeight * r; gl.viewport(0, 0, canvas.width, canvas.height); };
    window.addEventListener("resize", resize);
    resize();

    var fall = [];
    for (i = 0; i < 26; i++) fall.push({x: (i * 0.618 % 1) * 2 - 1, y: i * 0.377 % 1, z: i * 0.271 % 1, s: 0.09 + (i * 0.733 % 1) * 0.1, w: 0.6 + (i * 0.531 % 1)});
    m.tick(function(time) {
        var rect = box.getBoundingClientRect();
        if (rect.bottom < 0 || rect.top > window.innerHeight) return;
        var sec = m.calm ? 0 : time / 1000, ratio = canvas.width / canvas.height, wide = 2.5 * ratio, small = window.innerWidth < 769;
        var bloom = m.clamp(0.06 + m.ease(at, 0.02, 0.62) * 0.94, 0, 1), open = m.ease(at, 0.05, 0.55), end = m.ease(at, 0.9, 1);
        var grow = m.mix(1.12, 1.5, open), pos = small ? [0, m.mix(-0.26, 1.02, m.ease(at, 0.06, 0.16)), -6] : [wide * m.mix(0.4, 0.42, open), m.mix(-0.15, -0.35, open), -6];
        if (small) grow = Math.min(1.12, wide * 0.86);
        grow *= 1 - tone[3][0] * (small ? 0.14 : 0.06);
        pos[1] += end * 0.5 - tone[3][0] * (small ? 0.42 : 0.12) + Math.sin(sec * 0.8) * 0.03;
        var t = turn(at * 5.2 + sec * 0.12 + m.mouse.x * 0.35, m.mix(m.mix(0.3, 1.02, open), 0.3, tone[3][0]) + m.mouse.y * 0.12 + Math.sin(sec * 0.6) * 0.03, m.mix(-0.14, -0.2, open));
        gl.clearColor(0, 0, 0, 0); gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);

        use(B, green); put(B, t, pos, grow, [0.42, 0.66, 0.36], [0.1, 0.3, 0.16], 0.9); gl.drawElements(gl.TRIANGLES, green.n, gl.UNSIGNED_SHORT, 0);
        use(A, rose); put(A, t, pos, grow, tone[0], tone[1], 0.8); gl.uniform1f(A.u.bloom, bloom); gl.uniform1f(A.u.tulip, m.ease(tone[3][0], 0, 1)); gl.drawElements(gl.TRIANGLES, rose.n, gl.UNSIGNED_SHORT, 0);

        // 떨어지는 꽃잎. 다 피면 많아진다.
        var many = Math.round(m.mix(3, 26, m.ease(at, 0.45, 0.95)));
        use(B, petal);
        fall.slice(0, many).forEach(function(one) {
            var y = (one.y + sec * 0.035 * one.w + at * 2.2 * one.w) % 1, x = (small ? one.x : 0.42 + one.x * 0.62) * wide * 1.05 + Math.sin(sec * one.w + one.y * 9 + at * 6) * 0.3;
            put(B, turn(sec * one.w + one.x * 5, sec * 0.7 * one.w + at * 9 + one.y * 7, one.z * 6), [x, 2.9 - y * 5.8, -6 + (one.z - 0.35) * 2.4], one.s, tone[0], tone[1], 0.35);
            gl.drawElements(gl.TRIANGLES, petal.n, gl.UNSIGNED_SHORT, 0);
        });
    });
})(siteMotion);
