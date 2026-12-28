-- @description 공식 5.6.70에서 쓰던 문자·알림톡 설정을 g5_config 필드에서 g5_config_extra 로 옮기기(이미 저장한 값은 그대로 둠)
-- @if-column-exists {{config_table}} cf_aligo_user_id
INSERT INTO `{{config_extra_table}}` (`ce_name`, `ce_value`) SELECT 'cf_aligo_user_id', `cf_aligo_user_id` FROM `{{config_table}}` WHERE `cf_aligo_user_id` <> '' LIMIT 1 ON DUPLICATE KEY UPDATE `ce_name` = VALUES(`ce_name`);
-- @if-column-exists {{config_table}} cf_aligo_user_id
ALTER TABLE `{{config_table}}` DROP `cf_aligo_user_id`;
-- @if-column-exists {{config_table}} cf_aligo_api_key
INSERT INTO `{{config_extra_table}}` (`ce_name`, `ce_value`) SELECT 'cf_aligo_api_key', `cf_aligo_api_key` FROM `{{config_table}}` WHERE `cf_aligo_api_key` <> '' LIMIT 1 ON DUPLICATE KEY UPDATE `ce_name` = VALUES(`ce_name`);
-- @if-column-exists {{config_table}} cf_aligo_api_key
ALTER TABLE `{{config_table}}` DROP `cf_aligo_api_key`;
-- @if-column-exists {{config_table}} cf_bizppurio_account
INSERT INTO `{{config_extra_table}}` (`ce_name`, `ce_value`) SELECT 'cf_bizppurio_account', `cf_bizppurio_account` FROM `{{config_table}}` WHERE `cf_bizppurio_account` <> '' LIMIT 1 ON DUPLICATE KEY UPDATE `ce_name` = VALUES(`ce_name`);
-- @if-column-exists {{config_table}} cf_bizppurio_account
ALTER TABLE `{{config_table}}` DROP `cf_bizppurio_account`;
-- @if-column-exists {{config_table}} cf_bizppurio_password
INSERT INTO `{{config_extra_table}}` (`ce_name`, `ce_value`) SELECT 'cf_bizppurio_password', `cf_bizppurio_password` FROM `{{config_table}}` WHERE `cf_bizppurio_password` <> '' LIMIT 1 ON DUPLICATE KEY UPDATE `ce_name` = VALUES(`ce_name`);
-- @if-column-exists {{config_table}} cf_bizppurio_password
ALTER TABLE `{{config_table}}` DROP `cf_bizppurio_password`;
-- @if-column-exists {{config_table}} cf_sms_provider_config
INSERT INTO `{{config_extra_table}}` (`ce_name`, `ce_value`) SELECT 'cf_sms_provider_config', `cf_sms_provider_config` FROM `{{config_table}}` WHERE `cf_sms_provider_config` <> '' LIMIT 1 ON DUPLICATE KEY UPDATE `ce_name` = VALUES(`ce_name`);
-- @if-column-exists {{config_table}} cf_sms_provider_config
ALTER TABLE `{{config_table}}` DROP `cf_sms_provider_config`;
-- @if-column-exists {{config_table}} cf_alimtalk_senderkey
INSERT INTO `{{config_extra_table}}` (`ce_name`, `ce_value`) SELECT 'cf_alimtalk_senderkey', `cf_alimtalk_senderkey` FROM `{{config_table}}` WHERE `cf_alimtalk_senderkey` <> '' LIMIT 1 ON DUPLICATE KEY UPDATE `ce_name` = VALUES(`ce_name`);
-- @if-column-exists {{config_table}} cf_alimtalk_senderkey
ALTER TABLE `{{config_table}}` DROP `cf_alimtalk_senderkey`;
-- @if-column-exists {{config_table}} cf_alimtalk
INSERT INTO `{{config_extra_table}}` (`ce_name`, `ce_value`) SELECT 'cf_alimtalk', `cf_alimtalk` FROM `{{config_table}}` WHERE `cf_alimtalk` <> '' LIMIT 1 ON DUPLICATE KEY UPDATE `ce_name` = VALUES(`ce_name`);
-- @if-column-exists {{config_table}} cf_alimtalk
ALTER TABLE `{{config_table}}` DROP `cf_alimtalk`;
