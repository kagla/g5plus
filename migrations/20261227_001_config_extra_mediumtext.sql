-- @description 알림톡 템플릿을 100개까지 저장할 수 있게 g5_config_extra 의 값 크기 늘리기
-- @if-table-exists {{config_extra_table}}
ALTER TABLE `{{config_extra_table}}` MODIFY `ce_value` mediumtext NOT NULL;
