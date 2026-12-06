<?php

namespace App\Filter;

use ApiPlatform\Doctrine\Orm\Filter\AbstractFilter;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\TypeInfo\TypeIdentifier;

final class MessageNonLuFilter extends AbstractFilter
{
    public function __construct(ManagerRegistry $managerRegistry, private readonly Security $security)
    {
        parent::__construct($managerRegistry);
    }

    protected function filterProperty(
        string $property,
        $value,
        QueryBuilder $queryBuilder,
        QueryNameGeneratorInterface $queryNameGenerator,
        string $resourceClass,
        ?Operation $operation = null,
        array $context = [],
    ): void {
        if ($property !== 'nonLu' || !in_array($value, [true, 'true', '1'], true)) {
            return;
        }

        $user = $this->security->getUser();
        $message = $queryBuilder->getRootAliases()[0];
        $receipt = $queryNameGenerator->generateJoinAlias('unreadReceipt');
        $recipient = $queryNameGenerator->generateParameterName('unreadRecipient');
        $queryBuilder->innerJoin("$message.destinataires", $receipt)
            ->andWhere("$receipt.destinataire = :$recipient AND $receipt.dateLecture IS NULL")
            ->setParameter($recipient, $user);
    }

    public function getDescription(string $resourceClass): array
    {
        return [
            'nonLu' => [
                'property' => 'nonLu',
                'type' => TypeIdentifier::BOOL->value,
                'required' => false,
                'description' => 'Messages non lus par le destinataire connecté.',
            ],
        ];
    }
}
