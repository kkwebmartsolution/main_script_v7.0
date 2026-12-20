<header class="header">
	<style>
		/* Remove the pseudo-element box behind all navbar icons */
		.header-menu-icon:before,
		.header-menu-icon:after,
		.header-menu .header-menu-icon:before,
		.header-menu .open .header-menu-icon:before,
		.header-menu > li.open .header-menu-icon:before,
		html.dark .header-menu .header-menu-icon:before,
		html.header-dark .header-menu .header-menu-icon:before {
			display: none !important;
			content: none !important;
			background: none !important;
			border: none !important;
			box-shadow: none !important;
		}

		.header .header-menu-icon {
			border-radius: 10px !important;
			width: 36px !important;
			height: 36px !important;
			min-width: 36px !important;
			min-height: 36px !important;
			background: #f1f5f9 !important;
			border: 1px solid transparent !important;
			box-shadow: none !important;
			display: inline-flex !important;
			align-items: center !important;
			justify-content: center !important;
			margin: 0 3px !important;
			padding: 0 !important;
			cursor: pointer !important;
			transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1) !important;
		}

		.header .header-menu-icon i,
		.header .header-menu-icon span {
			transform: none !important;
			font-size: 15px !important;
			color: #475569 !important;
			transition: color 0.2s ease !important;
		}

		.header .header-menu-icon:hover,
		.header .open > .header-menu-icon,
		.header li.open .header-menu-icon {
			background: #eef2ff !important;
			border-color: rgba(79, 70, 229, 0.2) !important;
			transform: translateY(-1px) !important;
		}

		.header .header-menu-icon:hover i,
		.header .header-menu-icon:focus i,
		.header .open > .header-menu-icon i,
		.header li.open .header-menu-icon i {
			color: #4f46e5 !important;
		}

		/* Fix navbar list alignment & spacing */
		.header .header-menu > li {
			margin: 0 4px !important;
			display: inline-flex !important;
			align-items: center !important;
		}

		.header .header-menu {
			display: flex !important;
			align-items: center !important;
			height: 100% !important;
		}

		/* Notification badge position */
		.header .header-menu-icon .badge {
			position: absolute !important;
			top: -4px !important;
			right: -4px !important;
			transform: none !important;
			background: #ef4444 !important;
			color: #ffffff !important;
			border: 2px solid #ffffff !important;
			border-radius: 10px !important;
			font-size: 10px !important;
			font-weight: 700 !important;
			padding: 1px 5px !important;
			box-shadow: none !important;
		}

		/* User profile avatar container */
		.userbox .profile-picture {
			transform: none !important;
			border-radius: 50% !important;
			overflow: hidden !important;
			border: none !important;
			box-shadow: none !important;
			display: inline-flex !important;
			align-items: center !important;
			justify-content: center !important;
			background: transparent !important;
		}

		.userbox .profile-picture img {
			border-radius: 50% !important;
			width: 35px !important;
			height: 35px !important;
			object-fit: cover !important;
		}
	</style>

	<div class="logo-env">
		<a href="<?php echo base_url('dashboard');?>" class="logo">
			<img src="<?=$this->application_model->getBranchImage(get_loggedin_branch_id(), 'logo-small')?>" height="40">
		</a>

		<div class="visible-xs toggle-sidebar-left header-menu-icon" data-toggle-class="sidebar-left-opened" data-target="html" data-fire-event="sidebar-left-opened">
			<i class="fas fa-bars" aria-label="Toggle sidebar"></i>
		</div>
	</div>

	<div class="header-left hidden-xs">
		<ul class="header-menu">
			<!-- sidebar toggle button -->
			<li>
				<div class="header-menu-icon sidebar-toggle" data-toggle-class="sidebar-left-collapsed" data-target="html" data-fire-event="sidebar-left-toggle">
					<i class="fas fa-bars" aria-label="Toggle sidebar"></i>
				</div>
			</li>
			<!-- full screen button -->
			<li>
				<div class="header-menu-icon s-expand">
					<i class="fas fa-expand"></i>
				</div>
			</li>
			<!-- shortcut box -->
            <?php
            if(get_permission('student', 'is_add') ||
            get_permission('salary_payment', 'is_add') ||
            get_permission('leave_manage', 'is_view') ||
            get_permission('live_class', 'is_view') ||
            get_permission('due_invoice', 'is_view') ||
            get_permission('invoice', 'is_view')) {
            ?>
			<li>
				<div class="header-menu-icon dropdown-toggle" data-toggle="dropdown">
					<i class="fas fa-th-large"></i>
				</div>
				<div class="dropdown-menu header-menubox qk-menu">
					<div class="qk-menu-p">
						<div class="menu-icon-grid">
						<?php if(get_permission('student', 'is_add')){ ?>
							<a href="<?php echo base_url('student/add');?>"><i class="fas fa-user-plus"></i> <?php echo translate('student_admission');?></a>
						<?php } if(get_permission('salary_payment', 'is_add')) { ?>
							<a href="<?php echo base_url('payroll'); ?>"><i class="fas fa-money-bill-wave"></i> <?php echo translate('salary_payment');?></a>
						<?php } if(get_permission('leave_manage', 'is_view')) { ?>
							<a href="<?php echo base_url('leave');?>"><i class="fas fa-umbrella-beach"></i> <?php echo translate('leave_application');?></a>
						<?php } if(get_permission('live_class', 'is_view')) { ?>
							<a href="<?php echo base_url('live_class');?>"><i class="fas fa-video"></i> <?php echo translate('live_class_rooms');?></a>
						<?php } if(get_permission('due_invoice', 'is_view')) { ?>
							<a href="<?php echo base_url('fees/due_invoice');?>"><i class="fas fa-file-invoice"></i> <?php echo translate('due_fees_invoice');?></a>
						<?php } if(get_permission('invoice', 'is_view')) { ?>
							<a href="<?php echo base_url('fees/invoice_list');?>"><i class="fas fa-receipt"></i> <?php echo translate('payments_history');?></a>
						<?php } ?>
						</div>
					</div>
				</div>
			</li>
			<?php } ?>
		</ul>

		<!-- search bar -->
		<?php if (get_permission('student', 'is_view')): ?>
			<span class="separator hidden-sm"></span>
			<?php echo form_open('student/search', array('class' => 'search nav-form'));?>
				<div class="input-group input-search">
					<input type="text" class="form-control" name="search_text" id="search_text" placeholder="<?php echo translate('search');?>">
					<span class="input-group-btn">
						<button class="btn btn-default" type="submit"><i class="fas fa-magnifying-glass"></i></button>
					</span>
				</div>
			</form>
		<?php endif;?>
	</div>

	<div class="header-right">
		<ul class="header-menu">
            <?php if (can_use_ai_wallet()) {
                $navBranch = is_superadmin_loggedin() ? (int)$this->input->get('branch_id') : (int)get_loggedin_branch_id();
                $this->load->model('Whatsapp_wallet_model','waWallet');
            ?>
            <li><a class="header-menu-icon" style="width:auto!important;min-width:36px;padding:0 8px;gap:5px;white-space:nowrap" title="WhatsApp AI wallet" href="<?=base_url('school_settings/wallet?branch_id='.$navBranch)?>">
                <i class="fas fa-wallet"></i> <?=$navBranch?'&#8377;'.number_format(get_instance()->waWallet->balance($navBranch)/100,2):'Wallet'?>
            </a></li>
            <?php } ?>
			<!-- AI Assistant Button -->
			<li>
				<a href="javascript:void(0);" id="btn-ai-assistant" class="header-menu-icon" data-toggle="tooltip" data-placement="bottom" data-original-title="KKEDUMART AI Assistant">
					<i class="fas fa-robot text-primary" style="font-size: 19px;"></i>
				</a>
			</li>
