-- @description 테마 강조색을 g5_config 필드에서 g5_config_extra 로 옮기기
-- @if-column-exists {{config_table}} cf_theme_color
INSERT INTO `{{config_extra_table}}` (`ce_name`, `ce_value`) SELECT 'theme_color', `cf_theme_color` FROM `{{config_table}}` WHERE `cf_theme_color` <> '' LIMIT 1 ON DUPLICATE KEY UPDATE `ce_value` = VALUES(`ce_value`);
-- @if-column-exists {{config_table}} cf_theme_color
ALTER TABLE `{{config_table}}` DROP `cf_theme_color`;
