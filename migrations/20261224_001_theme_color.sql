-- @description 테마 강조색 설정
-- @if-column-missing {{config_table}} cf_theme_color
ALTER TABLE `{{config_table}}` ADD `cf_theme_color` varchar(20) NOT NULL DEFAULT '' AFTER `cf_theme`;
