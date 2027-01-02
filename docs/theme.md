# 테마 만들기

그누5프로 0.16.2 이상에서 쓸 테마를 만드는 방법이다. 사람과 코딩 도구(Codex 등)가 이 문서만 읽고 시작할 수 있게 썼다. 코드와 문서가 다르면 코드가 맞다.

## 꼭 지킬 것

1. **새 폴더 `theme/테마이름/` 안에서만 작업한다.** `theme/basic`과 본체(`bbs`, `shop`, `lib`, `adm` 등)는 고치지 않는다. 업데이트하면 덮어쓰인다.
2. **`theme/basic`을 통째로 복사하지 않는다.** 바꿀 파일만 둔다. 없는 파일은 기본 테마의 것이 대신 쓰이고, 본체를 업데이트하면 그 부분도 함께 좋아진다.
3. **다른 파일은 `get_theme_path()`로 불러온다.** `G5_THEME_PATH`로 바로 적으면 내 테마에 없는 파일을 찾지 못한다.
4. **예전 그누보드5의 `skin/`, `mobile/`, `*.skin.php`는 쓰지 않는다.** PC와 모바일이 파일 하나를 함께 쓰고, 화면 폭은 CSS로 맞춘다.
5. **색은 CSS 변수로만 쓴다.** 그래야 다크모드와 강조색이 함께 바뀐다.
6. **DB 구조를 바꾸지 않고, 뜻이 다른 기존 칸에 값을 넣지 않는다.**
7. **폼의 `name`, 숨긴 입력칸, 토큰, `id`는 그대로 둔다.** 글쓰기, 주문, 로그인이 이 값으로 동작한다.
8. **새 테마 폴더는 그누5프로 저장소에 커밋하지 않는다.** 이 저장소에는 기본 테마 `theme/basic`만 둔다. `git add -A`처럼 한꺼번에 올리는 명령을 쓰지 않는다. 테마를 git으로 관리하려면 따로 저장소를 만든다.

## 파일이 선택되는 방식

`get_theme_path('board/view.php')`는 다음 차례로 찾는다.

1. `theme/내테마/board/view.php`
2. 없으면 `theme/basic/board/view.php`

`get_theme_url()`은 같은 방식으로 주소를 돌려준다. 사진, CSS, JS의 주소에 쓴다.

기본 테마의 파일을 일부러 쓰려면 이렇게 적는다.

```php
include(G5_PATH.'/'.G5_THEME_DIR.'/'.G5_DEFAULT_THEME.'/board/list.php');
```

## 폴더 구성

`index.php`, `head.php`, `tail.php`가 모두 있어야 관리자 화면이 테마로 알아본다. 나머지는 필요한 것만 둔다.

```text
theme/mytheme/
  index.php            첫 화면 (필수)
  head.php             머리 (필수, 공통 틀을 부르는 한 줄)
  tail.php             꼬리 (필수, 공통 틀을 부르는 한 줄)
  top.php              로고, 메뉴, 검색이 있는 위쪽 모양
  bottom.php           맨 아래. 없으면 기본 테마의 것
  side.php             본문 옆 칸. 있을 때만 나온다
  theme.config.php     글꼴, 강조색, 상품과 갤러리 설정
  readme.txt           관리자 화면에 나오는 테마 정보
  screenshot.png       600×460 PNG
  LICENSE
  css/color.css        색 변수 (라이트, 다크, 강조색)
  css/theme.css        내 테마의 모양
  board/list.php       게시판 목록을 바꿀 때
  shop/index.php       쇼핑몰 첫 화면을 바꿀 때
  shop/shop.head.php   쇼핑몰 머리 (한 줄)
  shop/shop.tail.php   쇼핑몰 꼬리 (한 줄)
  img/                 사진. 출처는 img/credits.txt 에 적는다
```

폴더 이름은 영문 소문자, 숫자, `_`, `-`로 짓는다.

바꿀 수 있는 화면은 `theme/basic`에 모두 있다. 같은 위치에 같은 이름으로 두면 그 화면만 바뀐다.

