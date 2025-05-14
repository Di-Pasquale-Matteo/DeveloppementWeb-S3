<?php

namespace TheFeed\Controleur;

use Symfony\Component\Routing\Attribute\Route;
use TheFeed\Configuration\Configuration;
use TheFeed\Lib\ConnexionUtilisateur;
use TheFeed\Lib\MessageFlash;
use TheFeed\Lib\MotDePasse;
use TheFeed\Modele\DataObject\Utilisateur;
use TheFeed\Modele\Repository\PublicationRepository;
use TheFeed\Modele\Repository\UtilisateurRepository;

use Symfony\Component\Routing\Generator\UrlGenerator;
use TheFeed\Lib\Conteneur;
use Symfony\Component\HttpFoundation\Response;
use TheFeed\Service\Exception\ServiceException;
use TheFeed\Service\PublicationService;
use TheFeed\Service\UtilisateurService;

/** @var UrlGenerator $generateurUrl */
$generateurUrl = Conteneur::recupererService("generateurUrl");

class ControleurUtilisateur extends ControleurGenerique
{

    public static function afficherErreur($messageErreur = "", $controleur = ""): Response
    {
        return parent::afficherErreur($messageErreur, "utilisateur");
    }

    public static function afficherPublications($idUtilisateur = null): Response
    {
        try {
            $utilisateur = (new UtilisateurService)->recupererUtilisateurParId($idUtilisateur, false);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return ControleurUtilisateur::rediriger("afficherListe");
        }
        $publications = (new PublicationService)->recupererPuublicationsUtilisateur($idUtilisateur);
        return ControleurUtilisateur::afficherTwig("utilisateur/page_perso.html.twig", ["publications" => $publications, "loginUtilisateur" => $utilisateur->getLogin()]);
    }

    public static function afficherFormulaireCreation(): Response
    {
//        return ControleurUtilisateur::afficherVue('vueGenerale.php', [
//            "pagetitle" => "Création d'un utilisateur",
//            "cheminVueBody" => "utilisateur/formulaireCreation.php",
//            "method" => Configuration::getDebug() ? "get" : "post",
//        ]);
        return ControleurUtilisateur::afficherTwig("utilisateur/inscription.html.twig");
    }

    public static function creerDepuisFormulaire(): Response
    {
        $login = $_POST['login'] ?? null;
        $motDePasse = $_POST['mot-de-passe'] ?? null;
        $email = $_POST['email'] ?? null;
        $donneesPhotoDeProfil = $_FILES['donnees-photo-de-profil'] ?? null;
        try {
            (new UtilisateurService)->creerUtilisateur($login, $motDePasse, $email, $donneesPhotoDeProfil);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return ControleurUtilisateur::rediriger("afficherFormulaireCreation");
        }
        MessageFlash::ajouter("success", "L'utilisateur a bien été créé !");
        return ControleurUtilisateur::rediriger("afficherListe");
    }

    #[Route(path: '/connexion', name:'afficherFormulaireConnexion', methods:["GET"])]
    public static function afficherFormulaireConnexion(): Response
    {
//        return ControleurUtilisateur::afficherVue('vueGenerale.php', [
//            "pagetitle" => "Formulaire de connexion",
//            "cheminVueBody" => "utilisateur/formulaireConnexion.php",
//            "method" => Configuration::getDebug() ? "get" : "post",
//        ]);
        return ControleurUtilisateur::afficherTwig("utilisateur/connexion.html.twig");
    }

    public static function connecter(): Response
    {
        $login = $_POST['login'] ?? null;
        $motDePasse = $_POST['mot-de-passe'] ?? null;
        try{
            (new UtilisateurService)->connecterUtilisateur($login, $motDePasse);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return ControleurUtilisateur::rediriger("afficherFormulaireConnexion");
        }
        MessageFlash::ajouter("success", "Connexion effectuée.");
        return ControleurUtilisateur::rediriger("afficherListe");
    }

    public static function deconnecter(): Response
    {
        try {
            (new UtilisateurService)->deconnecterUtilisateur();
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return ControleurUtilisateur::rediriger("afficherListe");
        }
        MessageFlash::ajouter("success", "L'utilisateur a bien été déconnecté.");
        return ControleurUtilisateur::rediriger("afficherListe");
    }
}
