<?php

use App\Enums\AdminPermission;
use App\Enums\StaffRole;
use App\Filament\Resources\Roles\Pages\ManageRoles;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\User;
use App\Support\SiteSettings;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('each part of the admin opens only for roles that include it', function (string $url, AdminPermission $permission) {
    app(SiteSettings::class)->set(SiteSettings::BarracksRegistrationOpen, true);
    app(SiteSettings::class)->set(SiteSettings::HeadsetDeskOpen, true);
    $other = $permission === AdminPermission::ManageOrders ? AdminPermission::ManageBirthdays : AdminPermission::ManageOrders;

    $this->actingAs(User::factory()->withPermissions($permission)->create())->get($url)->assertOk();
    $this->actingAs(User::factory()->withPermissions($other)->create())->get($url)->assertForbidden();
})->with([
    'orders' => ['/admin/orders', AdminPermission::ManageOrders],
    'headset desk' => ['/admin/headset-desk', AdminPermission::UseHeadsetDesk],
    'ticket types' => ['/admin/ticket-types', AdminPermission::ManageTicketTypes],
    'coupons' => ['/admin/coupons', AdminPermission::ManageCoupons],
    'tracked links' => ['/admin/tracked-links', AdminPermission::ManageLinks],
    'ways to pay' => ['/admin/payment-channels', AdminPermission::ManagePaymentMethods],
    'birthdays' => ['/admin/birthdays', AdminPermission::ManageBirthdays],
    'barracks permits' => ['/admin/barracks-registrations', AdminPermission::ManageBarracksRegistrations],
    'people' => ['/admin/users', AdminPermission::ManagePeople],
    'invitations' => ['/admin/invitations', AdminPermission::ManagePeople],
    'roles' => ['/admin/roles', AdminPermission::ManagePeople],
    'webhooks' => ['/admin/webhook-calls', AdminPermission::ManageWebhooks],
    'email tool' => ['/admin/email-tool-sends', AdminPermission::ManageEmailTool],
    'logs' => ['/log-viewer', AdminPermission::ViewLogs],
    'settings' => ['/admin/settings', AdminPermission::ManageSettings],
]);

test('desk staff land on a dashboard that welcomes them and links to the desk, without any figures', function () {
    app(SiteSettings::class)->set(SiteSettings::HeadsetDeskOpen, true);
    $volunteer = User::factory()->deskStaff()->create(['name' => 'Ada Bello']);

    $this->actingAs($volunteer)->get('/admin')->assertRedirect('/admin/dashboard');
    $this->actingAs($volunteer)->get('/admin/dashboard')
        ->assertOk()
        ->assertSeeText('Welcome, Ada')
        ->assertSeeText('Open the headset desk')
        ->assertSee(route('check-in'))
        ->assertDontSeeText('Recent activity')
        ->assertDontSeeText('Period');
});

test('while the desk is hidden, desk staff still get the dashboard and are told the desk isn’t open yet', function () {
    app(SiteSettings::class)->set(SiteSettings::HeadsetDeskOpen, false);

    $this->actingAs(User::factory()->deskStaff()->create())->get('/admin')->assertRedirect('/admin/dashboard');
    $this->actingAs(User::factory()->deskStaff()->create())->get('/admin/dashboard')
        ->assertOk()
        ->assertSeeText('The desk isn’t open yet')
        ->assertDontSeeText('Open the headset desk');
});

test('people who can see the figures don’t get the welcome', function () {
    $this->actingAs(User::factory()->withPermissions(AdminPermission::ViewDashboard)->create())->get('/admin/dashboard')
        ->assertOk()
        ->assertSeeText('Period')
        ->assertDontSeeText('Welcome,');
});

test('a super admin can open every part of the admin', function () {
    $this->actingAs(User::factory()->superAdmin()->create());

    foreach (['/admin/dashboard', '/admin/orders', '/admin/headset-desk', '/admin/users', '/admin/roles', '/log-viewer'] as $url) {
        $this->get($url)->assertOk();
    }
});

test('everything under System opens for super admins and developers, not admins', function (string $url) {
    $this->actingAs(User::factory()->superAdmin()->create())->get($url)->assertOk();
    $this->actingAs(User::factory()->withRole(StaffRole::Developer)->create())->get($url)->assertOk();
    $this->actingAs(User::factory()->withRole(StaffRole::Admin)->create())->get($url)->assertForbidden();
})->with([
    'webhooks' => '/admin/webhook-calls',
    'email tool' => '/admin/email-tool-sends',
    'logs' => '/log-viewer',
]);

test('a developer’s menu shows only what’s under System', function () {
    $developer = User::factory()->withRole(StaffRole::Developer)->create();

    $this->actingAs($developer)->get('/admin/webhook-calls')
        ->assertOk()
        ->assertSeeText('Webhooks')
        ->assertSeeText('Email tool')
        ->assertSeeText('Logs')
        ->assertDontSeeText('Orders');

    $this->actingAs($developer)->get('/admin/orders')->assertForbidden();
});

