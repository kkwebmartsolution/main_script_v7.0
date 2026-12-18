-- Optional fee-clearance requirements for public weighted-exam results.
-- One or more selected fee types can be required per exam, class and section.
CREATE TABLE IF NOT EXISTS `weighted_exam_result_fee_requirements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `branch_id` int(11) NOT NULL,
  `exam_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `section_id` int(11) NOT NULL,
  `fee_type_id` int(11) NOT NULL,
  `created_by` int(11) NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_weighted_exam_fee_requirement` (`exam_id`,`class_id`,`section_id`,`fee_type_id`),
  KEY `idx_wefr_branch_exam_class_section` (`branch_id`,`exam_id`,`class_id`,`section_id`),
  KEY `idx_wefr_fee_type` (`fee_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
