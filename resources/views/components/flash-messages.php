<?php

$success = $flashSuccess ?? null;
$error = $flashError ?? null;
?>
<?php if (!empty($success) || !empty($error)): ?>
<div class="space-y-3">
    <?php if (!empty($success)): ?>
    <?= $this->component('alert', ['tone' => 'success', 'message' => (string) $success, 'dismissible' => true]) ?>
    <?php endif ?>
    <?php if (!empty($error)): ?>
    <?= $this->component('alert', ['tone' => 'error', 'message' => (string) $error, 'dismissible' => true]) ?>
    <?php endif ?>
</div>
<?php endif ?>
