-- Apply after backing up the school database. Includes published results.
-- Use the original percentage grade stored when each result was processed.
START TRANSACTION;

UPDATE weighted_exam_results
SET result_label = JSON_UNQUOTE(JSON_EXTRACT(snapshot, '$.grade.name')),
    result_status = CASE WHEN JSON_UNQUOTE(JSON_EXTRACT(snapshot, '$.grade.is_pass')) = '1'
                         THEN 'pass' ELSE 'fail' END,
    snapshot = JSON_SET(snapshot, '$.result_status',
        CASE WHEN JSON_UNQUOTE(JSON_EXTRACT(snapshot, '$.grade.is_pass')) = '1'
             THEN 'pass' ELSE 'fail' END)
WHERE result_status = 'fail' AND result_label = 'Fail'
  AND JSON_VALID(snapshot)
  AND JSON_UNQUOTE(JSON_EXTRACT(snapshot, '$.subject_fail')) = 'true'
  AND JSON_UNQUOTE(JSON_EXTRACT(snapshot, '$.overall.complete')) = 'true'
  AND JSON_UNQUOTE(JSON_EXTRACT(snapshot, '$.grade.is_pass')) IN ('0','1')
  AND JSON_TYPE(JSON_EXTRACT(snapshot, '$.grade.name')) = 'STRING'
  AND CHAR_LENGTH(JSON_UNQUOTE(JSON_EXTRACT(snapshot, '$.grade.name'))) BETWEEN 1 AND 100
  AND (JSON_UNQUOTE(JSON_EXTRACT(snapshot, '$.grade.is_pass')) = '1'
       OR JSON_UNQUOTE(JSON_EXTRACT(snapshot, '$.grade.name')) <> 'Fail');
SELECT ROW_COUNT() AS corrected_weighted_exam_results;

UPDATE weighted_exam_individual_results
SET result_label = JSON_UNQUOTE(JSON_EXTRACT(snapshot, '$.grade.name')),
    result_status = CASE WHEN JSON_UNQUOTE(JSON_EXTRACT(snapshot, '$.grade.is_pass')) = '1'
                         THEN 'pass' ELSE 'fail' END,
    snapshot = JSON_SET(snapshot, '$.result_status',
        CASE WHEN JSON_UNQUOTE(JSON_EXTRACT(snapshot, '$.grade.is_pass')) = '1'
             THEN 'pass' ELSE 'fail' END)
WHERE result_status = 'fail' AND result_label = 'Fail'
  AND JSON_VALID(snapshot)
  AND JSON_UNQUOTE(JSON_EXTRACT(snapshot, '$.subject_fail')) = 'true'
  AND JSON_UNQUOTE(JSON_EXTRACT(snapshot, '$.overall.complete')) = 'true'
  AND JSON_UNQUOTE(JSON_EXTRACT(snapshot, '$.grade.is_pass')) IN ('0','1')
  AND JSON_TYPE(JSON_EXTRACT(snapshot, '$.grade.name')) = 'STRING'
  AND CHAR_LENGTH(JSON_UNQUOTE(JSON_EXTRACT(snapshot, '$.grade.name'))) BETWEEN 1 AND 100
  AND (JSON_UNQUOTE(JSON_EXTRACT(snapshot, '$.grade.is_pass')) = '1'
       OR JSON_UNQUOTE(JSON_EXTRACT(snapshot, '$.grade.name')) <> 'Fail');
SELECT ROW_COUNT() AS corrected_weighted_exam_individual_results;

COMMIT;
