<?php

namespace Modules\Lms\Tests\Feature\Catalog;

use Digbly\Core\Auth\Models\User;
use Illuminate\Support\Facades\Storage;
use Modules\Lms\Models\Category;
use Modules\Lms\Models\MediaAsset;
use Modules\Lms\Models\Tag;

class CatalogAdminTest extends CatalogTestCase
{
    public function test_admin_can_manage_categories_with_translations_and_slug_uniqueness(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'web')
            ->post(route('admin.lms.categories.store'), [
                'translations' => [
                    [
                        'locale' => 'en',
                        'name' => 'Web Development',
                        'slug' => '',
                        'description' => 'English description',
                        'meta_title' => 'Web meta',
                        'meta_description' => 'Web meta description',
                    ],
                    [
                        'locale' => 'vi',
                        'name' => 'Phat trien web',
                        'slug' => 'phat-trien-web',
                    ],
                ],
                'position' => 2,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.lms.categories.index'));

        $category = Category::query()->firstOrFail();
        $this->assertTrue($category->is_active);
        $this->assertSame(2, $category->position);
        $this->assertSame('Web Development', $category->displayName());
        $this->assertSame('web-development', $category->translations()->where('locale', 'en')->value('slug'));
        $this->assertSame('phat-trien-web', $category->translations()->where('locale', 'vi')->value('slug'));
        $this->assertDatabaseHas('lms_audit_logs', ['action' => 'category.created']);

        $this->actingAs($admin, 'web')
            ->get(route('admin.lms.categories.index'))
            ->assertOk()
            ->assertSee('Web Development');
        $this->actingAs($admin, 'web')->get(route('admin.lms.categories.create'))->assertOk();
        $this->actingAs($admin, 'web')->get(route('admin.lms.categories.edit', $category))->assertOk();

        // Duplicate slug for the same locale fails validation.
        $this->actingAs($admin, 'web')
            ->post(route('admin.lms.categories.store'), [
                'translations' => [
                    ['locale' => 'en', 'name' => 'Another Category', 'slug' => 'web-development'],
                ],
            ])
            ->assertSessionHasErrors('translations.0.slug');

        // Update category.
        $this->actingAs($admin, 'web')
            ->put(route('admin.lms.categories.update', $category), [
                'translations' => [
                    ['locale' => 'en', 'name' => 'Web Dev Updated', 'slug' => 'web-dev-updated'],
                ],
                'position' => 5,
                'is_active' => 0,
            ])
            ->assertRedirect(route('admin.lms.categories.index'));

        $category->refresh();
        $this->assertSame('Web Dev Updated', $category->displayName());
        $this->assertSame(5, $category->position);
        $this->assertFalse($category->is_active);
        $this->assertDatabaseHas('lms_audit_logs', ['action' => 'category.updated']);

        // Parent cycle is rejected.
        $child = Category::query()->create(['parent_id' => $category->getKey(), 'position' => 0, 'is_active' => true]);
        $child->translations()->create(['locale' => 'en', 'name' => 'Child', 'slug' => 'child-cat']);

        $this->actingAs($admin, 'web')
            ->put(route('admin.lms.categories.update', $category), [
                'translations' => [
                    ['locale' => 'en', 'name' => 'Web Dev Updated', 'slug' => 'web-dev-updated'],
                ],
                'parent_id' => $child->getKey(),
            ])
            ->assertSessionHasErrors('parent_id');

        // Delete category.
        $this->actingAs($admin, 'web')
            ->delete(route('admin.lms.categories.destroy', $category))
            ->assertRedirect(route('admin.lms.categories.index'));
        $this->assertDatabaseMissing('lms_categories', ['id' => $category->getKey()]);
    }

    public function test_admin_can_manage_tags(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'web')
            ->post(route('admin.lms.categories.tags.store'), [
                'name' => 'Laravel',
                'slug' => '',
            ])
            ->assertRedirect(route('admin.lms.categories.index'));

        $tag = Tag::query()->firstOrFail();
        $this->assertSame('laravel', $tag->slug);

        $this->actingAs($admin, 'web')
            ->put(route('admin.lms.categories.tags.update', $tag), [
                'name' => 'Laravel PHP',
                'slug' => '',
            ])
            ->assertRedirect(route('admin.lms.categories.index'));

        $tag->refresh();
        $this->assertSame('Laravel PHP', $tag->name);
        $this->assertSame('laravel-php', $tag->slug);

        $this->actingAs($admin, 'web')
            ->delete(route('admin.lms.categories.tags.destroy', $tag))
            ->assertRedirect(route('admin.lms.categories.index'));
        $this->assertDatabaseMissing('lms_tags', ['id' => $tag->getKey()]);
    }

    public function test_admin_media_library_index_and_destroy(): void
    {
        Storage::fake('local');

        $admin = $this->admin();
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $path = 'lms/media/'.$owner->getKey().'/sample.pdf';
        Storage::disk('local')->put($path, 'pdf-data');

        $asset = MediaAsset::query()->create([
            'owner_id' => $owner->getKey(),
            'type' => MediaAsset::TYPE_PDF,
            'title' => 'Sample PDF',
            'original_name' => 'sample.pdf',
            'path' => $path,
            'disk' => 'local',
            'mime_type' => 'application/pdf',
            'size' => 1024,
            'status' => MediaAsset::STATUS_READY,
        ]);

        $this->actingAs($admin, 'web')
            ->get(route('admin.lms.media.index'))
            ->assertOk()
            ->assertSee('Sample PDF');

        $this->actingAs($admin, 'web')
            ->get(route('admin.lms.media.index', ['type' => 'pdf', 'owner' => $owner->email]))
            ->assertOk()
            ->assertSee('Sample PDF');

        $this->actingAs($admin, 'web')
            ->delete(route('admin.lms.media.destroy', $asset), ['force' => 1])
            ->assertRedirect();

        $asset->refresh();
        $this->assertSame(MediaAsset::STATUS_DELETED, $asset->status);
        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseHas('lms_audit_logs', ['action' => 'media.deleted']);
    }

    public function test_admin_without_permission_is_forbidden(): void
    {
        $user = User::factory()->create(['is_super_admin' => false, 'email_verified_at' => now()]);

        $this->actingAs($user, 'web')->get(route('admin.lms.courses.index'))->assertForbidden();
        $this->actingAs($user, 'web')->get(route('admin.lms.instructors.index'))->assertForbidden();
        $this->actingAs($user, 'web')->get(route('admin.lms.categories.index'))->assertForbidden();
        $this->actingAs($user, 'web')->get(route('admin.lms.media.index'))->assertForbidden();
    }
}
