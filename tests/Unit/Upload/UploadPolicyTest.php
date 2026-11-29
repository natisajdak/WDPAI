<?php

declare(strict_types=1);

namespace Tests\Unit\Upload;

use App\Upload\UploadedFile;
use App\Upload\UploadPolicy;
use App\Upload\UploadRejectedException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UploadPolicyTest extends TestCase
{
    private const MAX_BYTES = 1024 * 1024;

    private UploadPolicy $policy;

    protected function setUp(): void
    {
        $this->policy = new UploadPolicy(self::MAX_BYTES, maxFiles: 3);
    }

    public function testAcceptsRealJpegAndDetectsTypeFromContent(): void
    {
        $validated = $this->policy->validate($this->fixture('photo.jpg', 'zdjecie.JPG'));

        self::assertSame('image/jpeg', $validated->mimeType);
        self::assertSame('jpg', $validated->extension);
    }

    public function testAcceptsRealPng(): void
    {
        self::assertSame('png', $this->policy->validate($this->fixture('photo.png', 'hamulec.png'))->extension);
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function rejectedFiles(): iterable
    {
        yield 'skrypt PHP udający JPG' => ['fake.jpg', 'zdjecie.jpg', 'upload.error.type'];
        yield 'PNG z rozszerzeniem .jpg' => ['photo-png-named.jpg', 'zdjecie.jpg', 'upload.error.extension'];
        yield 'JPG z rozszerzeniem .php' => ['photo.jpg', 'shell.php', 'upload.error.extension'];
        yield 'JPG bez rozszerzenia' => ['photo.jpg', 'zdjecie', 'upload.error.extension'];
    }

    #[DataProvider('rejectedFiles')]
    public function testRejectsFilesThatAreNotWhatTheyClaim(string $fixture, string $clientName, string $expectedKey): void
    {
        $this->expectRejection($expectedKey, fn () => $this->policy->validate($this->fixture($fixture, $clientName)));
    }

    public function testRejectsTooLargeFile(): void
    {
        $policy = new UploadPolicy(maxBytes: 100);

        $this->expectRejection('upload.error.too_large', fn () => $policy->validate($this->fixture('photo.jpg', 'duze.jpg')));
    }

    public function testRejectsUploadErrorsReportedByPhp(): void
    {
        $tooBig = new UploadedFile('duze.jpg', '', 0, UPLOAD_ERR_INI_SIZE);
        $partial = new UploadedFile('urwane.jpg', '', 0, UPLOAD_ERR_PARTIAL);

        $this->expectRejection('upload.error.too_large', fn () => $this->policy->validate($tooBig));
        $this->expectRejection('upload.error.failed', fn () => $this->policy->validate($partial));
    }

    public function testRejectsTooManyFiles(): void
    {
        $files = array_fill(0, 4, $this->fixture('photo.jpg', 'a.jpg'));

        $this->expectRejection('upload.error.too_many', fn () => $this->policy->validateAll($files));
    }

    public function testNormalizesMultipleFilesFromRequestAndSkipsEmptySlot(): void
    {
        $files = UploadedFile::listFromRequest([
            'photos' => [
                'name' => ['a.jpg', ''],
                'tmp_name' => ['/tmp/php1', ''],
                'size' => [10, 0],
                'error' => [UPLOAD_ERR_OK, UPLOAD_ERR_NO_FILE],
            ],
        ], 'photos');

        self::assertCount(1, $files);
        self::assertSame('a.jpg', $files[0]->originalName);
    }

    public function testDisplayNameHasNoPathOrControlCharacters(): void
    {
        $file = new UploadedFile("../../etc/pass\x00wd.jpg", '', 1, UPLOAD_ERR_OK);

        self::assertSame('passwd.jpg', $file->safeDisplayName());
    }

    private function fixture(string $fixture, string $clientName): UploadedFile
    {
        $path = dirname(__DIR__, 2) . '/Fixtures/' . $fixture;

        return new UploadedFile($clientName, $path, (int) filesize($path), UPLOAD_ERR_OK);
    }

    private function expectRejection(string $messageKey, callable $operation): void
    {
        try {
            $operation();
            self::fail(sprintf('Oczekiwano odrzucenia: %s.', $messageKey));
        } catch (UploadRejectedException $e) {
            self::assertSame($messageKey, $e->messageKey);
        }
    }
}
