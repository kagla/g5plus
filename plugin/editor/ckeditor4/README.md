# CKEditor 4 플러그인

- 에디터: CKEditor 4.22.1 공식 `full` 배포판 (https://github.com/ckeditor/ckeditor4-releases, 태그 `full/4.22.1`)
- 라이선스: GPL 2 이상, LGPL 2.1 이상, MPL 1.1 가운데 선택. 전문은 `ckeditor/LICENSE.md`에 있습니다.
- `ckeditor` 폴더의 파일은 줄바꿈 방식만 맞추고 내용은 고치지 않았습니다. 쓰지 않는 예제, 플러그인, 한국어와 영어를 뺀 언어 파일만 뺐습니다.

## 그누보드에 맞춘 파일

| 파일 | 하는 일 |
|---|---|
| `editor.lib.php` | 글쓰기 화면에 에디터를 넣고 내용을 확인 |
| `editor.js` | 도구 모음, 사진 올리기, 다크모드 전환 |
| `editor.css`, `panel.css` | 도구 모음과 창, 펼침 상자의 색. 아이콘은 CKEditor의 것을 그대로 쓴다 |
| 테마의 `css/editor_content.css` | 본문 모양. 글 보기와 함께 쓰므로 쓴 대로 보인다 |
| `upload.php` | 사진 받기. 제한은 `extend/editor_upload.extend.php`에서 정합니다. |

## 보안

4.22.1은 무료로 쓸 수 있는 마지막 CKEditor 4이고, 그 뒤의 보안 수정은 유료 LTS 판에만 들어갑니다.
알려진 취약점 가운데 CVE-2024-24816은 예제 파일의 문제라 예제를 넣지 않았고,
CVE-2024-24815는 전체 페이지 편집이나 `script`, `style` 태그를 허용할 때 생기므로 둘 다 쓰지 않습니다.
`editor.js`의 `disallowedContent`에서 이 태그를 빼거나 `fullPage`를 켜지 마십시오.
