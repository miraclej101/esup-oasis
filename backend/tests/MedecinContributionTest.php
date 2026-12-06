<?php

namespace App\Tests;

use App\Entity\AvisEse;
use App\Entity\Question;
use App\Entity\Demande;
use App\Entity\EtatDemande;
use App\Entity\Fichier;
use App\Message\DocumentsMedecinDeposes;
use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;

class MedecinContributionTest extends ApiTestCaseCustom
{
    public function testMedecinRoleAndQuestionFlagsAreIndependent(): void
    {
        $question = new Question();
        self::assertFalse($question->isModifiableParMedecin());
        self::assertFalse($question->isReceptionAutomatiqueApresDepotMedecin());
        $question->setModifiableParMedecin(true);
        self::assertTrue($question->isModifiableParMedecin());
        self::assertFalse($question->isReceptionAutomatiqueApresDepotMedecin());

        $medecin = (new Utilisateur())->setMedecin(true);
        self::assertContains(Utilisateur::ROLE_MEDECIN, $medecin->getRolesCalcules());
        self::assertNotContains(Utilisateur::ROLE_GESTIONNAIRE, $medecin->getRolesCalcules());
    }

    public function testLegacyAvisCanOnlyBeEditedByGestionnaires(): void
    {
        $client = $this->createClientWithCredentials('intervenant');
        $client->disableReboot();
        $gestionnaireToken = $this->getTokenForUser('gestionnaire');
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $utilisateurs = $em->getRepository(Utilisateur::class);
        $medecin = $utilisateurs->findOneBy(['uid' => 'intervenant']);
        $roles = $medecin->getRolesStockes();
        $beneficiaire = $utilisateurs->findOneBy(['uid' => 'beneficiaire2']);
        $ancienAvis = $em->getRepository(AvisEse::class)->findOneBy(['utilisateur' => $beneficiaire]);
        self::assertNotNull($ancienAvis);
        self::assertNull($ancienAvis->getAuteur());

        $ancienId = $ancienAvis->getId();
        $ancienLibelle = $ancienAvis->getLibelle();
        $nouvelId = null;
        $collection = '/utilisateurs/beneficiaire2/avis_ese';
        $headers = ['Content-Type' => 'application/merge-patch+json'];

        try {
            $medecin->setMedecin(true)->setRoles([Utilisateur::ROLE_USER, Utilisateur::ROLE_MEDECIN]);
            $em->flush();

            $client->request('GET', "$collection/$ancienId");
            self::assertResponseIsSuccessful();
            $client->request('PATCH', "$collection/$ancienId", [
                'headers' => $headers,
                'json' => ['libelle' => 'Modification médecin refusée'],
            ]);
            self::assertResponseStatusCodeSame(403);

            $client->request('PATCH', "$collection/$ancienId", [
                'headers' => $headers + ['Authorization' => 'Bearer ' . $gestionnaireToken],
                'json' => ['libelle' => 'Modification gestionnaire'],
            ]);
            self::assertResponseIsSuccessful();
            $em->clear();
            self::assertNull($em->find(AvisEse::class, $ancienId)->getAuteur());

            $client->request('POST', $collection, [
                'json' => ['libelle' => 'Nouvel avis du médecin', 'debut' => '2025-01-01'],
            ]);
            self::assertResponseStatusCodeSame(201);
            $nouvelAvis = $client->getResponse()->toArray();
            $nouvelId = $nouvelAvis['id'];
            self::assertStringEndsWith('/utilisateurs/intervenant', $nouvelAvis['auteur']);

            $client->request('PATCH', "$collection/$nouvelId", [
                'headers' => $headers,
                'json' => ['libelle' => 'Modification de son propre avis'],
            ]);
            self::assertResponseIsSuccessful();
        } finally {
            $em = static::getContainer()->get(EntityManagerInterface::class);
            $em->clear();
            $em->find(AvisEse::class, $ancienId)->setLibelle($ancienLibelle);
            $em->getRepository(Utilisateur::class)->findOneBy(['uid' => 'intervenant'])
                ->setMedecin(false)->setRoles($roles);
            if ($nouvelId !== null) {
                $em->remove($em->find(AvisEse::class, $nouvelId));
            }
            $em->flush();
        }
    }

