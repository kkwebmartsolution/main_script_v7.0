<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Fee_collection_report
{
    public function build($rows, $via, $byType, $months)
    {
        $empty = ['cash' => 0, 'upi' => 0, 'other' => 0, 'total' => 0];
        $totals = $empty;
        $groups = $details = [];
        $hasOther = false;
        foreach ($rows as $row) {
            $name = trim((string) ($row['pay_via'] ?: $row['payment_code']));
            $method = strtolower($name);
            if (!in_array($method, ['cash', 'upi'], true)) {
                $method = 'other';
            }
            if (in_array($via, ['cash', 'upi'], true) && $via !== $method) {
                continue;
            }
            $hasOther = $hasOther || $method === 'other';
            // Match Total Paid in the detailed report, accumulating in paise.
            $paid = (int) round($row['amount'] * 100) + (int) round($row['fine'] * 100);
            $totals[$method] += $paid;
            $totals['total'] += $paid;
            $label = $row['type_name'] ?: 'Unspecified';
            if (!empty($row['transport_fee_details_id'])) {
                $label = translate('transport_fees') . ' - ' . ($months[$label] ?? $label);
            }
            if ($byType) {
                if (!isset($groups[$label])) {
                    $groups[$label] = $empty;
                }
                $groups[$label][$method] += $paid;
                $groups[$label]['total'] += $paid;
            } else {
                $row['pay_via'] = $method === 'upi' ? 'UPI' : ucfirst($name);
                $row['fee_label'] = $label;
                $details[] = $row;
            }
        }
        $totals['subtotal'] = $totals['cash'] + $totals['upi'];
        foreach ($groups as $label => $values) {
            $groups[$label]['subtotal'] = $values['cash'] + $values['upi'];
        }
        return compact('details', 'groups', 'totals', 'byType', 'via', 'hasOther');
    }
}
