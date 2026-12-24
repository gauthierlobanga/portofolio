<?php

namespace App\Filament\Resources\PaymentCoupons;

use App\Enums\NavigationGroup;
use App\Filament\Resources\PaymentCoupons\Pages\CreatePaymentCoupon;
use App\Filament\Resources\PaymentCoupons\Pages\EditPaymentCoupon;
use App\Filament\Resources\PaymentCoupons\Pages\ListPaymentCoupons;
use App\Filament\Resources\PaymentCoupons\Schemas\PaymentCouponForm;
use App\Filament\Resources\PaymentCoupons\Tables\PaymentCouponsTable;
use App\Models\PaymentCoupon;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PaymentCouponResource extends Resource
{
    protected static ?string $navigationLabel = 'Coupons et réductions';

    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Shop;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'coupon';

    protected static ?string $pluralModelLabel = 'coupons';

    protected static ?string $model = PaymentCoupon::class;

    protected static ?string $recordTitleAttribute = 'code';

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return static::getModel()::count() > 10 ? 'success' : 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return PaymentCouponForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PaymentCouponsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPaymentCoupons::route('/'),
            'create' => CreatePaymentCoupon::route('/create'),
            'edit' => EditPaymentCoupon::route('/{record}/edit'),
        ];
    }
}
