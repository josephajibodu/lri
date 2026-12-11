<?php

namespace App\Reports;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\TicketType;
use App\Support\Money;

/**
 * How one ticket type has sold: how many tickets went at each price people actually paid, and what each coupon did.
 *
 * Only paid orders count, so refunded, disputed and test payments are left out. A coupon can cover only some of an
 * order's tickets, so each order is split into its discounted tickets and its full-price ones. The discount is shared
 * evenly between the tickets it covered, and the price shown for them is rounded to the nearest naira.
 */
final class TicketTypeSales
{
    /**
     * @return array{
     *     tickets_sold: int,
     *     paid_orders: int,
     *     revenue: Money,
     *     full_price_value: Money,
     *     discounts: Money,
     *     discounted_tickets: int,
     *     prices: list<array{price: Money, tickets: int, orders: int, revenue: Money, coupons: string}>,
     *     coupons: list<array{code: string, terms: string, orders: int, discounted_tickets: int, discount: Money, revenue: Money}>,
     * }
     */
    public static function for(TicketType $ticketType): array
    {
        $currency = $ticketType->currency;

        $orders = $ticketType->orders()
            ->where('status', OrderStatus::Paid)
            ->with('coupon')
            ->get();

        $prices = [];
        $coupons = [];

        $orders->each(function (Order $order) use (&$prices, &$coupons): void {
            $discountedTickets = self::discountedTicketsIn($order);
            $fullPriceTickets = $order->quantity - $discountedTickets;

            if ($fullPriceTickets > 0) {
                self::addToPrice($prices, $order->unit_price, $fullPriceTickets, $order->unit_price * $fullPriceTickets, $order, null);
            }

            if ($discountedTickets > 0) {
                $paidForDiscounted = $order->unit_price * $discountedTickets - $order->discount_amount;
                $pricePerTicket = (int) round($paidForDiscounted / $discountedTickets / 100) * 100;

                self::addToPrice($prices, $pricePerTicket, $discountedTickets, $paidForDiscounted, $order, $order->coupon?->code);
            }

            if ($order->coupon_id !== null) {
                $key = $order->coupon_id;
                $coupons[$key] ??= [
                    'code' => $order->coupon?->code ?? 'Deleted coupon',
                    'terms' => $order->coupon?->describe() ?? '–',
                    'orders' => 0,
                    'discounted_tickets' => 0,
                    'discount' => 0,
                    'revenue' => 0,
                ];
                $coupons[$key]['orders']++;
                $coupons[$key]['discounted_tickets'] += $discountedTickets;
                $coupons[$key]['discount'] += $order->discount_amount;
                $coupons[$key]['revenue'] += $order->amount;
            }
        });

        krsort($prices);

        return [
            'tickets_sold' => (int) $orders->sum('quantity'),
            'paid_orders' => $orders->count(),
            'revenue' => Money::of((int) $orders->sum('amount'), $currency),
            'full_price_value' => Money::of((int) $orders->sum(fn (Order $order): int => $order->unit_price * $order->quantity), $currency),
            'discounts' => Money::of((int) $orders->sum('discount_amount'), $currency),
            'discounted_tickets' => (int) $orders->sum(fn (Order $order): int => self::discountedTicketsIn($order)),
            'prices' => array_values(array_map(fn (array $row): array => [
                'price' => Money::of($row['price'], $currency),
                'tickets' => $row['tickets'],
                'orders' => count($row['orders']),
                'revenue' => Money::of($row['revenue'], $currency),
                'coupons' => implode(', ', array_keys($row['coupons'])),
            ], $prices)),
            'coupons' => collect($coupons)
                ->sortByDesc('discounted_tickets')
                ->map(fn (array $row): array => [
                    ...$row,
                    'discount' => Money::of($row['discount'], $currency),
                    'revenue' => Money::of($row['revenue'], $currency),
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * How many of an order's tickets its coupon took money off. A coupon with a ticket limit covers only that many.
     */
    private static function discountedTicketsIn(Order $order): int
    {
        if ($order->discount_amount <= 0) {
            return 0;
        }

        return min($order->quantity, $order->coupon?->max_tickets_per_order ?? $order->quantity);
    }

    /**
     * @param  array<int, array{price: int, tickets: int, orders: array<int, true>, revenue: int, coupons: array<string, true>}>  $prices
     */
    private static function addToPrice(array &$prices, int $price, int $tickets, int $revenue, Order $order, ?string $couponCode): void
    {
        $prices[$price] ??= ['price' => $price, 'tickets' => 0, 'orders' => [], 'revenue' => 0, 'coupons' => []];
        $prices[$price]['tickets'] += $tickets;
        $prices[$price]['orders'][$order->id] = true;
        $prices[$price]['revenue'] += $revenue;

        $prices[$price]['coupons'][$couponCode ?? 'Full price'] = true;
    }
}
