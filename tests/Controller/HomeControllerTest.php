<?php

namespace App\Tests\Controller;

use App\Entity\Categorie;
use App\Entity\Evenement;
use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class HomeControllerTest extends WebTestCase
{
    public function testAccueilConnecteEtFiltreParCategorie(): void
    {
        $client = self::createClient();
        // Garde la même connexion entre les requêtes, sinon la base en mémoire est perdue
        $client->disableReboot();

        $em = self::getContainer()->get(EntityManagerInterface::class);
        $em->getConfiguration()->setUseSchemaEditorApi(true);
        (new SchemaTool($em))->createSchema($em->getMetadataFactory()->getAllMetadata());

        $concert = (new Categorie())->setNom('Concert');
        $atelier = (new Categorie())->setNom('Atelier');
        $evenement = (new Evenement())->setTitre('Titre')->setDescription('Description')
            ->setDateEvenement(new \DateTimeImmutable('+1 day'))->setLieu('Lyon')
            ->setNbPlaces(10)->setPrix(5)->setCategorie($concert);
        $utilisateur = (new Utilisateur())->setEmail('test@example.com')->setPassword('x')
            ->setNom('Nom')->setPrenom('Prenom')->setRoles(['ROLE_SUPER_ADMIN']);
        foreach ([$concert, $atelier, $evenement, $utilisateur] as $entite) {
            $em->persist($entite);
        }
        $em->flush();
        $client->loginUser($utilisateur);

        $client->request('GET', '/?categorie='.$concert->getId());
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.card-title', 'Titre');

        $client->request('GET', '/?categorie='.$atelier->getId());
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('.card-title');
    }
}
