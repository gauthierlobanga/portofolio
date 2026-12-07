<?php

use App\Enums\NavigationGroup;
use App\Filament\Resources\Permissions\PermissionResource;
use App\Filament\Resources\Roles\RoleResource;
use Filament\Facades\Filament;

it('places roles and permissions in the same security navigation group', function (): void {
    Filament::setCurrentPanel('admin');

    expect(RoleResource::getNavigationGroup())
        ->toBe(NavigationGroup::Security)
        ->and(PermissionResource::getNavigationGroup())
        ->toBe(NavigationGroup::Security);
});