    public function testMessageHasIndependentRecipientReceipts(): void
    {
        $client = $this->createClientWithCredentials('admin');
        $client->request('POST', '/messages', ['json' => [
            'beneficiaire' => '/utilisateurs/beneficiaire',
            'destinataireUids' => ['gestionnaire', 'gestionnaire2'],
            'contenu' => 'Message de test',
        ]]);
        self::assertResponseStatusCodeSame(201);
        $iri = $client->getResponse()->toArray()['@id'];

        try {
            $gestionnaire = $this->createClientWithCredentials('gestionnaire');
            $gestionnaire->request('POST', $iri . '/read');
            self::assertResponseStatusCodeSame(204);
            $gestionnaire->request('GET', $iri);
            self::assertResponseIsSuccessful();
            $receipts = array_column($gestionnaire->getResponse()->toArray()['destinataires'], null, 'uid');
            self::assertArrayHasKey('gestionnaire2', $receipts);
            self::assertNotNull($receipts['gestionnaire']['dateLecture'] ?? null);
            self::assertNull($receipts['gestionnaire2']['dateLecture'] ?? null);
        } finally {
            $em = static::getContainer()->get(EntityManagerInterface::class);
            $message = $em->find(\App\Entity\Message::class, basename($iri));
            if ($message !== null) {
                $em->remove($message);
                $em->flush();
            }
        }
    }

