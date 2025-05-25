<?php

namespace TheFeed\Controleur;

use JsonException;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use TheFeed\Lib\ConnexionUtilisateurInterface;
use TheFeed\Lib\ConnexionUtilisateurSession;
use TheFeed\Service\PublicationServiceInterface;
use TheFeed\Service\Exception\ServiceException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class ControleurPublicationAPI extends ControleurGenerique
{

    public function __construct (
        ContainerInterface $container,
        private readonly PublicationServiceInterface $publicationService,
        private readonly ConnexionUtilisateurInterface $connexionUtilisateur
    )
    {
        parent::__construct($container);
    }

    #[Route(path: '/api/publications/{idPublication}', name:'supprimerPublication', methods:["DELETE"])]
    public function supprimer($idPublication): Response
    {
        try {
            $idUtilisateurConnecte = $this->connexionUtilisateur->getIdUtilisateurConnecte();
            $this->publicationService->supprimerPublication($idPublication, $idUtilisateurConnecte);
            return new JsonResponse('', Response::HTTP_NO_CONTENT);
        } catch (ServiceException $exception) {
            return new JsonResponse(["error" => $exception->getMessage()], $exception->getCode());
        }
    }

    #[Route(path: '/api/publications/{idPublication}', name:'afficherDetailsPublication', methods:["GET"])]
    public function afficherDetail($idPublication): Response {
        try {
            $publication = $this->publicationService->recupererPublicationParId($idPublication, false);
            return new JsonResponse($publication, Response::HTTP_OK);
        } catch (ServiceException $exception) {
            return new JsonResponse(["error" => $exception->getMessage()], $exception->getCode());
        }
    }

    #[Route(path: '/api/publications', name:'afficherListePublications', methods:["GET"])]
    public function afficherListe(): Response {
        $publications = $this->publicationService->recupererPublications();
        return new JsonResponse($publications, Response::HTTP_OK);
    }

    #[Route(path: '/api/publications', name:'posterPublication', methods:["POST"])]
    public function posterPublication(Request $request): Response
    {
        try {
            $json = json_decode($request->getContent(), flags: JSON_THROW_ON_ERROR);
            $message = $json->message ?? null;
            $idUtilisateurConnecte = $this->connexionUtilisateur->getIdUtilisateurConnecte();
            $publication = $this->publicationService->creerPublication($idUtilisateurConnecte, $message);
            return new JsonResponse($publication, Response::HTTP_OK);
        } catch (ServiceException $exception) {
            return new JsonResponse(["error" => $exception->getMessage()], $exception->getCode());
        } catch (JsonException $exception) {
            return new JsonResponse(
                ["error" => "Corps de la requête mal formé"],
                Response::HTTP_BAD_REQUEST
            );
        }
    }
}