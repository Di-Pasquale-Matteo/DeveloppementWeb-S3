<?php

namespace TheFeed\Service;

use TheFeed\Modele\DataObject\Publication;
use TheFeed\Modele\Repository\PublicationRepository;
use TheFeed\Modele\Repository\PublicationRepositoryInterface;
use TheFeed\Modele\Repository\UtilisateurRepository;
use TheFeed\Modele\Repository\UtilisateurRepositoryInteface;
use TheFeed\Service\Exception\ServiceException;

class PublicationService implements PublicationServiceInterface
{

    private PublicationRepository $publicationRepository;
    private UtilisateurRepository $utilisateurRepository;

    public function __construct(PublicationRepositoryInterface $publicationRepository, UtilisateurRepositoryInteface $utilisateurRepository) {
        $this->publicationRepository = $publicationRepository;
        $this->utilisateurRepository = $utilisateurRepository;
    }

    public function recupererPublications(): array {
        return $this->publicationRepository->recuperer();
    }

    public function recupererPuublicationsUtilisateur($idUtilisateur): array{
        return $this->publicationRepository->recupererParAuteur($idUtilisateur);
    }

    /**
     * @throws ServiceException
     */
    public function creerPublication($idUtilisateur, $message) : void {
        $utilisateur = $this->utilisateurRepository->recupererParClePrimaire($idUtilisateur);

        if ($utilisateur == null) {
            throw new ServiceException("Il faut être connecté pour publier un feed");
        }
        if ($message == null || $message == "") {
            throw new ServiceException("Le message ne peut pas être vide!");
        }
        if (strlen($message) > 250) {
            throw new ServiceException("Le message ne peut pas dépasser 250 caractères!");
        }

        $publication = Publication::construire($message, $utilisateur);
        $this->publicationRepository->ajouter($publication);
    }
}