<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AuditLogModel;
use App\Utils\Paginator;
use flight\Engine;
use flight\Session;

class AuditLogController
{
    public function __construct(private Engine $app, private AuditLogModel $audit, private Session $session) {}
    public function index(): void
    {
        $q = $this->app->request()->query;
        $filters = ['action' => (string) ($q->action ?? ''), 'user_id' => (string) ($q->user_id ?? ''), 'date_from' => (string) ($q->date_from ?? ''), 'date_to' => (string) ($q->date_to ?? '')];
        $page = max(1, (int) ($q->page ?? 1));
        $pagination = new Paginator($this->audit->count($filters), $page, 20);
        $this->app->render('backoffice/audit_log', ['user' => $this->session->get('user'), 'active_nav' => 'journal', 'entries' => $this->audit->search($filters, $pagination->perPage(), $pagination->offset()), 'pagination' => $pagination, 'filtres' => $filters, 'actions' => AuditLogModel::ACTIONS]);
    }
}
