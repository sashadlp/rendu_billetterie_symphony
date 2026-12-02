<?php

namespace App\Tests\Repository;

use App\Entity\Categorie;
use App\Entity\Evenement;
use App\Entity\Reservation;
use App\Entity\Utilisateur;
use App\Repository\EvenementRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class EvenementRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private EvenementRepository $repository;
    private Categorie $concert;
    private Categorie $atelier;
    private Utilisateur $utilisateur;

    protected function setUp(): void
    {
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->repository = self::getContainer()->get(EvenementRepository::class);

        // Base SQLite en mémoire (voir .env.test), recréée pour chaque test
        $this->em->getConfiguration()->setUseSchemaEditorApi(true);
        (new SchemaTool($this->em))->createSchema($this->em->getMetadataFactory()->getAllMetadata());

        $this->concert = (new Categorie())->setNom('Concert');
        $this->atelier = (new Categorie())->setNom('Atelier');
        $this->utilisateur = (new Utilisateur())->setEmail('a@b.fr')->setPassword('x')->setNom('Nom')->setPrenom('Prenom');
        $this->em->persist($this->concert);
        $this->em->persist($this->atelier);
        $this->em->persist($this->utilisateur);
    }

    public function testFindAVenirTrieEtFiltre(): void
    {
        $this->creerEvenement('Lointain', '+10 days', $this->concert);
        $this->creerEvenement('Passé', '-1 day', $this->concert);
        $this->creerEvenement('Proche', '+1 day', $this->atelier);
        $this->em->flush();

        self::assertSame(['Proche', 'Lointain'], $this->titres($this->repository->findAVenir()));
        self::assertSame(['Lointain'], $this->titres($this->repository->findAVenir($this->concert)));
    }

    public function testPlacesRestantesEtComplets(): void
    {
        $complet = $this->creerEvenement('Complet', '+1 day', $this->concert);
        $this->reserver($complet, 4);
        $this->reserver($complet, 6);
        $annule = $this->creerEvenement('Annulé', '+2 days', $this->concert);
        $this->reserver($annule, 7);
        $this->reserver($annule, 3, false);
        $this->creerEvenement('Vide', '+3 days', $this->concert);
        $this->em->flush();

        self::assertSame(0, $complet->getPlacesRestantes());
        self::assertSame(3, $annule->getPlacesRestantes());
        self::assertSame(['Complet'], $this->titres($this->repository->findComplets()));
    }

    public function testSupprimerUnEvenementSupprimeSesReservations(): void
    {
        $evenement = $this->creerEvenement('Concert', '+1 day', $this->concert);
        $this->reserver($evenement, 2);
        $this->em->flush();

        $this->em->remove($evenement);
        $this->em->flush();

        self::assertSame(0, $this->em->getRepository(Reservation::class)->count([]));
    }

    public function testValidation(): void
    {
        $validator = self::getContainer()->get(ValidatorInterface::class);

        self::assertCount(0, $validator->validate($this->creerEvenement('Valide', '+1 day', $this->concert)));
        self::assertCount(1, $validator->validate(new Categorie()));

        // Un champ vide arrive à null dans le setter et doit être signalé par la validation
        $invalide = (new Evenement())->setTitre(null)->setDescription(null)->setDateEvenement(null)
            ->setLieu(null)->setNbPlaces(0)->setPrix(-1);
        $champs = [];
        foreach ($validator->validate($invalide) as $violation) {
            $champs[] = $violation->getPropertyPath();
        }
        self::assertEqualsCanonicalizing(
            ['titre', 'description', 'dateEvenement', 'lieu', 'nbPlaces', 'prix', 'categorie'],
            $champs,
        );
    }

    private function creerEvenement(string $titre, string $date, Categorie $categorie): Evenement
    {
        $evenement = (new Evenement())->setTitre($titre)->setDescription('Description')
            ->setDateEvenement(new \DateTimeImmutable($date))->setLieu('Lyon')
            ->setNbPlaces(10)->setPrix(0)->setCategorie($categorie);
        $this->em->persist($evenement);

        return $evenement;
    }

    private function reserver(Evenement $evenement, int $nbPlaces, bool $etat = true): void
    {
        $reservation = (new Reservation())->setUtilisateur($this->utilisateur)->setNbPlaces($nbPlaces)->setEtat($etat);
        $evenement->addReservation($reservation);
        $this->em->persist($reservation);
    }

    /**
     * @param Evenement[] $evenements
     *
     * @return string[]
     */
    private function titres(array $evenements): array
    {
        return array_map(static fn (Evenement $evenement) => $evenement->getTitre(), $evenements);
    }
}
