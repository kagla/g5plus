-- @description 새 설정을 이름과 값으로 한 줄씩 저장하는 테이블 추가
-- @if-table-missing {{config_extra_table}}
CREATE TABLE `{{config_extra_table}}` (
  `ce_name` varchar(100) NOT NULL,
  `ce_value` text NOT NULL,
  PRIMARY KEY (`ce_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
