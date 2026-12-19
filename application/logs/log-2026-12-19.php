<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

ERROR - 2026-12-19 10:04:52 --> 404 Page Not Found: 
ERROR - 2026-12-19 14:36:10 --> Query error: Column 'session_id' in field list is ambiguous - Invalid query: SELECT `fd`.`amount`, `fd`.`due_date`, `f`.*, `session_id`
FROM (`fee_allocation` as `a`, `global_settings`)
LEFT JOIN `fee_groups_details` as `fd` ON `fd`.`fee_groups_id` = `a`.`group_id` and `fd`.`fee_type_id` = 121
INNER JOIN `fee_fine` as `f` ON `f`.`group_id` = `fd`.`fee_groups_id` and `f`.`type_id` = `fd`.`fee_type_id`
WHERE `a`.`id` = 2797
AND `id` = 1
ERROR - 2026-12-19 14:36:37 --> Query error: Column 'session_id' in field list is ambiguous - Invalid query: SELECT `fd`.`amount`, `fd`.`due_date`, `f`.*, `session_id`
FROM (`fee_allocation` as `a`, `global_settings`)
LEFT JOIN `fee_groups_details` as `fd` ON `fd`.`fee_groups_id` = `a`.`group_id` and `fd`.`fee_type_id` = 121
INNER JOIN `fee_fine` as `f` ON `f`.`group_id` = `fd`.`fee_groups_id` and `f`.`type_id` = `fd`.`fee_type_id`
WHERE `a`.`id` = 2797
AND `id` = 1
