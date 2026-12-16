<?php

namespace Tests\Feature;

use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TagControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_tag(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/admin/tags', [
            'name' => '返品について',
        ]);

        $response->assertRedirect('/admin');

        $this->assertDatabaseHas('tags', [
            'name' => '返品について',
        ]);
    }

    public function test_authenticated_user_can_view_tag_edit_page(): void
    {
        $user = User::factory()->create();
        $tag = Tag::create(['name' => '返品について']);

        $response = $this->actingAs($user)
            ->get('/admin/tags/'.$tag->id.'/edit');

        $response->assertStatus(200);
        $response->assertViewIs('admin.tags.edit');
        $response->assertSee('返品について');
    }

    public function test_authenticated_user_can_update_tag(): void
    {
        $user = User::factory()->create();
        $tag = Tag::create(['name' => '返品について']);

        $response = $this->actingAs($user)
            ->put('/admin/tags/'.$tag->id, [
                'name' => '商品について',
            ]);

        $response->assertRedirect('/admin');

        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
            'name' => '商品について',
        ]);
    }

    public function test_authenticated_user_can_delete_tag(): void
    {
        $user = User::factory()->create();
        $tag = Tag::create(['name' => '返品について']);

        $response = $this->actingAs($user)
            ->delete('/admin/tags/'.$tag->id);

        $response->assertRedirect('/admin');

        $this->assertDatabaseMissing('tags', [
            'id' => $tag->id,
        ]);
    }

    public function test_guest_cannot_access_tag_management(): void
    {
        $tag = Tag::create(['name' => '返品について']);

        $this->post('/admin/tags', [
            'name' => '新しいタグ',
        ])->assertRedirect('/login');

        $this->get('/admin/tags/'.$tag->id.'/edit')
            ->assertRedirect('/login');

        $this->put('/admin/tags/'.$tag->id, [
            'name' => '変更後のタグ',
        ])->assertRedirect('/login');

        $this->delete('/admin/tags/'.$tag->id)
            ->assertRedirect('/login');

        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
            'name' => '返品について',
        ]);
    }
}
