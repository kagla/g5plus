<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 한입 테마의 업체 정보와 화면 내용. 이 파일만 고치면 첫 화면과 안쪽 화면이 함께 바뀐다.
// 첫 화면에는 bite 게시판의 글이 한 장씩 나온다. 글의 음식과 파는 상품을 이으려면 상품의 여분필드 1 에 글 번호를 적는다. 여럿이면 쉼표로 나눈다.
return array(
    'icon_color'=> array('#c93312', '#ffffff'),
    'name'      => '한입',
    'slogan'    => '동네에서 먹은 것을 한 장씩 넘겨 봅니다',
    'tel'       => '02-000-0800',
    'email'     => 'hello@example.com',
    'address'   => '서울 마포구 망원로 000, 2층',
    'map'       => array('query' => '망원역', 'station' => '망원역 2번 출구', 'marks' => array('망원시장', '망원한강공원'), 'roads' => array('월드컵로', '망원로')),
    'owner_word'=> '대표', 'owner' => '늦은점심', 'biz_no' => '000-00-00000', 'extra_no' => '통신판매업신고 제0000-서울마포-0000호', 'open_word' => '답하는',
    'hours'     => array(array('평일', array(1, 2, 3, 4, 5), '11:00', '19:00'), array('주말', array(0, 6), '', '')),
    'hours_note'=> '밀키트는 화요일과 금요일에 보냅니다.',
    'sns'       => array('인스타그램' => 'https://www.instagram.com/'),
    'sns_chat'  => 'https://pf.kakao.com/',
    'foot_links'=> array('한입' => 'about', '올리는 법' => 'guide', '가게 알려 주기' => 'suggest'),
    'shop_name' => '사 먹기', 'shop_lead' => '넘겨 보다가 먹고 싶어진 것들입니다. 가게에서 직접 만들어 보냅니다.',
    'form'      => array(
        'page' => 'suggest', 'board' => 'inquiry', 'button' => '가게 알려 주기', 'send' => '알려 주기', 'subject' => '가게 알려 주기',
        'note' => '이틀 안에 가서 먹어 보고 답해 드립니다.',
        'fields' => array(
            array('누구세요', 'pick', array('손님', '가게 주인'), true),
            array('가게 이름', 'text', '예) 골목라면', true), array('어디쯤', 'text', '예) 망원시장 안쪽', true),
            array('무엇이 맛있나요', 'area', '예) 차슈 라면. 두 시 넘어 가면 안 기다립니다.', true),
        ),
    ),
    // 첫 화면
    'home'      => array(
        'board'   => 'bite',         // 넘겨 볼 게시판
        'count'   => 8,              // 한 번에 불러오는 수
        'pick'    => '아무거나',     // 누르면 휘리릭 넘어가다가 하나에 멈추는 단추
        'buy'     => '집에서 먹기',
        'end'     => array('여기까지 다 보셨습니다', '오늘 드신 것도 한 장 올려 주세요.'),
        'empty'   => array('아직 올라온 것이 없습니다', '첫 한 장을 올려 주세요.'),
    ),
    'faq'       => array(
        array('아무나 올려도 되나요?', '회원이면 됩니다. 직접 먹은 것만 올려 주세요.'),
        array('영상도 되나요?', '됩니다. 사진 한 장과 짧은 영상을 함께 올리면 첫 화면에서 소리 없이 돌아갑니다. 십 초 안쪽이 보기 좋습니다.'),
        array('가게에서 돈을 받나요?', '글에는 받지 않습니다. 밀키트와 소스를 팔 때만 가게와 나눕니다.'),
        array('밀키트는 언제 오나요?', '화요일과 금요일에 보내고 다음 날 도착합니다. 얼음을 넣어 보냅니다.'),
        array('가게가 없어졌어요', '글에 댓글로 알려 주시면 확인하고 적어 둡니다. 먹은 이야기는 지우지 않습니다.'),
    ),
    'menus' => array(
        array('모아 보기', 'board:bite'), array('뭐 먹지', 'board:ask'),
        array('한입', 'about', array(array('한입', 'about'), array('올리는 법', 'guide'), array('가게 알려 주기', 'suggest'), array('자주 묻는 질문', 'faq'), array('소식', 'board:notice'), array('알려 주신 가게', 'board:inquiry'))),
    ),
    'boards' => array(
        'bite' => array('모아 보기', 'photo', '면|밥|국물|구이|빵|아침|카페', array('가게', '가는 길'), array('bo_use_good' => 1, 'bo_page_rows' => 24, 'bo_gallery_height' => 640, 'bo_upload_size' => 31457280)),
        'ask' => array('뭐 먹지', 'talk'), 'notice' => array('소식', 'list'), 'inquiry' => array('알려 주신 가게', 'inquiry'),
    ),
    'pages' => array(
        'about' => array('title' => '별점은 없습니다', 'lead' => '먹은 사람이 한 줄 적고, 먹어 본 사람이 한마디 보탭니다.', 'sections' => array(
            array('type' => 'text', 'img' => 'rice', 'text' => array('점심시간은 한 시간인데 고르는 데 이십 분이 걸렸습니다. 별점 4.3과 4.4 사이에서요.', '그래서 한 번에 하나만 보이게 했습니다. 먹고 싶으면 멈추고, 아니면 넘깁니다. 그래도 못 고르겠으면 “아무거나”를 누르세요.')),
            array('type' => 'people', 'title' => '하는 사람들', 'class' => 'is_soft', 'items' => array(array('img' => '', 'name' => '늦은점심', 'role' => '글, 답장', 'text' => '알려 주신 가게에 제일 먼저 갑니다. 두 시 넘어서요.'), array('img' => '', 'name' => '운동화', 'role' => '사진', 'text' => '음식 위에서 찍습니다. 그래서 가끔 신발이 나옵니다.'), array('img' => '', 'name' => '얼음상자', 'role' => '밀키트', 'text' => '월요일과 목요일 밤에 가게 주방에서 함께 쌉니다.'))),
        )),
        'guide' => array('title' => '올리는 법', 'lead' => '사진 한 장, 이름, 한 줄이면 됩니다.', 'sections' => array(
            array('type' => 'steps', 'items' => array(array('세로로 찍습니다', '한 장이 화면을 채웁니다. 휴대폰을 세운 채로 찍으면 잘리지 않습니다.'), array('음식 이름을 제목에 씁니다', '“존맛”보다 “해물 우동”이 찾기 쉽습니다.'), array('한 줄 적습니다', '맛보다 요령이 도움이 됩니다. 몇 시에 가면 되는지, 무엇을 빼 달라고 하면 되는지요.'))),
            array('type' => 'table', 'title' => '사진과 영상', 'class' => 'is_soft', 'head' => array('', '이만큼', '덧붙임'), 'rows' => array(array('사진', '세로 2:3', '첫 번째 칸에 올립니다'), array('영상', 'mp4, 10초 안쪽', '두 번째 칸에 올립니다. 소리는 나지 않습니다'), array('가게와 가는 길', '적으면 이름 아래에', '집에서 드셨으면 비워 두세요'))),
        )),
        'suggest' => array('title' => '가게 알려 주기', 'lead' => '손님이 알려 주셔도 되고 사장님이 알려 주셔도 됩니다.', 'sections' => array(array('type' => 'form'))),
        'faq' => array('title' => '자주 묻는 질문', 'sections' => array(array('type' => 'faq'), array('type' => 'cta', 'text' => '알고 계신 가게가 있으세요?'))),
    ),
);
