# 테마 만들기

그누5프로 0.16.2 이상에서 쓸 테마를 만드는 방법이다. 사람과 코딩 도구(Codex 등)가 이 문서만 읽고 시작할 수 있게 썼다. 코드와 문서가 다르면 코드가 맞다.

## 꼭 지킬 것

1. **새 폴더 `theme/테마이름/` 안에서만 작업한다.** `theme/basic`과 본체(`bbs`, `shop`, `lib`, `adm` 등)는 고치지 않는다. 업데이트하면 덮어쓰인다.
2. **`theme/basic`을 통째로 복사하지 않는다.** 바꿀 파일만 둔다. 없는 파일은 기본 테마의 것이 대신 쓰이고, 본체를 업데이트하면 그 부분도 함께 좋아진다.
3. **다른 파일은 `get_theme_path()`로 불러온다.** `G5_THEME_PATH`로 바로 적으면 내 테마에 없는 파일을 찾지 못한다.
4. **예전 그누보드5의 `skin/`, `mobile/`, `*.skin.php`는 쓰지 않는다.** PC와 모바일이 파일 하나를 함께 쓰고, 화면 폭은 CSS로 맞춘다.
5. **색은 CSS 변수로만 쓴다.** 그래야 다크모드와 강조색이 함께 바뀐다.
6. **테마에만 필요한 코드는 테마 폴더에 둔다.** 여러 화면에서 쓰는 부품도 `theme/mytheme/parts/`처럼 내 테마 안에 둔다. 기본 테마와 본체에는 다른 테마를 위한 코드를 넣지 않는다.
7. **DB 구조를 바꾸지 않고, 뜻이 다른 기존 칸에 값을 넣지 않는다.**
8. **폼의 `name`, 숨긴 입력칸, 토큰, `id`는 그대로 둔다.** 글쓰기, 주문, 로그인이 이 값으로 동작한다.
9. **새 테마 폴더는 그누5프로 저장소에 커밋하지 않는다.** 이 저장소에는 기본 테마 `theme/basic`만 둔다. `git add -A`처럼 한꺼번에 올리는 명령을 쓰지 않는다. 테마를 git으로 관리하려면 따로 저장소를 만든다.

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
  head.php             머리 (필수)
  tail.php             꼬리 (필수)
  theme.config.php     글꼴, 강조색, 상품과 갤러리 설정
  readme.txt           관리자 화면에 나오는 테마 정보
  screenshot.png       600×460 PNG
  LICENSE
  css/color.css        색 변수 (라이트, 다크, 강조색)
  css/theme.css        내 테마의 모양
  board/list.php       게시판 목록을 바꿀 때
  shop/index.php       쇼핑몰 첫 화면을 바꿀 때
  shop/shop.head.php   쇼핑몰 머리를 바꿀 때
  shop/shop.tail.php   쇼핑몰 꼬리를 바꿀 때
  parts/               여러 화면이 함께 쓰는 내 테마의 부품. 이름은 마음대로 짓는다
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

`theme/mytheme/head.php` — 기본 테마의 머리를 그대로 쓴다.

```php
<?php
if (!defined('_GNUBOARD_')) exit;

include_once(G5_PATH.'/'.G5_THEME_DIR.'/'.G5_DEFAULT_THEME.'/head.php');
```

`theme/mytheme/tail.php`

```php
<?php
if (!defined('_GNUBOARD_')) exit;

include_once(G5_PATH.'/'.G5_THEME_DIR.'/'.G5_DEFAULT_THEME.'/tail.php');
```

위쪽이나 아래쪽의 구조를 바꾸려면 `theme/basic/head.php`, `tail.php`의 내용을 이 파일에 복사해 고친다. 쇼핑몰은 `shop/shop.head.php`, `shop/shop.tail.php`이다. 이 네 파일에 같은 코드가 반복되면 내 테마의 `parts/`에 나눠 두고 `get_theme_path('parts/top.php')`처럼 불러온다.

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
?>

<h2 class="sound_only">첫 화면</h2>

<section class="my_posts">
    <h3 class="bx_tit">새 글 <a href="<?php echo G5_BBS_URL; ?>/new.php">더보기</a></h3>
    <?php foreach ($posts as $post) { ?>
    <article>
        <?php if ($post['thumb']) { ?><img src="<?php echo $post['thumb']; ?>" alt="" width="480" height="300"<?php echo get_img_loading_attr('lazy'); ?>><?php } ?>
        <h4><a href="<?php echo $post['href']; ?>"><?php echo $post['subject']; ?></a></h4>
        <?php if ($post['excerpt']) { ?><p><?php echo $post['excerpt']; ?></p><?php } ?>
        <p class="meta"><?php echo $post['bo_subject']; ?> · <?php echo $post['name']; ?> · <?php echo substr($post['wr_datetime'], 0, 10); ?></p>
    </article>
    <?php } ?>
    <?php if (!$posts) { ?><p class="bx_empty">게시물이 없습니다.</p><?php } ?>
</section>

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
@import url("../../basic/css/theme.css"); /* 기본 테마의 머리와 꼬리를 쓰므로 그 모양도 가져온다 */

:root {
    --font:'Pretendard Variable', 'Malgun Gothic', 'Apple SD Gothic Neo', sans-serif;
}

