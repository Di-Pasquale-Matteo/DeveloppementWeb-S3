<?php
namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use TheFeed\Modele\DataObject\Utilisateur;
use TheFeed\Modele\Repository\ConnexionBaseDeDonnees;
use TheFeed\Modele\Repository\ConnexionBaseDeDonneesInterface;
use TheFeed\Modele\Repository\UtilisateurRepository;
use TheFeed\Modele\Repository\UtilisateurRepositoryInterface;
use Tests\Unit\Configuration\ConfigurationBDDTestUnitaire;

class UtilisateurRepositoryTest extends TestCase
{
    private static UtilisateurRepositoryInterface  $utilisateurRepository;

    private static ConnexionBaseDeDonneesInterface $connexionBaseDeDonnees;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$connexionBaseDeDonnees = new ConnexionBaseDeDonnees(new ConfigurationBDDTestUnitaire());
        self::$utilisateurRepository = new UtilisateurRepository(self::$connexionBaseDeDonnees);
    }

    protected function setUp(): void
    {
        parent::setUp();
        self::$connexionBaseDeDonnees->getPdo()->query("INSERT INTO 
                                                        utilisateurs (idUtilisateur, login, mdpHache, email, nomPhotoDeProfil) 
                                                        VALUES (1, 'test', 'test', 'test@example.com', 'test.png')");
        self::$connexionBaseDeDonnees->getPdo()->query("INSERT INTO 
                                                        utilisateurs (idUtilisateur, login, mdpHache, email, nomPhotoDeProfil) 
                                                        VALUES (2, 'test2', 'test2', 'test2@example.com', 'test2.png')");
    }

    public function testSimpleNombreUtilisateurs() {
        $this->assertCount(2, self::$utilisateurRepository->recuperer());
    }

    public function testRecupererParClePrimaire() {
        $utilisateur = self::$utilisateurRepository->recupererParClePrimaire(1);
        $this->assertEquals(1, $utilisateur->getIdUtilisateur());
        $this->assertEquals('test', $utilisateur->getLogin());
        $this->assertEquals('test@example.com', $utilisateur->getEmail());
    }

    public function testRecupererParLogin() {
        $utilisateur = self::$utilisateurRepository->recupererParLogin("test");
        $this->assertEquals(1, $utilisateur->getIdUtilisateur());
        $this->assertEquals('test', $utilisateur->getLogin());
        $this->assertEquals('test@example.com', $utilisateur->getEmail());
    }

    public function testRecupererParAdresseEmail() {
        $utilisateur = self::$utilisateurRepository->recupererParEmail("test@example.com");
        $this->assertEquals(1, $utilisateur->getIdUtilisateur());
        $this->assertEquals('test', $utilisateur->getLogin());
        $this->assertEquals('test@example.com', $utilisateur->getEmail());
    }

    public function testAjouter() {
        $utilisateur = Utilisateur::construire("login", "mdphache", "email", "nomPhotoDeProfil");
        self::$utilisateurRepository->ajouter($utilisateur);
        $this->assertCount(3, self::$utilisateurRepository->recuperer());
    }

    public function testMettreAJour() {
        $utilisateur = self::$utilisateurRepository->recupererParClePrimaire(1);
        $utilisateur->setLogin("testMaj");
        $utilisateur->setEmail("testMaj");
        $utilisateur->setNomPhotoDeProfil("testMaj");
        self::$utilisateurRepository->mettreAJour($utilisateur);

        $utilisateurMaj = self::$utilisateurRepository->recupererParClePrimaire(1);
        $this->assertEquals(1, $utilisateurMaj->getIdUtilisateur());
        $this->assertEquals('testMaj', $utilisateurMaj->getLogin());
        $this->assertEquals('testMaj', $utilisateurMaj->getEmail());
        $this->assertEquals('testMaj', $utilisateurMaj->getNomPhotoDeProfil());
    }

    public function testSupprimer() {
        $utilisateur = self::$utilisateurRepository->recupererParClePrimaire(1);
        self::$utilisateurRepository->supprimer($utilisateur);
        $this->assertCount(1, self::$utilisateurRepository->recuperer());
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        self::$connexionBaseDeDonnees->getPdo()->query("DELETE FROM utilisateurs");
    }

}