    public function testNewQuestionnaireAttachmentReceivesTheDemandeAndQueuesOneConfirmation(): void
    {
        $client = $this->createClientWithCredentials('intervenant');
        $client->disableReboot();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $users = $em->getRepository(Utilisateur::class);
        $medecin = $users->findOneBy(['uid' => 'intervenant']);
        $roles = $medecin->getRolesStockes();
        $demandeur = $users->findOneBy(['uid' => 'demandeur3']);
        $demande = $em->getRepository(Demande::class)->findOneBy(['demandeur' => $demandeur], ['id' => 'ASC']);
        $avant = $demande->getEtat()->getId();
        $dateDepot = $demande->getDateDepot();
        $question = $em->getRepository(Question::class)->findOneBy(['typeReponse' => Question::TYPE_FILE]);
        $questionId = $question->getId();
        $demandeId = $demande->getId();
        $fichierId = null;
        $remplacementId = null;

        try {
            $medecin->setMedecin(true)->setRoles([Utilisateur::ROLE_USER, Utilisateur::ROLE_MEDECIN]);
            $demande->setEtat($em->find(EtatDemande::class, EtatDemande::EN_COURS));
            $question->setModifiableParMedecin(false);
            $question->setReceptionAutomatiqueApresDepotMedecin(true);
            $fichier = (new Fichier())->setNom('test.pdf')->setTypeMime('application/pdf')->setProprietaire($medecin);
            $em->persist($fichier);
            $em->flush();

            $url = sprintf('/demandes/%d/questions/%d/reponse', $demandeId, $question->getId());
            $fichierId = $fichier->getId();
            $pj = '/telechargements/' . $fichierId;
            $client->request('GET', '/utilisateurs/admin/avis_ese');
            self::assertResponseStatusCodeSame(403);
            $client->request('GET', '/utilisateurs/beneficiaire/avis_ese');
            self::assertResponseIsSuccessful();

            $depot = ['json' => ['piecesJustificatives' => [$pj]]];
            $client->request('PUT', $url, $depot);
            self::assertResponseStatusCodeSame(403);

            $em = static::getContainer()->get(EntityManagerInterface::class);
            $em->find(Question::class, $questionId)->setModifiableParMedecin(true);
            $em->find(Demande::class, $demandeId)->setEtat($em->find(EtatDemande::class, EtatDemande::VALIDEE));
            $em->flush();
            $client->request('PUT', $url, $depot);
            self::assertResponseStatusCodeSame(403);

            $em = static::getContainer()->get(EntityManagerInterface::class);
            $em->find(Demande::class, $demandeId)->setEtat($em->find(EtatDemande::class, EtatDemande::EN_COURS));
            $em->flush();
            $client->request('PUT', $url, $depot);
            self::assertResponseIsSuccessful();
            $em->clear();
            self::assertSame(EtatDemande::RECEPTIONNEE, $em->find(Demande::class, $demandeId)->getEtat()->getId());

            $depotMessages = static function (): array {
                $transport = static::getContainer()->get('messenger.transport.async');

                return array_values(array_filter(
                    array_map(static fn($envelope) => $envelope->getMessage(), $transport->getSent()),
                    static fn($message) => $message instanceof DocumentsMedecinDeposes,
                ));
            };
            $messages = $depotMessages();
            self::assertCount(1, $messages);
            self::assertTrue($messages[0]->confirmationReception);
            self::assertSame([$fichierId], $messages[0]->fichierIds);

            static::getContainer()->get('messenger.transport.async')->reset();
            $client->request('PUT', $url, ['json' => ['piecesJustificatives' => [$pj]]]);
            self::assertResponseIsSuccessful();
            self::assertSame([], $depotMessages());

            $medecin = $em->getRepository(Utilisateur::class)->findOneBy(['uid' => 'intervenant']);
            $remplacement = (new Fichier())->setNom('remplacement.pdf')->setTypeMime('application/pdf')
                ->setProprietaire($medecin);
            $em->persist($remplacement);
            $em->flush();
            $remplacementId = $remplacement->getId();
            $client->request('PUT', $url, ['json' => ['piecesJustificatives' => ['/telechargements/' . $remplacementId]]]);
            self::assertResponseIsSuccessful();
            $messages = $depotMessages();
            self::assertCount(1, $messages);
            self::assertFalse($messages[0]->confirmationReception);
            self::assertSame([$remplacementId], $messages[0]->fichierIds);
        } finally {
            $em = static::getContainer()->get(EntityManagerInterface::class);
            $em->clear();
            $demande = $em->find(Demande::class, $demandeId);
            $demande->setEtat($em->find(EtatDemande::class, $avant));
            $demande->setDateDepot($dateDepot);
            $question = $em->find(Question::class, $questionId);
            $question->setModifiableParMedecin(false);
            $question->setReceptionAutomatiqueApresDepotMedecin(false);
            $em->getRepository(Utilisateur::class)->findOneBy(['uid' => 'intervenant'])
                ->setMedecin(false)->setRoles($roles);
            $reponse = $em->getRepository(\App\Entity\Reponse::class)->findOneBy([
                'campagne' => $demande->getCampagne(),
                'question' => $question,
                'repondant' => $demande->getDemandeur(),
            ]);
            if ($reponse !== null) {
                $em->remove($reponse);
            }
            foreach (array_filter([$fichierId, $remplacementId]) as $id) {
                $fichier = $em->find(Fichier::class, $id);
                if ($fichier !== null) {
                    $em->remove($fichier);
                }
            }
            $em->flush();
        }
    }

    public function testAdminCanConfigureMedecinFlagsWithoutAnEditor(): void
    {
        $client = $this->createClientWithCredentials('admin');
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $question = $em->getRepository(Question::class)->findOneBy(['typeReponse' => Question::TYPE_FILE]);
        self::assertNotNull($question);
        $url = '/questions/' . $question->getId();
        $client->request('PATCH', $url, [
            'headers' => ['Content-Type' => 'application/merge-patch+json'],
            'json' => ['modifiableParMedecin' => true, 'receptionAutomatiqueApresDepotMedecin' => true],
        ]);
        self::assertResponseIsSuccessful();
        self::assertJsonContains(['modifiableParMedecin' => true, 'receptionAutomatiqueApresDepotMedecin' => true]);

        $client->request('PATCH', $url, [
            'headers' => ['Content-Type' => 'application/merge-patch+json'],
            'json' => ['modifiableParMedecin' => false, 'receptionAutomatiqueApresDepotMedecin' => false],
        ]);
        self::assertResponseIsSuccessful();
    }
}
