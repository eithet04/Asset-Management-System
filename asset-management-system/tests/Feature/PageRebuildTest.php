<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Category;
use App\Models\Location;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 4: page bodies use the shared components, and records are edited in a dialog per row.
 */
class PageRebuildTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_asset_row_has_an_edit_dialog_instead_of_an_inline_form(): void
    {
        $admin = $this->createUserWithRole(User::ROLE_ADMIN);
        $asset = $this->createAsset('AST-ROW-1');

        $html = $this->actingAs($admin)->get(route('operations.assets'))
            ->assertOk()
            ->assertSee('data-dialog-open="edit-asset-'.$asset->id.'"', false)
            ->assertSee('<dialog class="ui-dialog ui-dialog-lg" id="edit-asset-'.$asset->id.'"', false)
            ->assertSee('id="register-asset"', false)
            ->assertDontSee('<details>', false)
            ->getContent();

        $this->assertStringNotContainsString('management-create-form', $html);
    }

    public function test_a_failed_edit_reopens_only_that_dialog_with_what_was_typed(): void
    {
        $admin = $this->createUserWithRole(User::ROLE_ADMIN);
        $first = Location::query()->create(['name' => 'First room', 'location_type' => 'room']);
        $second = Location::query()->create(['name' => 'Second room', 'location_type' => 'room']);

        $html = $this->actingAs($admin)
            ->from(route('admin.locations'))
            ->followingRedirects()
            ->put(route('admin.locations.update', $first), [
                '_dialog' => 'edit-location-'.$first->id,
                'name' => '',
                'location_type' => 'room',
                'is_active' => '1',
            ])
            ->assertOk()
            ->getContent();

        $this->assertSame(1, substr_count($html, 'data-open-on-load'), 'Only the dialog that was submitted should reopen.');
        $this->assertMatchesRegularExpression('/id="edit-location-'.$first->id.'"[^>]*data-open-on-load/', $html);
        preg_match('/<input[^>]*id="field-edit-location-'.$second->id.'-name"[^>]*>/', $html, $otherField);
        $this->assertStringContainsString('value="Second room"', $otherField[0] ?? '', 'Other dialogs keep their saved values.');
        preg_match('/<input[^>]*id="field-edit-location-'.$first->id.'-name"[^>]*>/', $html, $submittedField);
        $this->assertStringContainsString('aria-invalid="true"', $submittedField[0] ?? '');
        $this->assertStringNotContainsString('value="First room"', $submittedField[0] ?? '', 'The submitted dialog shows what was typed (an empty name), not the saved value.');
        $this->assertStringContainsString('id="field-edit-location-'.$first->id.'-name-error"', $html);
        $this->assertStringNotContainsString('id="field-edit-location-'.$second->id.'-name-error"', $html);
    }

    public function test_the_shared_pagination_is_used_for_long_lists(): void
    {
        $admin = $this->createUserWithRole(User::ROLE_ADMIN);
        foreach (range(1, 16) as $number) {
            $this->createAsset(sprintf('AST-PAGE-%02d', $number));
        }

        $this->actingAs($admin)->get(route('operations.assets'))
            ->assertOk()
            ->assertSee('class="ui-pagination"', false)
            ->assertSeeText('Showing 1–15 of 16');
    }

    public function test_page_bodies_no_longer_load_the_old_per_role_stylesheets(): void
    {
        $viewer = $this->createUserWithRole(User::ROLE_MANAGEMENT_VIEWER);
        $technician = $this->createUserWithRole(User::ROLE_IT_TECHNICIAN);

        $this->actingAs($viewer)->get(route('viewer.dashboard'))
            ->assertOk()
            ->assertDontSee('css/viewer-dashboard.css', false)
            ->assertSee('class="ui-page"', false);

        $this->actingAs($technician)->get(route('it.dashboard'))
            ->assertOk()
            ->assertDontSee('css/it-technician-dashboard.css', false)
            ->assertSee('class="ui-page"', false);
    }

    private function createUserWithRole(string $slug): User
    {
        $role = Role::query()->firstOrCreate(['slug' => $slug], ['name' => ucfirst(str_replace('_', ' ', $slug))]);

        return User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
    }

    private function createAsset(string $code): Asset
    {
        $category = Category::query()->firstOrCreate(['code' => 'LAPTOP'], ['name' => 'Laptop']);

        return Asset::query()->create([
            'category_id' => $category->id,
            'asset_code' => $code,
            'name' => 'Laptop '.$code,
            'status' => 'available',
            'condition' => 'good',
        ]);
    }
}
