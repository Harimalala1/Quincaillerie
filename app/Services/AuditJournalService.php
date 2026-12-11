<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\AuditRepository;
final class AuditJournalService { public function __construct(private readonly AuditRepository $repository) {} public function compter(array $f): int{return $this->repository->compter($f);} public function lister(array $f,int $l,int $o,string $tri='date_creation',string $direction='DESC'): array{return $this->repository->lister($f,$l,$o,$tri,$direction);} }
