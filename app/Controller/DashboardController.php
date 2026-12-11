<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\OrderModel;
use App\Utils\ListParams;
use flight\Engine;

class DashboardController
{
    /** @var Engine<object> */
    private $app;

    private OrderModel $orders;

    /**
     * @param Engine<object> $app
     */
    public function __construct(Engine $app, OrderModel $orders)
    {
        $this->app    = $app;
        $this->orders = $orders;
    }

    public function index(): void
    {
        $query = (array) $this->app->request()->query->getData();
        $today = date('Y-m-d');

        // 1. Période : deux dates valides l'emportent sur le raccourci
        $from = ListParams::date($query, 'from');
        $to   = ListParams::date($query, 'to');

        if ($from !== '' && $to !== '') {
            if ($from > $to) {
                [$from, $to] = [$to, $from];
            }
            $range = '';
        } else {
            $range = ListParams::oneOf($query, 'range', ['7d', '30d', 'month', '12m']) ?: '30d';
            $to    = $today;
            $from  = match ($range) {
                '7d'    => date('Y-m-d', strtotime('-6 days')),
                'month' => date('Y-m-01'),
                '12m'   => date('Y-m-01', strtotime('first day of -11 months')),
                default => date('Y-m-d', strtotime('-29 days')),
            };
        }

        // 2. Unité du graphique
        $days = (new \DateTime($from))->diff(new \DateTime($to))->days + 1;
        $unit = $days > 62 ? 'month' : 'day';

        // 3. Chiffres
        $base = ['q' => '', 'from' => $from, 'to' => $to];

        $this->app->render('dashboard/index', [
            'from'    => $from,
            'to'      => $to,
            'range'   => $range,
            'unit'    => $unit,
            'today' => $this->orders->totals([
                'q' => '', 'status' => '', 'from' => $today, 'to' => $today,
                'exclude_cancelled' => true,
            ]),
            'revenue' => $this->orders->totals($base + ['status' => 'paid']),
            'pending' => $this->orders->totals($base + ['status' => 'done']),
            'drafts'  => $this->orders->totals($base + ['status' => 'open']),
            'points'  => $this->orders->revenueByPeriod($from, $to, $unit),
            'categories' => $this->orders->revenueByCategory($from, $to),
        ]);
    }
}