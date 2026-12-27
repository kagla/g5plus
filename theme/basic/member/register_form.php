<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

// add_stylesheet('css 구문', 출력순서); 숫자가 작을 수록 먼저 출력됨
add_stylesheet('<link rel="stylesheet" href="'.$member_theme_url.'/style.css">', 0);
add_javascript('<script src="'.G5_JS_URL.'/jquery.register_form.js"></script>', 0);
if ($config['cf_cert_use'] && ($config['cf_cert_simple'] || $config['cf_cert_hp']))
    add_javascript('<script src="'.G5_JS_URL.'/certify.js"></script>', 0);

// 가입할 때는 아이디, 비밀번호, 이메일만 받는다. 닉네임은 자동으로 짓고 정보수정에서 바꾼다.
// 이름은 본인확인을 쓰거나 이미 적은 회원에게만 보인다.
$is_join = ($w == '');
$show_name = $config['cf_cert_use'] || (!$is_join && $member['mb_name'] !== '');
$show_etc = !$is_join || $config['cf_use_signature'] || $config['cf_use_profile'] || $config['cf_use_recommend'];
?>

<!-- 회원정보 입력/수정 시작 { -->

<div class="register">
	<?php
	// 소셜로그인 사용시 소셜로그인 버튼
	if ($is_join) @include_once(get_social_theme_path().'/social_register.php');
	?>
	<form id="fregisterform" name="fregisterform" action="<?php echo $register_action_url ?>" onsubmit="return fregisterform_submit(this);" method="post" enctype="multipart/form-data" autocomplete="off">
	<input type="hidden" name="w" value="<?php echo $w ?>">
	<input type="hidden" name="member_update_token" value="<?php echo isset($member_update_token) ? $member_update_token : ''; ?>">
	<input type="hidden" name="url" value="<?php echo $urlencode ?>">
	<input type="hidden" name="cert_type" value="<?php echo $member['mb_certify']; ?>">
	<input type="hidden" name="cert_no" value="">
	<?php if (isset($member['mb_sex'])) {  ?><input type="hidden" name="mb_sex" value="<?php echo $member['mb_sex'] ?>"><?php }  ?>
	<?php if (isset($member['mb_nick_date']) && $member['mb_nick_date'] > date("Y-m-d", G5_SERVER_TIME - ($config['cf_nick_modify'] * 86400))) { // 닉네임수정일이 지나지 않았다면  ?>
	<input type="hidden" name="mb_nick_default" value="<?php echo get_text($member['mb_nick']) ?>">
	<input type="hidden" name="mb_nick" value="<?php echo get_text($member['mb_nick']) ?>">
	<?php }  ?>
	
	<div id="register_form" class="form_01">   
	    <div class="register_form_inner">
	        <?php if (!$is_join) { ?><h2>사이트 이용정보 입력</h2><?php } ?>
	        <ul>
	            <li>
	                <label for="reg_mb_id">
	                	아이디 (필수)
	                	<button type="button" class="tooltip_icon"><i class="fa fa-question-circle-o" aria-hidden="true"></i><span class="sound_only">설명보기</span></button>
						<span class="tooltip">영문자, 숫자, _ 만 입력 가능. 최소 3자이상 입력하세요.</span>
	                </label>
	                <input type="text" name="mb_id" value="<?php echo $member['mb_id'] ?>" id="reg_mb_id" <?php echo $required ?> <?php echo $readonly ?> class="frm_input full_input <?php echo $required ?> <?php echo $readonly ?>" minlength="3" maxlength="20" placeholder="아이디">
	                <span id="msg_mb_id"></span>
	            </li>
	            <li class="<?php echo $is_join ? 'reg_pw' : 'half_input left_input margin_input'; ?>">
	                <label for="reg_mb_password">비밀번호<?php echo $is_join ? ' (필수)' : '' ?></label>
	                <input type="password" name="mb_password" id="reg_mb_password" <?php echo $required ?> class="frm_input full_input <?php echo $required ?>" minlength="8" maxlength="20" autocomplete="new-password" placeholder="<?php echo $is_join ? '비밀번호 (8글자 이상)' : '바꿀 때만 입력 (8글자 이상)' ?>">
	                <?php if ($is_join) { ?><button type="button" id="reg_pw_show" aria-pressed="false" aria-label="비밀번호 보기">보기</button><?php } ?>
				</li>
	            <?php if (!$is_join) { ?>
	            <li class="half_input left_input">
	                <label for="reg_mb_password_re">비밀번호 확인</label>
	                <input type="password" name="mb_password_re" id="reg_mb_password_re" <?php echo $required ?> class="frm_input full_input <?php echo $required ?>" minlength="8" maxlength="20" autocomplete="new-password" placeholder="비밀번호 확인">
	            </li>
	        </ul>
	    </div>
	
	    <div class="tbl_frm01 tbl_wrap register_form_inner">
	        <h2>개인정보 입력</h2>
	        <ul>
	            <?php } ?>
                <?php 
					$desc_name = '';
					$desc_phone = '';
					if ($config['cf_cert_use']) {
                        $desc_name = '<span class="cert_desc"> 본인확인 시 자동입력</span>';
                        $desc_phone = '<span class="cert_desc"> 본인확인 시 자동입력</span>';

				?>
				<li>
	                <?php
	                    if ($config['cf_cert_simple']) {
                            echo '<button type="button" id="win_sa_kakao_cert" class="btn_frmline win_sa_cert" data-type="">간편인증</button>'.PHP_EOL;
						}
						if ($config['cf_cert_hp'])
							echo '<button type="button" id="win_hp_cert" class="btn_frmline">휴대폰 본인확인</button>'.PHP_EOL;
	
                        echo '<span class="cert_req">(필수)</span>';
	                    echo '<noscript>본인확인을 위해서는 자바스크립트 사용이 가능해야합니다.</noscript>'.PHP_EOL;
	                ?>
	                <?php
	                if ($member['mb_certify']) {
						switch ($member['mb_certify']) {
							case "simple": 
								$mb_cert = "간편인증";
								break;
							case "ipin": 
								$mb_cert = "아이핀";
								break;
							case "hp": 
								$mb_cert = "휴대폰";
								break;
						}                 
	                ?>
	                <div id="msg_certify">
	                    <strong><?php echo $mb_cert; ?> 본인확인</strong><?php if ($member['mb_adult']) { ?> 및 <strong>성인인증</strong><?php } ?> 완료
	                </div>
					<?php } ?>
				</li>
				<?php } ?>
	            <?php if ($show_name) { ?>
	            <li>
	                <label for="reg_mb_name">이름 (필수)<?php echo $desc_name ?></label>
	                <input type="text" id="reg_mb_name" name="mb_name" value="<?php echo get_text($member['mb_name']) ?>" <?php echo $required ?> <?php echo $name_readonly; ?> class="frm_input full_input <?php echo $required ?> <?php echo $name_readonly ?>" size="10" placeholder="이름">
	            </li>
	            <?php } ?>
	            <?php if (!$is_join && $req_nick) {  ?>
	            <li>
	                <label for="reg_mb_nick">
	                	닉네임 (필수)
	                	<button type="button" class="tooltip_icon"><i class="fa fa-question-circle-o" aria-hidden="true"></i><span class="sound_only">설명보기</span></button>
						<span class="tooltip">공백없이 한글,영문,숫자만 입력 가능 (한글2자, 영문4자 이상)<br> 닉네임을 바꾸시면 앞으로 <?php echo (int)$config['cf_nick_modify'] ?>일 이내에는 변경 할 수 없습니다.</span>
	                </label>
	                
                    <input type="hidden" name="mb_nick_default" value="<?php echo isset($member['mb_nick'])?get_text($member['mb_nick']):''; ?>">
                    <input type="text" name="mb_nick" value="<?php echo isset($member['mb_nick'])?get_text($member['mb_nick']):''; ?>" id="reg_mb_nick" required class="frm_input required nospace full_input" size="10" maxlength="20" placeholder="닉네임">
                    <span id="msg_mb_nick"></span>	                
	            </li>
	            <?php }  ?>
	
	            <li>
	                <label for="reg_mb_email">E-mail (필수)
	                
	                <?php if ($config['cf_use_email_certify']) {  ?>
	                <button type="button" class="tooltip_icon"><i class="fa fa-question-circle-o" aria-hidden="true"></i><span class="sound_only">설명보기</span></button>
					<span class="tooltip">
	                    <?php if ($w=='') { echo "E-mail 로 발송된 내용을 확인한 후 인증하셔야 회원가입이 완료됩니다."; }  ?>
	                    <?php if ($w=='u') { echo "E-mail 주소를 변경하시면 다시 인증하셔야 합니다."; }  ?>
	                </span>
	                <?php }  ?>
					</label>

	                <input type="hidden" name="old_email" value="<?php echo $member['mb_email'] ?>">
	                <input type="text" name="mb_email" value="<?php echo isset($member['mb_email'])?$member['mb_email']:''; ?>" id="reg_mb_email" required class="frm_input email full_input required" size="70" maxlength="100" placeholder="E-mail">
	            </li>
	
	            <?php if ($config['cf_use_homepage']) {  ?>
	            <li>
	                <label for="reg_mb_homepage">홈페이지<?php if ($config['cf_req_homepage']){ ?> (필수)<?php } ?></label>
	                <input type="text" name="mb_homepage" value="<?php echo get_text($member['mb_homepage']) ?>" id="reg_mb_homepage" <?php echo $config['cf_req_homepage']?"required":""; ?> class="frm_input full_input <?php echo $config['cf_req_homepage']?"required":""; ?>" size="70" maxlength="255" placeholder="홈페이지">
	            </li>
	            <?php }  ?>
	
				<?php if ($config['cf_use_tel']) {  ?>
	            <li>
	                <label for="reg_mb_tel">전화번호<?php if ($config['cf_req_tel']) { ?> (필수)<?php } ?></label>
	                <input type="tel" name="mb_tel" value="<?php echo get_text($member['mb_tel']) ?>" id="reg_mb_tel" <?php echo $config['cf_req_tel']?"required":""; ?> class="frm_input full_input <?php echo $config['cf_req_tel']?"required":""; ?>" maxlength="20" placeholder="전화번호">
				</li>
				<?php }  ?>
	            <?php if ($config['cf_use_hp'] || ($config["cf_cert_use"] && ($config['cf_cert_hp'] || $config['cf_cert_simple']))) {  ?>
				<li>
	                <label for="reg_mb_hp">휴대폰번호<?php if (!empty($hp_required)) { ?> (필수)<?php } ?><?php echo $desc_phone ?></label>
	                
	                <input type="tel" name="mb_hp" value="<?php echo get_text($member['mb_hp']) ?>" id="reg_mb_hp" <?php echo $hp_required; ?> <?php echo $hp_readonly; ?> class="frm_input full_input <?php echo $hp_required; ?> <?php echo $hp_readonly; ?>" maxlength="20" placeholder="휴대폰번호">
	                <?php if ($config['cf_cert_use'] && ($config['cf_cert_hp'] || $config['cf_cert_simple'])) { ?>
	                <input type="hidden" name="old_mb_hp" value="<?php echo get_text($member['mb_hp']) ?>">
	                <?php } ?>
	            </li>
	            <?php }  ?>
	
	            <?php if ($config['cf_use_addr']) { ?>
	            <li>
	            	<label>주소</label>
					<?php if ($config['cf_req_addr']) { ?> (필수)<?php }  ?>
	                <label for="reg_mb_zip" class="sound_only">우편번호<?php echo $config['cf_req_addr']?' (필수)':''; ?></label>
	                <input type="text" name="mb_zip" value="<?php echo $member['mb_zip1'].$member['mb_zip2']; ?>" id="reg_mb_zip" <?php echo $config['cf_req_addr']?"required":""; ?> class="frm_input twopart_input <?php echo $config['cf_req_addr']?"required":""; ?>" size="5" maxlength="6"  placeholder="우편번호">
	                <button type="button" class="btn_frmline" onclick="win_zip('fregisterform', 'mb_zip', 'mb_addr1', 'mb_addr2', 'mb_addr3', 'mb_addr_jibeon');">주소 검색</button><br>
	                <input type="text" name="mb_addr1" value="<?php echo get_text($member['mb_addr1']) ?>" id="reg_mb_addr1" <?php echo $config['cf_req_addr']?"required":""; ?> class="frm_input frm_address full_input <?php echo $config['cf_req_addr']?"required":""; ?>" size="50"  placeholder="기본주소">
	                <label for="reg_mb_addr1" class="sound_only">기본주소<?php echo $config['cf_req_addr']?' (필수)':''; ?></label><br>
	                <input type="text" name="mb_addr2" value="<?php echo get_text($member['mb_addr2']) ?>" id="reg_mb_addr2" class="frm_input frm_address full_input" size="50" placeholder="상세주소">
	                <label for="reg_mb_addr2" class="sound_only">상세주소</label>
	                <br>
	                <input type="text" name="mb_addr3" value="<?php echo get_text($member['mb_addr3']) ?>" id="reg_mb_addr3" class="frm_input frm_address full_input" size="50" readonly="readonly" placeholder="참고항목">
	                <label for="reg_mb_addr3" class="sound_only">참고항목</label>
	                <input type="hidden" name="mb_addr_jibeon" value="<?php echo get_text($member['mb_addr_jibeon']); ?>">
	            </li>
	            <?php }  ?>
	        </ul>
	    </div>
	
	    <?php if ($show_etc) { ?>
	    <div class="tbl_frm01 tbl_wrap register_form_inner">
	        <h2>기타 개인설정</h2>
	        <ul>
	            <?php if ($config['cf_use_signature']) {  ?>
	            <li>
	                <label for="reg_mb_signature">서명<?php if ($config['cf_req_signature']){ ?> (필수)<?php } ?></label>
	                <textarea name="mb_signature" id="reg_mb_signature" <?php echo $config['cf_req_signature']?"required":""; ?> class="<?php echo $config['cf_req_signature']?"required":""; ?>"   placeholder="서명"><?php echo $member['mb_signature'] ?></textarea>
	            </li>
	            <?php }  ?>
	
	            <?php if ($config['cf_use_profile']) {  ?>
	            <li>
	                <label for="reg_mb_profile">자기소개</label>
	                <textarea name="mb_profile" id="reg_mb_profile" <?php echo $config['cf_req_profile']?"required":""; ?> class="<?php echo $config['cf_req_profile']?"required":""; ?>" placeholder="자기소개"><?php echo $member['mb_profile'] ?></textarea>
	            </li>
	            <?php }  ?>
	
	            <?php if ($config['cf_use_member_icon'] && $member['mb_level'] >= $config['cf_icon_level']) {  ?>
	            <li class="reg_photo">
	                <label for="reg_mb_icon">
	                	회원아이콘
	                	<button type="button" class="tooltip_icon"><i class="fa fa-question-circle-o" aria-hidden="true"></i><span class="sound_only">설명보기</span></button>
	                	<span class="tooltip">가로 <?php echo $config['cf_member_icon_width'] ?>픽셀, 세로 <?php echo $config['cf_member_icon_height'] ?>픽셀로 등록됩니다.<br>큰 사진은 자동으로 줄입니다.</span>
	                </label>
	                <?php $has_icon = $w == 'u' && file_exists($mb_icon_path); ?>
	                <div class="reg_photo_row">
	                    <img src="<?php echo $has_icon ? $mb_icon_url : 'data:,' ?>" alt="회원아이콘" width="<?php echo (int) $config['cf_member_icon_width'] ?>" height="<?php echo (int) $config['cf_member_icon_height'] ?>"<?php echo $has_icon ? '' : ' hidden' ?>>
	                    <input type="file" name="mb_icon" id="reg_mb_icon" accept="image/*" data-width="<?php echo (int) $config['cf_member_icon_width'] ?>" data-height="<?php echo (int) $config['cf_member_icon_height'] ?>" data-size="<?php echo (int) $config['cf_member_icon_size'] ?>">
	                    <?php if ($has_icon) {  ?>
	                    <span class="reg_photo_del"><input type="checkbox" name="del_mb_icon" value="1" id="del_mb_icon"> <label for="del_mb_icon">삭제</label></span>
	                    <?php }  ?>
	                </div>
	            </li>
	            <?php }  ?>
	
	            <?php if ($member['mb_level'] >= $config['cf_icon_level'] && $config['cf_member_img_size'] && $config['cf_member_img_width'] && $config['cf_member_img_height']) {  ?>
	            <li class="reg_photo">
	                <label for="reg_mb_img">
	                	회원이미지
	                	<button type="button" class="tooltip_icon"><i class="fa fa-question-circle-o" aria-hidden="true"></i><span class="sound_only">설명보기</span></button>
	                	<span class="tooltip">가로 <?php echo $config['cf_member_img_width'] ?>픽셀, 세로 <?php echo $config['cf_member_img_height'] ?>픽셀로 등록됩니다.<br>큰 사진은 자동으로 줄입니다.</span>
	                </label>
	                <div class="reg_photo_row reg_photo_img">
	                    <?php echo get_member_profile_img($w == 'u' ? $member['mb_id'] : '', (int) $config['cf_member_img_width'], (int) $config['cf_member_img_height'], '회원이미지') ?>
	                    <input type="file" name="mb_img" id="reg_mb_img" accept="image/*" data-width="<?php echo (int) $config['cf_member_img_width'] ?>" data-height="<?php echo (int) $config['cf_member_img_height'] ?>" data-size="<?php echo (int) $config['cf_member_img_size'] ?>">
	                    <?php if ($w == 'u' && file_exists($mb_img_path)) {  ?>
	                    <span class="reg_photo_del"><input type="checkbox" name="del_mb_img" value="1" id="del_mb_img"> <label for="del_mb_img">삭제</label></span>
	                    <?php }  ?>
	                </div>
	            </li>
	            <?php } ?>
	
		        <?php if ($is_join) { // 가입할 때는 묻지 않고 공개하지 않음으로 둔다. ?>
		        <?php } else if (isset($member['mb_open_date']) && $member['mb_open_date'] <= date("Y-m-d", G5_SERVER_TIME - ($config['cf_open_modify'] * 86400)) || empty($member['mb_open_date'])) { // 정보공개 수정일이 지났다면 수정가능 ?>
		        <li class="chk_box reg_open">
		            <input type="checkbox" name="mb_open" value="1" id="reg_mb_open" <?php echo $member['mb_open']?'checked':''; ?> class="selec_chk">
		            <label for="reg_mb_open"><span></span>다른 분들이 나의 정보를 볼 수 있도록 합니다.</label>
		            <button type="button" class="tooltip_icon"><i class="fa fa-question-circle-o" aria-hidden="true"></i><span class="sound_only">설명보기</span></button>
		            <span class="tooltip">
		                정보공개를 바꾸시면 앞으로 <?php echo (int)$config['cf_open_modify'] ?>일 이내에는 변경이 안됩니다.
		            </span>
		            <input type="hidden" name="mb_open_default" value="<?php echo $member['mb_open'] ?>"> 
		        </li>		        
		        <?php } else { ?>
	            <li>
	                정보공개
	                <input type="hidden" name="mb_open" value="<?php echo $member['mb_open'] ?>">
	                <button type="button" class="tooltip_icon"><i class="fa fa-question-circle-o" aria-hidden="true"></i><span class="sound_only">설명보기</span></button>
	                <span class="tooltip">
	                    정보공개는 수정후 <?php echo (int)$config['cf_open_modify'] ?>일 이내, <?php echo date("Y년 m월 j일", isset($member['mb_open_date']) ? strtotime("{$member['mb_open_date']} 00:00:00")+$config['cf_open_modify']*86400:G5_SERVER_TIME+$config['cf_open_modify']*86400); ?> 까지는 변경이 안됩니다.<br>
	                    이렇게 하는 이유는 잦은 정보공개 수정으로 인하여 쪽지를 보낸 후 받지 않는 경우를 막기 위해서 입니다.
	                </span>
	                
	            </li>
	            <?php }  ?>
	
	            <?php
	            //회원정보 수정인 경우 소셜 계정 출력
	            if( $w == 'u' && function_exists('social_member_provider_manage') ){
	                social_member_provider_manage();
	            }
	            ?>
	            
	            <?php if ($w == "" && $config['cf_use_recommend']) {  ?>
	            <li>
	                <label for="reg_mb_recommend" class="sound_only">추천인아이디</label>
	                <input type="text" name="mb_recommend" id="reg_mb_recommend" class="frm_input" placeholder="추천인아이디">
	            </li>
	            <?php }  ?>
	        </ul>
	    </div>
	    <?php } ?>

		<!-- 회원가입 약관 동의에 광고성 정보 수신 동의 표시 여부가 사용시에만 -->
		<?php if($config['cf_use_promotion'] == 1) { ?>
		<div class="tbl_frm01 tbl_wrap register_form_inner">
			<h2>수신설정</h2>
			<!-- 수신설정만 팝업 및 체크박스 관련 class 적용 -->
			<ul>
				<!-- (선택) 마케팅 목적의 개인정보 수집 및 이용 -->
				<li class="chk_box">
					<div class="consent-line">
						<input type="checkbox" name="mb_marketing_agree" value="1" id="reg_mb_marketing_agree" aria-describedby="desc_marketing" <?php echo $member['mb_marketing_agree'] ? 'checked' : ''; ?> class="selec_chk marketing-sync">
						<label for="reg_mb_marketing_agree"><span></span><b class="sound_only">(선택) 마케팅 목적의 개인정보 수집 및 이용</b></label>
						<span class="chk_li">(선택) 마케팅 목적의 개인정보 수집 및 이용</span>
						<button type="button" class="js-open-consent" data-title="마케팅 목적의 개인정보 수집 및 이용" data-template="#tpl_marketing" data-check="#reg_mb_marketing_agree" aria-controls="consentDialog">자세히보기</button>
					</div>
					<input type="hidden" name="mb_marketing_agree_default" value="<?php echo $member['mb_marketing_agree'] ?>">
					<div id="desc_marketing" class="sound_only">마케팅 목적의 개인정보 수집·이용에 대한 안내입니다. 자세히보기를 눌러 전문을 확인할 수 있습니다.</div>
					<div class="consent-date"><?php if ($member['mb_marketing_agree'] == 1 && $member['mb_marketing_date'] != "0000-00-00 00:00:00") echo "(동의일자: ".$member['mb_marketing_date'].")"; ?></div>

					<template id="tpl_marketing">
						* 목적: 서비스 마케팅 및 프로모션<br>
						* 항목: <?php echo $show_name ? '이름, ' : ''; ?>이메일<?php echo ($config['cf_use_hp'] || ($config["cf_cert_use"] && ($config['cf_cert_hp'] || $config['cf_cert_simple']))) ? ", 휴대폰 번호" : "";?><br>
						* 보유기간: 회원 탈퇴 시까지<br>
						동의를 거부하셔도 서비스 기본 이용은 가능하나, 맞춤형 혜택 제공은 제한될 수 있습니다.
					</template>
				</li>

				<!-- (선택) 광고성 정보 수신 동의 (상위) -->
				<li class="chk_box consent-group">
				<div class="consent-line">
					<input type="checkbox" name="mb_promotion_agree" value="1" id="reg_mb_promotion_agree" aria-describedby="desc_promotion" class="selec_chk marketing-sync parent-promo">
					<label for="reg_mb_promotion_agree"><span></span><b class="sound_only">(선택) 광고성 정보 수신 동의</b></label>
					<span class="chk_li">(선택) 광고성 정보 수신 동의</span>
					<button type="button" class="js-open-consent" data-title="광고성 정보 수신 동의" data-template="#tpl_promotion" data-check="#reg_mb_promotion_agree" data-check-group=".child-promo" aria-controls="consentDialog">자세히보기</button>
				</div>
				
				<div id="desc_promotion" class="sound_only">광고성 정보(이메일/SMS·카카오톡) 수신 동의의 상위 항목입니다. 자세히보기를 눌러 전문을 확인할 수 있습니다.</div>

				<!-- 하위 채널(이메일/SMS) -->
				<ul class="sub-consents">
					<li class="chk_box is-inline">
						<input type="checkbox" name="mb_mailling" value="1" id="reg_mb_mailling" <?php echo $member['mb_mailling'] ? 'checked' : ''; ?> class="selec_chk child-promo">
						<label for="reg_mb_mailling"><span></span><b class="sound_only">광고성 이메일 수신 동의</b></label>
						<span class="chk_li">광고성 이메일 수신 동의</span>
						<input type="hidden" name="mb_mailling_default" value="<?php echo $member['mb_mailling']; ?>">
						<div class="consent-date"><?php if ($w == 'u' && $member['mb_mailling'] == 1 && $member['mb_mailling_date'] != "0000-00-00 00:00:00") echo " (동의일자: ".$member['mb_mailling_date'].")"; ?></div>
					</li>

					<!-- 휴대폰번호 입력 보이기 or 필수입력일 경우에만 -->
					<?php if ($config['cf_use_hp'] || $config['cf_req_hp']) { ?>
					<li class="chk_box is-inline">
						<input type="checkbox" name="mb_sms" value="1" id="reg_mb_sms" <?php echo $member['mb_sms'] ? 'checked' : ''; ?> class="selec_chk child-promo">
						<label for="reg_mb_sms"><span></span><b class="sound_only">광고성 SMS/카카오톡 수신 동의</b></label>
						<span class="chk_li">광고성 SMS/카카오톡 수신 동의</span>
						<input type="hidden" name="mb_sms_default" value="<?php echo $member['mb_sms']; ?>">
						<div class="consent-date"><?php if ($w == 'u' && $member['mb_sms'] == 1 && $member['mb_sms_date'] != "0000-00-00 00:00:00") echo " (동의일자: ".$member['mb_sms_date'].")"; ?></div>
					</li>
					<?php } ?>
				</ul>

				<template id="tpl_promotion">
					수집·이용에 동의한 개인정보를 이용하여 이메일/SMS/카카오톡 등으로 오전 8시~오후 9시에 광고성 정보를 전송할 수 있습니다.<br>
					동의는 언제든지 마이페이지에서 철회할 수 있습니다.
					<?php if (g5_sms_is_api_provider()) { // 광고성 문자 발송 수탁자(개인정보 처리위탁) ?>
					<br>광고성 문자 발송 업무는 <?php echo get_text(g5_sms_provider_name()); ?>에 위탁합니다(위탁 항목: 이름, 휴대폰 번호).
					<?php } ?>
				</template>
				</li>
			</ul>
		</div>
		<?php } ?>

		<div class="tbl_frm01 tbl_wrap register_form_inner">
			<?php if (!$is_join) { ?><h2>자동등록방지</h2><?php } ?>

			<ul>
				<li class="is_captcha_use">
					자동등록방지
					<?php echo captcha_html(); ?>
				</li>
			<?php if ($w == '') { ?>
				<li class="chk_box reg_agree">
					<input type="checkbox" name="agree" value="1" id="reg_agree" class="selec_chk">
					<label for="reg_agree"><span></span>(필수) 회원가입약관에 동의합니다</label>
					<button type="button" class="js-open-consent" data-title="회원가입약관" data-template="#tpl_agree" data-check="#reg_agree" aria-controls="consentDialog" aria-label="회원가입약관 보기">보기</button>
					<template id="tpl_agree"><?php echo nl2br(get_text($config['cf_stipulation'])) ?></template>
				</li>
				<li class="chk_box reg_agree">
					<input type="checkbox" name="agree2" value="1" id="reg_agree2" class="selec_chk">
					<label for="reg_agree2"><span></span>(필수) 개인정보 수집 및 이용에 동의합니다</label>
					<button type="button" class="js-open-consent" data-title="개인정보 수집 및 이용" data-template="#tpl_agree2" data-check="#reg_agree2" aria-controls="consentDialog" aria-label="개인정보 수집 및 이용 보기">보기</button>
					<template id="tpl_agree2">
						<table class="reg_privacy">
							<thead>
							<tr>
								<th scope="col">목적</th>
								<th scope="col">항목</th>
								<th scope="col">보유기간</th>
							</tr>
							</thead>
							<tbody>
							<tr>
								<td>이용자 식별 및 본인여부 확인</td>
								<td>아이디, 비밀번호<?php echo $config['cf_cert_use'] ? ', 이름, 생년월일, 휴대폰 번호(본인인증 할 때만, 아이핀 제외), 암호화된 개인식별부호(CI)' : ''; ?></td>
								<td>회원 탈퇴 시까지</td>
							</tr>
							<tr>
								<td>고객서비스 이용에 관한 통지, CS대응을 위한 이용자 식별</td>
								<td>연락처 (이메일<?php echo ($config['cf_use_hp'] || $config['cf_cert_use']) ? ', 휴대전화번호' : ''; ?>)</td>
								<td>회원 탈퇴 시까지</td>
							</tr>
							</tbody>
						</table>
					</template>
				</li>
			<?php } ?>
			</ul>
		</div>
	</div>
	<div class="btn_confirm">
	    <a href="<?php echo G5_URL ?>" class="btn_close">취소</a>
	    <button type="submit" id="btn_submit" class="btn_submit" accesskey="s"><?php echo $w==''?'회원가입':'정보수정'; ?></button>
	</div>
	</form>
</div>

<?php include_once(dirname(__FILE__) . '/consent_modal.inc.php'); ?>

<script>
// 사진을 max.width x max.height 안에 들어가게 줄이고 max.size 바이트를 넘지 않게 한다. 그대로 올려도 되는 사진은 바꾸지 않는다.
function reg_photo_resize(file, max) {
    return new Promise(function(resolve, reject) {
        var img = new Image();
        img.onerror = reject;
        img.onload = function() {
            var w = Math.min(img.naturalWidth, max.width), h = Math.min(img.naturalHeight, max.height);

            if (w === img.naturalWidth && h === img.naturalHeight && file.size <= max.size && /\.(gif|jpe?g|png)$/i.test(file.name)) {
                URL.revokeObjectURL(img.src);
                return resolve(file);
            }

            // 한 번에 줄이면 거칠어지므로 8배 크기부터 절반씩 줄인다.
            var ratio = Math.min(img.naturalWidth / w, img.naturalHeight / h), sw = w * ratio, sh = h * ratio;
            var from = img, x = (img.naturalWidth - sw) / 2, y = (img.naturalHeight - sh) / 2, canvas, context;
            for (var step = 8; step >= 1; step /= 2) {
                if (step > 1 && step >= ratio) continue;
                canvas = document.createElement("canvas");
                canvas.width = w * step;
                canvas.height = h * step;
                context = canvas.getContext("2d");
                context.imageSmoothingQuality = "high";
                context.drawImage(from, x, y, sw, sh, 0, 0, canvas.width, canvas.height);
                from = canvas; x = y = 0; sw = canvas.width; sh = canvas.height;
            }

            URL.revokeObjectURL(img.src);

            // 투명한 부분이 남는 png 를 먼저 쓰고, 용량이 넘으면 jpg 로 바꿔 화질을 낮춘다.
            var types = [["png"], ["jpeg", .92], ["jpeg", .8], ["jpeg", .6], ["jpeg", .4]];
            (function save(i) {
                if (i === 1) {
                    context.globalCompositeOperation = "destination-over";
                    context.fillStyle = "#fff";
                    context.fillRect(0, 0, w, h);
                }
                canvas.toBlob(function(blob) {
                    if (!blob) return reject();
                    if (blob.size > max.size && types[i + 1]) return save(i + 1);
                    resolve(new File([blob], file.name.replace(/\.[^.]*$/, "") + (i ? ".jpg" : ".png"), {type: blob.type}));
                }, "image/" + types[i][0], types[i][1]);
            })(0);
        };
        img.src = URL.createObjectURL(file);
    });
}

$(function() {
    $("#reg_zip_find").css("display", "inline-block");

    // 고른 사진을 바로 보여 준다. 고르기를 취소하면 원래 사진으로 돌아간다.
    // 설정보다 큰 사진은 가운데를 잘라 줄인 것으로 바꿔 올린다.
    $(".reg_photo input[type=file]").on("change", function() {
        var input = this, img = $(input).closest(".reg_photo").find("img")[0], file = input.files && input.files[0];

        if (!img.oldImage) img.oldImage = {src: img.src, hidden: img.hidden};

        function show(file) {
            if (img.newImage) URL.revokeObjectURL(img.newImage);
            img.newImage = file ? URL.createObjectURL(file) : "";
            img.src = img.newImage || img.oldImage.src;
            img.hidden = file ? false : img.oldImage.hidden;
        }

        if (!file) return show(null);

        $("#btn_submit").prop("disabled", true);
        reg_photo_resize(file, $(input).data()).then(function(photo) {
            if (input.files[0] !== file) return;
            if (photo !== file) {
                var list = new DataTransfer();
                list.items.add(photo);
                input.files = list.files;
            }
            show(photo);
        }).catch(function() {
            if (input.files[0] !== file) return;
            alert("이 파일은 사진으로 열 수 없습니다. 다른 사진을 골라 주십시오.");
            input.value = "";
            show(null);
        }).then(function() {
            $("#btn_submit").prop("disabled", false);
        });
    });

    var pageTypeParam = "pageType=register";

	<?php if($config['cf_cert_use'] && $config['cf_cert_simple']) { ?>
	// 이니시스 간편인증
	var url = "<?php echo G5_INICERT_URL; ?>/ini_request.php";
	var type = "";    
    var params = "";
    var request_url = "";

	$(".win_sa_cert").click(function() {
		if(!cert_confirm()) return false;
		type = $(this).data("type");
		params = "?directAgency=" + type + "&" + pageTypeParam;
        request_url = url + params;
        call_sa(request_url);
	});
    <?php } ?>
    <?php if($config['cf_cert_use'] && $config['cf_cert_hp']) { ?>
    // 휴대폰인증
    var params = "";
    $("#win_hp_cert").click(function() {
		if(!cert_confirm()) return false;
        params = "?" + pageTypeParam;
        <?php     
        switch($config['cf_cert_hp']) {
            case 'kcp':
                $cert_url = G5_KCPCERT_URL.'/kcpcert_form.php';
                $cert_type = 'kcp-hp';
                break;
            case 'kcp_v2':
                $cert_url = G5_KCPCERT_V2_URL.'/kcpcert_form.php';
                $cert_type = 'kcp_v2-hp';
                break;
            case 'lg':
                $cert_url = G5_LGXPAY_URL.'/AuthOnlyReq.php';
                $cert_type = 'lg-hp';
                break;
            default:
                echo 'alert("기본환경설정에서 휴대폰 본인확인 설정을 해주십시오");';
                echo 'return false;';
                break;
        }
        ?>
        
        certify_win_open("<?php echo $cert_type; ?>", "<?php echo $cert_url; ?>"+params);
        return;
    });
    <?php } ?>
});

// submit 최종 폼체크
function fregisterform_submit(f)
{
    // 회원아이디 검사
    if (f.w.value == "") {
        var msg = reg_mb_id_check();
        if (msg) {
            alert(msg);
            f.mb_id.select();
            return false;
        }
    }

    if (f.w.value == "") {
        if (f.mb_password.value.length < 8) {
            alert("비밀번호를 8글자 이상 입력하십시오.");
            f.mb_password.focus();
            return false;
        }
    }

    <?php if (!$is_join) { ?>
    if (f.mb_password.value != f.mb_password_re.value) {
        alert("비밀번호가 같지 않습니다.");
        f.mb_password_re.focus();
        return false;
    }

    if (f.mb_password.value.length > 0) {
        if (f.mb_password_re.value.length < 8) {
            alert("비밀번호를 8글자 이상 입력하십시오.");
            f.mb_password_re.focus();
            return false;
        }
    }
    <?php } ?>

    <?php if ($show_name) { ?>
    // 이름 검사
    if (f.w.value=="") {
        if (f.mb_name.value.length < 1) {
            alert("이름을 입력하십시오.");
            f.mb_name.focus();
            return false;
        }

        /*
        var pattern = /([^가-힣\x20])/i;
        if (pattern.test(f.mb_name.value)) {
            alert("이름은 한글로 입력하십시오.");
            f.mb_name.select();
            return false;
        }
        */
    }
    <?php } ?>

    <?php if($w == '' && $config['cf_cert_use'] && $config['cf_cert_req']) { ?>
    // 본인확인 체크
    if(f.cert_no.value=="") {
        alert("회원가입을 위해서는 본인확인을 해주셔야 합니다.");
        return false;
    }
    <?php } ?>

    // 닉네임 검사
    if (f.w.value == "u" && f.mb_nick.defaultValue != f.mb_nick.value) {
        var msg = reg_mb_nick_check();
        if (msg) {
            alert(msg);
            f.reg_mb_nick.select();
            return false;
        }
    }

    // E-mail 검사
    if ((f.w.value == "") || (f.w.value == "u" && f.mb_email.defaultValue != f.mb_email.value)) {
        var msg = reg_mb_email_check();
        if (msg) {
            alert(msg);
            f.reg_mb_email.select();
            return false;
        }
    }

    <?php if (($config['cf_use_hp'] || $config['cf_cert_hp']) && $config['cf_req_hp']) {  ?>
    // 휴대폰번호 체크
    var msg = reg_mb_hp_check();
    if (msg) {
        alert(msg);
        f.reg_mb_hp.select();
        return false;
    }
    <?php } ?>

    if (typeof f.mb_icon != "undefined") {
        if (f.mb_icon.value) {
            if (!f.mb_icon.value.toLowerCase().match(/.(gif|jpe?g|png)$/i)) {
                alert("회원아이콘이 이미지 파일이 아닙니다.");
                f.mb_icon.focus();
                return false;
            }
        }
    }

    if (typeof f.mb_img != "undefined") {
        if (f.mb_img.value) {
            if (!f.mb_img.value.toLowerCase().match(/.(gif|jpe?g|png)$/i)) {
                alert("회원이미지가 이미지 파일이 아닙니다.");
                f.mb_img.focus();
                return false;
            }
        }
    }

    if (typeof(f.mb_recommend) != "undefined" && f.mb_recommend.value) {
        if (f.mb_id.value == f.mb_recommend.value) {
            alert("본인을 추천할 수 없습니다.");
            f.mb_recommend.focus();
            return false;
        }

        var msg = reg_mb_recommend_check();
        if (msg) {
            alert(msg);
            f.mb_recommend.select();
            return false;
        }
    }

    <?php if ($is_join) { ?>
    if (!f.agree.checked) {
        alert("회원가입약관에 동의하셔야 회원가입 하실 수 있습니다.");
        f.agree.focus();
        return false;
    }

    if (!f.agree2.checked) {
        alert("개인정보 수집 및 이용에 동의하셔야 회원가입 하실 수 있습니다.");
        f.agree2.focus();
        return false;
    }
    <?php } ?>

    <?php echo chk_captcha_js();  ?>

    document.getElementById("btn_submit").disabled = "disabled";

    return true;
}

jQuery(function($){
	//tooltip
    $(document).on("click", ".tooltip_icon", function(e){
        $(this).next(".tooltip").fadeIn(400).css("display","inline-block");
    }).on("mouseout", ".tooltip_icon", function(e){
        $(this).next(".tooltip").fadeOut();
    });

    // 비밀번호를 한 번만 받으므로 적은 글자를 볼 수 있게 한다.
    $("#reg_pw_show").on("click", function() {
        var show = $("#reg_mb_password").attr("type") == "password";
        $("#reg_mb_password").attr("type", show ? "text" : "password").focus();
        $(this).text(show ? "숨기기" : "보기").attr({"aria-pressed": show, "aria-label": show ? "비밀번호 숨기기" : "비밀번호 보기"});
    });
});

document.addEventListener('DOMContentLoaded', function () {
  const parentPromo = document.getElementById('reg_mb_promotion_agree');
  const childPromo  = Array.from(document.querySelectorAll('.child-promo'));
  if (!parentPromo || childPromo.length === 0) return;

  const syncParentFromChildren = () => {
    const anyChecked = childPromo.some(cb => cb.checked);
    parentPromo.checked = anyChecked; // 하나라도 체크되면 부모 체크
  };

  const syncChildrenFromParent = () => {
    const isChecked = parentPromo.checked;
    childPromo.forEach(cb => {
      cb.checked = isChecked;
      cb.dispatchEvent(new Event('change', { bubbles: true }));
    });
  };

  syncParentFromChildren();

  parentPromo.addEventListener('change', syncChildrenFromParent);
  childPromo.forEach(cb => cb.addEventListener('change', syncParentFromChildren));
});


</script>

<!-- } 회원정보 입력/수정 끝 -->