| 화면 | 기본 테마의 파일 |
|---|---|
| 게시판 | `board/list.php`, `list.gallery.php`, `view.php`, `view_comment.php`, `write.php` |
| 로그인, 가입, 쪽지, 포인트 | `member/` |
| 새글, 검색, FAQ, 1:1문의, 내용 | `new/`, `search/`, `faq/`, `qa/`, `content/` |
| 최신글, 로그인 상자, 설문, 방문자 | `latest/`, `outlogin/`, `poll/`, `visit/` |
| 쇼핑몰 | `shop/` |
| 사업자정보 | `company.inc.php` |

`view_comment.php`, `write.php`, `member/`, `shop/orderform.php` 같은 입력 화면은 되도록 파일을 만들지 말고 CSS로 모양만 바꾼다. 복사해 두면 본체의 보안 수정과 기능 개선을 받지 못한다.

## 공통 부품 폴더 지우기

`theme/basic`의 `parts`와 `biz`는 다른 테마가 함께 쓰는 부품이다. 기본 테마는 쓰지 않으므로, 쓰는 테마에 필요하지 않으면 폴더째 지워도 된다.

| 쓰는 테마 | `parts` | `biz` |
|---|---|---|
| 기본 테마 `basic` | 지워도 됨 | 지워도 됨 |
| `theme.config.php`에 `G5_THEME_PARTS`가 없는 테마 | 지워도 됨 | 지워도 됨 |
| `G5_THEME_PARTS`가 `true`인 테마 | 필요 | 지워도 됨 |
| `G5_THEME_PARTS`가 `'biz'`인 테마 (업종 테마) | 필요 | 필요 |

