<?php

namespace App\Filament\Resources\PaymentCoupons;

use App\Enums\NavigationGroup;
use App\Filament\Resources\PaymentCoupons\Pages\CreatePaymentCoupon;
use App\Filament\Resources\PaymentCoupons\Pages\EditPaymentCoupon;
use App\Filament\Resources\PaymentCoupons\Pages\ListPaymentCoupons;
use App\Filament\Resources\PaymentCoupons\Schemas\PaymentCouponForm;
use App\Filament\Resources\PaymentCoupons\Tables\PaymentCouponsTable;
use App\Models\PaymentCoupon;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class PaymentCouponResource extends Resource
{
    protected static ?string $model = PaymentCoupon::class;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Shop;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static ?string $modelLabel = 'Coupon promo';

    protected static ?string $pluralModelLabel = 'Coupons & Réductions';

    protected static ?string $recordTitleAttribute = 'code';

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
