-- @description 아이코드 서비스 종료에 따라 SMS 사용이 아이코드인 설정을 사용안함으로 변경(아이코드 계정 컬럼은 남김)
UPDATE `{{config_table}}` SET cf_sms_use = '' WHERE cf_sms_use = 'icode';