/* 첫 화면 */
.my_posts {grid-column:1 / -1;min-width:0;display:grid;grid-template-columns:repeat(2, minmax(0, 1fr));gap:18px;align-content:start}
.my_posts > .bx_tit, .my_posts > .bx_empty {grid-column:1 / -1}
.my_posts article {min-width:0;padding:18px;border-radius:14px;background:var(--surface)}
.my_posts img {display:block;width:100%;height:auto;margin-bottom:12px;border-radius:var(--round)}
.my_posts h4 {font-size:17px;font-weight:600;line-height:1.4;word-break:keep-all;overflow-wrap:anywhere}
.my_posts a:hover {color:var(--link)}
.my_posts p {margin-top:6px;color:var(--text-2);word-break:keep-all;overflow-wrap:anywhere}
.my_posts .meta {color:var(--text-3);font-size:13px}

@media (max-width: 768px) {
    .my_posts {grid-template-columns:minmax(0, 1fr)}
}
```

## CSS

불러오는 차례는 다음과 같다. 뒤에 있는 것이 이긴다.

1. 글꼴
2. `css/color.css`
3. 화면마다의 `style.css` (게시판, 회원, 쇼핑몰 등)
4. `css/default.css`, 쇼핑몰이면 `css/default_shop.css`
5. `css/editor_content.css`
6. `css/theme.css`

- `css/color.css`와 `css/theme.css`만 만든다. `default.css`는 복사하지 않는다. 내 부품의 모양을 따로 두려면 `theme.css` 맨 위에서 `@import`로 불러온다.
- `css/theme.css`는 꼭 둔다. 없으면 기본 테마의 `theme.css`가 그대로 쓰인다. 머리와 꼬리를 직접 만든 테마는 기본 테마의 `theme.css`를 `@import`하지 않는다.
- `css/color.css`에는 위 예제의 변수를 하나도 빠뜨리지 않고 적는다. 관리자 화면도 이 색을 쓴다.
- 화면 폭은 `1024px`과 `768px` 두 곳에서 나눈다.
- 글자와 바탕의 명도 대비는 4.5:1 이상으로 한다. 라이트와 다크, 강조색마다 확인한다.
- 내가 만든 class에는 `my_`처럼 테마마다 다른 앞글자를 붙인다. `bo_`, `sct_`, `sit_`, `bx_`는 본체가 쓴다.

## 도움 함수

본체의 `lib/common.lib.php`, `lib/latest.lib.php`에 있어 어느 테마에서나 쓸 수 있다.

| 함수 | 하는 일 |
|---|---|
| `get_theme_menus()` | 메뉴설정의 메뉴. `name`, `href`, `target`, `class`, `is_here`, `sub` |
| `get_recent_posts($limit)` | 여러 게시판의 새 글 |
| `sort_recent_posts($posts, 'wr_hit')` | 새 글을 조회수나 댓글 수로 다시 늘어놓는다 |
| `get_recent_post_details($posts, 폭, 높이, 글자수)` | 새 글에 `thumb`, `excerpt`, `wr_good`, `mb_id`를 더한다 |
| `get_post_excerpt($content, $length)` | 본문에서 태그를 빼고 앞부분만 |

새 글 한 건에는 `bo_table`, `wr_id`, `bo_subject`, `subject`, `name`, `href`, `date`, `wr_datetime`, `wr_hit`, `wr_comment`, `is_secret`이 들어 있다. `bo_subject`, `subject`, `name`, `excerpt`는 이미 화면에 내보낼 수 있게 처리되어 있다.

이 함수들은 볼 수 없는 게시판의 글을 빼고 비밀글의 본문과 사진을 비운다. 글을 직접 SQL로 읽으면 이 보호가 빠지므로 되도록 이 함수를 쓴다.

## 게시판 목록 바꾸기

`theme/basic/board/list.php`를 내 테마의 `board/list.php`로 복사해 글 한 줄의 모양만 바꾼다. 폼의 `name`과 숨긴 입력칸, `board/list_head.php`와 `board/list_tail.php`를 불러오는 줄은 그대로 둔다. 비밀글과 읽을 수 없는 게시판의 본문, 사진은 내보내지 않는다.

기본 테마의 화면에 조금만 더하려면 복사하지 말고, 출력을 받아 필요한 자리에 넣는다.

```php
<?php
if (!defined('_GNUBOARD_')) exit;

ob_start();
include(G5_PATH.'/'.G5_THEME_DIR.'/'.G5_DEFAULT_THEME.'/board/view.php');
echo str_replace('<!-- 본문 내용 시작 { -->', '<p class="my_note">본문 위에 넣을 글</p><!-- 본문 내용 시작 { -->', ob_get_clean());
```

## 쇼핑몰

쇼핑몰 첫 화면은 `theme/basic/shop/index.php`를 내 테마의 `shop/index.php`로 복사해 바꾼다. 쇼핑몰을 쓰지 않는 사이트에는 `G5_SHOP_URL`, `shop_type_url()` 등이 없다. 커뮤니티 화면에서 쇼핑몰 주소를 쓸 때는 먼저 `defined('G5_USE_SHOP') && G5_USE_SHOP`을 확인한다.

## 테마에만 있는 화면

업체 소개처럼 테마가 직접 그리는 화면도 본체를 고치지 않고 테마 안에서 만든다. `theme.config.php`에서 내 테마의 파일을 `include_once`로 불러오고, 그 파일에서 `add_event()`, `add_replace()`로 본체의 훅에 연결한다.

- 관리자 화면은 쓰지 않는 테마의 `theme.config.php`도 읽는다. 연결하기 전에 `basename(G5_THEME_PATH)`가 내 테마인지 확인한다.
- 파일을 여러 테마가 나눠 쓰면 함수 이름이 겹칠 수 있다. 훅에는 이름 없는 함수를 쓴다.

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
- 다른 테마나 기본 테마에 없는 파일이 더 있어야 동작하면 안 된다. 필요한 부품은 모두 zip에 넣는다.
- `data/`, `dbconfig.php`, 시험용 글과 사진은 넣지 않는다.
