<?php

use App\Models\FormationRegistration;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $learnerPermission = Permission::findOrCreate('view_learner_dashboard', 'web');
        $trainerPermission = Permission::findOrCreate('view_trainer_dashboard', 'web');
        $learnerRole = Role::findOrCreate('apprenant', 'web');
        $trainerRole = Role::findOrCreate('formateur', 'web');

        $learnerRole->givePermissionTo($learnerPermission);
        $trainerRole->givePermissionTo($trainerPermission);

        Role::query()->whereIn('name', ['trainer', 'formateur'])->where('guard_name', 'web')->get()
            ->each(fn (Role $role) => $role->givePermissionTo($trainerPermission));

        FormationRegistration::query()
            ->where(function ($query): void {
                $query->where('status', FormationRegistration::STATUS_APPROVED)
                    ->orWhere('payment_status', FormationRegistration::PAYMENT_PAID);
            })
            ->with('user')
            ->chunkById(100, function ($registrations) use ($learnerRole): void {
                foreach ($registrations as $registration) {
                    if ($registration->user && ! $registration->user->hasRole($learnerRole)) {
                        $registration->user->assignRole($learnerRole);
                    }
                }
            });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $learnerPermission = Permission::findByName('view_learner_dashboard', 'web');
        $trainerPermission = Permission::findByName('view_trainer_dashboard', 'web');

        Role::query()->where('guard_name', 'web')->get()->each(function (Role $role) use ($learnerPermission, $trainerPermission): void {
            $role->revokePermissionTo($learnerPermission);
            $role->revokePermissionTo($trainerPermission);
        });

        $learnerPermission->delete();
        $trainerPermission->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
