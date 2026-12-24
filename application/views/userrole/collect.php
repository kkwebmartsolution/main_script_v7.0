<?php
$currency_symbol = $global_config['currency_symbol'];
$enroll_id = isset($basic['enroll_id']) ? $basic['enroll_id'] : 0;
$allocations = $this->fees_model->getInvoiceDetails($enroll_id);
$ntt = $this->db->table_exists('payment_gateway_settings') && !empty($basic['branch_id'])
    ? $this->db->get_where('payment_gateway_settings',['branch_id'=>$basic['branch_id'],'enabled'=>1])->row() : null;
$multiFee = $ntt && $this->db->table_exists('payment_fee_items');
if ($ntt) {
    $nonce = $this->session->userdata('ntt_nonce') ?: bin2hex(random_bytes(24));
    $this->session->set_userdata('ntt_nonce',$nonce);
}
$extINTL = extension_loaded('intl') && class_exists('NumberFormatter');
if ($extINTL == true) {
	$spellout = new NumberFormatter("en", NumberFormatter::SPELLOUT);
}
?>
<div class="student-fees-page">
	<div class="student-fees-mobile-header">
		<a href="<?=base_url('dashboard')?>" aria-label="Back to dashboard"><i class="fas fa-arrow-left"></i></a>
		<div><span>STUDENT PORTAL</span><strong>Pay Fees - <?=html_escape(trim($basic['first_name'] . ' ' . $basic['last_name']))?></strong></div>
		<i class="fas fa-wallet"></i>
	</div>
