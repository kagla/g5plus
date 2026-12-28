<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 선반 테마의 업체 정보와 화면 내용. 이 파일만 고치면 첫 화면과 안쪽 화면이 함께 바뀐다.
// 첫 화면의 벽에는 쇼핑몰 상품과 story 게시판의 글(쪽지)이 함께 붙는다. 글의 "어떤 물건"에 상품 이름을 적으면 둘이 이어진다.
return array(
    'icon_color'=> array('#1b1b1f', '#ffffff'),
    'name'      => '선반',
    'slogan'    => '오래 쓰는 물건과 써 본 사람의 말',
    'tel'       => '02-000-0390',
    'email'     => 'hello@example.com',
    'address'   => '서울 성북구 성북로 00, 1층',
    'map'       => array('query' => '성북구 성북로', 'station' => '한성대입구역 6번 출구', 'marks' => array('성북천', '길상사'), 'roads' => array('성북로', '삼선교로')),
    'owner_word'=> '대표', 'owner' => '선반지기', 'biz_no' => '000-00-00000', 'extra_no' => '통신판매업신고 제0000-서울성북-0000호', 'open_word' => '여는',
    'hours'     => array(array('화요일부터 토요일', array(2, 3, 4, 5, 6), '11:00', '19:00'), array('일요일, 월요일', array(0, 1), '', '')),
    'hours_note'=> '물건은 가게에 와서 만져 보고 사셔도 됩니다.',
    'sns'       => array('인스타그램' => 'https://www.instagram.com/'),
    'sns_chat'  => 'https://pf.kakao.com/',
    'foot_links'=> array('선반' => 'about', '보내고 바꾸는 법' => 'guide', '찾는 물건 말하기' => 'find'),
    'shop_name' => '물건', 'shop_lead' => '써 본 것만 올립니다. 고장 나면 고쳐서 다시 보냅니다.',
    'form'      => array(
        'page' => 'find', 'board' => 'inquiry', 'button' => '찾는 물건 말하기', 'send' => '말하기', 'subject' => '찾는 물건',
        'note' => '사흘 안에 찾아보고 답해 드립니다.',
        'fields' => array(
            array('무엇을 찾으세요', 'text', '예) 뚜껑이 있는 큰 냄비', true), array('얼마까지', 'text', '예) 오만 원'),
            array('어디에 쓰실 건가요', 'area', '예) 넷이 먹을 국을 끓입니다. 손잡이가 뜨겁지 않으면 좋겠어요.', true),
        ),
    ),
    // 첫 화면의 벽
    'home'      => array(
        'board'   => 'story',                                    // 쪽지가 되는 게시판. 분류마다 종이 색이 다르다
        'posts'   => 24, 'items' => 40,                          // 한 번에 불러오는 쪽지와 물건의 수. 벽 끝까지 밀면 더 불러온다
        'views'   => array('전부', '물건만', '쓴 사람 이야기'), // 아래쪽 단추
        'write'   => '글쓰기',
        'hint'    => '벽을 밀어 보세요',
        'said'    => '쓴 사람 이야기',
        'paper'   => array('무엇을 어떻게 쓰고 계세요?', '붙이기'), // 빈 쪽지의 안내와 단추
    ),
    'faq'       => array(
        array('만져 보고 살 수 있나요?', '성북동 가게에 다 있습니다. 화요일부터 토요일까지 엽니다.'),
        array('고장 나면 어떻게 하나요?', '보내 주시면 고쳐서 돌려 드립니다. 산 지 한 해가 안 됐으면 돈을 받지 않습니다.'),
        array('쪽지는 아무나 붙이나요?', '회원이면 됩니다. 좋다는 말만 받지는 않습니다. 불편한 점도 붙여 주세요.'),
        array('쪽지를 떼고 싶어요', '글보기에서 삭제를 누르면 벽에서도 사라집니다.'),
        array('종이 색은 무엇으로 정해지나요?', '노랑은 써 본 이야기, 파랑은 쓰는 법, 분홍은 자랑, 초록은 물어보는 글입니다.'),
    ),
    'menus' => array(
        array('이야기', 'board:story'),
        array('선반', 'about', array(array('선반', 'about'), array('보내고 바꾸는 법', 'guide'), array('찾는 물건 말하기', 'find'), array('자주 묻는 질문', 'faq'), array('소식', 'board:notice'), array('찾는 물건', 'board:inquiry'))),
    ),
    'boards' => array(
        'story' => array('쓴 사람 이야기', 'talk', '써 보니|쓰는 법|자랑|묻기|딴 얘기', array('어떤 물건'), array('bo_use_good' => 1, 'bo_page_rows' => 20, 'bo_upload_size' => 10485760)),
        'notice' => array('소식', 'list'), 'inquiry' => array('찾는 물건', 'inquiry'),
    ),
    'pages' => array(
        'about' => array('title' => '한 번 사서 오래 씁니다', 'lead' => '성북동에서 살림 물건을 팝니다. 가게 벽에 물건을 걸고, 산 사람이 그 옆에 쪽지를 붙입니다.', 'sections' => array(
            array('type' => 'text', 'img' => 'wildflower', 'text' => array('처음에는 물건만 걸었습니다. 어느 날 손님이 주전자 옆에 “뚜껑이 뜨거워요”라고 적어 붙이고 갔습니다. 그날 주전자가 세 개 팔렸습니다.', '그 뒤로 벽은 손님과 같이 채웁니다. 이 사이트는 그 벽을 그대로 옮긴 것입니다.')),
            array('type' => 'people', 'title' => '가게 사람들', 'class' => 'is_soft', 'items' => array(array('img' => '', 'name' => '선반지기', 'role' => '고르기', 'text' => '한 달 써 보고 겁니다. 그래서 새 물건이 느리게 늡니다.'), array('img' => '', 'name' => '사포', 'role' => '고치기', 'text' => '칼, 가위, 나무 그릇을 맡습니다. 타자기도 됩니다.'), array('img' => '', 'name' => '종이끈', 'role' => '싸기', 'text' => '비닐 없이 쌉니다. 끈은 다시 쓰시면 됩니다.'))),
        )),
        'guide' => array('title' => '보내고 바꾸는 법', 'lead' => '오후 두 시 전에 주문하시면 그날 보냅니다.', 'sections' => array(
            array('type' => 'table', 'head' => array('', '이렇게 합니다', '값'), 'rows' => array(array('보내기', '화요일부터 토요일, 두 시 전 주문은 그날', '3,000원, 5만 원부터는 받지 않음'), array('바꾸기', '받은 날부터 이 주 안', '한 번은 받지 않음'), array('고치기', '산 지 한 해 안', '받지 않음'), array('고치기', '한 해가 지났을 때', '보고 나서 말씀드림'))),
            array('type' => 'steps', 'title' => '고쳐 달라고 할 때', 'class' => 'is_soft', 'items' => array(array('사진을 찍어 보냅니다', '카카오톡으로 부러진 곳을 찍어 보내 주세요.'), array('싸서 보냅니다', '받은 상자가 있으면 거기에 넣어 주세요.'), array('이 주쯤 기다립니다', '고친 곳을 적은 쪽지와 함께 돌아갑니다.'))),
        )),
        'find' => array('title' => '찾는 물건 말하기', 'lead' => '벽에 없으면 찾아 드립니다.', 'sections' => array(array('type' => 'form'))),
        'faq' => array('title' => '자주 묻는 질문', 'sections' => array(array('type' => 'faq'), array('type' => 'cta', 'text' => '벽에 없는 물건을 찾으세요?'))),
    ),
);
