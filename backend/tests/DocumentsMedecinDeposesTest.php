<?php

namespace App\Tests;

use App\Entity\AvisEse;
use App\Entity\Fichier;
use App\Entity\TypeDemande;
use App\Entity\Utilisateur;
use App\Message\DocumentsMedecinDeposes;
use App\MessageHandler\DocumentsMedecinDeposesHandler;
use App\Repository\AvisEseRepository;
use App\Repository\ReponseRepository;
use App\Service\FileStorage\StorageProviderInterface;
use App\Service\MailService;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Mime\Email;
use ReflectionProperty;

final class DocumentsMedecinDeposesTest extends KernelTestCase
{
    public static function fichiersReception(): iterable
    {
        yield 'sans pièce jointe' => [[]];
        yield 'une pièce jointe' => [['avis.pdf']];
        yield 'plusieurs pièces jointes' => [['avis.pdf', 'document complémentaire.pdf']];
    }

    /** @param list<string> $noms */
    #[DataProvider('fichiersReception')]
    public function testReceptionEmailListsOnlyTheAttachedFiles(array $noms): void
    {
        self::bootKernel();
        $etudiant = (new Utilisateur())->setNom('Etudiant')->setPrenom('Test')->setEmail('etudiant@example.test');
        $typeDemande = (new TypeDemande())->setLibelle('Accompagnement');
        $pieces = array_map(static fn(string $nom) => [
            'name' => $nom, 'mime' => 'application/pdf', 'content' => 'test PDF',
        ], $noms);

        static::getContainer()->get(MailService::class)
            ->envoyerConfirmationDemandeReceptionnee($etudiant, $typeDemande, $pieces);

        self::assertEmailCount(1);
        $email = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $email);
        self::assertSame($noms, array_map(static fn($piece) => $piece->getFilename(), $email->getAttachments()));
        $html = $email->getHtmlBody();
        self::assertNotNull($html);
        if ($noms === []) {
            self::assertStringNotContainsString('Vous trouverez en pièce jointe', $html);
        } else {
            self::assertStringContainsString('Vous trouverez en pièce jointe', $html);

        }
        $fichiersAffiches = (new Crawler($html))->filter('li')->each(static fn(Crawler $li) => $li->text());
        self::assertSame($noms, $fichiersAffiches);
    }

    public function testTheStudentReceivesOnlyTheCurrentAttachment(): void
    {
        self::bootKernel();
        $etudiant = (new Utilisateur())->setNom('Etudiant')->setPrenom('Test')->setEmail('etudiant@example.test');
        $fichier = (new Fichier())->setNom('avis.pdf')->setTypeMime('application/pdf');
        (new ReflectionProperty(Fichier::class, 'id'))->setValue($fichier, 10);
        $avis = (new AvisEse())->setUtilisateur($etudiant)->setFichier($fichier);
        $repository = $this->createMock(AvisEseRepository::class);
        $repository->method('find')->with(20)->willReturn($avis);

        $storage = $this->createMock(StorageProviderInterface::class);
        $storage->expects(self::once())->method('get')->willReturn('test PDF');
        $mail = static::getContainer()->get(MailService::class);

        $handler = new DocumentsMedecinDeposesHandler(
            $repository, $this->createMock(ReponseRepository::class), $storage, $mail,
        );
        $handler(new DocumentsMedecinDeposes([9], avisId: 20));
        $handler(new DocumentsMedecinDeposes([10], avisId: 20));

        self::assertEmailCount(1);
        $email = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $email);
        self::assertSame(['etudiant@example.test'], array_map(static fn($adresse) => $adresse->getAddress(), $email->getTo()));
        self::assertSame([], $email->getCc());
        self::assertSame([], $email->getBcc());
        self::assertSame(['avis.pdf'], array_map(static fn($piece) => $piece->getFilename(), $email->getAttachments()));
    }
}
