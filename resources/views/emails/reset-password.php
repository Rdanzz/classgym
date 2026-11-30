<?php $this->layout('layouts/email', ['subject' => $subject, 'preheader' => __('mail.reset_password.preheader')]) ?>

<?php $this->start('content') ?>
<p style="margin:0 0 16px;font-size:17px;font-weight:700;color:#0b0b0f;"><?= e(__('mail.greeting', ['name' => $recipientName])) ?></p>
<p style="margin:0 0 4px;"><?= e(__('mail.reset_password.intro')) ?></p>
<?= $this->insert('emails/partials/button', ['url' => $url, 'label' => __('mail.reset_password.button')]) ?>
<p style="margin:0 0 4px;color:#57534e;"><?= e(__('mail.reset_password.expiry')) ?></p>
<p style="margin:0 0 24px;color:#57534e;"><?= e(__('mail.ignore')) ?></p>
<p style="margin:0;"><?= e(__('mail.signature')) ?><br><strong><?= e(__('mail.team')) ?></strong></p>
<?php $this->end() ?>
