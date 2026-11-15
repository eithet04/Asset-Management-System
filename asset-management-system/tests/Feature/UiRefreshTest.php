<?php

namespace Tests\Feature;

use App\Models\CompanySetting;
use App\Models\Role;
use App\Models\User;
use App\Support\ActivityText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 6: page names that match the menu, readable activity text and the settings form.
 */
class UiRefreshTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_titles_match_the_menu_labels(): void
    {
        $admin = $this->createUserWithRole(User::ROLE_ADMIN);

        foreach ([
            'operations.assets' => 'Asset register',
            'operations.requests' => 'Asset requests',
            'operations.purchases' => 'Purchases',
            'operations.warranties' => 'Warranties',
            'operations.reports' => 'Reports',
            'admin.users' => 'Users',
        ] as $route => $title) {
            $this->actingAs($admin)->get(route($route))
                ->assertOk()
                ->assertSee('<h1 class="ui-page-title">'.$title.'</h1>', false)
                ->assertSee('<title>'.$title.' · Axora</title>', false);
        }
    }

    public function test_activity_text_hides_ids_and_raw_codes(): void
    {
        $this->assertSame('Assigned AST-1 to Employee.', ActivityText::description('Assigned AST-1 to Employee .'));
        $this->assertSame('Returned AST-1; next status: under maintenance.', ActivityText::description('Returned AST-1; next status: under_maintenance.'));
        $this->assertSame(
            ['Previous status: Available', 'Status: Under maintenance'],
            ActivityText::details(['employee_id' => 3, 'previous_status' => 'available', 'status' => 'under_maintenance', 'note' => null]),
        );
    }

    public function test_settings_show_a_currency_list_and_the_real_timezone(): void
    {
        $admin = $this->createUserWithRole(User::ROLE_ADMIN);

        $this->actingAs($admin)->get(route('admin.settings'))
            ->assertOk()
            ->assertSee('MMK · Myanmar kyat')
            ->assertSee(config('app.timezone'))
            ->assertDontSee('name="timezone"', false);

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'company_name' => 'Axora Ltd',
            'currency' => 'MMK',
        ])->assertRedirect(route('admin.settings'));

        $this->assertSame('MMK', CompanySetting::query()->value('currency'));
    }

    private function createUserWithRole(string $slug): User
    {
        $role = Role::query()->firstOrCreate(['slug' => $slug], ['name' => ucfirst(str_replace('_', ' ', $slug))]);

        return User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
    }
}
