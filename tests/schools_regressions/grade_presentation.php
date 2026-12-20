<?php
error_reporting(E_ALL & ~E_DEPRECATED);
umask(0077);
define('SITE',dirname(__DIR__,2).'/');
define('BASEPATH',__DIR__.'/');define('APPPATH',SITE.'application/');
// Synthetic asset root avoids loading real school artwork or pupil data.
define('FCPATH',sys_get_temp_dir().'/schools-synthetic-no-assets/');
function html_escape($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function base_url($v=''){return 'https://school.example.invalid/'.$v;}
class Frontend_Controller {public $data=[];}
require SITE.'application/controllers/Home.php';
$home=(new ReflectionClass('Home'))->newInstanceWithoutConstructor();
$method=new ReflectionMethod('Home','weightedPublicResultHtml');$method->setAccessible(true);
$subjects=[];
foreach(['present','absent','exempt'] as $i=>$status){$subjects[]=['name'=>['Mathematics','Science','Art'][$i],'pass_percentage'=>33,'result'=>['status'=>$status,'obtained'=>$i===0?23.5:null,'full_marks'=>100,'percentage'=>$i===0?23.5:null,'grade'=>['name'=>'Fail']]];}
$record=['component_name'=>'Annual','subjects'=>$subjects,'exam'=>['name'=>'Synthetic Annual']];
$result=['snapshot'=>json_encode($record),'enroll_id'=>999999,'first_name'=>'Synthetic','last_name'=>'Pupil','register_no'=>'SYNTHETIC-ONLY','roll'=>'99','overall_percentage'=>23.5,'result_label'=>'Fail','result_status'=>'fail','total_full_marks'=>100,'total_obtained_marks'=>23.5,'publication_status'=>'published','class_position'=>3,'working_days'=>200,'remarks'=>'Synthetic remark'];
$student=['branch_id'=>17,'student_name'=>'Synthetic Pupil','class_name'=>'II','section_name'=>'A','roll'=>'99','register_no'=>'SYNTHETIC-ONLY','school_year'=>'2026-2027','school_name'=>'Synthetic School','address'=>'Test address','city'=>'Test city','state'=>'Test state','email'=>'school@example.invalid','mobileno'=>'0000000000'];
function publicHtml($branch,$alias='17') {global $home,$method,$result;$home->data=['cms_setting'=>['url_alias'=>$alias]];return $method->invoke($home,$result,['id'=>999999,'name'=>'Synthetic Annual','branch_id'=>$branch],'annual');}
function sheetHtml($branch,$pdfMode=false){global $result,$record,$student;$student['branch_id']=$branch;$pdf=$pdfMode;ob_start();include SITE.'application/views/weighted_exam/individual_marksheet.php';return ob_get_clean();}
// Sibling output digests captured from unmodified upstream using these synthetic fixtures.
$checks=0;$failures=0;
function check($ok,$name){global $checks,$failures;$checks++;if(!$ok){$failures++;echo "FAIL: $name\n";}}
function lacksLabels($html){return !preg_match('/\b(?:Fail|Grade|Division)\b/i',strip_tags($html));}
$public=publicHtml(17);
check(lacksLabels($public),'branch17 public hides Fail and grade labels');
check(str_contains($public,'23.50%'),'branch17 public overall preserved');
check(str_contains($public,'23.5 / 100'),'branch17 public subject marks preserved');
check(str_contains($public,'Absent'),'branch17 public absent preserved');
check(str_contains($public,'Exempt'),'branch17 public exempt preserved');
check(str_contains($public,'/17/weighted_exam_download/999999/annual/999999'),'public download path preserved');
check(hash('sha256',publicHtml(18))==='dbdffe46dbdfb4eeb0cde55cef474a1bbed8c0bd2b1e3e47b7bea89c39397ff1','sibling public byte-identical even when URL alias is 17');
check(lacksLabels(publicHtml('17','custom-school')),'numeric exam branch scope independent of alias');
foreach([false,true] as $pdf){$mode=$pdf?'pdf-html':'preview';$html=sheetHtml(17,$pdf);
 check(lacksLabels($html),"branch17 $mode hides Fail and grade labels");
 check(!str_contains($html,'<strong>Result:</strong>'),"branch17 $mode hides Result label");
 foreach(['23.50%','23.50','Full Marks','Pass Marks','Class Position:','Working Days:','Synthetic remark',"Class Teacher's Signature","Parent's / Guardian's Signature","Principal's Signature",'>AB<','>N/A<'] as $needle)check(str_contains($html,$needle),"branch17 $mode preserves $needle");
 check(hash('sha256',sheetHtml(18,$pdf))===($pdf?'1c88c5e5909d68927bb5394e770f66cf9aa984ad76301bdd8d482ffa10e7da29':'02b1fe04659fdaa2bc7ca7b71eef25e8e6baa897deb16937e64a95945c8f0a4e'),"sibling $mode byte-identical");
}
echo "$checks checks, $failures failures\n";exit($failures?1:0);
