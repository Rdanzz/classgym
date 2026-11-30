<?php

$profile = $profile ?? [];
$required = $required ?? false;
?>
<div class="grid gap-5 sm:grid-cols-2">
    <?= $this->component('input', [
        'name' => 'birth_date',
        'type' => 'date',
        'label' => __('profile.fields.birth_date'),
        'required' => $required,
        'value' => old('birth_date', $profile['birth_date'] ?? null),
        'attributes' => ['max' => now()->format('Y-m-d'), 'autocomplete' => 'bday'],
    ]) ?>
    <?= $this->component('input', [
        'name' => 'emergency_contact_phone',
        'type' => 'tel',
        'label' => __('profile.fields.emergency_contact_phone'),
        'icon' => 'phone',
        'required' => $required,
        'value' => old('emergency_contact_phone', $profile['emergency_contact_phone'] ?? null),
        'attributes' => ['inputmode' => 'tel', 'maxlength' => '20'],
    ]) ?>
    <div class="sm:col-span-2">
        <?= $this->component('input', [
            'name' => 'emergency_contact_name',
            'label' => __('profile.fields.emergency_contact_name'),
            'icon' => 'user-round',
            'required' => $required,
            'value' => old('emergency_contact_name', $profile['emergency_contact_name'] ?? null),
            'attributes' => ['maxlength' => '100'],
        ]) ?>
    </div>
    <div class="sm:col-span-2">
        <?= $this->component('textarea', [
            'name' => 'address',
            'label' => __('profile.fields.address'),
            'required' => $required,
            'rows' => 3,
            'value' => old('address', $profile['address'] ?? null),
            'attributes' => ['maxlength' => '255', 'autocomplete' => 'street-address'],
        ]) ?>
    </div>
    <div class="sm:col-span-2">
        <?= $this->component('textarea', [
            'name' => 'health_notes',
            'label' => __('profile.fields.health_notes'),
            'hint' => __('profile.fields.health_notes_hint'),
            'showOptional' => true,
            'rows' => 3,
            'value' => old('health_notes', $profile['health_notes'] ?? null),
            'attributes' => ['maxlength' => '500'],
        ]) ?>
    </div>
</div>
