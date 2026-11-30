<?php
$this->layout('layouts/email', ['subject' => $subject, 'preheader' => __('mail.payment_instructions.preheader')]);
$rows = [
    __('mail.payment_instructions.invoice') => $invoice,
    __('mail.payment_instructions.plan') => $plan,
    __('mail.payment_instructions.amount') => format_rupiah($amount),
    __('mail.payment_instructions.bank') => $bankName . ' ' . $accountNumber . ' a.n. ' . $accountHolder,
    __('mail.payment_instructions.deadline') => format_datetime($deadline),
];
?>

<?php $this->start('content') ?>
<p style="margin:0 0 16px;font-size:17px;font-weight:700;color:#0b0b0f;"><?= e(__('mail.greeting', ['name' => $recipientName])) ?></p>
<p style="margin:0 0 16px;"><?= e(__('mail.payment_instructions.intro')) ?></p>
<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="margin:0 0 8px;border-radius:10px;background-color:#f5f5f4;">
    <?php foreach ($rows as $label => $value): ?>
    <tr>
        <td style="padding:10px 18px 0;color:#57534e;font-size:13px;"><?= e($label) ?></td>
    </tr>
    <tr>
        <td style="padding:2px 18px 10px;font-weight:700;color:#0b0b0f;"><?= e($value) ?></td>
    </tr>
    <?php endforeach ?>
</table>
<?= $this->insert('emails/partials/button', ['url' => $url, 'label' => __('mail.payment_instructions.action')]) ?>
<p style="margin:0 0 24px;color:#57534e;"><?= e(__('mail.payment_instructions.note')) ?></p>
<p style="margin:0;"><?= e(__('mail.signature')) ?><br><strong><?= e(__('mail.team')) ?></strong></p>
<?php $this->end() ?>
