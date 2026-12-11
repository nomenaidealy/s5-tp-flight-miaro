<?php

declare(strict_types=1);

namespace App\Utils;

use App\Model\AuditLogModel;

final class AuditLog
{
    public const ACTIONS = [
        'login.success'   => 'Connexion',
        'login.failed'    => 'Connexion échouée',
        'customer.delete' => 'Propriétaire supprimé',
        'product.delete'  => 'Produit supprimé',
        'trash.purge'     => 'Suppression définitive',
        'trash.restore'   => 'Restauration',
        'user.access'     => 'Droits modifiés',
        'order.cancel'    => 'Passage annulé',
        'password.reset'  => 'Mot de passe réinitialisé',
        'password.change' => 'Mot de passe changé',
        'email.verify'    => 'Adresse vérifiée',
    ];

    private AuditLogModel $log;
    private Auth $auth;

    public function __construct(AuditLogModel $log, Auth $auth)
    {
        $this->log  = $log;
        $this->auth = $auth;
    }

    public function record(
        string $action,
        ?string $targetType = null,
        ?int $targetId = null,
        ?string $details = null,
        ?int $userId = null
    ): void {
        $userId ??= isset($this->auth->user()['id']) ? (int) $this->auth->user()['id'] : null;
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;

        $this->log->insert(
            $userId,
            $action,
            $targetType,
            $targetId,
            $details === null ? null : mb_substr($details, 0, 255),
            is_string($ip) ? $ip : null
        );
    }
}
