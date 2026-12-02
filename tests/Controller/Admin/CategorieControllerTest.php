<?php

namespace App\Tests\Controller\Admin;

use App\Entity\Categorie;
use App\Entity\Evenement;
use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class CategorieControllerTest extends WebTestCase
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

    public function testVisiteurRedirigeVersLaConnexion(): void
    {
        $this->client->request('GET', '/admin/categorie');

        self::assertResponseRedirects('/login');
    }

    public function testUtilisateurSimpleRefuse(): void
    {
        $this->connecter('ROLE_USER');
        $this->client->request('GET', '/admin/categorie');

        self::assertResponseStatusCodeSame(403);
    }

    public function testAjouterModifierSupprimer(): void
    {
        $this->connecter('ROLE_ADMIN');

        // Ajout : un nom vide est refusé
        $this->client->request('GET', '/admin/categorie/ajouter');
        $this->envoyerNom('');
        self::assertResponseStatusCodeSame(422);
        $this->envoyerNom('Concert');
        self::assertResponseRedirects('/admin/categorie');
        $this->client->followRedirect();
        self::assertSelectorTextContains('tbody', 'Concert');

        // Modification : un nom vide est refusé
        $this->client->click($this->client->getCrawler()->filter('tbody a')->link());
        $this->envoyerNom('');
        self::assertResponseStatusCodeSame(422);
        $this->envoyerNom('Atelier');
        self::assertResponseRedirects('/admin/categorie');
        $this->client->followRedirect();
        self::assertSelectorTextContains('tbody', 'Atelier');

        // Suppression
        $this->client->submit($this->client->getCrawler()->filter('tbody form')->form());
        self::assertResponseRedirects('/admin/categorie');
        self::assertSame(0, $this->em->getRepository(Categorie::class)->count([]));
    }

    public function testSuppressionRefuseeSansJetonValide(): void
    {
        $this->connecter('ROLE_ADMIN');
        $categorie = $this->creerCategorie();

        $this->client->request('POST', '/admin/categorie/'.$categorie->getId().'/supprimer', ['_token' => 'faux']);

        self::assertResponseRedirects('/admin/categorie');
        self::assertSame(1, $this->em->getRepository(Categorie::class)->count([]));
    }

    public function testSuppressionRefuseeSiLaCategorieContientDesEvenements(): void
    {
        $this->connecter('ROLE_ADMIN');
        $evenement = (new Evenement())->setTitre('Titre')->setDescription('Description')
            ->setDateEvenement(new \DateTimeImmutable('+1 day'))->setLieu('Lyon')
            ->setNbPlaces(10)->setPrix(5)->setCategorie($this->creerCategorie());
        $this->em->persist($evenement);
        $this->em->flush();
        $this->em->clear();

        $this->client->request('GET', '/admin/categorie');
        $this->client->submit($this->client->getCrawler()->filter('tbody form')->form());

        self::assertResponseRedirects('/admin/categorie');
        self::assertSame(1, $this->em->getRepository(Categorie::class)->count([]));
    }

    private function envoyerNom(string $nom): void
    {
        $this->client->submit($this->client->getCrawler()->filter('form')->form(['categorie[nom]' => $nom]));
    }

    private function creerCategorie(): Categorie
    {
        $categorie = (new Categorie())->setNom('Concert');
        $this->em->persist($categorie);
        $this->em->flush();

        return $categorie;
    }

    private function connecter(string $role): void
    {
        $utilisateur = (new Utilisateur())->setEmail('test@example.com')->setPassword('x')
            ->setNom('Nom')->setPrenom('Prenom')->setRoles([$role]);
        $this->em->persist($utilisateur);
        $this->em->flush();
        $this->client->loginUser($utilisateur);
    }
}
