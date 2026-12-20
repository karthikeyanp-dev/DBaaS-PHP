<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Enquiries\EnquiryResource;
use App\Forms\Deliveries;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

/**
 * On the dashboard, for admins: how many emails of the forms were given up on after a day of tries. The enquiries
 * themselves are safe under Enquiries.
 */
class FailedEmails extends StatsOverviewWidget
{
    protected static ?int $sort = 10;

    public static function canView(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->isAdmin() && ! $user->isSwitchedOff();
    }

    protected function getStats(): array
    {
        $failed = Deliveries::failedCount();

        return [
            Stat::make('Emails not sent', (string) $failed)
                ->description($failed === 0 ? 'Every email of the forms went out.' : 'The enquiries are kept under Enquiries.')
                ->color($failed === 0 ? 'success' : 'danger')
                ->url($failed === 0 ? null : EnquiryResource::getUrl()),
        ];
    }
}
