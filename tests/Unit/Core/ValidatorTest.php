<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Exceptions\ValidationException;
use App\Core\Http\UploadedFile;
use App\Core\Validation\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\TestCase;

final class ValidatorTest extends TestCase
{
    private Validator $validator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeTime('2026-11-28 10:00:00');
        $this->validator = $this->container->make(Validator::class);
    }

    public function testRequiredFieldMissingProducesError(): void
    {
        $errors = $this->errorsFor(['name' => '   '], ['name' => 'required|string']);

        $this->assertArrayHasKey('name', $errors);
    }

    public function testFieldsWithoutRulesAreDiscarded(): void
    {
        $validated = $this->validator->validate(
            ['name' => 'Rina', 'role' => 'admin'],
            ['name' => 'required|string'],
        );

        $this->assertSame(['name' => 'Rina'], $validated);
    }

    public function testStringsAreTrimmedAndNewlinesNormalized(): void
    {
        $validated = $this->validator->validate(
            ['note' => "  baris satu\r\nbaris dua  "],
            ['note' => 'required|string|plain_text'],
        );

        $this->assertSame("baris satu\nbaris dua", $validated['note']);
    }

    public function testPasswordsAreNotTrimmed(): void
    {
        $validated = $this->validator->validate(
            ['password' => '  secret password  '],
            ['password' => 'required|password|string|min:8'],
        );

        $this->assertSame('  secret password  ', $validated['password']);
    }

    public function testOptionalEmptyFieldBecomesNull(): void
    {
        $validated = $this->validator->validate([], ['note' => 'nullable|string']);

        $this->assertSame(['note' => null], $validated);
    }

    public static function markupProvider(): array
    {
        return [
            'script tag' => ['<script>alert(1)</script>'],
            'image tag' => ['<img src=x onerror=alert(1)>'],
            'lone angle bracket' => ['a < b'],
            'named entity' => ['&lt;script&gt;'],
            'decimal entity' => ['&#60;script'],
            'hex entity' => ['&#x3c;script'],
            'control character' => ["text\x07bell"],
        ];
    }

    #[DataProvider('markupProvider')]
    public function testPlainTextRejectsMarkupAndControlCharacters(string $input): void
    {
        $errors = $this->errorsFor(['note' => $input], ['note' => 'required|string|plain_text']);

        $this->assertArrayHasKey('note', $errors);
    }

    public function testPlainTextAcceptsOrdinaryPunctuation(): void
    {
        $validated = $this->validator->validate(
            ['note' => "Cedera lutut kiri (2024) & butuh pemanasan 10'"],
            ['note' => 'required|string|plain_text'],
        );

        $this->assertSame("Cedera lutut kiri (2024) & butuh pemanasan 10'", $validated['note']);
    }

    public function testRejectsInvalidUtf8(): void
    {
        $errors = $this->errorsFor(['name' => "Rina\xC3\x28"], ['name' => 'required|string']);

        $this->assertArrayHasKey('name', $errors);
    }

    public function testEmailIsValidatedAndLowercased(): void
    {
        $validated = $this->validator->validate(['email' => 'Rina@Example.COM'], ['email' => 'required|email']);

        $this->assertSame('rina@example.com', $validated['email']);
        $this->assertArrayHasKey('email', $this->errorsFor(['email' => 'not-an-email'], ['email' => 'required|email']));
    }

    public static function phoneProvider(): array
    {
        return [
            'local format' => ['081234567890', '+6281234567890'],
            'international format' => ['+6281234567890', '+6281234567890'],
            'without plus' => ['6281234567890', '+6281234567890'],
            'with separators' => ['0812-3456-7890', '+6281234567890'],
        ];
    }

    #[DataProvider('phoneProvider')]
    public function testPhoneNumbersAreNormalized(string $input, string $expected): void
    {
        $validated = $this->validator->validate(['phone' => $input], ['phone' => 'required|phone_id']);

        $this->assertSame($expected, $validated['phone']);
    }

    public function testRejectsInvalidPhoneNumbers(): void
    {
        foreach (['021234567', '0812', '+15551234567', '08abc1234567'] as $phone) {
            $this->assertArrayHasKey('phone', $this->errorsFor(['phone' => $phone], ['phone' => 'required|phone_id']), $phone);
        }
    }

    public function testPersonNameAllowsUnicodeLettersAndRejectsDigits(): void
    {
        $validated = $this->validator->validate(['name' => "Siti Nur'aini-Putri"], ['name' => 'required|person_name']);

        $this->assertSame("Siti Nur'aini-Putri", $validated['name']);
        $this->assertArrayHasKey('name', $this->errorsFor(['name' => 'Rina123'], ['name' => 'required|person_name']));
    }

    public function testLengthRulesCountMultibyteCharacters(): void
    {
        $validated = $this->validator->validate(['name' => 'Ébène'], ['name' => 'required|string|max:5']);

        $this->assertSame('Ébène', $validated['name']);
        $this->assertArrayHasKey('name', $this->errorsFor(['name' => 'Ébènes'], ['name' => 'required|string|max:5']));
    }

    public function testIntegerIsCastAndNumericLimitsApply(): void
    {
        $validated = $this->validator->validate(['capacity' => '25'], ['capacity' => 'required|integer|between:1,500']);

        $this->assertSame(25, $validated['capacity']);
        $this->assertArrayHasKey('capacity', $this->errorsFor(['capacity' => '501'], ['capacity' => 'required|integer|between:1,500']));
        $this->assertArrayHasKey('capacity', $this->errorsFor(['capacity' => '2.5'], ['capacity' => 'required|integer']));
    }

    public function testInRuleUsesStrictAllowlist(): void
    {
        $this->assertSame(['gender' => 'female'], $this->validator->validate(['gender' => 'female'], ['gender' => 'required|in:female,male']));
        $this->assertArrayHasKey('gender', $this->errorsFor(['gender' => 'admin'], ['gender' => 'required|in:female,male']));
    }

    public function testDateMustMatchExactFormat(): void
    {
        $this->assertSame(['day' => '2026-02-28'], $this->validator->validate(['day' => '2026-02-28'], ['day' => 'required|date']));

        foreach (['2026-02-30', '28-02-2026', '2026-2-28'] as $date) {
            $this->assertArrayHasKey('day', $this->errorsFor(['day' => $date], ['day' => 'required|date']), $date);
        }
    }

    public function testBeforeOrEqualTodayUsesClock(): void
    {
        $rules = ['transfer_date' => 'required|date|before_or_equal:today'];

        $this->assertSame(['transfer_date' => '2026-11-28'], $this->validator->validate(['transfer_date' => '2026-11-28'], $rules));
        $this->assertArrayHasKey('transfer_date', $this->errorsFor(['transfer_date' => '2026-11-29'], $rules));
    }

    public function testAfterOrEqualComparesWithAnotherField(): void
    {
        $rules = [
            'effective_from' => 'required|date',
            'effective_until' => 'nullable|date|after_or_equal:effective_from',
        ];

        $this->assertArrayHasKey('effective_until', $this->errorsFor(
            ['effective_from' => '2026-12-10', 'effective_until' => '2026-12-01'],
            $rules,
        ));
    }

    public function testConfirmedRequiresMatchingConfirmation(): void
    {
        $rules = ['password' => 'required|password|string|confirmed'];

        $this->assertArrayHasKey('password', $this->errorsFor(
            ['password' => 'secret-password', 'password_confirmation' => 'different'],
            $rules,
        ));
        $this->assertSame(
            ['password' => 'secret-password'],
            $this->validator->validate(['password' => 'secret-password', 'password_confirmation' => 'secret-password'], $rules),
        );
    }

    public function testErrorMessagesUseLabels(): void
    {
        $errors = $this->errorsFor([], ['full_name' => 'required'], ['full_name' => 'Nama lengkap']);

        $this->assertSame(['Nama lengkap wajib diisi.'], $errors['full_name']);
    }

    public function testMimesChecksDetectedContentNotOnlyExtension(): void
    {
        $fakeImage = tempnam(sys_get_temp_dir(), 'hihu');
        file_put_contents($fakeImage, '<?php echo "not an image";');

        $file = UploadedFile::fromLocalFile($fakeImage, 'avatar.jpg');
        $errors = $this->errorsFor(['photo' => $file], ['photo' => 'required|file|mimes:jpg,png|max_kb:1024']);

        unlink($fakeImage);

        $this->assertArrayHasKey('photo', $errors);
    }

    public function testMimesAcceptsRealPngImage(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'hihu');
        $image = imagecreatetruecolor(4, 4);
        imagepng($image, $path);
        imagedestroy($image);

        $file = UploadedFile::fromLocalFile($path, 'photo.png');
        $validated = $this->validator->validate(['photo' => $file], ['photo' => 'required|file|mimes:jpg,png|max_kb:1024']);

        unlink($path);

        $this->assertSame($file, $validated['photo']);
    }

    private function errorsFor(array $data, array $rules, array $labels = []): array
    {
        try {
            $this->validator->validate($data, $rules, $labels);
        } catch (ValidationException $exception) {
            return $exception->errors();
        }

        return [];
    }
}
