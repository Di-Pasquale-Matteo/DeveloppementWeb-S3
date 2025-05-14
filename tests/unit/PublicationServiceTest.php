<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use TheFeed\Service\Exception\ServiceException;
use TheFeed\Service\PublicationService;

class PublicationServiceTest extends TestCase {

    private $service;

    protected function setUp() : void {
        parent::setUp();
        $this->service = new PublicationService();
    }

    public function testCreerPublicationUtilisateurInexistant() {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Il faut être connecté pour publier un feed");
        $this->service->creerPublication(-1, "Test");
    }

    public function testCreerPublicationVide() {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Le message ne peut pas être vide!");
        $this->service->creerPublication(3, "");
    }

    public function testCreerPublicationTropGrande() {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Le message ne peut pas dépasser 250 caractères!");
        $this->service->creerPublication(3, str_repeat("t", 251));
    }

    public function testNombrePublications() {
        $this->assertCount(6, $this->service->recupererPublications());
    }

    public function testNombrePublicationsUtilisateur() {
        $this->assertCount(3, $this->service->recupererPuublicationsUtilisateur(3));
    }

    public function testNombrePublicationsUtilisateurInexistant() {
        $this->assertCount(0, $this->service->recupererPuublicationsUtilisateur(-1));
    }
}