<?php

namespace App\Service;

use App\ApiResource\Demande;
use App\ApiResource\Utilisateur;
use App\Entity\Message;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;

final readonly class MessageReadService
{
    public function __construct(private Security $security, private EntityManagerInterface $em)
    {
    }

    public function mark(Message $message): bool
    {
        $user = $this->security->getUser();
        if ($user === null) {
            return false;
        }
        if ($message->getDemande() !== null
            && !$this->security->isGranted(Demande::VOIR_DEMANDE, new Demande($message->getDemande()))) {
            return false;
        }
        if (!$this->security->isGranted(Utilisateur::VOIR_UTILISATEUR, new Utilisateur($message->getBeneficiaire()))) {
            return false;
        }

        $permitted = false;
        $now = new DateTimeImmutable();
        foreach ($message->getDestinataires() as $receipt) {
            if (!$this->security->isGranted('ROLE_ADMIN')
                && $receipt->getDestinataire()?->getUid() !== $user->getUserIdentifier()) {
                continue;
            }
            $permitted = true;
            if ($receipt->getDateLecture() === null) {
                $receipt->setDateLecture($now);
            }
        }

        return $permitted;
    }

    public function flush(): void
    {
        $this->em->flush();
    }
}
