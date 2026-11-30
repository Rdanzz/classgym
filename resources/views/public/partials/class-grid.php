<?php

$classes = $classes ?? [];
?>
<div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
    <?php foreach ($classes as $class): ?>
    <?= $this->component('class-card', [
        'name' => $class['name'],
        'category' => $class['category_name'],
        'summary' => $class['summary'],
        'href' => route('classes.show', ['slug' => $class['slug']]),
        'imageUrl' => media_url($class['image_path'] ?? null),
        'difficulty' => $class['difficulty'],
        'durationMinutes' => (int) $class['duration_minutes'],
        'womenOnly' => (int) $class['is_women_only'] === 1,
        'instructor' => $class['instructor_name'] ?? null,
    ]) ?>
    <?php endforeach ?>
</div>
