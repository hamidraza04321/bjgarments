<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Default staff roles and the first super admin.
 *
 * Safe to run again: it only adds what is missing and never removes
 * permissions someone changed in the admin panel. Run it again after
 * adding a new admin screen so that screen gets its permissions.
 */
class RolesAndAdminSeeder extends Seeder
{
    /**
     * Permission names look like "Action:Model", for example "Update:Product".
     * Each role gets every action on the models listed for it.
     */
    private const ROLE_MODELS = [
        // Runs the shop day to day, but cannot manage staff or roles.
        'manager' => [
            'Product', 'Category', 'Collection', 'Size', 'Color',
            'Order', 'Customer', 'Coupon', 'Banner', 'Review', 'Page',
            'StoreSettings',
        ],
        // Handles incoming orders only.
        'order_staff' => ['Order', 'Customer'],
    ];

    /** Models a role may look at but not change. */
    private const ROLE_READ_ONLY_MODELS = [
        // Order staff need to look up products and stock while confirming orders.
        'order_staff' => ['Product'],
    ];

    private const READ_ACTIONS = ['ViewAny', 'View'];

    /** Actions no default role gets: permanent deletes stay with the super admin. */
    private const BLOCKED_ACTIONS = ['ForceDelete', 'ForceDeleteAny'];

    public function run(): void
    {
        // Make sure every admin screen has its permissions (a fresh database has none).
        Artisan::call('shield:generate', [
            '--all' => true,
            '--panel' => 'admin',
            '--option' => 'permissions',
            '--no-interaction' => true,
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::findOrCreate(User::SUPER_ADMIN, 'web');

        $allPermissions = Permission::query()->where('guard_name', 'web')->get();

        foreach (self::ROLE_MODELS as $roleName => $models) {
            $role = Role::findOrCreate($roleName, 'web');
            $readOnly = self::ROLE_READ_ONLY_MODELS[$roleName] ?? [];

            $permissions = $allPermissions->filter(function (Permission $permission) use ($models, $readOnly): bool {
                [$action, $model] = array_pad(explode(':', $permission->name, 2), 2, null);

                if (in_array($model, $readOnly, true)) {
                    return in_array($action, self::READ_ACTIONS, true);
                }

                return in_array($model, $models, true)
                    && ! in_array($action, self::BLOCKED_ACTIONS, true);
            });

            $role->givePermissionTo($permissions);
        }

        $this->createSuperAdmin();
    }

    private function createSuperAdmin(): void
    {
        $email = config('app.admin.email');

        if (blank($email)) {
            $this->command?->warn('ADMIN_EMAIL is not set in .env, so no super admin was created.');

            return;
        }

        $password = config('app.admin.password') ?: Str::password(16, symbols: false);

        $admin = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => config('app.admin.name'),
                'password' => $password,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        $admin->assignRole(User::SUPER_ADMIN);

        if ($admin->wasRecentlyCreated && blank(config('app.admin.password'))) {
            $this->command?->info("Super admin password: {$password}");
        }
    }
}
