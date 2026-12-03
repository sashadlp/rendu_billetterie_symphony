<?php

namespace App\Tests\Controller\Admin;

use App\Entity\Categorie;
use App\Entity\Evenement;
use App\Entity\Reservation;
use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class EvenementControllerTest extends WebTestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private Categorie $categorie;
    private string $fichier;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        // Garde la même connexion entre les requêtes, sinon la base en mémoire est perdue
        $this->client->disableReboot();

        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->em->getConfiguration()->setUseSchemaEditorApi(true);
        (new SchemaTool($this->em))->createSchema($this->em->getMetadataFactory()->getAllMetadata());

        $this->categorie = (new Categorie())->setNom('Concert');
        $utilisateur = (new Utilisateur())->setEmail('test@example.com')->setPassword('x')
            ->setNom('Nom')->setPrenom('Prenom');
        $this->em->persist($this->categorie);
        $this->em->persist($utilisateur);
        $this->em->flush();

        $this->fichier = tempnam(sys_get_temp_dir(), 'affiche');
    }

    protected function tearDown(): void
    {
        unlink($this->fichier);
        // Ne laisse aucune affiche de test dans public/uploads
        foreach ($this->em->getRepository(Evenement::class)->findAll() as $evenement) {
            $evenement->supprimerAffiche();
        }
        parent::tearDown();
    }

    public function testAccesReserveAuxAdministrateurs(): void
    {
        $this->client->request('GET', '/admin/evenement');
        self::assertResponseRedirects('/login');

        $this->connecter('ROLE_USER');
        $this->client->request('GET', '/admin/evenement');
        self::assertResponseStatusCodeSame(403);
    }

    public function testAjouterModifierSupprimerAvecAffiche(): void
    {
        $this->connecter('ROLE_ADMIN');
        file_put_contents($this->fichier, base64_decode(self::PNG));

        $this->client->request('GET', '/admin/evenement/ajouter');
        $this->envoyer('Festival', true);
        self::assertResponseRedirects('/admin/evenement');
        $this->client->followRedirect();
        self::assertSelectorTextContains('tbody', 'Festival');
        $evenement = $this->evenement();
        self::assertSame(12.5, $evenement->getPrix());
        $affiche = $this->chemin($evenement);
        self::assertFileExists($affiche);

        // Sans nouveau fichier, l'affiche est conservée
        $modifier = '/admin/evenement/'.$evenement->getId().'/modifier';
        $this->client->request('GET', $modifier);
        $this->envoyer('Festival 2', false);
        self::assertResponseRedirects('/admin/evenement');
        self::assertSame('Festival 2', $this->evenement()->getTitre());
        self::assertSame($affiche, $this->chemin($this->evenement()));
        self::assertFileExists($affiche);

        // Une nouvelle affiche remplace l'ancienne
        $this->client->request('GET', $modifier);
        $this->envoyer('Festival 2', true);
        $nouvelle = $this->chemin($this->evenement());
        self::assertFileExists($nouvelle);
        self::assertFileDoesNotExist($affiche);

        // La suppression retire aussi les réservations et le fichier
        $evenement = $this->evenement();
        $utilisateur = $this->em->getRepository(Utilisateur::class)->findOneBy([]);
        $reservation = (new Reservation())->setUtilisateur($utilisateur)->setNbPlaces(2)->setEvenement($evenement);
        $this->em->persist($reservation);
        $this->em->flush();
        $this->em->clear();
        $this->client->request('GET', '/admin/evenement');
        $this->client->submit($this->client->getCrawler()->filter('tbody form')->form());
        self::assertResponseRedirects('/admin/evenement');
        self::assertSame(0, $this->em->getRepository(Evenement::class)->count([]));
        self::assertSame(0, $this->em->getRepository(Reservation::class)->count([]));
        self::assertFileDoesNotExist($nouvelle);
    }

    public function testFormulaireInvalideRefuse(): void
    {
        $this->connecter('ROLE_ADMIN');

        $this->client->request('GET', '/admin/evenement/ajouter');
        $this->envoyer('', false);
        self::assertResponseStatusCodeSame(422);

        // Un fichier qui n'est pas une image
        file_put_contents($this->fichier, '<?php echo 1;');
        $this->envoyer('Festival', true);
        self::assertResponseStatusCodeSame(422);

        // Une image trop lourde
        file_put_contents($this->fichier, base64_decode(self::PNG).str_repeat('0', 1024 * 1024));
        $this->envoyer('Festival', true);
        self::assertResponseStatusCodeSame(422);

        self::assertSame(0, $this->em->getRepository(Evenement::class)->count([]));
    }

    public function testSuppressionRefuseeSansJetonValide(): void
    {
        $this->connecter('ROLE_ADMIN');
        $this->client->request('GET', '/admin/evenement/ajouter');
        $this->envoyer('Festival', false);

        $this->client->request('POST', '/admin/evenement/'.$this->evenement()->getId().'/supprimer', ['csrf' => 'faux']);

        self::assertResponseRedirects('/admin/evenement');
        self::assertSame(1, $this->em->getRepository(Evenement::class)->count([]));
    }

    private function envoyer(string $titre, bool $avecAffiche): void
    {
        $form = $this->client->getCrawler()->filter('form')->form([
            'evenement[titre]' => $titre,
            'evenement[categorie]' => (string) $this->categorie->getId(),
            'evenement[description]' => 'Description',
            'evenement[dateEvenement]' => '2030-06-21T20:30',
            'evenement[lieu]' => 'Lyon',
            'evenement[nbPlaces]' => '100',
            'evenement[prix]' => '12.50',
        ]);
        if ($avecAffiche) {
            $form['evenement[affiche]']->upload($this->fichier);
        }
        $this->client->submit($form);
    }

    private function evenement(): Evenement
    {
        $this->em->clear();

        return $this->em->getRepository(Evenement::class)->findOneBy([]);
    }

    private function chemin(Evenement $evenement): string
    {
        self::assertNotNull($evenement->getAffiche());

        return self::getContainer()->getParameter('upload_directory').'/'.$evenement->getAffiche();
    }

    private function connecter(string $role): void
    {
        $utilisateur = $this->em->getRepository(Utilisateur::class)->findOneBy([]);
        $utilisateur->setRoles([$role]);
        $this->em->flush();
        $this->client->loginUser($utilisateur);
    }
}
