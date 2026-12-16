<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactApiTest extends TestCase
{
    use RefreshDatabase;

    private function createContact(Category $category, array $attributes = []): Contact
    {
        return Contact::create(array_merge([
            'first_name' => '太郎',
            'last_name' => '山田',
            'gender' => 1,
            'email' => uniqid().'@example.com',
            'tel' => '09012345678',
            'address' => '東京都千代田区',
            'building' => 'テストビル',
            'category_id' => $category->id,
            'detail' => 'お問い合わせ内容のテストです。',
        ], $attributes));
    }

    private function validContactData(Category $category, array $attributes = []): array
    {
        return array_merge([
            'first_name' => '花子',
            'last_name' => '佐藤',
            'gender' => 2,
            'email' => 'hanako@example.com',
            'tel' => '09012345678',
            'address' => '東京都新宿区',
            'building' => 'サンプルビル',
            'category_id' => $category->id,
            'tag_ids' => [],
            'detail' => 'APIテストのお問い合わせです。',
        ], $attributes);
    }

    public function test_api_can_get_contact_list(): void
    {
        $category = Category::create(['content' => '商品について']);

        $contact = $this->createContact($category);

        $response = $this->getJson('/api/v1/contacts');

        $response->assertOk()
            ->assertJsonPath('data.0.id', $contact->id)
            ->assertJsonPath('data.0.email', $contact->email);
    }

    public function test_api_can_search_contacts_by_keyword(): void
    {
        $category = Category::create(['content' => '商品について']);

        $this->createContact($category, [
            'email' => 'yamada@example.com',
            'last_name' => '山田',
        ]);

        $this->createContact($category, [
            'email' => 'sato@example.com',
            'last_name' => '佐藤',
        ]);

        $response = $this->getJson('/api/v1/contacts?keyword=山田');

        $response->assertOk()
            ->assertJsonFragment(['email' => 'yamada@example.com'])
            ->assertJsonMissing(['email' => 'sato@example.com']);
    }

    public function test_api_can_filter_contacts_by_gender(): void
    {
        $category = Category::create(['content' => '商品について']);

        $this->createContact($category, [
            'email' => 'male@example.com',
            'gender' => 1,
        ]);

        $this->createContact($category, [
            'email' => 'female@example.com',
            'gender' => 2,
        ]);

        $response = $this->getJson('/api/v1/contacts?gender=1');

        $response->assertOk()
            ->assertJsonFragment(['email' => 'male@example.com'])
            ->assertJsonMissing(['email' => 'female@example.com']);
    }

    public function test_api_can_paginate_contacts(): void
    {
        $category = Category::create(['content' => '商品について']);

        for ($i = 1; $i <= 3; $i++) {
            $this->createContact($category, [
                'email' => "contact{$i}@example.com",
            ]);
        }

        $response = $this->getJson('/api/v1/contacts?per_page=2');

        $response->assertOk()
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonCount(2, 'data');
    }

    public function test_api_can_get_contact_detail(): void
    {
        $category = Category::create(['content' => '商品について']);
        $contact = $this->createContact($category);

        $response = $this->getJson('/api/v1/contacts/'.$contact->id);

        $response->assertOk()
            ->assertJsonPath('data.id', $contact->id)
            ->assertJsonPath('data.category.content', '商品について');
    }

    public function test_api_returns_404_when_contact_does_not_exist(): void
    {
        $response = $this->getJson('/api/v1/contacts/999');

        $response->assertNotFound();
    }

    public function test_api_can_create_contact(): void
    {
        $category = Category::create(['content' => '商品について']);
        $tag = Tag::create(['name' => 'テストタグ']);

        $data = $this->validContactData($category, [
            'tag_ids' => [$tag->id],
        ]);

        $response = $this->postJson('/api/v1/contacts', $data);

        $response->assertCreated()
            ->assertJsonPath('data.email', 'hanako@example.com')
            ->assertJsonPath('data.category.content', '商品について')
            ->assertJsonPath('data.tags.0.name', 'テストタグ');

        $this->assertDatabaseHas('contacts', [
            'email' => 'hanako@example.com',
        ]);
    }

    public function test_api_validates_contact_creation(): void
    {
        $response = $this->postJson('/api/v1/contacts', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'first_name',
                'last_name',
                'gender',
                'email',
                'tel',
                'address',
                'category_id',
                'detail',
            ]);
    }

    public function test_api_can_update_contact(): void
    {
        $category = Category::create(['content' => '商品について']);
        $contact = $this->createContact($category);

        $data = $this->validContactData($category, [
            'first_name' => '更新後',
            'email' => 'updated@example.com',
        ]);

        $response = $this->putJson(
            '/api/v1/contacts/'.$contact->id,
            $data
        );

        $response->assertOk()
            ->assertJsonPath('data.first_name', '更新後')
            ->assertJsonPath('data.email', 'updated@example.com');

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'email' => 'updated@example.com',
        ]);
    }

    public function test_api_returns_404_when_updating_nonexistent_contact(): void
    {
        $category = Category::create(['content' => '商品について']);
        $data = $this->validContactData($category);

        $response = $this->putJson('/api/v1/contacts/999', $data);

        $response->assertNotFound();
    }

    public function test_api_can_delete_contact(): void
    {
        $category = Category::create(['content' => '商品について']);
        $contact = $this->createContact($category);

        $response = $this->deleteJson('/api/v1/contacts/'.$contact->id);

        $response->assertNoContent();

        $this->assertDatabaseMissing('contacts', [
            'id' => $contact->id,
        ]);
    }

    public function test_api_returns_404_when_deleting_nonexistent_contact(): void
    {
        $response = $this->deleteJson('/api/v1/contacts/999');

        $response->assertNotFound();
    }
}
