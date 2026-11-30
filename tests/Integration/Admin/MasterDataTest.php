<?php

declare(strict_types=1);

namespace Tests\Integration\Admin;

use PHPUnit\Framework\Attributes\DataProvider;

final class MasterDataTest extends AdminTestCase
{
    public static function adminPageProvider(): array
    {
        return [
            ['/admin/categories'], ['/admin/categories/create'],
            ['/admin/instructors'], ['/admin/instructors/create'],
            ['/admin/classes'], ['/admin/classes/create'],
            ['/admin/plans'], ['/admin/plans/create'],
            ['/admin/bank-accounts'], ['/admin/bank-accounts/create'],
            ['/admin/settings'], ['/admin/admins'], ['/admin/admins/create'], ['/admin/account'],
        ];
    }

    #[DataProvider('adminPageProvider')]
    public function testAdminPagesRender(string $path): void
    {
        $this->assertSame(200, $this->get($path)->status());
    }

    #[DataProvider('adminPageProvider')]
    public function testMembersCannotOpenAdminPages(string $path): void
    {
        $this->postWithToken('/logout');
        $this->createMember();
        $this->login('member@example.test');

        $this->assertSame(403, $this->get($path)->status());
    }

    public function testCreatingCategoryGeneratesSlugAndLogsActivity(): void
    {
        $response = $this->postWithToken('/admin/categories', ['name' => 'Aqua Aerobik', 'sort_order' => '3', 'is_active' => '1']);

        $this->assertRedirectsTo('/admin/categories', $response);
        $category = $this->db->table('class_categories')->where('name', '=', 'Aqua Aerobik')->first();

        $this->assertSame('aqua-aerobik', $category['slug']);
        $this->assertSame(1, (int) $category['is_active']);
        $this->assertTrue($this->db->table('activity_logs')->where('action', '=', 'class_category.created')->exists());
    }

    public function testDuplicateSlugGetsSuffix(): void
    {
        $this->postWithToken('/admin/categories', ['name' => 'Core Strength']);
        $this->postWithToken('/admin/categories', ['name' => 'Core-Strength!']);

        $slugs = array_column($this->db->select("SELECT slug FROM class_categories WHERE slug LIKE 'core-strength%' ORDER BY id"), 'slug');

        $this->assertSame(['core-strength', 'core-strength-2'], $slugs);
    }

    public function testCategoryValidationRejectsDuplicatesAndMarkup(): void
    {
        $this->postWithToken('/admin/categories', ['name' => 'Boxing']);
        $this->postWithToken('/admin/categories', ['name' => 'boxing']);
        $this->assertArrayHasKey('name', $this->flashErrors());

        $this->postWithToken('/admin/categories', ['name' => 'Kickboxing', 'description' => '<img src=x onerror=alert(1)>']);
        $this->assertArrayHasKey('description', $this->flashErrors());
    }

    public function testUncheckedActiveBoxDeactivatesOnUpdate(): void
    {
        $id = $this->factory->category(['name' => 'Spinning']);

        $this->postWithToken('/admin/categories/' . $id . '/update', ['name' => 'Spinning']);

        $this->assertSame(0, (int) $this->db->table('class_categories')->where('id', '=', $id)->value('is_active'));
    }

    public function testCategoryImageIsStoredPubliclyAndServedThroughMediaRoute(): void
    {
        $this->postWithToken('/admin/categories', ['name' => 'Yoga Plus'], [], ['image' => $this->imageUpload('cover.png')]);

        $path = (string) $this->db->table('class_categories')->where('name', '=', 'Yoga Plus')->value('image_path');

        $this->assertMatchesRegularExpression('#^categories/\d{4}/\d{2}/[0-9a-f]{32}\.png$#', $path);
        $this->assertFileExists($this->storageRoot . '/public/' . $path);

        $response = $this->get('/media/' . $path);

        $this->assertSame(200, $response->status());
        $this->assertSame('image/png', $response->header('Content-Type'));
        $this->assertSame('public, max-age=604800', $response->header('Cache-Control'));
    }

    public function testReplacingAndRemovingImageDeletesOldFile(): void
    {
        $this->postWithToken('/admin/categories', ['name' => 'Barre'], [], ['image' => $this->imageUpload('first.png')]);
        $id = (int) $this->db->table('class_categories')->where('name', '=', 'Barre')->value('id');
        $firstPath = (string) $this->db->table('class_categories')->where('id', '=', $id)->value('image_path');

        $this->postWithToken('/admin/categories/' . $id . '/update', ['name' => 'Barre'], [], ['image' => $this->imageUpload('second.png')]);
        $secondPath = (string) $this->db->table('class_categories')->where('id', '=', $id)->value('image_path');

        $this->assertFileDoesNotExist($this->storageRoot . '/public/' . $firstPath);
        $this->assertFileExists($this->storageRoot . '/public/' . $secondPath);

        $this->postWithToken('/admin/categories/' . $id . '/update', ['name' => 'Barre', 'remove_image' => '1']);

        $this->assertNull($this->db->table('class_categories')->where('id', '=', $id)->value('image_path'));
        $this->assertFileDoesNotExist($this->storageRoot . '/public/' . $secondPath);
    }

    public function testUnusedCategoryCanBeDeleted(): void
    {
        $id = $this->factory->category();

        $this->assertRedirectsTo('/admin/categories', $this->postWithToken('/admin/categories/' . $id . '/delete'));
        $this->assertFalse($this->db->table('class_categories')->where('id', '=', $id)->exists());
    }