<?php 
if (is_student_loggedin()):
	$this->db->select('enroll.id,class.name as class_name,section.name as section_name');
	$this->db->from('enroll');
	$this->db->join('class', 'class.id = enroll.class_id', 'inner');
	$this->db->join('section', 'section.id = enroll.section_id', 'inner');
	$this->db->where('enroll.student_id', get_loggedin_user_id());
	$this->db->where('enroll.session_id', get_session_id());
	$this->db->order_by('enroll.id', 'asc');
	$multiClass = $this->db->get()->result();
	if (count($multiClass) > 1) {
	?>
			<!-- switch class -->
			<li>
				<a href="#" class="dropdown-toggle header-menu-icon" data-toggle="dropdown">
					<i class="fas fa-retweet"></i>
				</a>
				<div class="dropdown-menu header-menubox mh-oh">
					<div class="notification-title">
						<i class="fas fa-retweet"></i> <?php echo translate('switch_class');?>
					</div>
					<div class="content hbox lb-pr">
						<div class="scrollable visible-slider dh-tf" data-plugin-scrollable>
							<div class="scrollable-content">
								<ul>
<?php
if ($this->session->has_userdata('enrollID')) {
	$currentClass = $this->session->userdata('enrollID');
} else {
	$currentClass = get_global_setting('translation');
}
foreach ($multiClass as $key => $class):
		?>
	<li>
		<a href="<?php echo base_url('userrole/switchClass/' . $class->id);?>">
			<?php echo $class->class_name . " (" . $class->section_name . ")";  ?>  <?php echo $class->id == $currentClass ? '<i class="fas fa-check"></i>' : ''; ?>
		</a>
	</li>
<?php endforeach;?>
								</ul>
							</div>
						</div>
					</div>
				</div>
			</li>
<?php  } 
	endif;
	?>

		<?php 
		$showwebURL = false;
		$webURL = "";
		if (is_superadmin_loggedin()) {
			$showwebURL = true;
			$webURL = base_url();
		} else {
			$cmsRow = $this->db->select('cms_active,url_alias')
			->where('branch_id', get_loggedin_branch_id())
			->get('front_cms_setting')->row_array();
			if (isset($cmsRow['cms_active']) && $cmsRow['cms_active'] == 1) {
				$showwebURL = true;
			}
			$webURL = base_url((isset($cmsRow['url_alias']) ? $cmsRow['url_alias'] : '') );
		}
		if ($showwebURL) {
		?>
			<!-- website link -->
			<li>
				<a href="<?php echo $webURL; ?>" target="_blank" class="header-menu-icon" data-toggle="tooltip" data-placement="bottom"
				data-original-title="<?php echo translate('visit_home_page'); ?>">
					<i class="fas fa-globe"></i>
				</a>
			</li>
		<?php } ?>
