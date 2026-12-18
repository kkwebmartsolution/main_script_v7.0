<?php
$mobilePageTitle = isset($mobile_page_title) ? $mobile_page_title : '';
$mobileActivePage = isset($mobile_active_page) ? $mobile_active_page : '';
$mobileRightHref = isset($mobile_right_href) ? $mobile_right_href : base_url('authentication/logout');
$mobileRightLabel = isset($mobile_right_label) ? $mobile_right_label : 'Log out';
$mobileRightIcon = isset($mobile_right_icon) ? $mobile_right_icon : 'fa-right-from-bracket';
$mobileLeftLabel = isset($mobile_left_label) ? $mobile_left_label : 'Back to dashboard';
$mobileLeftIcon = isset($mobile_left_icon) ? $mobile_left_icon : 'fa-arrow-left';
$mobileHideBottomNav = !empty($mobile_hide_bottom_nav);
?>
<div class="student-portal-mobile-header">
	<a href="<?=base_url('dashboard')?>" aria-label="<?=html_escape($mobileLeftLabel)?>"><i class="fas <?=html_escape($mobileLeftIcon)?>"></i></a>
	<div><span>STUDENT PORTAL</span><strong><?=html_escape($mobilePageTitle)?></strong></div>
	<a href="<?=html_escape($mobileRightHref)?>" aria-label="<?=html_escape($mobileRightLabel)?>"><i class="fas <?=html_escape($mobileRightIcon)?>"></i></a>
</div>

<?php if (!$mobileHideBottomNav) { ?><nav class="student-portal-mobile-nav" aria-label="Student shortcuts">
	<a class="<?=$mobileActivePage === 'home' ? 'is-active' : ''?>" href="<?=base_url('dashboard')?>"><i class="fas fa-house"></i><span>Home</span></a>
	<a class="<?=$mobileActivePage === 'fees' ? 'is-active' : ''?>" href="<?=base_url('userrole/invoice')?>"><i class="fas fa-credit-card"></i><span>Pay Fees</span></a>
	<a class="<?=$mobileActivePage === 'attendance' ? 'is-active' : ''?>" href="<?=base_url('userrole/attendance')?>"><i class="fas fa-calendar-check"></i><span>Attendance</span></a>
	<a class="<?=$mobileActivePage === 'results' ? 'is-active' : ''?>" href="<?=base_url('userrole/report_card')?>"><i class="fas fa-square-poll-vertical"></i><span>Results</span></a>
	<a class="<?=$mobileActivePage === 'homework' ? 'is-active' : ''?>" href="<?=base_url('userrole/homework')?>"><i class="fas fa-book-open"></i><span>Homework</span></a>
</nav><?php } ?>
<script>document.body.classList.add('student-portal-mobile-mode');<?php if ($mobileHideBottomNav) { ?>document.body.classList.add('student-portal-app-screen-mode');<?php if ($mobilePageTitle === 'Results') { ?>document.body.classList.add('student-portal-results-mode');<?php } ?><?php } ?></script>