test('an admin’s menu shows every section except System', function () {
    $this->actingAs(User::factory()->withRole(StaffRole::Admin)->create())->get('/admin/orders')
        ->assertOk()
        ->assertSeeText('Ticket Types')
        ->assertSeeText('Birthdays')
        ->assertSeeText('People')
        ->assertDontSeeText('System')
        ->assertDontSeeText('Webhooks')
        ->assertDontSeeText('Email tool')
        ->assertDontSeeText('Logs');
});

test('someone with no role can’t get into the admin', function () {
    $this->actingAs(User::factory()->create())->get('/admin/orders')->assertForbidden();
});

test('the admin and its menu only show what someone’s roles allow', function () {
    $this->actingAs(User::factory()->withPermissions(AdminPermission::ManageOrders, AdminPermission::ManageBirthdays)->create())
        ->get('/admin/orders')
        ->assertOk()
        ->assertSeeText('Birthdays')
        ->assertDontSeeText('Headset desk')
        ->assertDontSeeText('Ticket types')
        ->assertDontSeeText('Logs');
});

test('a new role’s parts of the admin open as soon as it’s saved and given to someone', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $volunteer = User::factory()->deskStaff()->create();

    $this->actingAs($volunteer)->get('/admin/orders')->assertForbidden();

    $this->actingAs(User::factory()->superAdmin()->create());
    Livewire::test(ManageRoles::class)
        ->callAction('create', [
            'name' => 'Desk lead',
            'permissions' => Permission::query()
                ->whereIn('name', [AdminPermission::UseHeadsetDesk->value, AdminPermission::ManageOrders->value])
                ->pluck('id')
                ->all(),
        ])
        ->assertHasNoFormErrors();

    $volunteer->syncRoles(['Desk lead']);

    $this->actingAs($volunteer->fresh())->get('/admin/orders')->assertOk();
});

test('changing a role’s parts of the admin takes effect straight away', function () {
    app(SiteSettings::class)->set(SiteSettings::HeadsetDeskOpen, true);
    $volunteer = User::factory()->deskStaff()->create();
    $deskRole = Role::findByName(StaffRole::HeadsetDesk->value);

    $this->actingAs(User::factory()->superAdmin()->create());
    Livewire::test(ManageRoles::class)
        ->callAction(TestAction::make('edit')->table($deskRole), [
            'name' => $deskRole->name,
            'permissions' => Permission::query()->where('name', AdminPermission::ManageOrders->value)->pluck('id')->all(),
        ])
        ->assertHasNoFormErrors();

    $this->actingAs($volunteer->fresh())->get('/admin/orders')->assertOk();
    $this->actingAs($volunteer->fresh())->get('/admin/headset-desk')->assertForbidden();
});

test('the super admin role can’t be changed or removed, and a role someone still has can’t be removed', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    User::factory()->deskStaff()->create();

    $this->actingAs($superAdmin);

    Livewire::test(ManageRoles::class)
        ->assertActionHidden(TestAction::make('edit')->table(Role::findByName(StaffRole::SuperAdmin->value)))
        ->assertActionHidden(TestAction::make('delete')->table(Role::findByName(StaffRole::SuperAdmin->value)))
        ->assertActionHidden(TestAction::make('delete')->table(Role::findByName(StaffRole::HeadsetDesk->value)))
        ->assertActionVisible(TestAction::make('delete')->table(Role::findByName(StaffRole::Admin->value)));
});

test('only a super admin can make someone a super admin or change a super admin', function () {
    $peopleManager = User::factory()->withPermissions(AdminPermission::ManagePeople)->create();
    $superAdmin = User::factory()->superAdmin()->create();
    $superAdminRole = Role::findByName(StaffRole::SuperAdmin->value);

    $this->actingAs($peopleManager);

    Livewire::test(ManageUsers::class)
        ->callAction('create', ['name' => 'Kemi', 'email' => 'kemi@example.com', 'roles' => [$superAdminRole->id], 'password' => 'a-long-password-1'])
        ->assertHasFormErrors(['roles']);

    Livewire::test(ManageUsers::class)
        ->assertActionHidden(TestAction::make('edit')->table($superAdmin))
        ->assertActionHidden(TestAction::make('delete')->table($superAdmin));

    expect(User::query()->where('email', 'kemi@example.com')->exists())->toBeFalse();
});

test('organisers can add someone who only works the headset desk', function () {
    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(ManageUsers::class)
        ->callAction('create', [
            'name' => 'Kemi',
            'email' => 'kemi@example.com',
            'roles' => [Role::findByName(StaffRole::HeadsetDesk->value)->id],
            'password' => 'a-long-password-1',
        ])
        ->assertHasNoFormErrors();

    $kemi = User::query()->where('email', 'kemi@example.com')->firstOrFail();

    expect($kemi->can(AdminPermission::UseHeadsetDesk->value))->toBeTrue()
        ->and($kemi->can(AdminPermission::ManageOrders->value))->toBeFalse();
});

test('nobody can change their own roles or remove themselves', function () {
    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($superAdmin);

    Livewire::test(ManageUsers::class)
        ->assertActionHidden(TestAction::make('delete')->table($superAdmin))
        ->mountAction(TestAction::make('edit')->table($superAdmin))
        ->assertFormFieldDisabled('roles');
});
