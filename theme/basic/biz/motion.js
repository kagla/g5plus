// 스크롤과 마우스로 움직이는 첫 화면. site.php 에 'motion' => true 를 적은 테마만 불러온다.
// data-scene : 길게 세운 구역. 안의 .stage 가 화면에 붙어 있는 동안 0에서 1로 가는 값을 --p 로 넣는다. 길이는 style="--long:4" (화면 몇 장)
// data-pass  : 화면 아래로 들어와서 위로 나갈 때까지 0에서 1로 가는 값을 --v 로 넣는다.
// data-words : 글을 낱말로 나눠, 스크롤에 맞춰 하나씩 밝힌다.
// data-rise  : 화면에 들어오면 한 번 떠오른다. style="--d:0.1s" 로 늦출 수 있다.
// data-flow  : 옆으로 흐르는 글. 스크롤을 빨리 하면 빨리 흐른다. data-flow="-1" 은 반대로 흐른다.
// 테마의 자바스크립트는 siteMotion.scene(요소, 함수), siteMotion.pass(요소, 함수), siteMotion.tick(함수) 를 쓴다.
var siteMotion = (function() {
    var html = document.documentElement;
    var calm = window.matchMedia("(prefers-reduced-motion: reduce)").matches; // 움직임을 줄이도록 정한 사람에게는 스스로 움직이는 것을 보이지 않는다
    var items = [], ticks = [], speed = 0, last_y = window.scrollY, last_time = 0;
    var mouse = {x: 0, y: 0, to_x: 0, to_y: 0}; // 화면 가운데가 0, 끝이 -1 과 1

    function clamp(n, min, max) { return Math.min(max, Math.max(min, n)); }

    function add(el, kind, fn) {
        if (!el) return;
        var stage = kind === "scene" ? el.querySelector(".stage") : null;
        items.push({el: el, stage: stage, kind: kind, fn: fn, now: null, name: {scene: "--p", pass: "--v", words: "--t"}[kind]});
        measure();
    }

    function measure() {
        items.forEach(function(item) {
            var rect = item.el.getBoundingClientRect();
            item.top = rect.top + window.scrollY;
            item.height = rect.height;
            item.room = item.stage ? item.stage.offsetHeight : window.innerHeight;
        });
    }

    function goal(item) {
        var y = window.scrollY, vh = window.innerHeight;
        if (item.kind === "scene") return clamp((y - item.top) / Math.max(1, item.height - item.room), 0, 1);
        if (item.kind === "words") return clamp((y + vh * 0.86 - item.top) / (item.height + vh * 0.36), 0, 1);
        return clamp((y + vh - item.top) / (item.height + vh), 0, 1);
    }

    function frame(time) {
        var step = Math.min(4, (time - last_time) / 16.7 || 1), ease = 1 - Math.pow(0.86, step);
        last_time = time;
        speed += ((window.scrollY - last_y) - speed) * 0.2;
        last_y = window.scrollY;
        mouse.x += (mouse.to_x - mouse.x) * ease * 0.6;
        mouse.y += (mouse.to_y - mouse.y) * ease * 0.6;

        items.forEach(function(item) {
            var to = goal(item), now = item.now === null || calm ? to : item.now + (to - item.now) * ease;
            if (Math.abs(to - now) < 0.0003) now = to;
            if (now === item.now) return;
            item.now = now;
            item.el.style.setProperty(item.name, now.toFixed(4));
            if (item.fn) item.fn(now, item.el);
        });
        ticks.forEach(function(fn) { fn(time, step); });
        window.requestAnimationFrame(frame);
    }

    // 글자 사이의 줄바꿈과 태그는 그대로 두고 낱말만 <span class="w"> 로 감싼다.
    function split(el) {
        var walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT), nodes = [], count = 0;
        while (walker.nextNode()) nodes.push(walker.currentNode);
        nodes.forEach(function(node) {
            var box = document.createDocumentFragment();
            node.textContent.split(/(\s+)/).forEach(function(word) {
                if (!word) return;
                if (/^\s+$/.test(word)) { box.appendChild(document.createTextNode(" ")); return; }
                var span = document.createElement("span");
                span.className = "w";
                span.style.setProperty("--i", count++);
                span.textContent = word;
                box.appendChild(span);
            });
            node.parentNode.replaceChild(box, node);
        });
        el.style.setProperty("--n", count + 3);
    }

    function flow(el) {
        var one = el.firstElementChild, x = 0, way = parseFloat(el.getAttribute("data-flow")) || 1, width = 0;
        function fill() {
            while (el.children.length > 1) el.removeChild(el.lastChild);
            width = one.getBoundingClientRect().width;
            if (!width) return;
            for (var i = Math.ceil(window.innerWidth / width); i > 0; i--) {
                var copy = one.cloneNode(true);
                copy.setAttribute("aria-hidden", "true");
                el.appendChild(copy);
            }
        }
        fill();
        window.addEventListener("resize", fill);
        if (document.fonts) document.fonts.ready.then(fill);
        if (calm) return;
        ticks.push(function(time, step) {
            if (!width) return;
            x = (x + way * (0.9 + Math.abs(speed) * 0.35) * step) % width;
            el.style.transform = "translate3d(" + (way > 0 ? -x : -width - x) + "px, 0, 0)";
        });
    }

    function start() {
        document.querySelectorAll("[data-words]").forEach(function(el) { split(el); add(el, "words"); });
        document.querySelectorAll("[data-pass]").forEach(function(el) { add(el, "pass"); });
        document.querySelectorAll("[data-scene]").forEach(function(el) {
            if (!items.some(function(item) { return item.el === el; })) add(el, "scene");
        });
        document.querySelectorAll("[data-flow]").forEach(flow);

        var watch = new IntersectionObserver(function(list) {
            list.forEach(function(entry) {
                if (!entry.isIntersecting) return;
                entry.target.classList.add("is_in");
                watch.unobserve(entry.target);
            });
        }, {rootMargin: "0px 0px -12% 0px"});
        document.querySelectorAll("[data-rise]").forEach(function(el) { watch.observe(el); });

        window.addEventListener("resize", measure);
        if (window.ResizeObserver) new ResizeObserver(measure).observe(document.body);
        window.addEventListener("mousemove", function(e) {
            mouse.to_x = e.clientX / window.innerWidth * 2 - 1;
            mouse.to_y = e.clientY / window.innerHeight * 2 - 1;
        }, {passive: true});
        measure();
        window.requestAnimationFrame(frame);
    }

    if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", start); else start();

    return {
        calm: calm,
        mouse: mouse,
        clamp: clamp,
        scene: function(el, fn) { add(el, "scene", fn); },
        pass: function(el, fn) { add(el, "pass", fn); },
        tick: function(fn) { ticks.push(fn); },
        speed: function() { return speed; },
        // a 와 b 사이에서 t(0~1) 만큼 간 값
        mix: function(a, b, t) { return a + (b - a) * t; },
        // t 가 from 에서 to 로 가는 동안 0에서 1로 부드럽게 가는 값
        ease: function(t, from, to) { t = clamp((t - from) / (to - from), 0, 1); return t * t * (3 - 2 * t); }
    };
})();
