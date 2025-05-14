<?php

namespace TheFeed\Controleur;

use Symfony\Component\Routing\Attribute\Route;
use TheFeed\Lib\ConnexionUtilisateur;
use TheFeed\Lib\MessageFlash;
use TheFeed\Modele\DataObject\Publication;
use TheFeed\Modele\Repository\PublicationRepository;
use TheFeed\Modele\Repository\UtilisateurRepository;
use Symfony\Component\HttpFoundation\Response;
use TheFeed\Service\Exception\ServiceException;
use TheFeed\Service\PublicationService;

class ControleurPublication extends ControleurGenerique
{

    #[Route(path: '/', name:'/', methods:["GET"])]
    #[Route(path: '/publications', name:'afficherListe', methods:["GET"])]
    public static function afficherListe(): Response
    {
        $publications = (new PublicationService)->recupererPublications();
//        return ControleurPublication::afficherVue('vueGenerale.php', [
//            "publications" => $publications,
//            "pagetitle" => "The Feed",
//            "cheminVueBody" => "publication/liste.php"
//        ]);
        return ControleurPublication::afficherTwig("publication/feed.html.twig", ["publications" => $publications]);
    }

    #[Route(path: '/publications', name:'creerDepuisFormulaire', methods:["POST"])]
    public static function creerDepuisFormulaire(): Response
    {
        $idUtilisateurConnecte = ConnexionUtilisateur::getIdUtilisateurConnecte();
        $message = $_POST['message'];

        try {
            (new PublicationService)->creerPublication($idUtilisateurConnecte, $message);
            return ControleurPublication::rediriger('creerDepuisFormulaire');
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
        }
        return ControleurPublication::rediriger('afficherListe');
    }


}