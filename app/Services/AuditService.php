<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use Throwable;

final class AuditService
{
    /**
     * @param array<string, mixed> $details
     */
    public static function log(
        string $action,
        string $typeEntite,
        ?int $entiteId = null,
        array $details = []
    ): void {
        try {
            $requete = Database::connection()->prepare("
                INSERT INTO journaux_audit (
                    utilisateur_id, action, type_entite, entite_id, details
                ) VALUES (
                    :utilisateur_id, :action, :type_entite, :entite_id, :details
                )
            ");

            $requete->execute([
                'utilisateur_id' => Auth::id(),
                'action' => $action,
                'type_entite' => $typeEntite,
                'entite_id' => $entiteId,
                'details' => $details === []
                    ? null
                    : json_encode($details, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            ]);
        } catch (Throwable $exception) {
            error_log('Audit indisponible : ' . $exception->getMessage());
        }
    }
}