    public function testCategoryInUseCannotBeDeletedButCanBeDeactivated(): void
    {
        $id = $this->factory->category(['name' => 'Pilates Pro']);
        $this->factory->gymClass($id);

        $this->get('/admin/categories');
        $this->postWithToken('/admin/categories/' . $id . '/delete');

        $this->assertTrue($this->db->table('class_categories')->where('id', '=', $id)->exists());
        $this->assertSame(__('master.delete_blocked', ['name' => 'kategori Pilates Pro']), $this->flashMessage('error'));

        $this->postWithToken('/admin/categories/' . $id . '/toggle');

        $this->assertSame(0, (int) $this->db->table('class_categories')->where('id', '=', $id)->value('is_active'));
    }

    public function testInstructorAssignedToClassCannotBeDeleted(): void
    {
        $instructorId = $this->factory->instructor();
        $this->factory->gymClass($this->factory->category(), ['default_instructor_id' => $instructorId]);

        $this->postWithToken('/admin/instructors/' . $instructorId . '/delete');

        $this->assertTrue($this->db->table('instructors')->where('id', '=', $instructorId)->exists());
    }

    public function testCreatingClassStoresFlags(): void
    {
        $categoryId = $this->factory->category();

        $this->postWithToken('/admin/classes', [
            'category_id' => (string) $categoryId,
            'name' => 'Prenatal Yoga',
            'summary' => 'Yoga lembut untuk ibu hamil.',
            'description' => 'Gerakan aman untuk trimester kedua dan ketiga, dipandu instruktur bersertifikat.',
            'difficulty' => 'beginner',
            'duration_minutes' => '50',
            'default_capacity' => '12',
            'is_women_only' => '1',
            'is_featured' => '1',
            'is_active' => '1',
        ]);

        $class = $this->db->table('gym_classes')->where('name', '=', 'Prenatal Yoga')->first();

        $this->assertNotNull($class);
        $this->assertSame(1, (int) $class['is_women_only']);
        $this->assertSame(1, (int) $class['is_featured']);
        $this->assertNull($class['default_instructor_id']);
        $this->assertSame('prenatal-yoga', $class['slug']);
    }

    public function testClassValidationRejectsUnknownCategoryAndOutOfRangeValues(): void
    {
        $this->postWithToken('/admin/classes', [
            'category_id' => '999999',
            'name' => 'Ghost Class',
            'summary' => 'Ringkasan cukup panjang.',
            'description' => 'Deskripsi yang cukup panjang untuk lolos validasi.',
            'difficulty' => 'expert',
            'duration_minutes' => '500',
            'default_capacity' => '0',
        ]);

        $errors = $this->flashErrors();

        foreach (['category_id', 'difficulty', 'duration_minutes', 'default_capacity'] as $field) {
            $this->assertArrayHasKey($field, $errors, $field);
        }

        $this->assertFalse($this->db->table('gym_classes')->where('name', '=', 'Ghost Class')->exists());
    }

    public function testDuplicatePlanForCategoryAndDurationIsRejected(): void
    {
        $categoryId = $this->factory->category();
        $this->factory->plan($categoryId, 3, 900000);

        $this->postWithToken('/admin/plans', ['category_id' => (string) $categoryId, 'duration_months' => '3', 'price' => '850000']);

        $this->assertSame(__('admin.plans.duplicate'), $this->flashErrors()['duration_months'][0] ?? null);
        $this->assertSame(1, $this->db->table('membership_plans')->where('category_id', '=', $categoryId)->count());
    }

    public function testPlanRejectsInvalidDurationAndPrice(): void
    {
        $categoryId = $this->factory->category();

        $this->postWithToken('/admin/plans', ['category_id' => (string) $categoryId, 'duration_months' => '2', 'price' => '350.000']);

        $errors = $this->flashErrors();

        $this->assertArrayHasKey('duration_months', $errors);
        $this->assertArrayHasKey('price', $errors);
    }

    public function testPlanUsedByPaymentCannotBeDeleted(): void
    {
        $categoryId = $this->factory->category();
        $this->factory->payment($this->createMember(), $categoryId);
        $planId = $this->factory->planFor($categoryId);

        $this->postWithToken('/admin/plans/' . $planId . '/delete');

        $this->assertTrue($this->db->table('membership_plans')->where('id', '=', $planId)->exists());
    }

    public function testBankAccountRejectsDuplicatesAndNonDigits(): void
    {
        $this->postWithToken('/admin/bank-accounts', ['bank_name' => 'BCA', 'account_number' => '1234567890', 'account_holder' => 'PT Hihu Sehat', 'is_active' => '1']);
        $this->postWithToken('/admin/bank-accounts', ['bank_name' => 'BCA', 'account_number' => '1234567890', 'account_holder' => 'PT Lain']);
        $this->assertArrayHasKey('account_number', $this->flashErrors());

        $this->postWithToken('/admin/bank-accounts', ['bank_name' => 'BNI', 'account_number' => '12-34-56', 'account_holder' => 'PT Hihu Sehat']);
        $this->assertArrayHasKey('account_number', $this->flashErrors());

        $this->assertSame(1, $this->db->table('bank_accounts')->where('bank_name', '=', 'BCA')->count());
    }

    public function testMissingRecordReturnsNotFound(): void
    {
        $this->assertSame(404, $this->get('/admin/categories/999999/edit')->status());
        $this->assertSame(404, $this->postWithToken('/admin/classes/999999/toggle')->status());
    }

    public function testListSearchFiltersResults(): void
    {
        $this->factory->category(['name' => 'Muay Thai']);
        $this->factory->category(['name' => 'Ballet']);

        $content = $this->get('/admin/categories?q=muay')->content();

        $this->assertStringContainsString('Muay Thai', $content);
        $this->assertStringNotContainsString('Ballet', $content);
    }
}
