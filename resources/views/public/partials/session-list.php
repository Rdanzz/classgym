<?php

$sessions = $sessions ?? [];
?>
<div class="space-y-3">
    <?php foreach ($sessions as $session): ?>
    <?= $this->component('session-row', [
        'className' => $session['class_name'],
        'category' => $session['category_name'],
        'instructor' => $session['instructor_name'],
        'startsAt' => $session['starts_at'],
        'endsAt' => $session['ends_at'],
        'capacity' => (int) $session['capacity'],
        'registered' => (int) $session['registered_count'],
        'womenOnly' => (int) $session['is_women_only'] === 1,
        'theme' => 'dark',
        'action' => $this->component('button', [
            'label' => __('public.classes.view_class'),
            'href' => route('classes.show', ['slug' => $session['class_slug']]),
            'variant' => 'outline-dark',
            'size' => 'sm',
            'iconRight' => 'arrow-right',
        ]),
    ]) ?>
    <?php endforeach ?>
</div>
