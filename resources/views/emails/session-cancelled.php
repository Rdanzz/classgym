<?php $this->layout('layouts/email', ['subject' => $subject, 'preheader' => __('mail.session_cancelled.preheader')]) ?>

<?php $this->start('content') ?>
<p style="margin:0 0 16px;font-size:17px;font-weight:700;color:#0b0b0f;"><?= e(__('mail.greeting', ['name' => $recipientName])) ?></p>
<p style="margin:0 0 16px;"><?= e(__('mail.session_cancelled.intro')) ?></p>
<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="margin:0 0 20px;border-radius:10px;background-color:#f5f5f4;">
    <tr>
        <td style="padding:16px 18px;">
            <p style="margin:0 0 4px;font-weight:700;color:#0b0b0f;"><?= e($className) ?></p>
            <p style="margin:0;color:#57534e;"><?= e($schedule) ?></p>
        </td>
    </tr>
</table>
<p style="margin:0 0 6px;font-weight:700;color:#0b0b0f;"><?= e(__('mail.session_cancelled.reason_label')) ?></p>
<p style="margin:0 0 20px;color:#57534e;"><?= e($reason) ?></p>
<p style="margin:0 0 24px;"><?= e(__('mail.session_cancelled.closing')) ?></p>
<p style="margin:0;"><?= e(__('mail.signature')) ?><br><strong><?= e(__('mail.team')) ?></strong></p>
<?php $this->end() ?>
