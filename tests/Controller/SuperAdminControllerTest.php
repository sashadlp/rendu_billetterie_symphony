<?php

namespace App\Tests\Controller;

use App\Entity\Categorie;
use App\Entity\Evenement;
use App\Entity\Reservation;
use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class SuperAdminControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        // Garde la même connexion entre les requêtes, sinon la base en mémoire est perdue
        $this->client->disableReboot();

        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->em->getConfiguration()->setUseSchemaEditorApi(true);
        (new SchemaTool($this->em))->createSchema($this->em->getMetadataFactory()->getAllMetadata());
    }

    public function testAccesReserveAuSuperAdministrateur(): void
    {
        $evenement = $this->creerEvenement('Festival');
        $admin = $this->creerUtilisateur('Admin', 'today', 'ROLE_ADMIN');
        $this->em->flush();
        $pages = ['/super-admin', '/super-admin/inscrits', '/super-admin/evenement/'.$evenement->getId().'/reservations'];

        foreach ($pages as $page) {
            $this->client->request('GET', $page);
            self::assertResponseRedirects('/login');
        }

        $this->client->loginUser($admin);
        foreach ($pages as $page) {
            $this->client->request('GET', $page);
            self::assertResponseStatusCodeSame(403);
        }
    }

    public function testEvenementsCompletsEtReservations(): void
    {
        $complet = $this->creerEvenement('Complet');
        $libre = $this->creerEvenement('Libre');
        $durand = $this->creerUtilisateur('Durand');
        $martin = $this->creerUtilisateur('Martin');
        $this->reserver($complet, $durand, 10);
        $this->reserver($complet, $martin, 3, false);
        $this->reserver($libre, $martin, 1);
        $this->connecterSuperAdmin();

        $this->client->request('GET', '/super-admin');
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(1, 'tbody tr');
        self::assertSelectorTextContains('tbody', 'Complet');

        // Toutes les réservations de l'événement, y compris celles annulées
        $this->client->click($this->client->getCrawler()->filter('tbody a')->link());
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(2, 'tbody tr');
        self::assertAnySelectorTextContains('tbody tr', 'Durand');
        self::assertAnySelectorTextContains('tbody tr', 'Cancelled');

        // Les réservations d'un événement non complet sont accessibles depuis la liste des événements
        $this->client->request('GET', '/admin/evenement');
        self::assertSelectorExists('a[href="/super-admin/evenement/'.$libre->getId().'/reservations"]');

        $this->client->request('GET', '/super-admin/evenement/999/reservations');
        self::assertResponseStatusCodeSame(404);
    }

    public function testInscritsDuJour(): void
    {
        $this->creerUtilisateur('Nouveau', 'today');
        $this->creerUtilisateur('Ancien', 'yesterday 23:59:59');
        $this->connecterSuperAdmin();

        $this->client->request('GET', '/super-admin/inscrits');

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(1, 'tbody tr');
        self::assertSelectorTextContains('tbody', 'Nouveau');
    }

    private function connecterSuperAdmin(): void
    {
        $superAdmin = $this->creerUtilisateur('Super', '-1 month', 'ROLE_SUPER_ADMIN');
        $this->em->flush();
        $this->em->clear();
        $this->client->loginUser($superAdmin);
    }

    private function creerUtilisateur(string $nom, string $inscription = 'today', string $role = 'ROLE_USER'): Utilisateur
    {
        $utilisateur = (new Utilisateur())->setEmail($nom.'@example.com')->setPassword('x')->setNom($nom)
            ->setPrenom('Prenom')->setRoles([$role])->setDateInscription(new \DateTimeImmutable($inscription));
        $this->em->persist($utilisateur);

        return $utilisateur;
    }

    private function creerEvenement(string $titre): Evenement
    {
        $categorie = (new Categorie())->setNom('Concert');
        $evenement = (new Evenement())->setTitre($titre)->setDescription('Description')
            ->setDateEvenement(new \DateTimeImmutable('+1 day'))->setLieu('Lyon')
            ->setNbPlaces(10)->setPrix(5)->setCategorie($categorie);
        $this->em->persist($categorie);
        $this->em->persist($evenement);

        return $evenement;
    }

    private function reserver(Evenement $evenement, Utilisateur $utilisateur, int $nbPlaces, bool $etat = true): void
    {
        $reservation = (new Reservation())->setUtilisateur($utilisateur)->setNbPlaces($nbPlaces)->setEtat($etat);
        $evenement->addReservation($reservation);
        $this->em->persist($reservation);
    }
}