[테마 갤러리](https://gallery.gnuok.com)의 테마는 이렇게 나뉜다.

- 둘 다 필요 없음: `feed`, `journal`, `line`, `moa`
- `parts`만 필요: `bento`, `daybook`, `deck`, `forum`, `look`, `memo`, `metro`, `plain`, `split`, `talk`
- 둘 다 필요: 나머지 업종 테마

지울 때 지킬 것:

- 파일을 골라 지우지 말고 폴더째 지운다. 폴더째 지우면 관리자 화면에서 업데이트해도 다시 생기지 않는다. 배포본을 직접 덮어쓰면 다시 생긴다.
- `css/parts.css`, `css/biz.css`, `css/tour.css`는 그대로 둔다. 필요한 테마만 불러온다.
- 나중에 필요한 테마를 쓰려면 지금 버전의 배포본에서 폴더를 꺼내 `theme/basic`에 다시 올린다. 폴더가 없으면 테마설정에 표시되고 적용되지 않는다.

## 가장 작은 테마

아래 파일을 그대로 만들면 동작하는 테마가 된다. 여기에서 시작해 모양을 바꾼다.

모든 PHP 파일은 `if (!defined('_GNUBOARD_')) exit;`로 시작한다.

`theme/mytheme/readme.txt` — 줄의 순서를 바꾸지 않는다.

```text
Theme Name: 내 테마
Theme URI: https://example.com
Maker: 만든이
Maker URI: https://example.com
Version: 1.0.0
Detail: 테마를 한두 문장으로 설명합니다. 여기에 없는 파일은 기본 테마의 것을 씁니다.
License: MIT License
License URI: https://opensource.org/license/mit
```

`theme/mytheme/theme.config.php` — 여러 번 불러오는 파일이므로 함수를 만들지 않고, 상수는 `defined()`로 확인한다.

```php
<?php
if (!defined('_GNUBOARD_')) exit;

// false 로 하면 커뮤니티 없이 쇼핑몰이 첫 화면이 된다.
if (!defined('G5_COMMUNITY_USE')) define('G5_COMMUNITY_USE', true);

// 글꼴 CSS 주소. 둘 이상이면 띄어쓰기로 나눈다.
if (!defined('G5_THEME_FONT_URL')) define('G5_THEME_FONT_URL', 'https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.9/dist/web/variable/pretendardvariable-dynamic-subset.min.css');

// 기본 테마의 parts 폴더에 있는 공통 부품과 css/parts.css 를 쓴다.
if (!defined('G5_THEME_PARTS')) define('G5_THEME_PARTS', true);

// 관리자가 고르는 강조색. 이름 => array(보이는 이름, 견본색 1, 견본색 2). 맨 위가 기본값이다.
$theme_colors = array(
    'green' => array('초록', '#1d6b45', '#2f9a66'),
    'blue'  => array('파랑', '#1a5fb4', '#3d8ae0'),
);

// 게시판관리와 쇼핑몰설정의 "테마설정 가져오기" 에서 쓰는 값
$theme_config = array(
    'bo_gallery_cols'   => 3,
    'bo_gallery_width'  => 300,
    'bo_gallery_height' => 300,
    'bo_image_width'    => 800,
);
```

`theme/mytheme/head.php`

```php
<?php
if (!defined('_GNUBOARD_')) exit;

include_once(get_theme_path('parts/head.php'));
```

`theme/mytheme/tail.php`

```php
<?php
if (!defined('_GNUBOARD_')) exit;

include_once(get_theme_path('parts/tail.php'));
```

`theme/mytheme/shop/shop.head.php`

```php
<?php
if (!defined('_GNUBOARD_')) exit;

include_once(get_theme_path('parts/shop.head.php'));
```

`theme/mytheme/shop/shop.tail.php`

```php
<?php
if (!defined('_GNUBOARD_')) exit;

include_once(get_theme_path('parts/shop.tail.php'));
```

`theme/mytheme/top.php` — 커뮤니티와 쇼핑몰이 함께 쓴다.

```php
<?php
if (!defined('_GNUBOARD_')) exit;
$t_user = outlogin('links'); // 전체 메뉴 맨 위에 나오는 로그인, 내 정보
?>

<header id="hd">
    <?php print_theme_hd_start(); // 화면 제목, 본문 바로가기, 팝업 ?>

    <div class="t_wide my_bar">
        <a href="<?php echo G5_URL; ?>/" class="t_logo"><?php echo $logo; ?></a>
        <nav>
            <h2 class="sound_only">메뉴</h2>
            <ul class="t_scroll">
                <?php print_theme_menus(false); ?>
                <?php if ($use_shop) { ?><li><a href="<?php echo G5_SHOP_URL; ?>/"<?php if ($is_shop_page) echo ' aria-current="page"'; ?>>쇼핑</a></li><?php } ?>
            </ul>
        </nav>
        <?php print_theme_search(); ?>
        <div class="tools">
            <?php print_theme_tools(); ?>
            <?php print_theme_menu_button(); ?>
        </div>
    </div>

    <?php if ($is_shop_page) { ?>
    <nav class="t_wide my_cate">
        <h2 class="sound_only">상품 분류</h2>
        <ul class="t_scroll"><?php print_theme_cates(false); ?></ul>
        <ul class="links"><?php print_theme_shop_links(); ?></ul>
    </nav>
    <?php } ?>
</header>
<?php include(get_theme_path('parts/allmenu.php')); ?>
```

`theme/mytheme/index.php`

```php
<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit;

if (G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));

$posts = get_recent_post_details(array_slice(get_recent_posts(), 0, 6), 480, 300, 100);
$items = get_theme_items(4, 4); // 인기상품 네 개
?>

<h2 class="sound_only">첫 화면</h2>

<section class="my_posts">
    <h3 class="bx_tit">새 글 <a href="<?php echo G5_BBS_URL; ?>/new.php">더보기</a></h3>
    <?php foreach ($posts as $post) { ?>
    <article>
        <?php if ($post['thumb']) { ?><img src="<?php echo $post['thumb']; ?>" alt="" width="480" height="300"<?php echo get_img_loading_attr('lazy'); ?>><?php } ?>
        <h4><a href="<?php echo $post['href']; ?>"><?php echo $post['subject']; ?></a><?php echo get_theme_marks($post); ?></h4>
        <?php if ($post['excerpt']) { ?><p><?php echo $post['excerpt']; ?></p><?php } ?>
        <p class="meta"><?php echo $post['bo_subject']; ?> · <?php echo $post['name']; ?> · <?php echo get_theme_ago($post['wr_datetime']); ?></p>
    </article>
    <?php } ?>
    <?php if (!$posts) { ?><p class="bx_empty">게시물이 없습니다.</p><?php } ?>
</section>

<?php if ($items) { ?>
<section class="my_items">
    <h3 class="bx_tit">인기상품 <a href="<?php echo shop_type_url(4); ?>">더보기</a></h3>
    <?php echo $items; ?>
</section>
<?php } ?>

<?php
include_once(get_theme_path('tail.php'));
```

`theme/mytheme/css/color.css`

```css
@charset "utf-8";

:root {
    color-scheme:light;

    --bg:#f3f5f2;          /* 화면 바탕 */
    --surface:#ffffff;     /* 상자, 입력칸 */
    --surface-2:#eef1ec;   /* 옅은 구분 바탕 */
    --surface-3:#dde3da;   /* 진한 구분 바탕 */

    --text:#18201b;
    --text-2:#414a44;
    --text-3:#5b655e;      /* 작은 글, 날짜 */

    --line:#dfe4dc;
    --line-strong:#818b83; /* 입력칸 테두리 */
    --ink:#18201b;
    --on-ink:#ffffff;

    --on-primary:#ffffff;  /* primary 위의 글자 */
    --btn-dark:#414a44;

    --danger:#c0263a;
    --danger-bg:#c0263a;
    --danger-soft:#fdecef;
    --ok:#14764a;
    --ok-soft:#dff5ea;
    --warn:#8a5600;
    --warn-soft:#fdf1d3;
    --violet:#6d43c0;
    --violet-soft:#f0eafb;

    --shadow:rgba(20,30,24,0.1);
    --round:12px;          /* 사진 모서리 */
    --round-s:8px;         /* 작은 사진 모서리 */

    /* 강조색: theme.config.php 의 맨 위 색(초록) */
    --link:#1d6b45;
    --primary:#1d6b45;
    --primary-hover:#155335;
    --primary-soft:#e4f2ea;
    --primary-line:#b2d6c2;
    --point:#2f9a66;       /* 선과 작은 표시 */
    --focus:#c3e2d1;       /* 입력칸에 들어갔을 때 */
}

html[data-color="dark"] {
    color-scheme:dark;

    --bg:#0e1210;
    --surface:#181d1a;
    --surface-2:#222824;
    --surface-3:#303833;

    --text:#ecf0ed;
    --text-2:#c2cac5;
    --text-3:#9aa59e;

    --line:#2a312d;
    --line-strong:#6a756e;
    --ink:#c2cac5;
    --on-ink:#0e1210;

    --on-primary:#101613;  /* 다크모드의 primary 는 밝으므로 글자가 어둡다 */
    --btn-dark:#c2cac5;

    --danger:#ff98a4;
    --danger-bg:#ff98a4;
    --danger-soft:#3a2027;
    --ok:#74d8a5;
    --ok-soft:#183326;
    --warn:#eac069;
    --warn-soft:#372c14;
    --violet:#c6aaf7;
    --violet-soft:#2d243c;

    --shadow:rgba(0,0,0,0.5);

    --link:#82d3a8;
    --primary:#82d3a8;
    --primary-hover:#a3e1c0;
    --primary-soft:#1a3326;
    --primary-line:#37654c;
    --point:#4fb985;
    --focus:#2b5540;
}

/* 체크 표시 그림은 흰색이라 다크모드에서는 어두운 그림으로 바꾼다. */
html[data-color="dark"] .chk_box input[type]:checked + label span {background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='none' stroke='%23101613' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m2 6.4 2.7 2.7L10 3.4'/%3E%3C/svg%3E") !important}

/* 강조색을 더할 때마다 라이트와 다크를 한 벌씩 만든다. */
html[data-accent="blue"] {
    --link:#1a5fb4;
    --primary:#1a5fb4;
    --primary-hover:#134b91;
    --primary-soft:#e6f0fb;
    --primary-line:#b0cdee;
    --point:#3d8ae0;
    --focus:#c7dcf5;
}
html[data-accent="blue"][data-color="dark"] {
    --link:#8fc0fb;
    --primary:#8fc0fb;
    --primary-hover:#b0d3ff;
    --primary-soft:#18293f;
    --primary-line:#345a86;
    --point:#5fa2ee;
    --focus:#274a72;
}
```

`theme/mytheme/css/theme.css`

```css
@charset "utf-8";

:root {
    --font:'Pretendard Variable', 'Malgun Gothic', 'Apple SD Gothic Neo', sans-serif;
    --wide:1160px;   /* 본문의 가장 넓은 폭 */
    --card:14px;     /* 상자 모서리 */
    --btn:8px;       /* 단추 모서리 */
    --field:8px;     /* 입력칸 모서리 */
}

/* 위쪽 */
#hd {border-bottom:1px solid var(--line);background:var(--surface)}
.my_bar {display:flex;align-items:center;gap:8px 20px;min-height:68px}
.my_bar nav {flex:1;min-width:0}
.my_bar nav a, .my_cate .t_scroll a {display:block;padding:8px 12px;border-radius:var(--btn);color:var(--text-2)}
.my_bar nav a:hover, .my_cate .t_scroll a:hover {color:var(--link)}
.my_bar [aria-current], .my_cate [aria-current] {background:var(--primary-soft);color:var(--link);font-weight:600}
.my_bar #t_sch {width:220px}
.my_bar .tools {display:flex}
.my_bar .hd_icon {width:42px;height:42px;font-size:18px}
.my_cate {display:flex;align-items:center;gap:20px;padding-bottom:10px}
.my_cate .t_scroll {flex:1;min-width:0}

/* 안쪽 화면은 흰 상자 안에 */
.t_page:not(:has(.mbskin)), .shop-content:not(.is_index), #wrapper > #container.is_board {padding:24px;border-radius:var(--card);background:var(--surface)}
#wrapper > #container.is_board {width:calc(100% - var(--gutter) * 2);max-width:var(--wide);margin:24px auto 50px}

/* 첫 화면 */
.my_posts {display:grid;grid-template-columns:repeat(3, minmax(0, 1fr));gap:18px}
.my_posts > .bx_tit, .my_posts > .bx_empty {grid-column:1 / -1}
.my_posts article {min-width:0;padding:18px;border-radius:var(--card);background:var(--surface)}
.my_posts img {display:block;width:100%;height:auto;margin-bottom:12px;border-radius:var(--round)}
.my_posts h4 {font-size:17px;font-weight:600;line-height:1.4;word-break:keep-all;overflow-wrap:anywhere}
.my_posts a:hover {color:var(--link)}
.my_posts p {margin-top:6px;color:var(--text-2);word-break:keep-all;overflow-wrap:anywhere}
.my_posts .meta {color:var(--text-3);font-size:13px}
.my_items {margin-top:36px}

@media (max-width: 1024px) {
    .my_posts {grid-template-columns:repeat(2, minmax(0, 1fr))}
}
@media (max-width: 768px) {
    .my_bar {flex-wrap:wrap;padding-top:10px;padding-bottom:10px}
    .my_bar .t_logo {flex:1}
    .my_bar nav {order:3;flex-basis:100%}
    .my_bar #t_sch {order:4;flex-basis:100%;width:100%}
    .my_cate {flex-wrap:wrap}
    .my_cate .t_scroll {flex-basis:100%}
    .my_posts {grid-template-columns:minmax(0, 1fr)}
    .t_page:not(:has(.mbskin)), .shop-content:not(.is_index) {padding:16px}
    #wrapper > #container.is_board {width:100%;margin:0 0 24px;padding:16px;border-radius:0}
}
```

## CSS

불러오는 차례는 다음과 같다. 뒤에 있는 것이 이긴다.

1. 글꼴
2. `css/color.css`
3. 화면마다의 `style.css` (게시판, 회원, 쇼핑몰 등)
4. `css/default.css`, 쇼핑몰이면 `css/default_shop.css`
5. `css/parts.css` (`G5_THEME_PARTS`를 켰을 때)
6. `css/biz.css` (`G5_THEME_PARTS`가 `'biz'`일 때)
7. `css/editor_content.css`
8. `css/theme.css`

- `css/color.css`와 `css/theme.css`만 만든다. `default.css`, `parts.css` 등을 복사하지 않는다.
- `css/theme.css`는 꼭 둔다. 없으면 기본 테마의 `theme.css`가 불려 와 기본 테마 모양이 섞인다.
- `css/color.css`에는 위 예제의 변수를 하나도 빠뜨리지 않고 적는다. 관리자 화면도 이 색을 쓴다.
- 화면 폭은 `1024px`과 `768px` 두 곳에서 나눈다.
- 글자와 바탕의 명도 대비는 4.5:1 이상으로 한다. 라이트와 다크, 강조색마다 확인한다.
- `parts.css`는 본문 폭과 여백을 `#wrapper > #container`로 정한다. 바꿀 때 같은 선택자로 적어야 이긴다.
- 내가 만든 class에는 `my_`처럼 테마마다 다른 앞글자를 붙인다. `t_`, `s_`, `bo_`, `sct_`, `sit_`, `bx_`는 본체가 쓴다.

## 공통 부품

`G5_THEME_PARTS`를 켜고 `head.php`에서 `parts/head.php`를 부르면 `top.php`와 화면에서 아래를 쓸 수 있다. 코드는 `theme/basic/parts/functions.php`, `lib/latest.lib.php`에 있다.

| 변수 | 내용 |
|---|---|
| `$logo` | 로고 이미지나 사이트 이름 |
| `$t_menus` | 관리자 메뉴설정의 메뉴 (쇼핑 제외) |
| `$t_cates`, `$t_here_ca` | 상품 분류, 지금 보는 분류 |
| `$use_shop`, `$is_shop_page` | 쇼핑몰을 쓰는지, 쇼핑몰 화면인지 |
| `$t_write_href` | 글쓰기 주소 |

| 함수 | 하는 일 |
|---|---|
| `print_theme_hd_start()` | 화면 제목, 본문 바로가기, 팝업. `#hd` 바로 안에서 한 번 부른다 |
| `print_theme_menus($하위도)`, `print_theme_cates($하위도)` | 메뉴와 상품 분류의 `<li>` |
| `print_theme_search()` | 검색칸. 쇼핑몰에서는 상품을 찾는다 |
| `print_theme_tools()` | 내 정보, 다크모드, 장바구니 단추 |
| `print_theme_menu_button()` | 전체 메뉴를 여는 단추. `parts/allmenu.php`와 함께 쓴다 |
| `print_theme_shop_links()` | 주문내역, 오늘 본 상품, 위시리스트 |
| `get_recent_posts($limit)` | 여러 게시판의 새 글 |
| `get_recent_post_details($posts, 폭, 높이, 글자수)` | 새 글에 `thumb`, `excerpt`, `wr_good`, `mb_id`를 더한다 |
| `get_theme_popular_posts($count)` | 많이 본 글 |
| `get_theme_posts_by_board($count)`, `get_theme_boards()` | 게시판별 새 글, 게시판 목록 |
| `get_theme_items($유형, $count, $크기)` | 상품 목록 HTML. 1 히트, 2 추천, 3 최신, 4 인기, 5 할인 |
| `print_theme_item_sections($count)` | 상품유형별 진열 전체 |
| `get_theme_marks($post)`, `get_theme_ago($datetime)`, `get_theme_avatar($mb_id, $name)` | 댓글 수와 새글 표시, "3분 전", 얼굴 사진 |

새 글 한 건에는 `bo_table`, `wr_id`, `bo_subject`, `subject`, `name`, `href`, `date`, `wr_datetime`, `wr_hit`, `wr_comment`, `is_secret`이 들어 있다. `bo_subject`, `subject`, `name`, `excerpt`는 이미 화면에 내보낼 수 있게 처리되어 있다.

이 함수들은 볼 수 없는 게시판의 글을 빼고 비밀글의 본문과 사진을 비운다. 글을 직접 SQL로 읽으면 이 보호가 빠지므로 되도록 이 함수를 쓴다.

## 게시판 목록 바꾸기

`board/list.php`를 만들 때는 앞뒤의 공통 부분을 불러온다. 폼, 공지, 정렬, 관리자 단추, 쪽 번호가 들어 있다.

```php
<?php
if (!defined('_GNUBOARD_')) exit;

// 글 아래에 이어지는 목록은 기본 테마의 표를 쓴다.
if ($wr_id) {
    include(G5_PATH.'/'.G5_THEME_DIR.'/'.G5_DEFAULT_THEME.'/board/list.php');
    return;
}

list($notices, $posts) = get_theme_list_posts($list, 480, 300, 120); // 사진 폭, 높이, 본문 글자 수
include(get_theme_path('parts/board_open.php'));

foreach ($posts as $row) { ?>
<article class="my_row">
    <?php echo $row['check']; // 관리자의 선택칸. 빼면 선택삭제를 쓸 수 없다 ?>
    <h3><?php if ($row['is_secret']) { ?><i class="fa fa-lock" aria-hidden="true"></i><span class="sound_only">비밀글</span> <?php } ?><a href="<?php echo $row['href']; ?>"><?php echo $row['subject']; ?></a><?php echo get_theme_marks($row); ?></h3>
    <?php if ($row['excerpt']) { ?><p><?php echo $row['excerpt']; ?></p><?php } ?>
    <p><?php echo $row['name']; ?> · <?php echo $row['date']; ?> · 조회 <?php echo number_format($row['wr_hit']); ?></p>
</article>
<?php }

include(get_theme_path('parts/board_close.php'));
```

`$row['name']`은 회원 메뉴가 든 HTML이므로 다시 처리하지 않는다. 답변글은 `$row['depth']`가 1 이상이고, 분류는 `bo_name`과 `bo_href`에 있다.

## 쇼핑몰 첫 화면 바꾸기

`shop/index.php`는 아래 틀로 시작한다. 만들지 않으면 기본 테마의 첫 화면이 나온다.

```php
<?php
if (!defined('_GNUBOARD_')) exit;

include_once(get_theme_path('shop/shop.head.php'));

echo display_banner('메인', 'mainbanner.10.php'); // 메인배너
print_theme_item_sections(4);                     // 상품유형별 진열
include_once(get_theme_path('shop/boxevent.php')); // 이벤트

include_once(get_theme_path('shop/shop.tail.php'));
```

쇼핑몰을 쓰지 않는 사이트에는 `G5_SHOP_URL`, `shop_type_url()` 등이 없다. 커뮤니티 화면에서 쇼핑몰 주소를 쓸 때는 먼저 `$use_shop`을 확인한다.

## 업종 테마

치과, 카페처럼 업체를 소개하는 테마는 `site.php` 한 파일에 업체 정보와 화면 내용을 모은다.

- `theme.config.php`에서 `G5_THEME_PARTS`를 `'biz'`로 정한다.
- 테마 폴더에 `site.php`를 두고 배열을 `return`한다.
- 내용은 `get_site('name')`처럼 꺼내고, 구역은 `print_site_section('faq', array(...))`로 출력한다.
- `pages`에 적은 화면은 `/content/아이디` 주소로 열린다. 내용관리에 같은 아이디가 있으면 그 내용이 대신 나온다.

```php
<?php
if (!defined('_GNUBOARD_')) exit;

return array(
    'name'    => '업체 이름',
    'company' => '상호',
    'slogan'  => '한 줄 소개',
    'tel'     => '02-000-0000',
    'email'   => 'hello@example.com',
    'address' => '주소',
    'owner'   => '대표자',
    'biz_no'  => '000-00-00000',
    // 이름, 요일(0 일요일 ~ 6 토요일), 여는 시간, 닫는 시간
    'hours'   => array(
        array('평일', array(1, 2, 3, 4, 5), '09:00', '18:00'),
        array('주말', array(0, 6), '', ''),
    ),
    'faq'     => array(array('질문', '답')),
    'pages'   => array(
        'about' => array('title' => '소개', 'sections' => array(
            array('type' => 'text', 'title' => '인사말', 'text' => array('첫 문단', '둘째 문단')),
            array('type' => 'map', 'title' => '오시는 길'),
        )),
    ),
);
```

구역의 종류는 `text`, `cards`, `checks`, `people`, `price`, `table`, `steps`, `hours`, `map`, `faq`, `posts`, `items`, `form`, `cta`이다. 종류마다 받는 값은 `theme/basic/biz/sections/종류.php`의 맨 위 주석에 있다. 같은 이름의 파일을 내 테마의 `biz/sections/`에 두면 모양을 바꿀 수 있다.

구역에서 쓰는 주소는 짧게 적는다. `about`은 `pages`의 화면, `board:notice`는 게시판, `shop`은 쇼핑몰, `tel`은 전화 걸기이다.

아이콘은 `get_site_icon('phone')`처럼 `theme/basic/biz/icons`의 파일 이름을 적고, 사진은 `get_site_img('room')`처럼 `img` 폴더의 `.webp` 파일 이름을 적는다.

코드의 주석에 나오는 관리자 화면의 "업체 정보"와 "기본 자료 넣기"는 0.16.2에 없다. 업체 정보는 `site.php`에서 직접 고치고, 메뉴와 게시판은 관리자 화면에서 만든다. `form` 구역은 신청을 받을 게시판이 있어야 나온다.

## 보안

- 직접 출력하는 값은 `get_text()`로 처리한다. 주소의 값은 `urlencode()`로 처리한다.
- 비밀번호, API 키, 개인정보를 테마에 넣지 않는다.
- `eval()`, 외부에서 받은 PHP 실행, 알아볼 수 없게 바꾼 코드를 넣지 않는다.
- 사진과 글꼴은 배포해도 되는 것만 쓰고 출처를 적는다. 다른 사이트의 디자인, 로고, 사진을 그대로 가져오지 않는다.

## 확인하기

1. 문법을 검사한다: `php -l 파일`
2. **관리자 → 환경설정 → 테마설정 → 미리보기**를 누른다. 미리보기는 관리자에게만 보이고, 빠진 파일이나 오류가 있으면 알려 준다. 미리보기 중에 쓴 글과 주문은 실제로 등록된다.
3. 아래를 모두 열어 본다. PHP 경고 기록도 비어 있어야 한다.

- [ ] 첫 화면, 게시판 목록과 글, 글쓰기, 댓글과 답글
- [ ] 새글, 검색, FAQ, 1:1문의, 내용(`/content/company`)
- [ ] 로그인, 회원가입, 비밀번호 찾기, 정보수정
- [ ] 쇼핑몰 첫 화면, 분류, 상품, 장바구니, 주문서, 주문내역
- [ ] 로그인하지 않았을 때와 관리자일 때
- [ ] 글, 상품, 메뉴가 하나도 없는 새 사이트
- [ ] 쇼핑몰을 설치하지 않은 사이트
- [ ] 폭 1440px, 1024px, 768px, 375px에서 옆으로 넘치지 않는지
- [ ] 라이트와 다크, 강조색 전부
- [ ] 긴 제목, 긴 영문 주소, 사진이 없는 글
- [ ] 키보드만으로 메뉴와 검색을 쓸 수 있는지

## 배포하기

`mytheme` 폴더 하나만 zip으로 묶는다. 받은 사람은 `theme/` 아래에 풀고 테마설정에서 미리보기로 확인한 뒤 적용한다.

- `readme.txt`의 버전을 올리고 `LICENSE`를 넣는다.
- 그누5프로 0.16.2 이상에서 쓸 수 있다고 안내한다.
- `data/`, `dbconfig.php`, 시험용 글과 사진은 넣지 않는다.
