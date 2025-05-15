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
use TheFeed\Service\PublicationServiceInterface;
use TheFeed\Service\UtilisateurService;
use TheFeed\Service\UtilisateurServiceInterface;


/** @var UrlGenerator $generateurUrl */
$generateurUrl = Conteneur::recupererService("generateurUrl");

class ControleurUtilisateur extends ControleurGenerique
{

    public function __construct(private UtilisateurServiceInterface $utilisateurService,
        private PublicationServiceInterface $publicationService){}

    #[Route(path: '/utilisateurs/{idUtilisateur}/publications', name:'afficherPublications', methods:["GET"])]
    public function afficherPublications($idUtilisateur = null): Response
    {
        try {
            $utilisateur = $this->utilisateurService->recupererUtilisateurParId($idUtilisateur, false);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return (new ControleurGenerique())->rediriger("afficherListe");
        }
        $publications = $this->publicationService->recupererPuublicationsUtilisateur($idUtilisateur);
        return (new ControleurGenerique())->afficherTwig("utilisateur/page_perso.html.twig", ["publications" => $publications, "loginUtilisateur" => $utilisateur->getLogin()]);
    }

    #[Route(path: '/inscription', name:'afficherFormulaireCreation', methods:["GET"])]
    public function afficherFormulaireCreation(): Response
    {
//        return (new ControleurGenerique())->afficherVue('vueGenerale.php', [
//            "pagetitle" => "Création d'un utilisateur",
//            "cheminVueBody" => "utilisateur/formulaireCreation.php",
//            "method" => Configuration::getDebug() ? "get" : "post",
//        ]);
        return (new ControleurGenerique())->afficherTwig("utilisateur/inscription.html.twig");
    }

    #[Route(path: '/inscription', name:'creerDepuisFormulaireInscription', methods:["POST"])]
    public function creerDepuisFormulaire(): Response
    {
        $login = $_POST['login'] ?? null;
        $motDePasse = $_POST['mot-de-passe'] ?? null;
        $email = $_POST['email'] ?? null;
        $donneesPhotoDeProfil = $_FILES['donnees-photo-de-profil'] ?? null;
        try {
            $this->utilisateurService->creerUtilisateur($login, $motDePasse, $email, $donneesPhotoDeProfil);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return (new ControleurGenerique())->rediriger("afficherFormulaireCreation");
        }
        MessageFlash::ajouter("success", "L'utilisateur a bien été créé !");
        return (new ControleurGenerique())->rediriger("afficherListe");
    }

    #[Route(path: '/connexion', name:'afficherFormulaireConnexion', methods:["GET"])]
    public function afficherFormulaireConnexion(): Response
    {
//        return (new ControleurGenerique())->afficherVue('vueGenerale.php', [
//            "pagetitle" => "Formulaire de connexion",
//            "cheminVueBody" => "utilisateur/formulaireConnexion.php",
//            "method" => Configuration::getDebug() ? "get" : "post",
//        ]);
        return (new ControleurGenerique())->afficherTwig("utilisateur/connexion.html.twig");
    }

    #[Route(path: '/connexion', name:'connecter', methods:["POST"])]
    public function connecter(): Response
    {
        $login = $_POST['login'] ?? null;
        $motDePasse = $_POST['mot-de-passe'] ?? null;
        try{
            $this->utilisateurService->connecterUtilisateur($login, $motDePasse);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return (new ControleurGenerique())->rediriger("afficherFormulaireConnexion");
        }
        MessageFlash::ajouter("success", "Connexion effectuée.");
        return (new ControleurGenerique())->rediriger("afficherListe");
    }

    #[Route(path: '/deconnexion', name:'deconnecter', methods:["GET"])]
    public function deconnecter(): Response
    {
        try {
            $this->utilisateurService->deconnecterUtilisateur();
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return (new ControleurGenerique())->rediriger("afficherListe");
        }
        MessageFlash::ajouter("success", "L'utilisateur a bien été déconnecté.");
        return (new ControleurGenerique())->rediriger("afficherListe");
    }
}
