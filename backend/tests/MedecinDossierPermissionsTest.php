<?php

namespace App\Tests;

use ApiPlatform\Symfony\Bundle\Test\Client;
use App\Entity\Demande;
use App\Entity\Fichier;
use App\Entity\PieceJointeBeneficiaire;
use App\Entity\Question;
use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;

class MedecinDossierPermissionsTest extends ApiTestCaseCustom
{
    public function testMedecinCannotModifyBeneficiaryIdentityAccommodationsOrDocuments(): void
    {
        $this->runAsMedecin(function (Client $client): void {
            $beneficiaryUrl = '/utilisateurs/beneficiaire-decision';
            $documentsUrl = '/beneficiaires/beneficiaire-decision/pieces_jointes';

            $response = $client->request('GET', $beneficiaryUrl);
            self::assertResponseIsSuccessful();
            $profile = $response->toArray()['profils'][0];
            $client->request('GET', $profile);
            self::assertResponseIsSuccessful();
            $client->request('DELETE', $profile);
            self::assertResponseStatusCodeSame(403);
            $client->request('GET', '/typologies');
            self::assertResponseIsSuccessful();
            $client->request('PATCH', $beneficiaryUrl, [
                'headers' => ['Content-Type' => 'application/merge-patch+json'],
                'json' => ['emailPerso' => 'decision@example.test'],
            ]);
            self::assertResponseStatusCodeSame(403);

            $client->request('GET', $beneficiaryUrl . '/amenagements');
            self::assertResponseIsSuccessful();
            $client->request('POST', $beneficiaryUrl . '/amenagements', ['json' => []]);
            self::assertResponseStatusCodeSame(403);

            $client->request('GET', $documentsUrl);
            self::assertResponseIsSuccessful();
            $client->request('POST', $documentsUrl, ['json' => ['libelle' => 'Document de test']]);
            self::assertResponseStatusCodeSame(403);

            $client->request('GET', $beneficiaryUrl . '/entretiens');
            self::assertResponseStatusCodeSame(403);
        });
    }

    public function testMedecinCannotChangeAnotherUsersDemandeOrOrdinaryAnswer(): void
    {
        $this->runAsMedecin(function (Client $client, EntityManagerInterface $manager): void {
            $demande = $this->demande($manager);
            $question = $manager->getRepository(Question::class)->findOneBy([
                'libelle' => 'Comment avez-vous trouvé la question précédente?',
            ]);
            $url = '/demandes/' . $demande->getId();

            $response = $client->request('GET', $url);
            self::assertResponseIsSuccessful();
            $previous = $response->toArray();
            $client->request('GET', $url . '/modifications');
            self::assertResponseIsSuccessful();
            $client->request('GET', '/utilisateurs/demandeur3/demandes');
            self::assertResponseIsSuccessful();
            $client->request('PATCH', $url, [
                'headers' => ['Content-Type' => 'application/merge-patch+json'],
                'json' => ['commentaire' => 'Modification médecin'],
            ]);
            self::assertResponseStatusCodeSame(403);
            $client->request('PUT', sprintf('%s/questions/%d/reponse', $url, $question->getId()), [
                'json' => ['commentaire' => 'Réponse non autorisée'],
            ]);
            self::assertResponseStatusCodeSame(403);

            $response = $client->request('GET', $url);
            self::assertResponseIsSuccessful();
            $current = $response->toArray();
            self::assertSame($previous['etat'], $current['etat']);
            self::assertSame($previous['commentaire'] ?? null, $current['commentaire'] ?? null);
        });
    }

    public function testMedecinCanReadBeneficiaryDocumentWithoutDeletingIt(): void
    {
        $this->runAsMedecin(function (Client $client, EntityManagerInterface $manager): void {
            $beneficiary = $manager->getRepository(Utilisateur::class)
                ->findOneBy(['uid' => 'beneficiaire-decision']);
            $fichier = (new Fichier())->setNom('test.pdf')->setTypeMime('application/pdf')
                ->setProprietaire($beneficiary);
            $document = (new PieceJointeBeneficiaire())->setLibelle('Document de test')
                ->setBeneficiaire($beneficiary)->setUtilisateurCreation($beneficiary)
                ->setDateDepot(new \DateTimeImmutable('2025-09-01'))->setFichier($fichier);
            $manager->persist($document);
            $manager->flush();
            $documentId = $document->getId();
            $documentUrl = '/beneficiaires/beneficiaire-decision/pieces_jointes/' . $documentId;

            try {
                $client->request('GET', $documentUrl);
                self::assertResponseIsSuccessful();
                $client->request('GET', '/telechargements/' . $fichier->getId());
                self::assertResponseIsSuccessful();
                $client->request('DELETE', $documentUrl);
                self::assertResponseStatusCodeSame(403);
            } finally {
                $manager->clear();
                $document = $manager->find(PieceJointeBeneficiaire::class, $documentId);
                if ($document !== null) {
                    $manager->remove($document);
                    $manager->flush();
                }
            }
        });
    }

    public function testMedecinCanSearchStudentsAndReadDemandeurIdentity(): void
    {
        $this->runAsMedecin(function (Client $client): void {
            $demandeur = $client->request('GET', '/utilisateurs/demandeur3');
            self::assertResponseIsSuccessful();
            self::assertJsonContains(['uid' => 'demandeur3']);
            self::assertArrayHasKey('infosComplementaires', $demandeur->toArray());

            $demandeurs = $client->request('GET', '/roles/ROLE_DEMANDEUR/utilisateurs?recherche=demandeur3');
            self::assertResponseIsSuccessful();
            self::assertContains('demandeur3', array_column($demandeurs->toArray()['hydra:member'], 'uid'));

            $beneficiaires = $client->request('GET', '/beneficiaires?recherche=beneficiaire-decision');
            self::assertResponseIsSuccessful();
            self::assertContains(
                'beneficiaire-decision',
                array_column($beneficiaires->toArray()['hydra:member'], 'uid'),
            );

            $client->request('GET', '/intervenants?recherche=intervenant');
            self::assertResponseStatusCodeSame(403);
            $client->request('GET', '/roles/ROLE_INTERVENANT/utilisateurs?recherche=intervenant');
            self::assertResponseStatusCodeSame(403);
        });
    }

    private function demande(EntityManagerInterface $manager): Demande
    {
        $demandeur = $manager->getRepository(Utilisateur::class)->findOneBy(['uid' => 'demandeur3']);

        return $manager->getRepository(Demande::class)->findOneBy(['demandeur' => $demandeur], ['id' => 'ASC']);
    }

    private function runAsMedecin(callable $assertions): void
    {
        $client = $this->createClientWithCredentials('intervenant');
        $client->disableReboot();
        $manager = static::getContainer()->get(EntityManagerInterface::class);
        $medecin = $manager->getRepository(Utilisateur::class)->findOneBy(['uid' => 'intervenant']);
        $roles = $medecin->getRolesStockes();
        $wasMedecin = (bool) $medecin->isMedecin();

        try {
            $medecin->setMedecin(true)->setRoles([Utilisateur::ROLE_USER, Utilisateur::ROLE_MEDECIN]);
            $manager->flush();
            $assertions($client, $manager);
        } finally {
            $manager = static::getContainer()->get(EntityManagerInterface::class);
            $manager->getRepository(Utilisateur::class)->findOneBy(['uid' => 'intervenant'])
                ->setMedecin($wasMedecin)->setRoles($roles);
            $manager->flush();
        }
    }
}
