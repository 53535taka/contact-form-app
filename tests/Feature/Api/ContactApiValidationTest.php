<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Contact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactApiValidationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 性別に不正な値を指定すると422エラーになる
     */
    public function test_index_rejects_invalid_gender(): void
    {
        $response = $this->getJson('/api/v1/contacts?gender=4');

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['gender']);
    }

    /**
     * 取得件数が上限を超えると422エラーになる
     */
    public function test_index_rejects_per_page_over_limit(): void
    {
        $response = $this->getJson('/api/v1/contacts?per_page=101');

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['per_page']);
    }

    /**
     * 電話番号の桁数が不正だと422エラーになる
     */
    public function test_store_rejects_invalid_tel(): void
    {
        $category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        $data = $this->validContactData($category->id);
        $data['tel'] = '123';

        $response = $this->postJson('/api/v1/contacts', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['tel']);
    }

    /**
     * メールアドレスの形式が不正だと422エラーになる
     */
    public function test_store_rejects_invalid_email(): void
    {
        $category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        $data = $this->validContactData($category->id);
        $data['email'] = 'invalid-email';

        $response = $this->postJson('/api/v1/contacts', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    /**
     * 存在しないタグIDを指定すると422エラーになる
     */
    public function test_store_rejects_invalid_tag_id(): void
    {
        $category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        $data = $this->validContactData($category->id);
        $data['tag_ids'] = [999999];

        $response = $this->postJson('/api/v1/contacts', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['tag_ids.0']);
    }

    /**
     * お問い合わせ内容が120文字を超えると422エラーになる
     */
    public function test_update_rejects_detail_over_120_characters(): void
    {
        $category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        $contact = Contact::create([
            'first_name' => '太郎',
            'last_name' => '山田',
            'gender' => 1,
            'email' => 'test@example.com',
            'tel' => '09012345678',
            'address' => '東京都',
            'building' => null,
            'category_id' => $category->id,
            'detail' => 'お問い合わせ内容',
        ]);

        $data = $this->validContactData($category->id);
        $data['detail'] = str_repeat('あ', 121);

        $response = $this->putJson(
            '/api/v1/contacts/'.$contact->id,
            $data
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['detail']);
    }

    /**
     * 正常なお問い合わせデータを作成する
     */
    private function validContactData(int $categoryId): array
    {
        return [
            'first_name' => '太郎',
            'last_name' => '山田',
            'gender' => 1,
            'email' => 'test@example.com',
            'tel' => '09012345678',
            'address' => '東京都',
            'building' => null,
            'category_id' => $categoryId,
            'tag_ids' => [],
            'detail' => 'お問い合わせ内容',
        ];
    }
}
