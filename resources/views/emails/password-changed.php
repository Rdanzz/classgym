<?php $this->layout('layouts/email', ['subject' => $subject, 'preheader' => __('mail.password_changed.preheader')]) ?>

<?php $this->start('content') ?>
<p style="margin:0 0 16px;font-size:17px;font-weight:700;color:#0b0b0f;"><?= e(__('mail.greeting', ['name' => $recipientName])) ?></p>
<p style="margin:0 0 16px;"><?= e(__('mail.password_changed.intro', ['time' => format_datetime($changedAt)])) ?></p>
<p style="margin:0 0 24px;padding:14px 16px;border-radius:10px;background-color:#fff1f1;color:#8f1d22;"><?= e(__('mail.password_changed.warning')) ?></p>
<p style="margin:0;"><?= e(__('mail.signature')) ?><br><strong><?= e(__('mail.team')) ?></strong></p>
<?php $this->end() ?>