<?php 
if (is_student_loggedin() || is_parent_loggedin()) {
	$student_id = $this->session->userdata('student_id');
	if (!empty($student_id)) {
	    $this->db->select('schoolyear.*')->from('schoolyear');
	    $this->db->join('enroll', 'schoolyear.id = enroll.session_id');
	    $this->db->where('enroll.student_id', $student_id);
	    $this->db->group_by('enroll.session_id');
	    $this->db->order_by('schoolyear.id');
	    $query = $this->db->get();
	    $get_session = $query->result();
	}
} else {
	$get_session = $this->db->get('schoolyear')->result();
}
if (!empty($get_session)) {
	?>
			<!-- session switcher box -->
			<li>
				<a href="#" class="dropdown-toggle header-menu-icon" data-toggle="dropdown">
					<i class="far fa-calendar-days"></i>
				</a>
				<div class="dropdown-menu header-menubox mh-oh">
					<div class="notification-title">
						<i class="far fa-calendar-days"></i> <?php echo translate('academic_session');?>
					</div>
					<div class="content hbox pr-none">
						<div class="scrollable visible-slider dh-tf" data-plugin-scrollable>
							<div class="scrollable-content">
								<ul>
<?php foreach ($get_session as $session) {?><li>
										<a href="<?php echo base_url('sessions/set_academic/' . $session->id);?>"><?php echo $session->school_year;?> <?php echo get_session_id() == $session->id ? '<i class="fas fa-check"></i>' : ''; ?></a>
									</li>
<?php } ?>
								</ul>
							</div>
						</div>
					</div>
				</div>
			</li>
<?php } ?>
			<!-- languages switcher box -->
			<li>
				<a href="#" class="dropdown-toggle header-menu-icon" data-toggle="dropdown">
					<i class="fas fa-language"></i>
				</a>
				<div class="dropdown-menu header-menubox mh-oh">
					<div class="notification-title">
						<i class="fas fa-language"></i> <?php echo translate('language');?>
					</div>
					<div class="content hbox lb-pr">
						<div class="scrollable visible-slider dh-tf" data-plugin-scrollable>
							<div class="scrollable-content">
								<ul>
<?php
if ($this->session->has_userdata('set_lang')) {
	$set_lang = $this->session->userdata('set_lang');
} else {
	$set_lang = get_global_setting('translation');
}
$languages = $this->db->select('id,lang_field,name')->where('status', 1)->get('language_list')->result();
foreach($languages as $lang) :
?>
	<li>
		<a href="<?php echo base_url('translations/set_language/' . html_escape($lang->lang_field));?>">
		<img class="ln-img" src="<?php echo $this->application_model->getLangImage($lang->id);?>" 
		alt="<?php echo $lang->lang_field;?>"> <?php echo ucfirst(html_escape($lang->name));?> <?php echo ($set_lang == $lang->lang_field ? '<i class="fas fa-check"></i>' : ''); ?>
		</a>
	</li>
