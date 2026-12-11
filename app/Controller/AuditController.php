<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AuditLogModel;
use App\Utils\AuditLog;
use App\Utils\ListParams;
use flight\Engine;

class AuditController
{
    private $app;
    private AuditLogModel $log;

    public function __construct(Engine $app, AuditLogModel $log)
    {
        $this->app = $app;
        $this->log = $log;
    }

    public function index(): void
    {
        $query = (array) $this->app->request()->query->getData();

        $filters = [
            'action' => ListParams::oneOf($query, 'action', array_keys(AuditLog::ACTIONS)),
            'user'   => ListParams::id($query, 'user'),
            'from'   => ListParams::date($query, 'from'),
            'to'     => ListParams::date($query, 'to'),
        ];
        if ($filters['from'] !== '' && $filters['to'] !== '' && $filters['from'] > $filters['to']) {
            [$filters['from'], $filters['to']] = [$filters['to'], $filters['from']];
        }

        $this->app->render('admin/journal', [
            'result'  => $this->log->search($filters, ListParams::page($query)),
            'filters' => $filters,
            'actions' => AuditLog::ACTIONS,
            'users'   => $this->log->users(),
            'query'   => array_filter($filters, static fn ($v): bool => $v !== '' && $v !== 0),
        ]);
    }
}