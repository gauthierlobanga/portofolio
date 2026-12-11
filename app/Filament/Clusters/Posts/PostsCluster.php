<?php

namespace App\Filament\Clusters\Posts;

use App\Enums\NavigationGroup;
use Filament\Clusters\Cluster;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class PostsCluster extends Cluster
{
    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Blog;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Top;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;
}