<?php endforeach;?>
								</ul>
							</div>
						</div>
					</div>
				</div>
			</li>
			<!-- message alert box -->
			<li>
				<a href="#" class="dropdown-toggle header-menu-icon" data-toggle="dropdown">
					<i class="far fa-bell"></i>
					<?php 
						$unreadMessage	= $this->application_model->unread_message_alert();
						if (count($unreadMessage) > 0) {
							echo '<span class="badge">' . count($unreadMessage) . '</span>';
						} 
					?>
				</a>
				<div class="dropdown-menu header-menubox qmsg-box-mw">
					<div class="notification-title">
						<i class="far fa-bell"></i> <?php echo translate('message');?>
					</div>
					<div class="content">
						<ul>
							<?php
								if (count($unreadMessage) > 0) {
									foreach ($unreadMessage as $message):
										?>
								<li>
									<a href="<?php echo base_url('communication/mailbox/read?type='.$message['msg_type'].'&id='.$message['id']);?>" class="clearfix">
										<!-- preview of sender image -->
										<figure class="image pull-right">
											<img src="<?php echo $message['message_details']['imgPath']; ?>" height="40px" width="40px" class="img-circle">
										</figure>
										<!-- preview of sender name and date -->
										<span class="title line"><strong><?php echo $message['message_details']['userName']; ?></strong>
										<small>- <?php echo get_nicetime($message['created_at']);?></small>  </span>
										<!-- preview of the last unread message sub-string -->
										<span class="message"><?php echo mb_strimwidth(strip_tags($message['body']), 0, 35, "..."); ?></span>
									</a>
								</li>
							<?php
									endforeach; 
								}else{
									echo '<li class="text-center">You do not have any new messages</li>';
								}
							?>
						</ul>
					</div>
					<div class="notification-footer">
						<div class="text-right">
							<a href="<?php echo base_url('communication/mailbox/inbox');?>" class="view-more">All Messages</a>
						</div>
					</div>
				</div>
			</li>
		</ul>

		<!-- user profile box -->
		<span class="separator"></span>
		<div id="userbox" class="userbox">
			<a href="#" data-toggle="dropdown">
				<figure class="profile-picture">
					<img src="<?php echo get_image_url(get_loggedin_user_type(), $this->session->userdata('logger_photo'));?>" alt="user-image" class="img-circle" height="35">
				</figure>
			</a>
			<div class="dropdown-menu">
				<ul class="dropdown-user list-unstyled">
					<li class="user-p-box">
						<div class="dw-user-box">
							<div class="u-img">
								<img src="<?php echo get_image_url(get_loggedin_user_type(), $this->session->userdata('logger_photo'));?>" alt="user">
							</div>
							<div class="u-text">
								<h4><?php echo $this->session->userdata('name');?></h4>
								<p class="text-muted"><?php echo ucfirst(loggedin_role_name());?></p>
								<a href="<?php echo base_url('authentication/logout'); ?>" class="btn btn-danger btn-xs"><i class="fas fa-sign-out-alt"></i> <?php echo translate('logout');?></a>
							</div>
						</div>
					</li>
					<li role="separator" class="divider"></li>
					<li><a href="<?php echo base_url('profile');?>"><i class="fas fa-user-gear"></i> <?php echo translate('profile');?></a></li>
					<li><a href="<?php echo base_url('profile/password');?>"><i class="fas fa-key"></i> <?php echo translate('reset_password');?></a></li>
					<li><a href="<?php echo base_url('communication/mailbox/inbox');?>"><i class="far fa-envelope"></i> <?php echo translate('mailbox');?></a></li>
					<?php 
					$u2FAExisting = $this->app_lib->isExistingAddon('two_fa');
					if ($u2FAExisting) {
						include "tfa_topbar_menu.php";
					} ?>
					<?php if(get_permission('global_settings', 'is_view')):?>
						<li role="separator" class="divider"></li>
						<li><a href="<?php echo base_url('settings/universal');?>"><i class="fas fa-sliders"></i> <?php echo translate('global_settings');?></a></li>
					<?php endif; ?>
					<?php if(get_permission('school_settings', 'is_view') && !is_superadmin_loggedin()):?>
						<li role="separator" class="divider"></li>
						<li><a href="<?php echo base_url('school_settings');?>"><i class="fas fa-school"></i> <?php echo translate('school_settings');?></a></li>
					<?php endif; ?>
					<li role="separator" class="divider"></li>
					<li><a href="<?php echo base_url('authentication/logout');?>"><i class="fas fa-sign-out-alt"></i> <?php echo translate('logout');?></a></li>
				</ul>
			</div>
		</div>
	</div>
</header>

 <!-- preserve sidebar toggle -->
<script type="text/javascript">
    $(".sidebar-toggle").on( "click", function() {
        $("i", this).toggleClass("fas fa-bars fas fa-bars-staggered");
        if (Boolean(sessionStorage.getItem('sidebar-toggle'))) {
            sessionStorage.setItem('sidebar-toggle', '');
        } else {
            sessionStorage.setItem('sidebar-toggle', '1');
        }
    });

    (function($) {
        if (Boolean(sessionStorage.getItem('sidebar-toggle'))) {
            $('html').addClass(' sidebar-left-collapsed');
            $('.sidebar-toggle').find('i').toggleClass("fas fa-bars fas fa-bars-staggered");
        }
    })(jQuery);
</script>
