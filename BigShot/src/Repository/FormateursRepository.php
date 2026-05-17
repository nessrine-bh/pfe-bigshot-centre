<?php

namespace App\Repository;

use App\Entity\Formateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class FormateursRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Formateur::class);
    }

    public function countTotal(): int
    {
        return $this->count([]);
    }

    public function save(Formateur $formateur, bool $flush = false): void
    {
        $this->getEntityManager()->persist($formateur);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Formateur $formateur, bool $flush = false): void
    {
        $this->getEntityManager()->remove($formateur);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}