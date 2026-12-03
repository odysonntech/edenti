<?php

namespace App\Providers;

use App\Models\BugReport;
use App\Models\CopyrightClaim;
use App\Models\PlatformSetting;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\VerificationRequest;
use App\Models\WithdrawalRequest;
use App\Services\ApinatorService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::defaultView('vendor.pagination.edenti');
        Paginator::defaultSimpleView('vendor.pagination.simple-edenti');

        View::composer('layouts.admin', function ($view): void {
            $pendingWithdrawals = Schema::hasTable('withdrawal_requests')
                ? WithdrawalRequest::where('status', WithdrawalRequest::STATUS_PENDING)->count()
                : 0;

            $view->with('adminSidebarStats', [
                'platform_fees' => (float) Purchase::sum('platform_fee'),
                'commission_percent' => PlatformSetting::formattedCommissionPercent(),
                'min_withdrawal_amount' => PlatformSetting::minWithdrawalAmount(),
                'pending_withdrawals' => $pendingWithdrawals,
                'blocked_products' => Product::where('status', 'blocked')->count(),
                // 'pending_claims' => CopyrightClaim::where('status', 'pending')->count(),
                'open_bugs' => BugReport::where('status', 'open')->count(),
                'pending_verifications' => VerificationRequest::where('status', 'pending')->count(),
                'realtime_enabled' => PlatformSetting::realtimeEnabled(),
                'apinator_configured' => ApinatorService::isConfigured(),
                'online_users' => PlatformSetting::realtimeEnabled() ? ApinatorService::onlineUsersCount() : 0,
            ]);
        });
    }
}
