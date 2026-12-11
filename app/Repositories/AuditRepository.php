<?php
declare(strict_types=1);
namespace App\Repositories;
use PDO;
final class AuditRepository
{
    public function __construct(private readonly PDO $pdo) {}
    public function compter(array $filtres): int { [$where,$params]=$this->where($filtres); $q=$this->pdo->prepare("SELECT COUNT(*) FROM journaux_audit a LEFT JOIN utilisateurs u ON u.id=a.utilisateur_id {$where}"); $q->execute($params); return (int)$q->fetchColumn(); }
    /** Colonnes autorisées pour le tri (liste blanche). */
    private const COLONNES_TRI = [
        'date_creation' => 'a.date_creation',
        'utilisateur' => 'u.nom',
        'action' => 'a.action',
        'type_entite' => 'a.type_entite',
    ];
    public function lister(array $filtres,int $limit,int $offset,string $tri='date_creation',string $direction='DESC'): array { [$where,$params]=$this->where($filtres); $colonne=self::COLONNES_TRI[$tri]??self::COLONNES_TRI['date_creation']; $sens=strtoupper($direction)==='DESC'?'DESC':'ASC'; $q=$this->pdo->prepare("SELECT a.*, u.nom AS utilisateur_nom, u.email AS utilisateur_email FROM journaux_audit a LEFT JOIN utilisateurs u ON u.id=a.utilisateur_id {$where} ORDER BY {$colonne} {$sens}, a.id DESC LIMIT :limit OFFSET :offset"); foreach($params as $k=>$v)$q->bindValue(':'.$k,$v); $q->bindValue(':limit',$limit,PDO::PARAM_INT);$q->bindValue(':offset',$offset,PDO::PARAM_INT);$q->execute(); return $q->fetchAll(); }
    private function where(array $f): array { $w=[];$p=[]; if(($f['action']??'')!==''){ $w[]='a.action LIKE :action';$p['action']='%'.$f['action'].'%'; } if(($f['type']??'')!==''){ $w[]='a.type_entite=:type';$p['type']=$f['type']; } if(($f['q']??'')!==''){ $w[]='(u.nom LIKE :q OR u.email LIKE :q)';$p['q']='%'.$f['q'].'%'; } return [$w?'WHERE '.implode(' AND ',$w):'',$p]; }
}
