<?php

namespace app\services;

use app\models\DashboardModel;
use DateTimeImmutable;

class DashboardService
{
    private DashboardModel $dashboard;

    public function __construct(DashboardModel $dashboard)
    {
        $this->dashboard = $dashboard;
    }

    public function get(array $query): array
    {
        $today = new DateTimeImmutable('today');
        $from = $this->parseDate($query['date_from'] ?? null) ?? $today->modify('first day of this month');
        $to = $this->parseDate($query['date_to'] ?? null) ?? $today;
        if ($from > $to) {
            $from = $today->modify('first day of this month');
            $to = $today;
        }

        $fromValue = $from->format('Y-m-d');
        $toValue = $to->format('Y-m-d');
        $metrics = $this->dashboard->periodMetrics($fromValue, $toValue);
        $chart = $this->dashboard->dailyRevenue($fromValue, $toValue);
        $maxRevenue = 0.0;
        foreach ($chart as $row) {
            $maxRevenue = max($maxRevenue, (float) $row['revenue']);
        }

        return [
            'today' => $today->format('Y-m-d'),
            'dateFrom' => $fromValue,
            'dateTo' => $toValue,
            'todayOrders' => $this->dashboard->ordersToday($today->format('Y-m-d')),
            'revenue' => $metrics['revenue'],
            'pendingOrders' => $metrics['pending_orders'],
            'processedOrders' => $metrics['processed_orders'],
            'cancelledOrders' => $metrics['cancelled_orders'],
            'averageOrder' => $metrics['average_order'],
            'chart' => $chart,
            'chartMax' => $maxRevenue,
            'topBooks' => $this->dashboard->topBooks($fromValue, $toValue, 5),
            'lowStockBooks' => $this->dashboard->lowStockBooks(5, 8),
            'lowStockCount' => $this->dashboard->lowStockCount(5),
            'overdueOrdersCount' => $this->dashboard->overdueOrdersCount(7),
            'recentPending' => $this->dashboard->recentPendingOrders(5),
            'counts' => $this->dashboard->entityCounts(),
        ];
    }

    private function parseDate($value): ?DateTimeImmutable
    {
        if (!is_string($value) || $value === '') {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $date : null;
    }
}
