<?php

namespace App\Actions\Admin;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Support\Carbon;

class BuildDashboard
{
    private const CHART_DAYS = 14;

    /**
     * @return array<string, mixed>
     */
    public function handle(): array
    {
        $today = Carbon::today();
        $monthAgo = $today->copy()->subDays(29);

        $revenue30 = (int) Order::query()->paid()->paidBetween($monthAgo, now())->sum('total');
        $revenuePrevious30 = (int) Order::query()->paid()->paidBetween($monthAgo->copy()->subDays(30), $monthAgo)->sum('total');

        $completed = Order::query()->withStatus(OrderStatus::Completed->value)->createdSince($monthAgo)->count();
        $failed = Order::query()->withStatus(OrderStatus::Failed->value)->createdSince($monthAgo)->count();

        return [
            'stats' => [
                'revenue_today' => (int) Order::query()->paid()->paidBetween($today, now())->sum('total'),
                'orders_today' => Order::query()->createdSince($today)->count(),
                'revenue_30' => $revenue30,
                'revenue_trend' => $revenuePrevious30 > 0 ? round(($revenue30 - $revenuePrevious30) / $revenuePrevious30 * 100, 1) : null,
                'awaiting_payment' => Order::query()->withStatus(OrderStatus::Pending->value)->count(),
                'needs_attention' => Order::query()->needsAttention()->count(),
                'success_rate' => $completed + $failed > 0 ? round($completed / ($completed + $failed) * 100, 1) : null,
            ],
            'chart' => $this->chart($today),
            'topProducts' => Order::query()->paid()->paidBetween($monthAgo, now())->topProducts(5)->get(),
            'recentOrders' => Order::query()->latest('id')->limit(8)->get(['id', 'invoice', 'product_name', 'denomination_name', 'total', 'status', 'created_at']),
        ];
    }

    /**
     * Revenue per day, with empty days filled in so the chart has no gaps.
     *
     * @return list<array{date: string, revenue: int, orders: int}>
     */
    private function chart(Carbon $today): array
    {
        $from = $today->copy()->subDays(self::CHART_DAYS - 1);
        $rows = Order::query()->paid()->paidBetween($from, now())->dailyRevenue()->get()->keyBy('day');

        return collect(range(0, self::CHART_DAYS - 1))
            ->map(function (int $offset) use ($from, $rows) {
                $day = $from->copy()->addDays($offset)->toDateString();

                return [
                    'date' => $day,
                    'revenue' => (int) ($rows[$day]->revenue ?? 0),
                    'orders' => (int) ($rows[$day]->orders ?? 0),
                ];
            })
            ->all();
    }
}
