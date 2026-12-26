// 미용실 테마 첫 화면의 움직임. 값은 biz/motion.js 가 준다.
(function(m) {
    var hex = function(s) { var n = parseInt(s.trim().replace("#", ""), 16); return [(n >> 16 & 255) / 255, (n >> 8 & 255) / 255, (n & 255) / 255]; };
    var blend = function(a, b, t) { return a.map(function(v, i) { return v + (b[i] - v) * t; }); };
    var css = function(c) { return "rgb(" + c.map(function(v) { return Math.round(v * 255); }).join(",") + ")"; };

    // 1. 머릿결. 뒤에서 본 머리에 머리카락 수천 올을 그린다.
    var box = document.querySelector(".hr_top");
    if (box) {
        var canvas = box.querySelector("canvas"), hello = box.querySelector(".hello"), looks = [].slice.call(box.querySelectorAll(".look")), buttons = [].slice.call(box.querySelectorAll(".dye button"));
        // 머리 모양: 늘어진 길이, 물결 크기, 물결 수, 말림, 뭉침, 부풀기, 안으로 굽기
        var SHAPE = {"생머리": [1.95, 0.012, 5, 0.3, 0.25, 0, 0], "웨이브": [1.8, 0.075, 6.2, 0.6, 0.4, 0.3, 0], "곱슬": [1.15, 0.062, 13, 1, 0.94, 0.9, 0], "단발": [0.5, 0.01, 5, 0.2, 0.15, 0.2, 1]};
        var steps = looks.map(function(el) {
            var button = el.classList.contains("dye") ? buttons[0] : null, color = (button || el).getAttribute("data-color") || "#2b1d1a,#6a4a3c,#eadfd6";
            return {shape: SHAPE[el.getAttribute("data-look")] || null, color: color.split(",").map(hex)};
        });
        // 염색은 바로 앞의 머리 모양을 그대로 쓴다
        steps.forEach(function(step, i) { if (!step.shape) step.shape = i ? steps[i - 1].shape : SHAPE["생머리"]; });
        var count = steps.length, FROM = 0.09, TO = 0.99, at = 0, shape = steps[0].shape.slice(), color = steps[0].color.slice(), cut = -1, from = null, dyed = null;

        m.scene(box, function(p) {
            at = p;
            var spot = m.clamp((p - FROM) / (TO - FROM), 0, 0.9999) * count, i = Math.floor(spot), next = Math.min(count - 1, i + 1), t = m.ease(spot - i, 0.66, 1);
            var a = steps[i], b = steps[next];
            // 짧아질 때는 머리카락이 잘려 떨어진다
            var falling = b.shape[0] < a.shape[0] - 0.4 && b.shape[6] > a.shape[6];
            shape = a.shape.map(function(v, k) { return falling && t > 0.02 && k !== 1 ? (k === 0 ? b.shape[0] : m.mix(v, b.shape[k], m.ease(t, 0, 0.5))) : m.mix(v, b.shape[k], t); });
            cut = falling && t > 0.02 && t < 0.99 ? t : -1;
            from = a.shape;
            color = [0, 1, 2].map(function(k) { return blend(a.color[k], b.color[k], t); });
            var out = m.ease(p, 0.03, FROM), now = p < FROM - 0.01 ? -1 : spot - i > 0.83 ? next : i;
            hello.style.opacity = 1 - out;
            hello.style.visibility = out > 0.99 ? "hidden" : "visible";
            looks.forEach(function(el, no) { el.classList.toggle("is_on", no === now); });
        });
        buttons.forEach(function(button) {
            button.addEventListener("click", function() {
                buttons.forEach(function(one) { one.setAttribute("aria-pressed", one === button); });
                steps[count - 1].color = button.getAttribute("data-color").split(",").map(hex);
            });
        });

        var gl = canvas.getContext("webgl", {alpha: true, antialias: true});
        if (!gl) box.classList.add("is_flat");
        else {
            var HEAD = "precision highp float; uniform mat3 turn; uniform vec3 at; uniform float size, ratio;" +
                "vec4 put(vec3 p) { vec3 q = turn * p * size + at; return vec4(q.x * 2.4 / ratio, q.y * 2.4, (-q.z * 40.5 - 20.0) / 39.5, -q.z); }";
            var HAIR = HEAD + "attribute vec4 a; attribute vec2 b; uniform float hang, amp, freq, curl, clump, puff, bend, time, gust, thick, fall, old; varying vec3 tan_; varying vec4 v;" +
                "vec3 hair(float l) {" +
                " float key = floor(a.x * 21.0 + 0.5) / 21.0, row = floor(a.y * 5.0 + 0.5) / 5.0, join = clump * smoothstep(0.1, 0.9, l), az = mix(a.x, key, join) * 2.05, q = 0.05 + mix(a.y, row, join * puff) * 1.05 + l / 0.74, on = min(q, 1.62), h = max(0.0, q - 1.62) * 0.74;" +
                " float shell = 1.05 + 0.13 * (1.0 - a.y) + 0.05 * (a.z - 0.5) * (1.0 - join * puff) + puff * (0.12 + 0.24 * fract(key * 7.3 + row * 3.1)) * smoothstep(0.4, 1.6, q), k = smoothstep(0.0, 1.2, h);" +
                " vec3 p = vec3(sin(on) * sin(az) * 0.63, cos(on) * 0.8, sin(on) * cos(az) * 0.7) * shell;" +
                " p.y -= h; p.x *= 1.0 - 0.14 * k * (1.0 - puff); p.z += 0.1 * k; p.xz *= 1.0 - bend * 0.34 * smoothstep(0.12, 0.6, h);" +
                " float w = amp * smoothstep(0.35, 1.3, l) * (0.7 + 0.6 * a.z), ph = mix(a.x * 3.0, key * 71.0 + row * 37.0 * puff, clump) + a.w * (0.7 + puff * 0.8);" +
                " p.x += w * sin(l * freq + ph); p.z += w * curl * cos(l * freq + ph);" +
                " p.x += (gust + 0.045 * sin(time * 0.9 + a.x * 1.7 + l * 1.3)) * h * h * 0.42; p.z += 0.05 * sin(time * 0.7 + a.x * 2.0) * h;" +
                " if (a.w > 0.975) p.x += 0.07 * sin(l * 2.0 + a.z * 6.0) * l;" + // 삐져나온 몇 올
                " return p; }" +
                "void main() {" +
                " float top = (1.57 - a.y * 1.05) * 0.74, end = (1.0 - 0.16 * a.z * a.z) * (1.0 - puff * (0.16 * abs(a.x) + 0.2 * fract(floor(a.x * 21.0 + 0.5) * 0.37))), len = (top + hang) * end, l = b.x * len;" +
                " if (fall >= 0.0) { len = (top + old) * end; l = mix(top + hang, len, b.x); }" +
                " vec3 p = hair(l), p2 = hair(l + 0.02);" +
                " if (fall >= 0.0) { vec3 d = vec3((a.w - 0.5) * 1.3 * fall, -fall * fall * (2.4 + a.z * 2.6), 0.5 * fall); p += d; p2 += d; }" +
                " vec4 c = put(p), c2 = put(p2); vec2 n = c2.xy / c2.w - c.xy / c.w; n.x *= ratio; n = length(n) > 0.0 ? normalize(vec2(-n.y, n.x)) : vec2(1.0, 0.0);" +
                " c.xy += vec2(n.x / ratio, n.y) * b.y * thick * c.w * (1.0 - 0.65 * pow(b.x, 3.0)) * (fall >= 0.0 ? 1.0 - fall : 1.0);" +
                " tan_ = normalize(turn * (p2 - p)); vec3 o = turn * vec3(sin(a.x * 2.05), 0.0, cos(a.x * 2.05)); v = vec4(l / max(len, 0.01), o.z, a.z, l); gl_Position = c; }";
            var HAIR_PAINT = "precision highp float; varying vec3 tan_; varying vec4 v; uniform vec3 root, tip;" +
                "void main() { vec3 t = normalize(tan_), h = normalize(vec3(-0.25, 0.75, 1.0)); float s = dot(t, h), sun = sqrt(max(0.0, 1.0 - s * s));" +
                " vec3 c = mix(root, tip, smoothstep(0.12, 1.0, v.x)) * (0.66 + 0.55 * v.z);" +
                " c *= mix(0.42, 1.08, smoothstep(-0.25, 0.85, v.y)) * (0.55 + 0.5 * sun);" +
                " c += (tip * 0.7 + 0.22) * pow(sun, 34.0) * 0.42 * (0.4 + v.z) + vec3(0.16) * pow(sun, 150.0) * v.z;" +
                " gl_FragColor = vec4(c, 1.0); }";
            var BODY = HEAD + "attribute vec3 p, d; varying vec3 n; void main() { n = turn * d; gl_Position = put(p); }";
            var BODY_PAINT = "precision highp float; varying vec3 n; uniform vec3 root, tip; void main() { float s = dot(normalize(n), normalize(vec3(-0.4, 0.7, 0.8))) * 0.5 + 0.5; gl_FragColor = vec4(mix(root, tip, s), 1.0); }";
            var make = function(vs, fs) {
                var pr = gl.createProgram(), u = {};
                [[gl.VERTEX_SHADER, vs], [gl.FRAGMENT_SHADER, fs]].forEach(function(row) { var s = gl.createShader(row[0]); gl.shaderSource(s, row[1]); gl.compileShader(s); if (!gl.getShaderParameter(s, gl.COMPILE_STATUS)) console.error(gl.getShaderInfoLog(s)); gl.attachShader(pr, s); });
                gl.linkProgram(pr);
                for (var i = gl.getProgramParameter(pr, gl.ACTIVE_UNIFORMS) - 1; i >= 0; i--) { var name = gl.getActiveUniform(pr, i).name; u[name] = gl.getUniformLocation(pr, name); }
                return {pr: pr, u: u};
            };
            var buffer = function(list) { var b = gl.createBuffer(); gl.bindBuffer(gl.ARRAY_BUFFER, b); gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(list), gl.STATIC_DRAW); return b; };
            var small = window.innerWidth < 769, STRANDS = small ? 2600 : 5200, SEG = small ? 30 : 38, one = (SEG + 1) * 2 + 2, data = new Float32Array(STRANDS * one * 6), o = 0, seed = 7;
            var rand = function() { seed = (seed * 16807) % 2147483647; return seed / 2147483647; };
            for (var i = 0; i < STRANDS; i++) {
                var a = [rand() * 2 - 1, Math.pow(rand(), 0.8), rand(), rand()], put = function(s, side) { data.set([a[0], a[1], a[2], a[3], s, side], o); o += 6; };
                put(0, -1);
                for (var s = 0; s <= SEG; s++) { put(s / SEG, -1); put(s / SEG, 1); }
                put(1, 1);
            }
            var strands = buffer(data);

            // 머리와 목, 어깨: 세로로 자른 너비를 이어 붙인 몸
            var line = [[0.86, 0.02, 0.02], [0.8, 0.28, 0.3], [0.55, 0.52, 0.58], [0.1, 0.63, 0.69], [-0.35, 0.52, 0.56], [-0.66, 0.31, 0.33], [-0.95, 0.27, 0.27], [-1.2, 0.34, 0.29], [-1.36, 0.62, 0.33], [-1.52, 0.98, 0.38], [-1.72, 1.18, 0.42], [-2.1, 1.2, 0.44], [-3.4, 1.02, 0.44]];
            var cut_at = function(y) { // y: 0~1
                var k = y * (line.length - 1), n = Math.min(line.length - 2, Math.floor(k)), t = k - n, g = function(j) { return line[Math.min(line.length - 1, Math.max(0, n + j))]; };
                return [0, 1, 2].map(function(c) { var a = g(-1)[c], b = g(0)[c], d = g(1)[c], e = g(2)[c]; return 0.5 * (2 * b + (d - a) * t + (2 * a - 5 * b + 4 * d - e) * t * t + (3 * b - a - 3 * d + e) * t * t * t); });
            };
            var skin = function(x, y) { var c = cut_at(Math.min(1, Math.max(0, y))), r = x * Math.PI * 2; return [Math.sin(r) * c[1], c[0], Math.cos(r) * c[2]]; }, body = [];
            var corner = function(x, y) {
                var p = skin(x, y), a = skin(x + 0.004, y), b = skin(x, y + 0.004), u = [a[0] - p[0], a[1] - p[1], a[2] - p[2]], v = [b[0] - p[0], b[1] - p[1], b[2] - p[2]];
                var n = [v[1] * u[2] - v[2] * u[1], v[2] * u[0] - v[0] * u[2], v[0] * u[1] - v[1] * u[0]], l = Math.hypot(n[0], n[1], n[2]) || 1;
                body.push(p[0], p[1], p[2], n[0] / l, n[1] / l, n[2] / l);
            };
            for (var y = 0; y < 60; y++) for (var x = 0; x < 48; x++) [[0, 0], [1, 0], [0, 1], [1, 0], [1, 1], [0, 1]].forEach(function(c) { corner((x + c[0]) / 48, (y + c[1]) / 60); });
            var bust = buffer(body), A = make(HAIR, HAIR_PAINT), B = make(BODY, BODY_PAINT), gust = 0, paper = color[2];
            gl.enable(gl.DEPTH_TEST);

            var use = function(pr, buf, list, stride) {
                gl.useProgram(pr.pr); gl.bindBuffer(gl.ARRAY_BUFFER, buf);
                list.forEach(function(row) { var loc = gl.getAttribLocation(pr.pr, row[0]); gl.enableVertexAttribArray(loc); gl.vertexAttribPointer(loc, row[1], gl.FLOAT, false, stride * 4, row[2] * 4); });
            };
            var resize = function() { var r = Math.min(window.innerWidth < 769 ? 2 : 1.6, window.devicePixelRatio || 1); canvas.width = canvas.offsetWidth * r; canvas.height = canvas.offsetHeight * r; gl.viewport(0, 0, canvas.width, canvas.height); };
            window.addEventListener("resize", resize);
            resize();
            var now = {root: color[0], tip: color[1], paper: color[2]};
            m.tick(function(time, step) {
                var rect = box.getBoundingClientRect();
                if (rect.bottom < 0 || rect.top > window.innerHeight) return;
                var ratio = canvas.width / canvas.height, narrow = window.innerWidth < 769, sec = m.calm ? 0 : time / 1000, spin = m.mouse.x * 0.3 + Math.sin(at * 7) * 0.22, c = Math.cos(spin), s = Math.sin(spin), k = m.calm ? 1 : 1 - Math.pow(0.88, step);
                gust += (m.clamp(-m.mouse.x * 0.35 - m.speed() * 0.004, -0.6, 0.6) - gust) * 0.05 * step;
                now = {root: blend(now.root, color[0], k), tip: blend(now.tip, color[1], k), paper: blend(now.paper, color[2], k)};
                box.style.setProperty("--paper", css(now.paper));
                box.style.setProperty("--tone", css(now.tip));
                var size = narrow ? Math.min(0.94, 2.5 * ratio * 0.82) : 1.46, pos = narrow ? [0, 1.66 - size, -6] : [0, 0.55, -6], turn = [c, 0, -s, 0, 1, 0, s, 0, c], dark = document.documentElement.getAttribute("data-color") === "dark";
                gl.clearColor(0, 0, 0, 0); gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);
                var common = function(pr) { gl.uniformMatrix3fv(pr.u.turn, false, turn); gl.uniform3fv(pr.u.at, pos); gl.uniform1f(pr.u.size, size); gl.uniform1f(pr.u.ratio, ratio); };
                use(B, bust, [["p", 3, 0], ["d", 3, 3]], 6); common(B);
                gl.uniform3fv(B.u.root, dark ? blend(now.paper, [0.08, 0.07, 0.09], 0.88) : blend(now.paper, [0.3, 0.2, 0.22], 0.42)); gl.uniform3fv(B.u.tip, dark ? blend(now.paper, [0.08, 0.07, 0.09], 0.62) : blend(now.paper, [1, 1, 1], 0.12));
                gl.drawArrays(gl.TRIANGLES, 0, body.length / 6);
                use(A, strands, [["a", 4, 0], ["b", 2, 4]], 6); common(A);
                ["hang", "amp", "freq", "curl", "clump", "puff", "bend"].forEach(function(name, n) { gl.uniform1f(A.u[name], shape[n]); });
                gl.uniform1f(A.u.time, sec); gl.uniform1f(A.u.gust, gust); gl.uniform1f(A.u.thick, (narrow ? 2.3 : 1.7) / canvas.offsetHeight * 2 * 0.62); gl.uniform1f(A.u.old, from ? from[0] : 1);
                gl.uniform3fv(A.u.root, now.root); gl.uniform3fv(A.u.tip, now.tip);
                gl.uniform1f(A.u.fall, -1); gl.drawArrays(gl.TRIANGLE_STRIP, 0, STRANDS * one);
                if (cut >= 0) {
                    ["amp", "freq", "curl", "clump", "puff"].forEach(function(name, n) { gl.uniform1f(A.u[name], from[n + 1]); });
                    gl.uniform1f(A.u.bend, 0); gl.uniform1f(A.u.fall, cut); gl.drawArrays(gl.TRIANGLE_STRIP, 0, STRANDS * one);
                }
            });
        }
    }

    // 2. 머리 길이를 누르면 값이 굴러서 바뀐다
    var price = document.querySelector(".hr_price");
    if (price) price.querySelectorAll("button").forEach(function(button) {
        button.addEventListener("click", function() {
            price.querySelectorAll("button").forEach(function(one) { one.setAttribute("aria-pressed", one === button); });
            price.querySelectorAll("[data-cost]").forEach(function(el) {
                var to = +el.getAttribute("data-cost").split(",")[button.getAttribute("data-long")], from = parseInt(el.textContent.replace(/\D/g, ""), 10), start = performance.now();
                (function step(now) { var t = m.calm ? 1 : m.ease(now - start, 0, 500); el.textContent = (Math.round((from + (to - from) * t) / 1000) * 1000).toLocaleString() + "원"; if (t < 1) requestAnimationFrame(step); })(start);
            });
        });
    });

    // 3. 다녀간 머리: 내리는 만큼 옆으로 간다. 폰에서는 손가락으로 민다.
    var style = document.querySelector(".hr_style");
    if (style) {
        var track = style.querySelector(".track");
        m.scene(style, function(p) { track.style.transform = window.innerWidth < 769 ? "" : "translate3d(" + -p * Math.max(0, track.scrollWidth - window.innerWidth) + "px, 0, 0)"; });
    }
})(siteMotion);
