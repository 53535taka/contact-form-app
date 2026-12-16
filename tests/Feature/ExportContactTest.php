<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportContactTest extends TestCase
{
    use RefreshDatabase;

    private function createContact(Category $category, array $attributes = []): Contact
    {
        return Contact::create(array_merge([
            'first_name' => '太郎',
            'last_name' => '山田',
            'gender' => 1,
            'email' => 'test@example.com',
            'tel' => '09012345678',
            'address' => '東京都千代田区',
            'building' => 'テストビル',
            'category_id' => $category->id,
            'detail' => 'お問い合わせ内容のテストです。',
        ], $attributes));
    }

    public function test_authenticated_user_can_download_csv(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['content' => '商品について']);

        $this->createContact($category);

        $response = $this->actingAs($user)->get('/contacts/export');

        $response->assertOk();
        $response->assertDownload('contacts.csv');
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    public function test_csv_contains_header_and_contact_data(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['content' => '商品について']);

        $this->createContact($category, [
            'last_name' => '山田',
            'first_name' => '太郎',
            'email' => 'yamada@example.com',
        ]);

        $response = $this->actingAs($user)->get('/contacts/export');

        $response->assertOk();

        $content = $response->streamedContent();

        $this->assertStringContainsString('ID', $content);
        $this->assertStringContainsString('氏名', $content);
        $this->assertStringContainsString('メールアドレス', $content);
        $this->assertStringContainsString('yamada@example.com', $content);
        $this->assertStringContainsString('商品について', $content);
    }

    public function test_csv_export_applies_keyword_filter(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['content' => '商品について']);

        $this->createContact($category, [
            'email' => 'yamada@example.com',
            'last_name' => '山田',
        ]);

        $this->createContact($category, [
            'email' => 'sato@example.com',
            'last_name' => '佐藤',
        ]);

        $response = $this->actingAs($user)
            ->get('/contacts/export?keyword=山田');

        $content = $response->streamedContent();

        $this->assertStringContainsString('yamada@example.com', $content);
        $this->assertStringNotContainsString('sato@example.com', $content);
    }

    public function test_csv_export_applies_gender_filter(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['content' => '商品について']);

        $this->createContact($category, [
            'email' => 'male@example.com',
            'gender' => 1,
        ]);

        $this->createContact($category, [
            'email' => 'female@example.com',
            'gender' => 2,
        ]);

        $response = $this->actingAs($user)
            ->get('/contacts/export?gender=1');

        $content = $response->streamedContent();

        $this->assertStringContainsString('male@example.com', $content);
        $this->assertStringNotContainsString('female@example.com', $content);
    }

    public function test_csv_export_applies_category_filter(): void
    {
        $user = User::factory()->create();
        $category1 = Category::create(['content' => '商品について']);
        $category2 = Category::create(['content' => '返品について']);

        $this->createContact($category1, [
            'email' => 'product@example.com',
        ]);

        $this->createContact($category2, [
            'email' => 'return@example.com',
        ]);

        $response = $this->actingAs($user)
            ->get('/contacts/export?category_id='.$category1->id);

        $content = $response->streamedContent();

        $this->assertStringContainsString('product@example.com', $content);
        $this->assertStringNotContainsString('return@example.com', $content);
    }

    public function test_guest_cannot_download_csv(): void
    {
        $response = $this->get('/contacts/export');

        $response->assertRedirect('/login');
    }

    // ← この位置に追加！
    public function test_csv_export_displays_newest_contacts_first(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['content' => '商品について']);

        $oldContact = $this->createContact($category, [
            'email' => 'old@example.com',
        ]);
        $oldContact->forceFill([
            'created_at' => '2026-12-15 10:00:00',
        ])->save();

        $newContact = $this->createContact($category, [
            'email' => 'new@example.com',
        ]);
        $newContact->forceFill([
            'created_at' => '2026-12-16 10:00:00',
        ])->save();

        $response = $this->actingAs($user)->get('/contacts/export');

        $content = $response->streamedContent();

        $this->assertLessThan(
            strpos($content, 'old@example.com'),
            strpos($content, 'new@example.com')
        );
    }
}
