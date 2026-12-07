<?php

namespace App\Filament\Widgets\Concerns;

use App\Enums\AdminPermission;
use App\Payments\Data\AccountBalance;
use App\Payments\Data\Payout;
use App\Payments\Exceptions\PaymentProviderException;
use App\Reports\BalanceCheck;

/**
 * Ask Bachs for its balance and withdrawals, for the people allowed to see them. When Bachs can't be reached the
 * widget still shows what the site knows, and says so instead of failing.
 */
trait ReadsProviderBalance
{
    /**
     * What Bachs said during this request, so one page load asks (and logs a failure) only once.
     *
     * @var array{balance: AccountBalance, payouts: list<Payout>, fetched_at: int}|false|null
     */
    protected array|false|null $providerMoney = null;

    public static function canView(): bool
    {
        return auth()->user()?->can(AdminPermission::ViewBalance->value) ?? false;
    }

    /**
     * What Bachs said, or null when it couldn't be asked.
     *
     * @return array{balance: AccountBalance, payouts: list<Payout>, fetched_at: int}|null
     */
    protected function providerMoney(): ?array
    {
        if ($this->providerMoney === null) {
            try {
                $this->providerMoney = BalanceCheck::fromProvider();
            } catch (PaymentProviderException $exception) {
                report($exception);

                $this->providerMoney = false;
            }
        }

        return $this->providerMoney ?: null;
    }

    /**
     * Ask Bachs again rather than use what it said a moment ago.
     */
    protected function forgetProviderMoney(): void
    {
        BalanceCheck::refresh();

        $this->providerMoney = null;
    }
}
