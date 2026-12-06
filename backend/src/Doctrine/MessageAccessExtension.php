<?php

namespace App\Doctrine;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Extension\QueryItemExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use App\Entity\Message;
use App\Entity\Utilisateur;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bundle\SecurityBundle\Security;

final readonly class MessageAccessExtension implements QueryCollectionExtensionInterface, QueryItemExtensionInterface
{
    public function __construct(private Security $security)
    {
    }

    public function applyToCollection(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator,
        string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        $this->restrict($queryBuilder, $queryNameGenerator, $resourceClass);
    }

    public function applyToItem(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator,
        string $resourceClass, array $identifiers, ?Operation $operation = null, array $context = []): void
    {
        $this->restrict($queryBuilder, $queryNameGenerator, $resourceClass);
    }

    private function restrict(QueryBuilder $qb, QueryNameGeneratorInterface $names, string $resourceClass): void
    {
        if (!in_array($resourceClass, [Message::class, \App\ApiResource\Message::class], true)
            || $this->security->isGranted(Utilisateur::ROLE_GESTIONNAIRE)) {
            return;
        }
        $user = $this->security->getUser();
        if (!$user instanceof Utilisateur || !$this->security->isGranted(Utilisateur::ROLE_MEDECIN)) {
            $qb->andWhere('1 = 0');
            return;
        }

        $message = $qb->getRootAliases()[0];
        $receipt = $names->generateJoinAlias('receipt');
        $actor = $names->generateParameterName('actor');
        $qb->leftJoin("$message.destinataires", $receipt, Join::WITH, "$receipt.destinataire = :$actor")
            ->andWhere("($message.expediteur = :$actor OR $receipt.id IS NOT NULL)")
            ->setParameter($actor, $user);
    }
}
