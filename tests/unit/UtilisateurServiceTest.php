<?php
namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tests\Unit\Mocks\FileMovingServiceMock;
use TheFeed\Modele\DataObject\Utilisateur;
use TheFeed\Modele\Repository\UtilisateurRepository;
use TheFeed\Service\Exception\ServiceException;
use TheFeed\Service\FileMovingServiceInterface;
use TheFeed\Service\UtilisateurService;

class UtilisateurServiceTest extends TestCase
{

    private $service;

    private $utilisateurRepositoryMock;

    //Dossier où seront déplacés les fichiers pendant les tests
    private  $dossierPhotoDeProfil = __DIR__."/../tmp/";

    private FileMovingServiceInterface $fileMovingService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->utilisateurRepositoryMock = $this->createMock(UtilisateurRepository::class);
        $this->fileMovingService = new FileMovingServiceMock();
        mkdir($this->dossierPhotoDeProfil);
        $this->service = new UtilisateurService($this->utilisateurRepositoryMock, $this->dossierPhotoDeProfil, $this->fileMovingService);
    }

    public function testCreerUtilisateurPhotoDeProfil() {
        $donneesPhotoDeProfil = [];
        $donneesPhotoDeProfil["name"] = "test.png";
        $donneesPhotoDeProfil["tmp_name"] = "test.png";
        $this->utilisateurRepositoryMock->method("recupererParLogin")->willReturn(null);
        $this->utilisateurRepositoryMock->method("recupererParEmail")->willReturn(null);
        $this->utilisateurRepositoryMock->method("ajouter")->willReturnCallback(function ($utilisateur) {
            /* TODO : Tester l'existence du fichier (et eventuellement d'autres tests) */
            $this->assertFileExists($this->dossierPhotoDeProfil);
            $this->assertFileExists($this->dossierPhotoDeProfil . $utilisateur->getNomPhotoDeProfil());
        });
        $this->service->creerUtilisateur("test", "TestMdp123", "test@example.com", $donneesPhotoDeProfil);
    }

    public function testCreerUtilisateurSansLogin() {
        $donneesPhotoDeProfil = [];
        $donneesPhotoDeProfil["name"] = "test.png";
        $donneesPhotoDeProfil["tmp_name"] = "test.png";
        $this->utilisateurRepositoryMock->method("recupererParLogin")->willReturn(null);
        $this->utilisateurRepositoryMock->method("recupererParEmail")->willReturn(null);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Login, nom, prenom ou mot de passe manquant.");
        $this->service->creerUtilisateur(null , "TestMdp123", "test@example.com", $donneesPhotoDeProfil);
    }

    public function testCreerUtilisateurMauvaisExtensionPhoto() {
        $donneesPhotoDeProfil = [];
        $donneesPhotoDeProfil["name"] = "test.php";
        $donneesPhotoDeProfil["tmp_name"] = "test.png";
        $this->utilisateurRepositoryMock->method("recupererParLogin")->willReturn(null);
        $this->utilisateurRepositoryMock->method("recupererParEmail")->willReturn(null);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("La photo de profil n'est pas au bon format!");
        $this->service->creerUtilisateur("login", "TestMdp123", "test@example.com", $donneesPhotoDeProfil);
    }
    public function testCreerUtilisateurEmailExiste() {
        $donneesPhotoDeProfil = [];
        $donneesPhotoDeProfil["name"] = "test.php";
        $donneesPhotoDeProfil["tmp_name"] = "test.png";
        $this->utilisateurRepositoryMock->method("recupererParLogin")->willReturn(null);
        $this->utilisateurRepositoryMock->method("recupererParEmail")->willReturn(new Utilisateur());
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Un compte est déjà enregistré avec cette adresse mail!");
        $this->service->creerUtilisateur("login" , "TestMdp123", "test@example.com", $donneesPhotoDeProfil);
    }

    public function testCreerUtilisateurLoginExiste() {
        $donneesPhotoDeProfil = [];
        $donneesPhotoDeProfil["name"] = "test.php";
        $donneesPhotoDeProfil["tmp_name"] = "test.png";
        $this->utilisateurRepositoryMock->method("recupererParLogin")->willReturn(new Utilisateur());
        $this->utilisateurRepositoryMock->method("recupererParEmail")->willReturn(null);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Ce login est déjà pris!");
        $this->service->creerUtilisateur("login" , "TestMdp123", "test@example.com", $donneesPhotoDeProfil);
    }

    public function testCreerUtilisateurEmailIncorrecte() {
        $donneesPhotoDeProfil = [];
        $donneesPhotoDeProfil["name"] = "test.php";
        $donneesPhotoDeProfil["tmp_name"] = "test.png";
        $this->utilisateurRepositoryMock->method("recupererParLogin")->willReturn(null);
        $this->utilisateurRepositoryMock->method("recupererParEmail")->willReturn(null);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("L'adresse mail est incorrecte!");
        $this->service->creerUtilisateur("login" , "TestMdp123", "test", $donneesPhotoDeProfil);
    }

    public function testCreerUtilisateurMDPIncorrecte() {
        $donneesPhotoDeProfil = [];
        $donneesPhotoDeProfil["name"] = "test.php";
        $donneesPhotoDeProfil["tmp_name"] = "test.png";
        $this->utilisateurRepositoryMock->method("recupererParLogin")->willReturn(null);
        $this->utilisateurRepositoryMock->method("recupererParEmail")->willReturn(null);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Mot de passe invalide!");
        $this->service->creerUtilisateur("login" , "Test", "test@example.com", $donneesPhotoDeProfil);
    }

    public function testCreerUtilisateurLoginIncorrecte() {
        $donneesPhotoDeProfil = [];
        $donneesPhotoDeProfil["name"] = "test.php";
        $donneesPhotoDeProfil["tmp_name"] = "test.png";
        $this->utilisateurRepositoryMock->method("recupererParLogin")->willReturn(null);
        $this->utilisateurRepositoryMock->method("recupererParEmail")->willReturn(null);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Le login doit être compris entre 4 et 20 caractères!");
        $this->service->creerUtilisateur("log" , "TestMdp123", "test@example.com", $donneesPhotoDeProfil);
    }



    protected function tearDown(): void
    {
        //Nettoyage
        parent::tearDown();
        foreach(scandir($this->dossierPhotoDeProfil) as $file) {
            if ('.' === $file || '..' === $file) continue;
            unlink($this->dossierPhotoDeProfil.$file);
        }
        rmdir($this->dossierPhotoDeProfil);
    }

}