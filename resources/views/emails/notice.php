<?php $this->layout('layouts/email', ['subject' => $subject, 'preheader' => $heading]) ?>

<?php $this->start('content') ?>
<p style="margin:0 0 16px;font-size:17px;font-weight:700;color:#0b0b0f;"><?= e(__('mail.greeting', ['name' => $recipientName])) ?></p>
<p style="margin:0 0 16px;"><?= e($body) ?></p>
<?php if (($reason ?? null) !== null): ?>
<p style="margin:0 0 6px;font-weight:700;color:#0b0b0f;"><?= e(__('mail.notice.reason')) ?></p>
<p style="margin:0 0 16px;color:#57534e;"><?= e($reason) ?></p>
<?php endif ?>
<?= $this->insert('emails/partials/button', ['url' => $url, 'label' => $actionLabel]) ?>
<p style="margin:0;"><?= e(__('mail.signature')) ?><br><strong><?= e(__('mail.team')) ?></strong></p>
<?php $this->end() ?>
