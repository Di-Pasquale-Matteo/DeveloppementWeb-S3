<?php

namespace TheFeed\Controleur;

use Symfony\Component\Routing\Attribute\Route;
use TheFeed\Lib\ConnexionUtilisateurInterface;
use TheFeed\Lib\ConnexionUtilisateurSession;
use TheFeed\Lib\MessageFlash;
use TheFeed\Modele\DataObject\Publication;
use TheFeed\Modele\Repository\PublicationRepository;
use Symfony\Component\HttpFoundation\Response;
use TheFeed\Service\Exception\ServiceException;
use TheFeed\Service\PublicationService;
use TheFeed\Service\PublicationServiceInterface;

use Symfony\Component\DependencyInjection\ContainerInterface;

class ControleurPublication extends ControleurGenerique
{

    public function __construct(ContainerInterface $container, private PublicationServiceInterface $publicationService, private readonly ConnexionUtilisateurInterface $connexionUtilisateur) {
        parent::__construct($container);
    }

    #[Route(path: '/', name:'/', methods:["GET"])]
    #[Route(path: '/publications', name:'afficherListe', methods:["GET"])]
    public function afficherListe(): Response
    {
        $publications = $this->publicationService->recupererPublications();
//        return (new ControleurGenerique())->afficherVue('vueGenerale.php', [
//            "publications" => $publications,
//            "pagetitle" => "The Feed",
//            "cheminVueBody" => "publication/liste.php"
//        ]);
        return $this->afficherTwig("publication/feed.html.twig", ["publications" => $publications]);
    }

    #[Route(path: '/publications', name:'creerDepuisFormulaire', methods:["POST"])]
    public function creerDepuisFormulaire(): Response
    {
        $idUtilisateurConnecte = $this->connexionUtilisateur->getIdUtilisateurConnecte();
        $message = $_POST['message'];

        try {
            $this->publicationService->creerPublication($idUtilisateurConnecte, $message);
            return $this->rediriger('creerDepuisFormulaire');
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
        }
        return $this->rediriger('afficherListe');
    }


}