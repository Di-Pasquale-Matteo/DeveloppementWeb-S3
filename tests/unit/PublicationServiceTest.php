<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use TheFeed\Modele\DataObject\Publication;
use TheFeed\Modele\DataObject\Utilisateur;
use TheFeed\Modele\Repository\PublicationRepositoryInterface;
use TheFeed\Modele\Repository\UtilisateurRepositoryInterface;
use TheFeed\Service\Exception\ServiceException;
use TheFeed\Service\PublicationService;

class PublicationServiceTest extends TestCase {

    private $service;
    private $publicationRepositoryMock;
    private $utilisateurRepositoryMock;

    protected function setUp() : void {
        parent::setUp();
        $this->publicationRepositoryMock = $this->createMock(PublicationRepositoryInterface::class);
        $this->utilisateurRepositoryMock = $this->createMock(UtilisateurRepositoryInterface::class);
        $this->service = new PublicationService($this->publicationRepositoryMock, $this->utilisateurRepositoryMock);;
    }

    public function testCreerPublicationUtilisateurInexistant() {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Il faut être connecté pour publier un feed");
        $this->utilisateurRepositoryMock->method("recupererParClePrimaire")->willReturn(null);
        $this->service->creerPublication(-1, "Test");
    }

    public function testCreerPublicationVide() {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Le message ne peut pas être vide!");
        $this->utilisateurRepositoryMock->method("recupererParClePrimaire")->willReturn(new Utilisateur());
        $this->service->creerPublication(3, "");
    }

    public function testCreerPublicationTropGrande() {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Le message ne peut pas dépasser 250 caractères!");
        $this->utilisateurRepositoryMock->method("recupererParClePrimaire")->willReturn(new Utilisateur());
        $this->service->creerPublication(3, str_repeat("t", 251));
    }

    public function testCreerPublicationValide() {
        $utilisateur = new Utilisateur();
        $this->utilisateurRepositoryMock->method("recupererParClePrimaire")->willReturn($utilisateur);
        $this->publicationRepositoryMock->method("ajouter")->willReturnCallback(function($publication) use ($utilisateur) {
            self::assertEquals("test", $publication->getMessage());
            self::assertEquals($utilisateur, $publication->getAuteur());
        });
        $this->service->creerPublication(3, "test");

    }

    public function testNombrePublications() {
        $fakePublications = [new Publication(), new Publication()];
        $this->publicationRepositoryMock->method("recuperer")->willReturn($fakePublications);
        $this->assertCount(2, $this->service->recupererPublications());
    }

    public function testNombrePublicationsUtilisateur() {
        $fakePublications = [new Publication(), new Publication()];
        $this->publicationRepositoryMock->method("recupererParAuteur")->willReturn($fakePublications);
        $this->assertCount(2, $this->service->recupererPublicationsUtilisateur(3));
    }

    public function testNombrePublicationsUtilisateurInexistant() {
        $fakePublications = [];
        $this->publicationRepositoryMock->method("recupererParAuteur")->willReturn($fakePublications);
        $this->assertCount(0, $this->service->recupererPublicationsUtilisateur(-1));
    }
}