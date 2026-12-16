<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminControllerTest extends TestCase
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

    public function test_authenticated_user_can_view_admin_page(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/admin');

        $response->assertStatus(200);
        $response->assertViewIs('admin.index');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/admin');

        $response->assertRedirect('/login');
    }

    public function test_admin_can_search_contacts_by_keyword(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['content' => '商品について']);

        $this->createContact($category, [
            'last_name' => '山田',
            'email' => 'yamada@example.com',
        ]);

        $this->createContact($category, [
            'last_name' => '佐藤',
            'email' => 'sato@example.com',
        ]);

        $response = $this->actingAs($user)->get('/admin?keyword=山田');

        $response->assertStatus(200);
        $response->assertSee('yamada@example.com');
        $response->assertDontSee('sato@example.com');
    }

    public function test_admin_can_search_contacts_by_gender(): void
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

        $response = $this->actingAs($user)->get('/admin?gender=1');

        $response->assertStatus(200);
        $response->assertSee('male@example.com');
        $response->assertDontSee('female@example.com');
    }

    public function test_admin_can_search_contacts_by_category(): void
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
            ->get('/admin?category_id='.$category1->id);

        $response->assertStatus(200);
        $response->assertSee('product@example.com');
        $response->assertDontSee('return@example.com');
    }

    public function test_admin_can_search_contacts_by_date(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['content' => '商品について']);

        $todayContact = $this->createContact($category, [
            'email' => 'today@example.com',
        ]);

        $todayContact->forceFill([
            'created_at' => '2026-12-16 10:00:00',
        ])->save();

        $yesterdayContact = $this->createContact($category, [
            'email' => 'yesterday@example.com',
        ]);

        $yesterdayContact->forceFill([
            'created_at' => '2026-12-15 10:00:00',
        ])->save();

        $response = $this->actingAs($user)
            ->get('/admin?date=2026-12-16');

        $response->assertStatus(200);
        $response->assertSee('today@example.com');
        $response->assertDontSee('yesterday@example.com');
    }

    public function test_admin_can_view_contact_detail(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['content' => '商品について']);

        $contact = $this->createContact($category);

        $response = $this->actingAs($user)
            ->get('/admin/contacts/'.$contact->id);

        $response->assertStatus(200);
        $response->assertViewIs('admin.show');
        $response->assertSee('test@example.com');
    }

    public function test_admin_can_delete_contact(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['content' => '商品について']);

        $contact = $this->createContact($category);

        $response = $this->actingAs($user)
            ->delete('/admin/contacts/'.$contact->id);

        $response->assertRedirect('/admin');

        $this->assertDatabaseMissing('contacts', [
            'id' => $contact->id,
        ]);
    }

    public function test_admin_contacts_are_paginated_seven_per_page(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['content' => '商品について']);

        for ($i = 1; $i <= 8; $i++) {
            $this->createContact($category, [
                'email' => "contact{$i}@example.com",
            ]);
        }

        // 1ページ目は7件
        $response = $this->actingAs($user)->get('/admin');

        $response->assertStatus(200);
        $response->assertViewHas('contacts', function ($contacts) {
            return $contacts->count() === 7
                && $contacts->total() === 8
                && $contacts->currentPage() === 1;
        });

        // 2ページ目は残り1件
        $response = $this->actingAs($user)->get('/admin?page=2');

        $response->assertStatus(200);
        $response->assertViewHas('contacts', function ($contacts) {
            return $contacts->count() === 1
                && $contacts->total() === 8
                && $contacts->currentPage() === 2;
        });
    }
}
