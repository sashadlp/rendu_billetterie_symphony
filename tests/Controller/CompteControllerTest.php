<?php

namespace App\Tests\Controller;

use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class CompteControllerTest extends WebTestCase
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

        foreach (['moi@example.com', 'autre@example.com'] as $email) {
            $utilisateur = (new Utilisateur())->setEmail($email)->setPassword('x')
                ->setNom('Nom')->setPrenom('Prenom')->setRoles(['ROLE_USER']);
            $this->em->persist($utilisateur);
        }
        $this->em->flush();
        $this->client->loginUser($this->em->getRepository(Utilisateur::class)->findOneBy(['email' => 'moi@example.com']));
    }

    public function testNomVideRefuse(): void
    {
        $this->envoyerProfil(['profil[nom]' => ' ']);

        self::assertResponseStatusCodeSame(422);
    }

    public function testEmailDejaPrisRefuseSansDeconnecter(): void
    {
        $this->envoyerProfil(['profil[email]' => 'autre@example.com']);
        self::assertResponseStatusCodeSame(422);

        // L'utilisateur est toujours connecté et son email n'a pas changé
        $this->client->request('GET', '/mon-compte');
        self::assertResponseIsSuccessful();
        self::assertInputValueSame('profil[email]', 'moi@example.com');
    }

    public function testModificationEnregistree(): void
    {
        $this->envoyerProfil(['profil[nom]' => 'Nouveau']);

        self::assertResponseRedirects('/mon-compte');
        $this->client->followRedirect();
        self::assertInputValueSame('profil[nom]', 'Nouveau');
    }

    private function envoyerProfil(array $valeurs): void
    {
        $this->client->request('GET', '/mon-compte');
        $this->client->submit($this->client->getCrawler()->filter('form[name=profil]')->form($valeurs));
    }
}
