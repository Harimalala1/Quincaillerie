<?php
declare(strict_types=1);
namespace App\Repositories;
use PDO;
final class AuditRepository
{
    public function __construct(private readonly PDO $pdo) {}
    public function compter(array $filtres): int { [$where,$params]=$this->where($filtres); $q=$this->pdo->prepare("SELECT COUNT(*) FROM journaux_audit a LEFT JOIN utilisateurs u ON u.id=a.utilisateur_id {$where}"); $q->execute($params); return (int)$q->fetchColumn(); }
    public function lister(array $filtres,int $limit,int $offset): array { [$where,$params]=$this->where($filtres); $q=$this->pdo->prepare("SELECT a.*, u.nom AS utilisateur_nom, u.email AS utilisateur_email FROM journaux_audit a LEFT JOIN utilisateurs u ON u.id=a.utilisateur_id {$where} ORDER BY a.date_creation DESC, a.id DESC LIMIT :limit OFFSET :offset"); foreach($params as $k=>$v)$q->bindValue(':'.$k,$v); $q->bindValue(':limit',$limit,PDO::PARAM_INT);$q->bindValue(':offset',$offset,PDO::PARAM_INT);$q->execute(); return $q->fetchAll(); }
    private function where(array $f): array { $w=[];$p=[]; if(($f['action']??'')!==''){ $w[]='a.action LIKE :action';$p['action']='%'.$f['action'].'%'; } if(($f['type']??'')!==''){ $w[]='a.type_entite=:type';$p['type']=$f['type']; } if(($f['q']??'')!==''){ $w[]='(u.nom LIKE :q OR u.email LIKE :q)';$p['q']='%'.$f['q'].'%'; } return [$w?'WHERE '.implode(' AND ',$w):'',$p]; }
}
