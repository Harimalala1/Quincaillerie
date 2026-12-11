<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\Controller; use App\Core\Paginator; use App\Services\AuditJournalService;
final class AuditController extends Controller
{
    public function __construct(private readonly AuditJournalService $service) {}

    public function index(): void
    {
        $f = [
            'q' => trim((string) $this->query('q', '')),
            'action' => trim((string) $this->query('action', '')),
            'type' => (string) $this->query('type', ''),
        ];

        $tri = (string) $this->query('tri', 'date_creation');
        $direction = strtoupper((string) $this->query('direction', 'DESC')) === 'ASC' ? 'ASC' : 'DESC';

        $p = Paginator::fromRequest($this->service->compter($f), 20);

        $this->render('audit/index', [
            'title' => 'Journal d’audit',
            'filtres' => $f,
            'tri' => $tri,
            'direction' => $direction,
            'paginator' => $p,
            'journaux' => $this->service->lister($f, $p->parPage(), $p->offset(), $tri, $direction),
        ]);
    }
}
