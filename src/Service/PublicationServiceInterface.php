<?php

namespace TheFeed\Service;

use TheFeed\Service\Exception\ServiceException;

interface PublicationServiceInterface
{
    public function recupererPublications(): array;

    public function recupererPublicationsUtilisateur($idUtilisateur): array;

    /**
     * @throws ServiceException
     */
    public function creerPublication($idUtilisateur, $message): void;
}