<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

ERROR - 2026-12-20 16:14:50 --> Severity: Warning --> mysqli::real_connect(): (HY000/2002): No connection could be made because the target machine actively refused it C:\xampp\htdocs\ramom-v7.0\main_script_v7.0\system\database\drivers\mysqli\mysqli_driver.php 214
ERROR - 2026-12-20 16:14:50 --> Unable to connect to the database
ERROR - 2026-12-20 16:14:54 --> Severity: Warning --> mysqli::real_connect(): (HY000/2002): No connection could be made because the target machine actively refused it C:\xampp\htdocs\ramom-v7.0\main_script_v7.0\system\database\drivers\mysqli\mysqli_driver.php 214
ERROR - 2026-12-20 16:14:54 --> Unable to connect to the database
ERROR - 2026-12-20 16:14:54 --> Query error: No connection could be made because the target machine actively refused it - Invalid query: SHOW TABLES FROM `sss_ramom_restored_20261126`
ERROR - 2026-12-20 16:14:54 --> Severity: error --> Exception: Call to a member function result_array() on bool C:\xampp\htdocs\ramom-v7.0\main_script_v7.0\system\database\DB_driver.php 1271
ERROR - 2026-12-20 16:16:58 --> Query error: Unknown column 't.enroll_id' in 'where clause' - Invalid query: SELECT `t`.`id`
FROM `transport_fee_details` `t`
JOIN `transport_stoppage_point` `p` ON `p`.`id`=`t`.`stoppage_point_id`
WHERE `t`.`enroll_id` = 30
ERROR - 2026-12-20 16:17:58 --> Query error: Unknown column 't.enroll_id' in 'where clause' - Invalid query: SELECT `t`.`id`
FROM `transport_fee_details` `t`
JOIN `transport_stoppage_point` `p` ON `p`.`id`=`t`.`stoppage_point_id`
WHERE `t`.`enroll_id` = 30
