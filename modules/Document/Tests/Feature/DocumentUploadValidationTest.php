<?php

namespace Modules\Document\Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Access\Models\Permission;
use Modules\Access\Models\UserPermission;
use Modules\Document\Models\Document;
use Modules\User\Models\User;
use PHPUnit\Framework\Attributes\Group;
use Tests\Feature\FeatureTestCase;

#[Group('feature')]
#[Group('Document')]
class DocumentUploadValidationTest extends FeatureTestCase
{
    private const PDF = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";

    private const HTML = '<!DOCTYPE html><html><body><script>alert(1)</script></body></html>';

    /** @var array<int, string> */
    private array $tempFiles = [];

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('documents');

        $this->manager = User::findOrFail($this->makeUser()->getId());
        UserPermission::create([
            'user_id' => $this->manager->getKey(),
            'permission_id' => Permission::firstOrCreate(['type' => 'manage-documents'])->getKey(),
        ]);
        $this->actingAs($this->manager);
    }

    protected function tearDown(): void
    {
        array_map('unlink', $this->tempFiles);

        parent::tearDown();
    }

    public function test_pdf_can_be_uploaded(): void
    {
        $this->postJson('/api/documents', $this->payload($this->upload(self::PDF)))
            ->assertStatus(200);

        $this->assertCount(1, Storage::disk('documents')->allFiles());
    }

    public function test_other_content_named_pdf_is_rejected_on_create(): void
    {
        $this->postJson('/api/documents', $this->payload($this->upload(self::HTML)))
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');

        $this->assertSame([], Storage::disk('documents')->allFiles());
    }

    public function test_file_over_the_size_limit_is_rejected_on_create(): void
    {
        $file = UploadedFile::fake()->create('document.pdf', 20481, 'application/pdf');

        $this->postJson('/api/documents', $this->payload($file))
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');
    }

    public function test_other_content_named_pdf_is_rejected_on_update(): void
    {
        $this->postJson($this->updateUrl(), $this->payload($this->upload(self::HTML)))
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');
    }

    public function test_file_over_the_size_limit_is_rejected_on_update(): void
    {
        $file = UploadedFile::fake()->create('document.pdf', 20481, 'application/pdf');

        $this->postJson($this->updateUrl(), $this->payload($file))
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');
    }

    /**
     * A real file on disk: UploadedFile::fake() reports a type based on the name, which would hide the content check.
     */
    private function upload(string $content): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'upload');
        file_put_contents($path, $content);
        $this->tempFiles[] = $path;

        return new UploadedFile($path, 'document.pdf', 'application/pdf', null, true);
    }

    private function payload(UploadedFile $file): array
    {
        return [
            'title' => 'Test document',
            'description' => null,
            'requires_confirmation' => false,
            'declaration' => null,
            'delay' => 0,
            'date_from' => now()->toDateString(),
            'date_to' => null,
            'file' => $file,
        ];
    }

    private function updateUrl(): string
    {
        $document = Document::create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Test document',
            'source_name' => 'test.pdf',
            'description' => null,
            'user_id' => $this->manager->getKey(),
            'file_path' => '/uploads/test/test.pdf',
            'date_from' => now(),
            'date_to' => null,
            'declaration_message' => null,
            'delay' => 0,
        ]);

        return '/api/manage/documents/'.$document->uuid;
    }
}