<?php
if (!empty($allocations) || !empty($transport_fees)) {
	?>
	<section class="panel">
		<div class="tabs-custom">
			<ul class="nav nav-tabs student-mobile-fee-tabs">
				<li class="active"><a href="#mobile_pay_fees" data-toggle="tab">Pay Fees</a></li>
				<li><a href="#history" data-toggle="tab">History</a></li>
			</ul>
			<ul class="nav nav-tabs student-desktop-fee-tabs">
				<li class="active">
					<a href="#invoice" data-toggle="tab"><i class="far fa-credit-card"></i> <?=translate('invoice')?></a>
				</li>
                <?php if ($ntt && $invoice['status']!=='total'): ?>
                <li><a href="#mobile_pay_fees" data-toggle="tab"><i class="fas fa-lock"></i> Pay with NTT DATA<?=$ntt->environment==='uat'?' (Test)':''?></a></li>
                <?php endif ?>
				<li>
					<a href="#history" data-toggle="tab"><i class="fas fa-dollar-sign"></i> <?=translate('payment_history')?></a>
				</li>
	<?php if ($invoice['status'] != 'total'): ?>
				<li>
					<a href="#collect_fees" data-toggle="tab"><i class="far fa-credit-card"></i> <?=translate('online_pay')?></a>
				</li>
			<?php if ($getOfflinePaymentsConfig == 1) { ?>
				<li>
					<a href="#offline_payments" data-toggle="tab"><i class="far fa-credit-card"></i> <?=translate('offline_payments')?></a>
				</li>
			<?php } ?>
	<?php endif; ?>
			</ul>
			<div class="tab-content">
				<div id="mobile_pay_fees" class="tab-pane student-mobile-pay-pane">
					<div class="student-mobile-fee-list">
						<?php
						$mobileOutstandingCount = 0;
						foreach ($allocations as $mobileFee) {
							$mobileFeeBalance = $this->fees_model->getBalance($mobileFee['allocation_id'], $mobileFee['fee_type_id']);
							$mobileFine = max(0, $this->fees_model->feeFineCalculation($mobileFee['allocation_id'], $mobileFee['fee_type_id']) - $mobileFeeBalance['fine']);
							$mobileDue = max(0, (float) $mobileFeeBalance['balance'] + (float) $mobileFine);
							if ($mobileFeeBalance['balance'] <= 0) continue;
							$mobileOutstandingCount++;
						?>
						<label class="student-mobile-fee-card">
							<span class="student-mobile-fee-amount"><?=currencyFormat($mobileDue)?></span>
							<span class="student-mobile-fee-info"><strong><?=html_escape($mobileFee['name'])?></strong><small>Group: <?=html_escape(get_type_name_by_id('fee_groups', $mobileFee['group_id']))?></small></span>
							<input type="<?=$multiFee?'checkbox':'radio'?>" name="ntt_selection" <?=$ntt?'':'disabled'?> class="student-mobile-fee-checkbox"  value="<?=$mobileFee['allocation_id']?>|<?=$mobileFee['fee_type_id']?>" data-amount="<?=html_escape(number_format($mobileDue, 2, '.', ''))?>" aria-label="Select <?=html_escape($mobileFee['name'])?>">
						</label>
						<?php } ?>
						<?php if (!empty($transport_fees)) { foreach ($transport_fees as $mobileTransport) {
							$mobileTransportBalance = $this->fees_model->getTransportBalance($mobileTransport->id);
							$mobileTransportFine = max(0, $this->fees_model->transportFeeFineCalculation($mobileTransport->id) - $mobileTransportBalance['fine']);
							$mobileTransportDue = max(0, (float) $mobileTransportBalance['balance'] + (float) $mobileTransportFine);
							if ($mobileTransportBalance['balance'] <= 0) continue;
							$mobileOutstandingCount++;
							$mobileTransportMonth = $this->app_lib->getMonthslist($mobileTransport->month);
						?>
						<label class="student-mobile-fee-card">
							<span class="student-mobile-fee-amount"><?=currencyFormat($mobileTransportDue)?></span>
							<span class="student-mobile-fee-info"><strong><?=html_escape(translate('transport_fees') . ' - ' . $mobileTransportMonth)?></strong><small>Group: <?=html_escape(translate('transport_fees'))?></small></span>
							<input type="<?=$multiFee?'checkbox':'radio'?>" name="ntt_selection" <?=$ntt?'':'disabled'?> class="student-mobile-fee-checkbox"  value="transport|<?=$mobileTransport->id?>|<?=$mobileTransport->month?>" data-amount="<?=html_escape(number_format($mobileTransportDue, 2, '.', ''))?>" aria-label="Select transport fee">
						</label>
						<?php } } ?>
						<?php if ($mobileOutstandingCount === 0) { ?>
							<div class="student-mobile-fees-empty"><i class="fas fa-circle-check"></i><strong>No pending fees</strong><span>All fees are paid.</span></div>
						<?php } ?>
					</div>
					<div class="student-mobile-paybar">
                        <?php if ($mobileOutstandingCount): ?>
                        <?php if ($ntt): ?>
                        <div class="text-center" role="status" id="ntt-status">NTT DATA <?=$ntt->environment==='uat'?'- UAT test only - No fee credit':''?></div>
						<button type="button" class="student-mobile-pay-button" disabled data-currency-symbol="<?=html_escape($global_config['currency_symbol'])?>" data-currency="<?=html_escape($global_config['currency'])?>" data-format="<?=$global_config['currency_formats']?>" data-symbol-position="<?=$global_config['symbol_position']?>"><i class="fas fa-lock"></i> Pay Online <span class="student-mobile-selected-total"><?=currencyFormat(0)?></span></button>
                        <?php else: ?>
                        <div class="text-center">Online payments are currently unavailable for this school.</div>
                        <?php endif; endif ?>
					</div>
				</div>
				<div id="invoice" class="tab-pane <?=empty($this->session->flashdata('pay_tab')) ? 'active' : ''; ?>">
					<div id="invoice_print">
						<style>
							@media print {
								.invoice-summary .col-md-5 {
									width: 350px !important;
								}
							}
						</style>
						<div class="invoice">
							<header class="clearfix">
								<div class="row">
									<div class="col-xs-6">
										<div class="ib">
											<img src="<?=$this->application_model->getBranchImage($basic['branch_id'], 'printing-logo')?>" alt="RamomCoder Img" />
										</div>
									</div>
									<div class="col-md-6 text-right">
										<h4 class="mt-none mb-none text-dark">Invoice No #<?=$invoice['invoice_no']?></h4>
										<p class="mb-none">
											<span class="text-dark"><?=translate('date')?> : </span>
											<span class="value"><?=_d(date('Y-m-d'))?></span>
										</p>
										<p class="mb-none">
											<span class="text-dark"><?=translate('status')?> : </span>
											<?php
												$labelmode = '';
												if($invoice['status'] == 'unpaid') {
													$status = translate('unpaid');
													$labelmode = 'label-danger-custom';
												} elseif($invoice['status'] == 'partly') {
													$status = translate('partly_paid');
													$labelmode = 'label-info-custom';
												} elseif($invoice['status'] == 'total') {
													$status = translate('total_paid');
													$labelmode = 'label-success-custom';
												}
												echo "<span class='value label " . $labelmode . " '>" . $status . "</span>";
											?>
										</p>
									</div>
								</div>
							</header>
							<div class="bill-info">
								<div class="row">
									<div class="col-xs-6">
										<div class="bill-data">
											<p class="h5 mb-xs text-dark text-weight-semibold">Invoice To :</p>
											<address>
												<?php 
												echo $basic['first_name'] . ' ' . $basic['last_name'] . '<br>';
												echo $basic['student_address'] . '<br>';
												echo translate('class') . ' : ' . $basic['class_name'] . '<br>';
												echo translate('email') . ' : ' . $basic['student_email']; 
												?>
											</address>
										</div>
									</div>
									<div class="col-xs-6">
										<div class="bill-data text-right">
											<p class="h5 mb-xs text-dark text-weight-semibold">Academic :</p>
											<address>
												<?php 
												echo $basic['school_name'] . "<br/>";
												echo $basic['school_address'] . "<br/>";
												echo $basic['school_mobileno'] . "<br/>";
												echo $basic['school_email'] . "<br/>";
												?>
											</address>
										</div>
									</div>
								</div>
							</div>

							<div class="table-responsive br-none">
								<table class="table invoice-items table-hover mb-none">
									<thead>
										<tr class="text-dark">
											<th id="cell-id" class="text-weight-semibold">#</th>
											<th id="cell-item" class="text-weight-semibold"><?=translate("fees_type")?></th>
											<th id="cell-id" class="text-weight-semibold"><?=translate("payment_date")?></th>
											<th id="cell-price" class="text-weight-semibold"><?=translate("status")?></th>
											<th id="cell-price" class="text-weight-semibold"><?=translate("amount")?></th>
											<th id="cell-price" class="text-weight-semibold"><?=translate("discount")?></th>
											<th id="cell-price" class="text-weight-semibold"><?=translate("fine")?></th>
											<th id="cell-price" class="text-weight-semibold"><?=translate("paid")?></th>
											<th id="cell-total" class="text-center text-weight-semibold"><?=translate("balance")?></th>
										</tr>
									</thead>
									<tbody>
										<?php
											$group = array();
											$count = 1;
											$total_fine = 0;
											$total_discount = 0;
											$total_paid = 0;
											$total_balance = 0;
											$total_amount = 0;
											$typeData = array('' => translate('select'));
											foreach ($allocations as $row) {
												$deposit = $this->fees_model->getStudentFeeDeposit($row['allocation_id'], $row['fee_type_id']);
												$type_discount = $deposit['total_discount'];
												$type_fine = $deposit['total_fine'];
												$type_amount = $deposit['total_amount'];
												$balance = $row['amount'] - ($type_amount + $type_discount);
												$total_discount += $type_discount;
												$total_fine += $type_fine;
												$total_paid += $type_amount;
												$total_balance += $balance;
												$total_amount += $row['amount'];
												if ($balance != 0) {
												 	$typeData[$row['allocation_id'] . "|" . $row['fee_type_id']] = $row['name'];
												}
											?>
										<?php if(!in_array($row['group_id'], $group)) { 
											$group[] = $row['group_id'];
											?>
										<tr class="mobile-group-row">
											<td class="group" colspan="9"><strong><?php echo get_type_name_by_id('fee_groups', $row['group_id']) ?></strong><img class="group" src="<?php echo base_url('assets/images/arrow.png') ?>"></td>
										</tr>
										<?php } ?>
										<tr>
							<td data-label="#"><?php echo $count++;?></td>
							<td data-label="<?=translate('fees_type')?>" class="text-dark"><?=$row['name']?></td>
							<td data-label="<?=translate('payment_date')?>"><?=format_fee_payment_dates($deposit['payment_dates'])?></td>
							<td data-label="<?=translate('status')?>"><?php
												$status = 0;
												$labelmode = '';
												if($type_amount == 0) {
													$status = translate('unpaid');
													$labelmode = 'label-danger-custom';
												} elseif($balance == 0) {
													$status = translate('total_paid');
													$labelmode = 'label-success-custom';
												} else {
													$status = translate('partly_paid');
													$labelmode = 'label-info-custom';
												}
												echo "<span class='label ".$labelmode." '>".$status."</span>";
											?></td>
							<td data-label="<?=translate('amount')?>"><?php echo currencyFormat($row['amount']);?></td>
							<td data-label="<?=translate('discount')?>"><?php echo currencyFormat($type_discount);?></td>
							<td data-label="<?=translate('fine')?>"><?php echo currencyFormat($type_fine);?></td>
							<td data-label="<?=translate('paid')?>"><?php echo currencyFormat($type_amount);?></td>
							<td data-label="<?=translate('balance')?>" class="text-center"><?php echo currencyFormat($balance);?></td>
										</tr>
										<?php }
	if (!empty($transport_fees)) {
		?>
										<tr class="mobile-group-row">
											<td class="group" colspan="10"><strong> <?php echo translate('transport_fees') ?></strong><img class="group" src="<?php echo base_url('assets/images/arrow.png') ?>"></td>
										</tr>
<?php
	foreach ($transport_fees as $key => $value) {
		$deposit = $this->fees_model->getStudentTransportFeeDeposit($value->id);
		$type_discount = $deposit['total_discount'];
		$type_fine = $deposit['total_fine'];
		$type_amount = $deposit['total_amount'];
		$balance = $value->route_fare - ($type_amount + $type_discount);
		$month = $this->app_lib->getMonthslist($value->month);
		if ($balance != 0) {
		 	$typeData["transport|" . $value->id . "|" . $value->month] = translate('transport_fees') . " - " . $month;
		}

		$total_discount += $type_discount;
		$total_fine += $type_fine;
		$total_paid += $type_amount;
		$total_balance += $balance;
		$total_amount += $value->route_fare;
?>
										<tr>
							<td data-label="#"><?php echo $count++;?></td>
							<td data-label="<?=translate('fees_type')?>" class="text-dark"><?php echo $month ?></td>
							<td data-label="<?=translate('payment_date')?>"><?=format_fee_payment_dates($deposit['payment_dates'])?></td>
							<td data-label="<?=translate('status')?>"><?php
												$status = 0;
												$labelmode = '';
												if($type_amount == 0) {
													$status = translate('unpaid');
													$labelmode = 'label-danger-custom';
												} elseif($balance == 0) {
													$status = translate('total_paid');
													$labelmode = 'label-success-custom';
												} else {
													$status = translate('partly_paid');
													$labelmode = 'label-info-custom';
												}
												echo "<span class='label ".$labelmode." '>".$status."</span>";
											?></td>
							<td data-label="<?=translate('amount')?>"><?php echo currencyFormat($value->route_fare);?></td>
							<td data-label="<?=translate('discount')?>"><?php echo currencyFormat($type_discount);?></td>
							<td data-label="<?=translate('fine')?>"><?php echo currencyFormat($type_fine);?></td>
							<td data-label="<?=translate('paid')?>"><?php echo currencyFormat($type_amount);?></td>
							<td data-label="<?=translate('balance')?>" class="text-center"><?php echo currencyFormat($balance);?></td>
										</tr>
<?php } } ?>
									</tbody>
								</table>
							</div>
							<div class="invoice-summary text-right mt-lg">
								<div class="row">
									<div class="col-md-5 col-xs-12 pull-right">
										<ul class="amounts">
											<li><strong><?=translate('grand_total')?> :</strong> <?=currencyFormat($total_amount); ?></li>
											<li><strong><?=translate('paid')?> :</strong> <?=currencyFormat($total_paid); ?></li>
											<li><strong><?=translate('discount')?> :</strong> <?=currencyFormat($total_discount); ?></li>
											<li><strong><?=translate('fine')?> :</strong> <?=currencyFormat($total_fine); ?></li>
											<?php if ($total_balance != 0): ?>
											<li>
												<strong><?=translate('balance')?> : </strong> 
												<?php
												$numberSPELL = "";
												if ($extINTL == true) {
													$numberSPELL = ' </br>( ' . ucwords($spellout->format($total_balance)) . ' )';
												}
												echo currencyFormat($total_balance) . $numberSPELL;
												?>
											</li>
											<?php else: ?>
											<li>
												<strong><?=translate('total_paid')?> : </strong> 
												<?php
												$numberSPELL = "";
												if ($extINTL == true) {
													$numberSPELL = ' </br>( ' . ucwords($spellout->format(($total_paid + $total_fine))) . ' )';
												}
												echo currencyFormat(($total_paid + $total_fine)) . $numberSPELL;
												?>
											</li>
											<?php endif; ?>
										</ul>
									</div>
								</div>
							</div>
						</div>
						<div class="text-right mr-lg hidden-print">
							<button onClick="fn_printElem('invoice_print')" class="btn btn-default ml-sm"><i class="fas fa-print"></i> <?=translate('print')?></button>
						</div>
					</div>
				</div>
				<div class="tab-pane" id="history">
					<div id="payment_print">
						<style>
							@media print {
								.invoice-summary .col-md-5 {
									width: 350px !important;
								}
							}
						</style>
						<div class="invoice payment">
							<header class="clearfix">
								<div class="row">
									<div class="col-xs-6">
										<div class="ib">
											<img src="<?=$this->application_model->getBranchImage($basic['branch_id'], 'printing-logo')?>" alt="Img" />
										</div>
									</div>
									<div class="col-md-6 text-right">
										<h4 class="mt-none mb-none text-dark">Payment Receipts</h4>
										<p class="mb-none">
											<span class="text-dark"><?=translate('date')?> : </span>
											<span class="value"><?php echo _d(date('Y-m-d'));?></span>
										</p>
										<p class="mb-none">
											<span class="text-dark"><?=translate('status')?> : </span>
											<?php
												$labelmode = '';
												if($invoice['status'] == 'unpaid') {
													$status = translate('unpaid');
													$labelmode = 'label-danger-custom';
												} elseif($invoice['status'] == 'partly') {
													$status = translate('partly_paid');
													$labelmode = 'label-info-custom';
												} elseif($invoice['status'] == 'total') {
													$status = translate('total_paid');
													$labelmode = 'label-success-custom';
												}
												echo "<span class='value label ".$labelmode." '>".$status."</span>";
											?>
										</p>
									</div>
								</div>
							</header>
							<div class="bill-info">
								<div class="row">
									<div class="col-xs-6">
										<div class="bill-data">
											<p class="h5 mb-xs text-dark text-weight-semibold">Invoice To :</p>
											<address>
												<?php 
												echo $basic['first_name'] . ' '. $basic['last_name'] . '<br>';
												echo $basic['student_address'] . '<br>';
												echo translate('class').' : '. $basic['class_name'] . '<br>';
												echo translate('email').' : '. $basic['student_email']; 
												?>
											</address>
										</div>
									</div>
									<div class="col-xs-6">
										<div class="bill-data text-right">
											<p class="h5 mb-xs text-dark text-weight-semibold">Academic :</p>
											<address>
												<?php 
												echo $basic['school_name'] . "<br/>";
												echo $basic['school_address'] . "<br/>";
												echo $basic['school_mobileno'] . "<br/>";
												echo $basic['school_email'] . "<br/>";
												?>
											</address>
										</div>
									</div>
								</div>
							</div>
							<div class="table-responsive br-none">
								<table class="table invoice-items" id="invoice">
									<thead>
										<tr class="h5 text-dark">
										<th id="cell-id" class="text-weight-semibold">#</th>
										<th id="cell-item" class="text-weight-semibold"><?=translate('fees_type')?></th>
										<th id="cell-item" class="text-weight-semibold"><?=translate('fees_code')?></th>
										<th id="cell-item" class="text-weight-semibold"><?=translate('date')?></th>
										<th id="cell-item" class="text-weight-semibold hidden-print"><?=translate('collect_by')?></th>
										<th id="cell-desc" class="text-weight-semibold"><?=translate('remarks')?></th>
										<th id="cell-qty" class="text-weight-semibold"><?=translate('method')?></th>
										<th id="cell-price" class="text-weight-semibold"><?=translate('amount')?></th>
										<th id="cell-price" class="text-weight-semibold"><?=translate('discount')?></th>
										<th id="cell-price" class="text-weight-semibold"><?=translate('fine')?></th>
										<th id="cell-price" class="text-weight-semibold"><?=translate('paid')?></th>
										</tr>
									</thead>
									<tbody>
										<?php
						$count = 1;
						$historyPaid = 0;
						$historyDiscount = 0;
						$historyFine = 0;
						$historyEnrollments = $this->db->select('id')->where('student_id', $basic['id'])->get('enroll')->result_array();
						$historyEnrollIDs = array();
						$formatReceiptRemarks = function ($remarks) {
							$remarks = trim(html_entity_decode(strip_tags((string) $remarks), ENT_QUOTES, 'UTF-8'));
							$cleanRemarks = trim($remarks, "* \t\n\r\0\x0B");
							$decodedRemarks = json_decode($cleanRemarks, true);
							if (is_array($decodedRemarks)) {
								$parts = array();
								foreach (array('source' => 'Source', 'note' => 'Note', 'reference' => 'Reference') as $key => $label) {
									if (!empty($decodedRemarks[$key]) && is_scalar($decodedRemarks[$key])) {
										$parts[] = $label . ': ' . trim((string) $decodedRemarks[$key]);
									}
								}
								return empty($parts) ? 'Online payment' : implode(' · ', $parts);
							}
							if (preg_match('/\{\s*"?(source|deposit_id|reference|note)"?\s*:/i', $cleanRemarks)) {
								preg_match_all('/"?(source|reference|note)"?\s*:\s*"([^"]*)"/i', $cleanRemarks, $matches, PREG_SET_ORDER);
								$parts = array();
								$labels = array('source' => 'Source', 'reference' => 'Reference', 'note' => 'Note');
								foreach ($matches as $match) {
									$key = strtolower($match[1]);
									if (!empty($match[2]) && isset($labels[$key])) {
										$parts[] = $labels[$key] . ': ' . trim($match[2]);
									}
								}
								return empty($parts) ? 'Online payment' : implode(' · ', $parts);
							}
							return trim(preg_replace('/[*_`]+/', '', $remarks));
						};
						foreach ($historyEnrollments as $historyEnrollment) {
							$historyEnrollIDs[] = $historyEnrollment['id'];
						}
						$historyAllocations = empty($historyEnrollIDs) ? array() : $this->db->where_in('student_id', $historyEnrollIDs)->get('fee_allocation')->result_array();
						foreach ($historyAllocations as $allRow) {
											$historys = $this->fees_model->getPaymentHistory($allRow['id'], $allRow['group_id']);
											foreach ($historys as $row) {
								$historyPaid += (float) $row['amount'];
								$historyDiscount += (float) $row['discount'];
								$historyFine += (float) $row['fine'];
										?>
						<tr class="student-receipt-row">
							<td data-label="Receipt" data-receipt="<?=html_escape($row['id'])?>"><?php echo $count++;?></td>
							<td data-label="Fee type" class="text-weight-semibold text-dark"><?=$row['name']?></td>
							<td data-label="Fee code"><?=$row['fee_code']?></td>
							<td data-label="Date"><?=_d($row['date'])?></td>
							<td data-label="Collected by" class="hidden-print">
												<?php
													if ($row['collect_by'] == 'online') {
														echo translate('online');
													}else{
														echo get_type_name_by_id('staff', $row['collect_by']);
													}
												?>
											</td>
							<td data-label="Remarks"><?=html_escape($formatReceiptRemarks($row['remarks']))?></td>
							<td data-label="Payment method"><?=$row['payvia']?></td>
							<td data-label="Amount"><?php echo currencyFormat($row['amount'] + $row['discount']); ?></td>
							<td data-label="Discount"><?=currencyFormat($row['discount'])?></td>
							<td data-label="Fine"><?=currencyFormat($row['fine'])?></td>
							<td data-label="Paid" class="receipt-paid-amount"><?php echo currencyFormat($row['amount']); ?></td>
										</tr>
										 <?php } } 
if (moduleIsEnabled('transport')) {
									$this->db->select('transport_fee_details.id,transport_fee_fine.month');
									$this->db->from('transport_fee_details');
									$this->db->join('transport_fee_fine', 'transport_fee_fine.id = transport_fee_details.transport_fee_fine_id', 'inner');
									if (!empty($historyEnrollIDs)) {
										$this->db->where_in('transport_fee_details.enroll_id', $historyEnrollIDs);
								} else {
										$this->db->where('transport_fee_details.enroll_id', 0);
									}
									$this->db->order_by('transport_fee_details.id', 'asc');
									$transport_fee_details =  $this->db->get()->result();
									foreach ($transport_fee_details as $trans) {
										$month = $this->app_lib->getMonthslist($trans->month);
										$historys = $this->fees_model->getTransportPaymentHistory($trans->id);
										foreach ($historys as $row) {
											$historyPaid += (float) $row['amount'];
											$historyDiscount += (float) $row['discount'];
											$historyFine += (float) $row['fine'];
									?>
					<tr class="student-receipt-row">
						<td data-label="Receipt" data-receipt="<?=html_escape($row['id'])?>"><?php echo $count++;?></td>
						<td data-label="Fee type" class="text-weight-semibold text-dark"><?php echo translate('transport_fees') ?></td>
						<td data-label="Month"><?php echo strtolower($month); ?></td>
						<td data-label="Date"><?php echo _d($row['date']); ?></td>
						<td data-label="Collected by" class="hidden-print">
											<?php
												if ($row['collect_by'] == 'online') {
													echo translate('online');
												}else{
													echo get_type_name_by_id('staff', $row['collect_by']);
												}
											?>
										</td>
						<td data-label="Remarks"><?php echo html_escape($formatReceiptRemarks($row['remarks'])); ?></td>
						<td data-label="Payment method"><?php echo $row['payvia']; ?></td>
						<td data-label="Amount"><?php echo currencyFormat($row['amount'] + $row['discount']); ?></td>
						<td data-label="Discount"><?php echo currencyFormat($row['discount']); ?></td>
						<td data-label="Fine"><?php echo currencyFormat($row['fine']); ?></td>
						<td data-label="Paid" class="receipt-paid-amount"><?php echo currencyFormat($row['amount']); ?></td>
									</tr>
									 <?php } } ?>
<?php }  ?>
									</tbody>
								</table>
							</div>
			<?php if ($count === 1) { ?>
				<div class="student-mobile-history-card"><i class="far fa-clock"></i><strong>No payment history yet</strong><span>Your fee receipts will appear here.</span></div>
			<?php } ?>
							<div class="invoice-summary text-right mt-lg">
								<div class="row">
									<div class="col-md-5 col-xs-12 pull-right">
										<ul class="amounts">
											<li><strong><?=translate('sub_total')?> :</strong> <?=currencyFormat($historyPaid + $historyDiscount); ?></li>
											<li><strong><?=translate('discount')?> :</strong> <?=currencyFormat($historyDiscount); ?></li>
											<li><strong><?=translate('paid')?> :</strong> <?=currencyFormat($historyPaid); ?></li>
											<li><strong><?=translate('fine')?> :</strong> <?=currencyFormat($historyFine); ?></li>
											<li>
												<strong><?=translate('total_paid')?> (<?=translate('with_fine')?>) : </strong> 
												<?php
												$numberSPELL = "";
												$grand_paid = number_format($historyPaid + $historyFine, 2, '.', '');
												if ($extINTL == true) {
													$numberSPELL = ' </br>( ' . ucwords($spellout->format($grand_paid)) . ' )';
												}
												echo currencyFormat($historyPaid + $historyFine) . $numberSPELL;
												?>
											</li>
										</ul>
									</div>
								</div>
							</div>
						</div>
						<div class="text-right mr-lg hidden-print">
							<button onClick="fn_printElem('payment_print')" class="btn btn-default"><i class="fas fa-print"></i> <?=translate('print')?></button>
						</div>
					</div>
				</div>
				<!--add fees form-->
				<?php if($invoice['status'] != 'total'): ?>
					<div id="collect_fees" class="tab-pane">
						<div class="mb-xlg">
						<?php echo form_open('feespayment/checkout', array('class' => 'form-horizontal frm-submit' )); ?>
                        <?php
                        if ($ntt) {
                            echo form_hidden('ntt_nonce',$nonce);
                        }
                        ?>
							<input type="hidden" name="invoice_no" value="<?=$invoice['invoice_no']?>">
							<div class="form-group">
								<label class="col-md-3 control-label"><?=translate('fees_type')?> <span class="required">*</span></label>
								<div class="col-md-6">
								<?php
									echo form_dropdown("fees_type", $typeData, set_value('fees_type'), "class='form-control' onchange='getBalanceByType(this)' 
									data-plugin-selectTwo data-width='100%' ");
								?>
								<span class="error"></span>
								</div>
							</div>
							<div class="form-group">
								<label class="col-md-3 control-label"><?=translate('amount')?> <span class="required">*</span></label>
								<div class="col-md-6">
									<input type="text" class="form-control" name="fee_amount" id="feeAmount" value="" autocomplete="off" />
									<span class="error"></span>
								</div>
							</div>
							<div class="form-group">
								<label class="col-md-3 control-label"><?=translate('fine')?></label>
								<div class="col-md-6">
									<input type="text" class="form-control" name="fine_amount" id="fineAmount" value="0" autocomplete="off" readonly="" />
									<span class="error"></span>
								</div>
							</div>
							<div class="form-group">
								<label class="col-md-3 control-label"><?=translate('payment_method')?> <span class="required">*</span></label>
								<div class="col-md-6">
		    						<?php
										$payvia_list = array('' => translate('select_payment_method'));
                                        if ($ntt) $payvia_list['ntt'] = 'NTT DATA'.($ntt->environment==='uat'?' (UAT test only)':'');
										if (!empty($config['paypal_status']))
											$payvia_list['paypal'] = 'Paypal';
										if (!empty($config['stripe_status']))
											$payvia_list['stripe'] = 'Stripe';
										if (!empty($config['payumoney_status']))
											$payvia_list['payumoney'] = 'PayUmoney';
										if (!empty($config['paystack_status']))
											$payvia_list['paystack'] = 'Paystack';
										if (!empty($config['razorpay_status']))
											$payvia_list['razorpay'] = 'Razorpay';
										if (!empty($config['sslcommerz_status']))
											$payvia_list['sslcommerz'] = 'SSLcommerz';
										if (!empty($config['jazzcash_status']))
											$payvia_list['jazzcash'] = 'Jazzcash';
										if (!empty($config['midtrans_status']))
											$payvia_list['midtrans'] = 'Midtrans';
										if (!empty($config['flutterwave_status']))
											$payvia_list['flutterwave'] = 'Flutter Wave';
	                                    if (!empty($config['paytm_status']))
	                                        $payvia_list['paytm'] = 'Paytm';
	                                    if (!empty($config['toyyibpay_status']))
	                                        $payvia_list['toyyibpay'] = 'toyyibPay';
	                                    if (!empty($config['payhere_status']))
	                                        $payvia_list['payhere'] = 'Payhere';
	                                    if (!empty($config['nepalste_status']))
	                                        $payvia_list['nepalste'] = 'Nepalste';
	                                    if (!empty($config['bkash_status']))
	                                        $payvia_list['bkash'] = 'bKash';
	                                    if (!empty($config['cashfree_status']))
	                                        $payvia_list['cashfree'] = 'Cashfree';
		    							echo form_dropdown("pay_via", $payvia_list, set_value('pay_via'), "class='form-control' data-plugin-selectTwo data-width='100%' id='pay_via'
		    							data-minimum-results-for-search='Infinity' ");
		    						?>
									<span class="error"></span>
								</div>
							</div>
							<div class="form-group payu" style="display: none;">
								<label class="col-md-3 control-label">Name <span class="required">*</span></label>
								<div class="col-md-6">
									<input type="text" class="form-control" name="payer_name" value="<?php echo $getUser['name'] ?>" autocomplete="off" />
									<span class="error"></span>
								</div>
							</div>
							<div class="form-group payu" style="display: none;">
								<label class="col-md-3 control-label">Email <span class="required">*</span></label>
								<div class="col-md-6">
									<input type="email" class="form-control" name="email" value="<?php echo $getUser['email'] ?>" autocomplete="off" />
									<span class="error"></span>
								</div>
							</div>
							<div class="form-group payu" style="display: none;">
								<label class="col-md-3 control-label">Phone <span class="required">*</span></label>
								<div class="col-md-6">
									<input type="text" class="form-control" name="phone" value="<?php echo $getUser['mobileno'] ?>" autocomplete="off" />
									<span class="error"></span>
								</div>
							</div>

							<div class="form-group toyyibpay" style="display: none;">
								<label class="col-md-3 control-label">Email <span class="required">*</span></label>
								<div class="col-md-6">
									<input type="email" class="form-control" name="toyyibpay_email" value="<?php echo $getUser['email'] ?>" autocomplete="off" />
									<span class="error"></span>
								</div>
							</div>
							<div class="form-group toyyibpay" style="display: none;">
								<label class="col-md-3 control-label">Phone <span class="required">*</span></label>
								<div class="col-md-6">
									<input type="text" class="form-control" name="toyyibpay_phone" value="<?php echo $getUser['mobileno'] ?>" autocomplete="off" />
									<span class="error"></span>
								</div>
							</div>

							<div class="form-group sslcommerz" style="display: none;">
								<label class="col-md-3 control-label">Name <span class="required">*</span></label>
								<div class="col-md-6">
									<input type="text" class="form-control" name="sslcommerz_name" value="<?php echo $getUser['name'] ?>" autocomplete="off" />
									<span class="error"></span>
								</div>
							</div>
							<div class="form-group sslcommerz" style="display: none;">
								<label class="col-md-3 control-label">Email <span class="required">*</span></label>
								<div class="col-md-6">
									<input type="email" class="form-control" name="sslcommerz_email" value="<?php echo $getUser['email'] ?>" autocomplete="off" />
									<span class="error"></span>
								</div>
							</div>
							<div class="form-group sslcommerz" style="display: none;">
								<label class="col-md-3 control-label">Address <span class="required">*</span></label>
								<div class="col-md-6">
									<input type="text" class="form-control" name="sslcommerz_address" value="<?php echo $getUser['address'] ?>" autocomplete="off" />
									<span class="error"></span>
								</div>
							</div>
							<div class="form-group sslcommerz" style="display: none;">
								<label class="col-md-3 control-label">Post Code <span class="required">*</span></label>
								<div class="col-md-6">
									<input type="text" class="form-control" name="sslcommerz_postcode" autocomplete="off" />
									<span class="error"></span>
								</div>
							</div>
							<div class="form-group sslcommerz" style="display: none;">
								<label class="col-md-3 control-label">State <span class="required">*</span></label>
								<div class="col-md-6">
									<input type="text" class="form-control" name="sslcommerz_state" value="<?php echo $getUser['state'] ?>" autocomplete="off" />
									<span class="error"></span>
								</div>
							</div>
							<div class="form-group sslcommerz" style="display: none;">
								<label class="col-md-3 control-label">Phone <span class="required">*</span></label>
								<div class="col-md-6">
									<input type="text" class="form-control" name="sslcommerz_phone" value="<?php echo $getUser['mobileno'] ?>" autocomplete="off" />
									<span class="error"></span>
								</div>
							</div>
							</div>
							<footer class="panel-footer">
								<div class="row">
									<div class="col-md-offset-3 col-md-3">
										<button type="submit" class="btn btn-default" data-loading-text="<i class='fas fa-spinner fa-spin'></i> Processing">
											<i class="fas fa-credit-card"></i> <?=translate('fees_pay_now')?>
										</button>
									</div>
								</div>
							</footer>
						<?php echo form_close();?>
					</div>
					<?php if ($getOfflinePaymentsConfig == 1) { ?>
					<div id="offline_payments" class="tab-pane">
						<div class="mb-xlg">
							<!-- offline payments add -->
					        <section class="panel pg-fw">
					            <div class="panel-body">
					                <h5 class="chart-title mb-xs"><i class="fas fa-credit-card"></i> <?=translate('payment')?></h5>
					                <div class="mt-lg">
										<?php echo form_open_multipart('userrole/offline_payments', array('class' => 'form-horizontal frm-submit-data' )); ?>
											<input type="hidden" name="invoice_no" value="<?=$invoice['invoice_no']?>">
											<div class="form-group">
												<label class="col-md-3 control-label"><?=translate('fees_type')?> <span class="required">*</span></label>
												<div class="col-md-5">
												<?php
													echo form_dropdown("fees_type", $typeData, set_value('fees_type'), "class='form-control' onchange='getBalanceByType(this)'
													data-plugin-selectTwo data-width='100%' ");
												?>
												<span class="error"></span>
												</div>
											</div>
											<div class="form-group">
												<label class="col-md-3 control-label"><?=translate('payment_method')?> <span class="required">*</span></label>
												<div class="col-md-5">
						    						<?php
														$payvia_list = array('' => translate('select_payment_method'));
														$paymentTypes = $this->db->where('branch_id', $basic['branch_id'])->get('offline_payment_types')->result();
														foreach ($paymentTypes as $key => $value) {
															$payvia_list[$value->id] = $value->name;
														}
						    							echo form_dropdown("payment_method", $payvia_list, set_value('payment_method'), "class='form-control' data-plugin-selectTwo data-width='100%' id='paymentMethod'
						    							data-minimum-results-for-search='Infinity' ");
						    						?>
													<span class="error"></span>
												</div>
											</div>
											<div class="form-group hidden-div" id="instructionDiv">
												<label class="col-md-3 control-label"><?=translate('instructions')?></label>
												<div class="col-md-5">
						    						<div class="alert alert-info mb-none" id="instruction"></div>
												</div>
											</div>
											<div class="form-group">
												<label class="col-md-3 control-label"><?=translate('date_of_payment')?> <span class="required">*</span></label>
												<div class="col-md-5">
													<input type="text" class="form-control" name="date_of_payment" value="" autocomplete="off" data-plugin-datepicker data-plugin-options='{ "todayHighlight" : true }' />
													<span class="error"></span>
												</div>
											</div>
											<div class="form-group">
												<label class="col-md-3 control-label"><?=translate('amount')?> <span class="required">*</span></label>
												<div class="col-md-5">
													<input type="text" class="form-control" name="fee_amount" id="feeAmount" value="" autocomplete="off" />
													<span class="error"></span>
												</div>
											</div>
											<div class="form-group">
												<label class="col-md-3 control-label"><?=translate('fine')?></label>
												<div class="col-md-5">
													<input type="text" class="form-control" name="fine_amount" id="fineAmount" value="0" autocomplete="off" readonly="" />
													<span class="error"></span>
												</div>
											</div>

											<div class="form-group hidden-div" id="totalPayableDiv">
												<label class="col-md-3 control-label"><?=translate('total_payable')?></label>
												<div class="col-md-5">
													<div class="alert alert-success mb-none" id="totalPayable"></div>
												</div>
											</div>


											<div class="form-group">
												<label class="col-md-3 control-label"><?=translate('reference')?></label>
												<div class="col-md-5">
													<input type="text" class="form-control" name="reference" value="" autocomplete="off" />
													<span class="error"></span>
												</div>
											</div>
											<div class="form-group">
												<label class="col-md-3 control-label"><?=translate('note')?> <span class="required">*</span></label>
												<div class="col-md-5">
													<textarea class="form-control" name="note" rows="3"></textarea>
													<span class="error"></span>
												</div>
											</div>
			                                <div class="form-group">
			                                    <label class="col-md-3 control-label"><?php echo translate('proof_of_payment');?></label>
			                                    <div class="col-md-4">
			                                        <input type="file" name="proof_of_payment" class="dropify" data-height="150" data-default-file="" />
			                                        <span class="error"></span>
			                                    </div>
			                                </div>
			                                <div class="form-group mb-lg">
												<div class="col-md-offset-3 col-md-3">
													<button type="submit" class="btn btn-default" data-loading-text="<i class='fas fa-spinner fa-spin'></i> Processing">
														<i class="fas fa-credit-card"></i> <?=translate('pay')?>
													</button>
												</div>
											</div>
										<?php echo form_close();?>	
					                </div>
					            </div>
					        </section>
					        <!-- offline payments list -->
					        <section class="panel pg-fw">
					            <div class="panel-body">
					                <h5 class="chart-title mb-xs"><?=translate('offline_payments')?></h5>
					                <div class="mt-lg">
										<table class="table table-bordered table-condensed table-hover mb-none tbr-top table-export">
											<thead>
												<tr>
													<th><?=translate('trx_id')?></th>
													<th><?=translate('student')?></th>
													<th><?=translate('payment_date')?></th>
													<th><?=translate('submit_date')?></th>
													<th><?=translate('amount')?></th>
													<th><?=translate('fine')?></th>
													<th><?=translate('status')?></th>
													<th><?=translate('action')?></th>
												</tr>
											</thead>
											<tbody>
												<?php
												$count = 1;
												$paymentslist = $this->userrole_model->getOfflinePaymentsList();
												foreach($paymentslist as $row):
													?>
												<tr>
													<td><?php echo $row->id;?></td>
													<td><?php echo $row->fullname;?></td>
													<td><?php echo _d($row->payment_date);?></td>
													<td><?php echo _d($row->submit_date);?></td>
													<td><?php echo currencyFormat($row->amount);?></td>
													<td><?php echo currencyFormat($row->fine);?></td>
													<td>
														<?php
															$labelmode = '';
															$status = $row->status;
															if($status == 1) {
																$status = translate('pending');
																$labelmode = 'label-info-custom';
															} elseif($status == 2) {
																$status = translate('approved');
																$labelmode = 'label-success-custom';
															} elseif($status == 3) {
																$status = translate('suspended');
																$labelmode = 'label-danger-custom';
															}
															echo "<span class='value label " . $labelmode . " '>" . $status . "</span>";
														?>
													</td>
													<td>
														<a href="javascript:void(0);" class="btn btn-circle icon btn-default" onclick="getApprovelOfflinePayments('<?=$row->id ?>')">
															<i class="fas fa-bars"></i>
														</a>
													</td>
												</tr>
												<?php  endforeach; ?>
											</tbody>
										</table>
					                </div>
					            </div>
					        </section>
						</div>
					</div>
					<?php } ?>
				<?php endif; ?>
			</div>
		</div>
	</section>
<?php }else{ ?>
	<section class="panel">
		<div class="panel-body">
			<div class="alert alert-subl mb-none text-center">
				<i class="fas fa-exclamation-triangle"></i> <?=translate('no_fees_have_been_allocated')?>
			</div>
		</div>
	</section>
<?php } ?>
<style>
.student-fees-mobile-header,.student-mobile-fee-tabs,.student-mobile-paybar,.student-mobile-history-empty{display:none}
@media(min-width:768px){
    .student-mobile-fee-card{display:flex;align-items:center;gap:20px;padding:16px;border-bottom:1px solid #e9edf3;cursor:pointer}
    .student-mobile-fee-card:hover{background:#f5f9ff}
    .student-mobile-fee-amount{min-width:105px;font-weight:700}
    .student-mobile-fee-info{display:grid;flex:1}
    .student-mobile-fee-checkbox{width:20px;height:20px}
    .student-mobile-paybar{display:flex;justify-content:flex-end;align-items:center;gap:20px;padding:18px}
    .student-mobile-pay-button{background:#1768bd;color:white;border:none;border-radius:7px;padding:12px 20px;font-weight:600}
    .student-mobile-pay-button:disabled{opacity:.5}
}
@media(max-width:767px){
	body.student-fees-app-mode{background:#f8f6fc}
	body.student-fees-app-mode .header,body.student-fees-app-mode #sidebar-left{display:none!important}
	body.student-fees-app-mode .inner-wrapper{padding-top:0!important}
	body.student-fees-app-mode .content-body{margin-left:0!important;padding:0 0 158px!important;border:0!important;min-height:100vh}
	body.student-fees-app-mode .student-fees-mobile-header{display:flex}
	.student-fees-mobile-header{align-items:center;gap:13px;padding:14px 18px;background:#1768bd;color:#fff;box-shadow:0 3px 12px rgba(22,75,137,.18)}
	.student-fees-mobile-header>a{display:grid;place-items:center;width:38px;height:38px;border-radius:12px;color:#fff;font-size:18px}
	.student-fees-mobile-header>div{display:flex;flex:1;flex-direction:column;gap:2px}
	.student-fees-mobile-header span{color:rgba(255,255,255,.72);font-size:9px;font-weight:800;letter-spacing:1px}
	.student-fees-mobile-header strong{color:#fff;font-size:17px}
	.student-fees-mobile-header>i{font-size:20px;color:rgba(255,255,255,.9)}
	.student-fees-page .panel{margin:14px 12px 18px;border:0;border-radius:17px;background:transparent;box-shadow:none}
	.student-fees-page .tabs-custom>.nav-tabs{display:flex;overflow-x:auto;flex-wrap:nowrap;gap:7px;padding:4px 2px 12px;border:0;scrollbar-width:none}
	.student-fees-page .tabs-custom>.nav-tabs::-webkit-scrollbar{display:none}
	.student-fees-page .tabs-custom>.nav-tabs>li{float:none;flex:0 0 auto;margin:0}
	.student-fees-page .tabs-custom>.nav-tabs>li>a{padding:10px 13px;border:1px solid #e4e9f0!important;border-radius:12px!important;background:#fff;color:#536174;font-size:12px;font-weight:700;white-space:nowrap}
	.student-fees-page .tabs-custom>.nav-tabs>li.active>a{border-color:#1768bd!important;background:#1768bd!important;color:#fff!important}
	.student-fees-page .tab-content{padding:0;border:0;background:transparent}
	.student-fees-page .tab-pane{padding:0}
	.student-fees-page .invoice{overflow:hidden;padding:17px 14px;border:1px solid #edf0f4;border-radius:17px;background:#fff;box-shadow:0 6px 20px rgba(36,45,69,.055)}
	.student-fees-page .invoice header .row{display:flex;align-items:center;gap:10px}
	.student-fees-page .invoice header .col-xs-6,.student-fees-page .invoice header .col-md-6{float:none;width:50%;padding:0}
	.student-fees-page .invoice header .text-right{text-align:right}
	.student-fees-page .invoice header img{max-width:130px;max-height:45px;object-fit:contain}
	.student-fees-page .invoice header h4{font-size:14px;line-height:1.35}
	.student-fees-page .bill-info{margin:15px -2px 12px}
	.student-fees-page .bill-info .row{display:grid;grid-template-columns:1fr 1fr;gap:12px}
	.student-fees-page .bill-info .col-xs-6{float:none;width:auto;padding:0 2px}
	.student-fees-page .bill-info address{margin:0;color:#687386;font-size:11px;line-height:1.55;overflow-wrap:anywhere}
	.student-fees-page .bill-info .h5{font-size:12px}
	.student-fees-page #invoice .table-responsive{overflow:visible;border:0}
	.student-fees-page .invoice-items{display:block;border:0}
	.student-fees-page .invoice-items thead{display:none}
	.student-fees-page .invoice-items tbody,.student-fees-page .invoice-items tr{display:block;width:100%}
	.student-fees-page .invoice-items tr{position:relative;margin:9px 0;padding:8px 12px;border:1px solid #edf0f4;border-radius:14px;background:#fff;box-shadow:0 4px 14px rgba(36,45,69,.045)}
	.student-fees-page .invoice-items tr.mobile-group-row{margin-top:15px;padding:8px 2px;border:0;border-radius:0;background:transparent;box-shadow:none;color:#536174}
	.student-fees-page .invoice-items tr.mobile-group-row td{display:block;padding:4px;border:0;font-size:12px}
	.student-fees-page .invoice-items tr.mobile-group-row img{display:none}
	.student-fees-page .invoice-items td{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;padding:7px 2px;border:0!important;border-bottom:1px solid #f0f2f5!important;color:#344154;font-size:12px;text-align:right}
	.student-fees-page .invoice-items td:last-child{border-bottom:0!important;color:#bd3d49;font-weight:800}
	.student-fees-page .invoice-items td:before{content:attr(data-label);color:#828b9b;font-weight:600;text-align:left}
	.student-fees-page .invoice-items td[data-label="#"]{display:none}
	.student-fees-page .invoice-summary{margin-top:14px;padding:14px;border:1px solid #edf0f4;border-radius:15px;background:#fff;text-align:left}
	.student-fees-page .invoice-summary .row{margin:0}
	.student-fees-page .invoice-summary .col-md-5{float:none;width:100%;padding:0}
	.student-fees-page .invoice-summary .amounts{margin:0;padding:0;list-style:none}
	.student-fees-page .invoice-summary .amounts li{display:flex;justify-content:space-between;gap:10px;padding:8px 0;border-bottom:1px solid #f0f2f5;font-size:12px}
	.student-fees-page .invoice-summary .amounts li:last-child{border-bottom:0;color:#bd3d49;font-size:15px}
	.student-fees-page .invoice-summary .amounts li strong{color:#596477}
	.student-fees-page .form-horizontal .form-group{margin:0 0 15px}
	.student-fees-page .form-horizontal .control-label{float:none;width:100%;padding:0 0 6px;text-align:left;font-size:12px}
	.student-fees-page .form-horizontal [class*="col-md-"],.student-fees-page .form-horizontal [class*="col-xs-"]{float:none;width:100%;padding:0}
	.student-fees-page .form-control,.student-fees-page .select2-container{width:100%!important;min-height:44px;border-radius:11px;font-size:14px}
	.student-fees-page .select2-container .select2-choice{height:44px;line-height:42px;border-radius:11px}
	.student-fees-page .select2-container .select2-choice .select2-arrow{height:42px}
	.student-fees-page .panel-footer{padding:0;border:0;background:transparent}
	.student-fees-page .panel-footer .row{margin:0}
	.student-fees-page .panel-footer [class*="col-md-"]{float:none;width:100%;padding:0}
	.student-fees-page .panel-footer button,.student-fees-page .form-group button{width:100%;min-height:46px;border:0;border-radius:12px;background:#1768bd;color:#fff;font-weight:700}
	.student-fees-page .student-fees-mobile-pay{position:fixed;z-index:999;right:0;bottom:61px;left:0;display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 16px calc(10px + env(safe-area-inset-bottom));border-top:1px solid #edf0f4;background:rgba(255,255,255,.98);box-shadow:0 -5px 18px rgba(36,45,69,.08);color:#202331;text-decoration:none}
	.student-fees-page .student-fees-mobile-pay>span:first-child{display:flex;flex-direction:column;gap:2px}
	.student-fees-page .student-fees-mobile-pay small{color:#818a99;font-size:10px}
	.student-fees-page .student-fees-mobile-pay strong{font-size:16px}
	.student-fees-page .student-fees-mobile-pay-button{padding:11px 16px;border-radius:11px;background:#1768bd;color:#fff;font-size:13px;font-weight:700}
	.student-fees-page .student-fees-mobile-nav{position:fixed;z-index:1000;right:0;bottom:0;left:0;display:grid;grid-template-columns:repeat(5,1fr);padding:8px 3px calc(8px + env(safe-area-inset-bottom));border-top:1px solid #ececf1;background:rgba(255,255,255,.98)}
	.student-fees-page .student-fees-mobile-nav a{display:flex;flex-direction:column;align-items:center;gap:4px;color:#8b93a2;font-size:9px;font-weight:600;text-decoration:none}
	.student-fees-page .student-fees-mobile-nav a i{font-size:17px}
	.student-fees-page .student-fees-mobile-nav a.is-active{color:#1768bd}
	.student-fees-page .student-fees-mobile-nav{display:none!important}
	.student-fees-page .student-mobile-fee-tabs{display:flex!important;overflow:visible;gap:0;padding:0;margin:0 0 16px;border-bottom:1px solid #e5e9ef}
	.student-fees-page .student-mobile-fee-tabs>li{flex:1;text-align:center}
	.student-fees-page .student-mobile-fee-tabs>li>a{padding:12px 8px!important;border:0!important;border-radius:0!important;background:transparent!important;color:#8490a0!important;font-size:15px!important}
	.student-fees-page .student-mobile-fee-tabs>li.active>a{border-bottom:3px solid #1768bd!important;color:#1768bd!important}
	.student-fees-page .student-desktop-fee-tabs{display:none!important}
	.student-fees-page .tab-content{padding:0!important}
	.student-fees-page .tab-pane#invoice,.student-fees-page .tab-pane#collect_fees,.student-fees-page .tab-pane#offline_payments{display:none!important}
	.student-fees-page .tab-pane.student-mobile-pay-pane.active,.student-fees-page .tab-pane#history.active{display:block!important}
	.student-mobile-fee-list{padding:5px 2px 115px}
	.student-mobile-fee-card{display:flex;align-items:center;gap:14px;min-height:108px;margin:0 0 12px;padding:18px 16px;border:1px solid #eee8f0;border-radius:20px;background:#fbf5fc;box-shadow:0 3px 5px rgba(31,28,40,.12);cursor:pointer}
	.student-mobile-fee-amount{flex:0 0 auto;padding:12px 13px;border-radius:14px;background:#fff1db;color:#e77800;font-size:16px;font-weight:800;white-space:nowrap}
	.student-mobile-fee-info{display:flex;min-width:0;flex:1;flex-direction:column;gap:5px}
	.student-mobile-fee-info strong{color:#292632;font-size:17px;line-height:1.25}
	.student-mobile-fee-info small{color:#92909b;font-size:13px}
	.student-mobile-fee-checkbox{appearance:none;-webkit-appearance:none;flex:0 0 25px;width:25px;height:25px;margin:0;border:2px solid #676273;border-radius:4px;background:#fff;cursor:pointer}
	.student-mobile-fee-checkbox:checked{border-color:#67528e;background:#67528e}
	.student-mobile-fee-checkbox:checked:after{display:block;color:#fff;content:'✓';font-size:19px;font-weight:700;line-height:21px;text-align:center}
	.student-mobile-fees-empty,.student-mobile-history-card{display:flex;min-height:170px;flex-direction:column;align-items:center;justify-content:center;gap:9px;padding:25px;border:1px solid #eee8f0;border-radius:18px;background:#fff;color:#737d8d;text-align:center}
	.student-mobile-fees-empty i,.student-mobile-history-card i{color:#348d58;font-size:28px}
	.student-mobile-fees-empty strong,.student-mobile-history-card strong{color:#293342;font-size:16px}
	.student-mobile-history-card span{font-size:12px}
	.student-mobile-paybar{position:fixed;z-index:999;right:0;bottom:0;left:0;display:block;padding:14px 20px calc(14px + env(safe-area-inset-bottom));background:rgba(248,246,252,.95)}
	.student-mobile-pay-button{display:flex;width:100%;min-height:76px;align-items:center;justify-content:center;gap:10px;border:0;border-radius:45px;background:#49ae51;color:#fff;font-size:21px;font-weight:700;box-shadow:0 5px 16px rgba(45,153,70,.17)}
	.student-mobile-pay-button:disabled{background:#a7cba9;box-shadow:none}
	.student-mobile-pay-button .student-mobile-selected-total{white-space:nowrap}
	.student-fees-page .tab-pane#history .table-responsive{overflow-x:auto}
	.student-fees-page #history #payment_print>.invoice>header,.student-fees-page #history .bill-info,.student-fees-page #history .invoice-summary,.student-fees-page #history #payment_print>.text-right{display:none!important}
	.student-fees-page #history .invoice.payment{padding:0;border:0;background:transparent;box-shadow:none}
	.student-fees-page #history .table-responsive{overflow:visible!important}
	.student-fees-page #history .invoice-items{display:block;width:100%;border:0}
	.student-fees-page #history .invoice-items thead{display:none}
	.student-fees-page #history .invoice-items tbody{display:block;width:100%}
	.student-fees-page #history .invoice-items tr.student-receipt-row{display:block;margin:0 0 13px;padding:12px 15px;border:1px solid #ece8f0;border-radius:17px;background:#fff;box-shadow:0 4px 15px rgba(36,45,69,.06)}
	.student-fees-page #history .invoice-items tr.student-receipt-row td{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:8px 0;border:0!important;border-bottom:1px solid #f0eef3!important;color:#414b5b;font-size:12px;text-align:right;overflow-wrap:anywhere}
	.student-fees-page #history .invoice-items tr.student-receipt-row td:last-child{border:0!important;color:#2d8b51;font-size:14px;font-weight:800}
	.student-fees-page #history .invoice-items tr.student-receipt-row td.receipt-paid-amount{margin-top:5px;padding:10px 12px!important;border:0!important;border-radius:10px;background:#e9f7ed;color:#218447!important;font-size:15px;font-weight:800}
	.student-fees-page #history .invoice-items tr.student-receipt-row td:before{content:attr(data-label);flex:0 0 auto;color:#8490a0;font-size:11px;font-weight:600;text-align:left}
	.student-fees-page #history .invoice-items tr.student-receipt-row td.receipt-paid-amount:before{color:#218447;font-weight:800}
	.student-fees-page #history .invoice-items tr.student-receipt-row td:first-child{font-size:0}
	.student-fees-page #history .invoice-items tr.student-receipt-row td:first-child:after{content:'#' attr(data-receipt);color:#6b568d;font-size:12px;font-weight:800}
	.student-fees-page #history .invoice-items tr.student-receipt-row td:nth-child(2){color:#202a38;font-size:14px;font-weight:700}
}
</style>
<script>
	document.body.classList.add('student-fees-app-mode');
	$(function () {
        var mobile = window.matchMedia('(max-width:767px)');
        function resetInvoiceTabs() {
            var page = $('.student-fees-page');
            page.find('.tab-content > .tab-pane').removeClass('active');
            page.find(mobile.matches ? '#mobile_pay_fees' : '#invoice').addClass('active');
            page.find('.nav-tabs').each(function () {
                $(this).children('li').removeClass('active').first().addClass('active');
            });
        }
        if (mobile.matches) resetInvoiceTabs();
        if (mobile.addEventListener) mobile.addEventListener('change',resetInvoiceTabs);
		var payButton = $('.student-mobile-pay-button');
		function formatSelectedFees(total) {
			var format = parseInt(payButton.data('format'), 10);
			var decimals = format === 3 ? 3 : (format === 8 ? 0 : 2);
			var locale = format === 2 ? 'en-IN' : 'en-US';
			var number = total.toLocaleString(locale, {minimumFractionDigits: decimals, maximumFractionDigits: decimals});
			var position = parseInt(payButton.data('symbol-position'), 10);
			var symbol = position === 5 || position === 6 ? payButton.data('currency') : payButton.data('currency-symbol');
			if (position === 1) return symbol + number;
			if (position === 3) return symbol + ' ' + number;
			if (position === 5) return symbol + ' ' + number;
			if (position === 4) return number + ' ' + symbol;
			if (position === 6) return number + ' ' + symbol;
			return number + symbol;
		}
		function updateSelectedFees() {
			var total = 0;
			var selected = $('.student-mobile-fee-checkbox:checked');
			selected.each(function () { total += parseFloat($(this).data('amount')) || 0; });
			$('.student-mobile-selected-total').text(formatSelectedFees(total));
			payButton.prop('disabled', selected.length === 0);
		}
		$('.student-mobile-fee-checkbox').on('change', updateSelectedFees);
		payButton.on('click', function () {
            <?php if (!empty($ntt)): ?>
            if (this.disabled) return;
            var selected = $('.student-mobile-fee-checkbox:checked');
            var cents = 0;
            var items = selected.map(function () {
                cents += Math.round(Number(this.dataset.amount) * 100);
                return this.value;
            }).get();
            if (!items.length) return;
            payButton.prop('disabled',true);
            $('.student-mobile-fee-checkbox').prop('disabled',true);
            $('#ntt-status').text('Preparing secure checkout...');
            $.ajax({
                url: <?=json_encode(base_url('feespayment/checkout'))?>,
                type: 'POST', dataType: 'json', timeout: 30000,
                data: {pay_via:'ntt', ntt_nonce:<?=json_encode($nonce)?>, items:items, fee_amount:(cents/100).toFixed(2)}
            }).done(function (response) {
                if (response.status==='success' && response.url) window.location.assign(response.url);
                else $('#ntt-status').text('Checkout unavailable. Refresh your invoice to try again.');
            }).fail(function () {
                $('#ntt-status').text('Could not reach checkout. Refresh your invoice before retrying.');
            });
            <?php endif ?>
		});
	});
</script>
</div>

<?php if ($getOfflinePaymentsConfig == 1) { ?>
<!-- offline payments view modal -->
<div class="zoom-anim-dialog modal-block modal-block-lg mfp-hide" id="modal">
	<section class="panel" id='quick_view'></section>
</div>

<script type="text/javascript">
	// get payments approvel details
	function getApprovelOfflinePayments(id) {
	    $.ajax({
	        url: base_url + 'userrole/getOfflinePaymentslDetails',
	        type: 'POST',
	        data: {'id': id},
	        dataType: "html",
	        success: function (data) {
				$('#quick_view').html(data);
				mfp_modal('#modal');
	        }
	    });
	}
</script>
<?php } ?>

<script type="text/javascript">
	function getBalanceByType(sel)
	{
        var typeID = $(sel).val();
	    $.ajax({
	        url: base_url + 'userrole/getBalanceByType',
	        type: 'POST',
	        data: {
	        	'typeID': typeID
	        },
	        dataType: "json",
	        success: function (data) {
	            $(sel).closest('form').find('#feeAmount').val(data.balance.toFixed(2));
	            $(sel).closest('form').find('#fineAmount').val(data.fine.toFixed(2));
	        	if (parseFloat(data.fine) == 0) {
	        		$('#totalPayableDiv').hide(500);
	        	} else {
	        		$('#totalPayable').html(parseFloat(data.balance + data.fine).toFixed(2));
	        		$('#totalPayableDiv').show(500);
	        	}
	        }
	    });
	}

    $('#paymentMethod').on("change", function(){
        var typeID = $(this).val();
	    $.ajax({
	        url: base_url + 'offline_payments/getTypeInstruction',
	        type: 'POST',
	        data: {
	        	'typeID': typeID
	        },
	        dataType: "html",
	        success: function (str) {
	        	if (!str || str.length === 0) {
	        		$('#instructionDiv').hide(500);
	        	} else {
	        		$('#instruction').html(str);
	        		$('#instructionDiv').show(500);
	        	}
	        }
	    });
    });

	$(document).ready(function () {
		$(document).on('change', '#pay_via', function(){
			var method = $(this).val();
			if (method =="payumoney") {
				$('.payu').show(400);
				$('.sslcommerz').hide(400);
				$('.toyyibpay').hide(400);
			} else if (method =="sslcommerz") {
				$('.sslcommerz').show(400);
				$('.payu').hide(400);
				$('.toyyibpay').hide(400);
			} else if (method == "toyyibpay" || method == "payhere") {
				$('.toyyibpay').show(400);
				$('.sslcommerz').hide(400);
				$('.payu').hide(400);
			} else if (method =="toyyibpay") {
				$('.toyyibpay').show(400);
				$('.sslcommerz').hide(400);
				$('.payu').hide(400);
			} else{
				$('.sslcommerz').hide(400);
				$('.toyyibpay').hide(400);
				$('.payu').hide(400);
			}
		});
	});
</script>
