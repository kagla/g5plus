// 책방 첫 화면: 책을 뽑고, 다음 문장을 맞히고, 맞힌 책은 책등이 제목으로 바뀐다. 자료는 index.php 끝의 #bk_data
(function() {
    var box = document.querySelector(".bk_now"), data = document.getElementById("bk_data");
    if (!box || !data) return;
    var books = JSON.parse(data.textContent), first = box.querySelector(".first"), list = box.querySelector(".choices"), answer = box.querySelector(".answer"), ask = box.querySelector(".ask"), flood = box.querySelector(".flood"), count = box.querySelector(".count b"), shelf = box.querySelector(".shelf"), now = +box.dataset.now;
    var spines = [].slice.call(shelf.querySelectorAll("a")), form = document.forms.fnext, wrong = box.dataset.wrong, calm = matchMedia("(prefers-reduced-motion: reduce)").matches;

    // 맞힌 책은 이 브라우저에 적어 둔다
    var KEY = "bk_done", done = [];
    try { done = JSON.parse(localStorage.getItem(KEY)) || []; } catch (e) {}
    function make(tag, name, html) { var el = document.createElement(tag); if (name) el.className = name; if (html != null) el.innerHTML = html; return el; }

    function mark(i) { // 책등: 맞히기 전에는 첫 낱말, 맞힌 뒤에는 제목
        var is_done = done.indexOf(books[i].id) > -1;
        spines[i].classList.toggle("is_done", is_done);
        spines[i].firstElementChild.innerHTML = is_done ? books[i].title : books[i].word;
        count.textContent = books.filter(function(b) { return done.indexOf(b.id) > -1; }).length;
    }

    function write(text) { // 첫 문장이 낱말 하나씩 나온다
        first.textContent = "";
        text.split(" ").forEach(function(word, i, all) {
            var el = make("span", "word", word);
            el.style.setProperty("--d", Math.min(i * 45, 900 * i / all.length) + "ms");
            first.appendChild(el);
            first.appendChild(document.createTextNode(" "));
        });
    }

    function fit() { // 책장까지 한 화면에 들어오도록 첫 문장의 글자를 줄인다
        var room = Math.max(innerHeight - (innerWidth > 768 ? 0 : 56), 640);
        for (var k = 1; k > 0.6; k -= 0.05) {
            first.style.setProperty("--fit", k.toFixed(2));
            if (box.offsetHeight <= room + 1 || parseFloat(getComputedStyle(first).fontSize) < 22) break;
        }
    }

    function pick(i, quiet) {
        var book = books[i];
        now = i;
        box.classList.remove("is_solved", "is_flood");
        box.style.setProperty("--c", book.color);
        box.style.setProperty("--k", book.ink);
        document.documentElement.style.setProperty("--on", book.ink); // 바탕이 번지면 위쪽 메뉴도 같은 글자색이 된다
        spines.forEach(function(a, k) { if (k === i) a.setAttribute("aria-current", "true"); else a.removeAttribute("aria-current"); });
        if (!quiet) { first.style.setProperty("--n", book.n); write(book.first); }
        list.textContent = "";
        book.choices.forEach(function(choice, k) {
            var li = make("li"), button = make("button", "", "<span>" + choice.text + "</span>");
            button.type = "button";
            button.addEventListener("click", function() { if (choice.name) miss(li, button, choice); else solve(li); });
            li.style.setProperty("--d", (quiet ? 0 : 250 + k * 70) + "ms");
            li.appendChild(button);
            list.appendChild(li);
        });
        answer.hidden = true;
        ask.hidden = false;
        if (form) { form.ca_name.value = book.word; }
        document.querySelectorAll(".bk_write .before").forEach(function(el) { el.innerHTML = book.first; });
        fit();
    }

    function miss(li, button, choice) { // 손님이 쓴 문장을 골랐다
        if (li.classList.contains("is_miss")) return;
        li.classList.add("is_miss");
        li.appendChild(make("a", "by", choice.name.replace(/님$/, "") + wrong)).href = choice.href;
    }

    function solve(li) {
        var book = books[now], from = spines[now].getBoundingClientRect(), all = box.getBoundingClientRect();
        if (box.classList.contains("is_solved")) return;
        if (done.indexOf(book.id) < 0) done.push(book.id);
        try { localStorage.setItem(KEY, JSON.stringify(done)); } catch (e) {}
        mark(now);
        li.classList.add("is_true");
        [].forEach.call(list.children, function(el, k) { if (book.choices[k].name) miss(el, el.firstChild, book.choices[k]); });
        flood.style.setProperty("--x", from.left - all.left + "px");
        flood.style.setProperty("--r", all.right - from.right + "px");
        flood.style.setProperty("--y", from.top - all.top + "px");
        flood.getBoundingClientRect(); // 책등 자리에서 번지기 시작하도록 자리를 먼저 잡는다
        box.classList.add("is_solved", "is_flood");
        answer.innerHTML = '<a href="' + book.href + '" class="cover" tabindex="-1" aria-hidden="true"><img src="' + book.img + '" alt=""></a><div><h3><a href="' + book.href + '">' + book.title + '</a></h3><p>' + book.by + ", " + book.year + '</p><p class="buy">' + (book.off ? "품절" : '<button type="button" class="add" data-cart="' + book.id + '" data-qty="1">' + book.price + ' 담기<span class="sound_only"> ' + book.title + "</span></button>") + '<button type="button" class="next">다음 책</button></p></div>';
        answer.querySelector(".next").addEventListener("click", function() { pick(next()); });
        answer.hidden = false;
        ask.hidden = true;
    }

    function next() { // 아직 못 맞힌 책 가운데 오른쪽에 있는 것
        for (var k = 1; k <= books.length; k++) if (done.indexOf(books[(now + k) % books.length].id) < 0) return (now + k) % books.length;
        return (now + 1) % books.length;
    }

    spines.forEach(function(a, i) {
        mark(i);
        a.addEventListener("click", function(e) {
            if (e.ctrlKey || e.metaKey || e.shiftKey) return;
            e.preventDefault();
            if (i !== now || box.classList.contains("is_solved")) pick(i);
            if (shelf.scrollWidth > shelf.clientWidth) shelf.scrollTo({left: a.offsetLeft - shelf.clientWidth / 2 + a.offsetWidth / 2, behavior: calm ? "auto" : "smooth"});
        });
    });
    shelf.addEventListener("keydown", function(e) {
        var i = spines.indexOf(document.activeElement) + (e.key === "ArrowRight" ? 1 : e.key === "ArrowLeft" ? -1 : 0);
        if (i !== spines.indexOf(document.activeElement) && spines[i]) { spines[i].focus(); e.preventDefault(); }
    });
    pick(now, true);
    write(books[now].first);
    fit();
    addEventListener("resize", fit);
    if (document.fonts) document.fonts.ready.then(fit);
    shelf.scrollLeft = spines[now].offsetLeft - shelf.clientWidth / 2 + spines[now].offsetWidth / 2;

    // 이어 쓰기: 적은 문장이 제목이자 본문이 된다
    if (form) form.addEventListener("submit", function(e) {
        form.wr_subject.value = form.wr_subject.value.trim();
        form.wr_content.value = form.wr_subject.value;
        var token = form.wr_subject.value && get_write_token("next");
        if (!token) { e.preventDefault(); return; }
        if (!form.token) form.insertAdjacentHTML("afterbegin", '<input type="hidden" name="token">');
        form.token.value = token;
        form.querySelector("button").disabled = true;
    });
})();
