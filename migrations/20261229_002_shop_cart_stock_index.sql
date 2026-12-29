-- @description 재고 계산이 빨라지도록 장바구니 테이블에 색인 추가
-- @if-table-exists {{g5_shop_cart_table}}
-- @if-index-missing {{g5_shop_cart_table}} stock_wait
-- @allow-key-too-long
ALTER TABLE `{{g5_shop_cart_table}}` ADD INDEX `stock_wait` (`it_id`,`ct_stock_use`,`ct_status`,`io_type`,`io_id`,`ct_qty`);
-- 긴 색인을 받지 않는 저장 방식(MyISAM 등)에는 짧은 색인을 넣는다.
-- @if-table-exists {{g5_shop_cart_table}}
-- @if-index-missing {{g5_shop_cart_table}} stock_wait
ALTER TABLE `{{g5_shop_cart_table}}` ADD INDEX `stock_wait` (`it_id`,`ct_stock_use`,`ct_status`(10));
