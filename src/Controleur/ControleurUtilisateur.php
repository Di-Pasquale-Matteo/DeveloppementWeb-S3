<?php

namespace TheFeed\Controleur;

use Symfony\Component\Routing\Attribute\Route;
use TheFeed\Configuration\Configuration;
use TheFeed\Lib\ConnexionUtilisateurInterface;
use TheFeed\Lib\ConnexionUtilisateurSession;
use TheFeed\Lib\MessageFlash;
use TheFeed\Lib\MotDePasse;
use TheFeed\Modele\DataObject\Utilisateur;
use TheFeed\Modele\Repository\PublicationRepository;
use TheFeed\Modele\Repository\UtilisateurRepository;

use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\HttpFoundation\Response;
use TheFeed\Service\Exception\ServiceException;
use TheFeed\Service\PublicationService;
use TheFeed\Service\PublicationServiceInterface;
use TheFeed\Service\UtilisateurService;
use TheFeed\Service\UtilisateurServiceInterface;

use Symfony\Component\DependencyInjection\ContainerInterface;

class ControleurUtilisateur extends ControleurGenerique
{

    public function __construct(
        ContainerInterface $container,
        private UtilisateurServiceInterface $utilisateurService,
        private PublicationServiceInterface $publicationService,
        private readonly ConnexionUtilisateurInterface $connexionUtilisateurSession,
        private readonly ConnexionUtilisateurInterface $connexionUtilisateurJWT){
        parent::__construct($container);
    }

    #[Route(path: '/utilisateurs/{idUtilisateur}/publications', name:'afficherPublications', methods:["GET"])]
    public function afficherPublications($idUtilisateur = null): Response
    {
        try {
            $utilisateur = $this->utilisateurService->recupererUtilisateurParId($idUtilisateur, false);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->rediriger("afficherListe");
        }
        $publications = $this->publicationService->recupererPublicationsUtilisateur($idUtilisateur);
        return $this->afficherTwig("utilisateur/page_perso.html.twig", ["publications" => $publications, "loginUtilisateur" => $utilisateur->getLogin()]);
    }

    #[Route(path: '/inscription', name:'afficherFormulaireCreation', methods:["GET"])]
    public function afficherFormulaireCreation(): Response
    {
//        return (new ControleurGenerique())->afficherVue('vueGenerale.php', [
//            "pagetitle" => "Création d'un utilisateur",
//            "cheminVueBody" => "utilisateur/formulaireCreation.php",
//            "method" => Configuration::getDebug() ? "get" : "post",
//        ]);
        return $this->afficherTwig("utilisateur/inscription.html.twig");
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
            return $this->rediriger("afficherFormulaireCreation");
        }
        MessageFlash::ajouter("success", "L'utilisateur a bien été créé !");
        return $this->rediriger("afficherListe");
    }

    #[Route(path: '/connexion', name:'afficherFormulaireConnexion', methods:["GET"])]
    public function afficherFormulaireConnexion(): Response
    {
//        return (new ControleurGenerique())->afficherVue('vueGenerale.php', [
//            "pagetitle" => "Formulaire de connexion",
//            "cheminVueBody" => "utilisateur/formulaireConnexion.php",
//            "method" => Configuration::getDebug() ? "get" : "post",
//        ]);
        return $this->afficherTwig("utilisateur/connexion.html.twig");
    }

    #[Route(path: '/connexion', name:'connecter', methods:["POST"])]
    public function connecter(): Response
    {
        $login = $_POST['login'] ?? null;
        $motDePasse = $_POST['mot-de-passe'] ?? null;
        try{
            $idUtilisateur = $this->utilisateurService->verifierIdentifiantUtilisateur($login, $motDePasse);
            $this->connexionUtilisateurSession->connecter($idUtilisateur);
            $this->connexionUtilisateurJWT->connecter($idUtilisateur);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->rediriger("afficherFormulaireConnexion");
        }
        MessageFlash::ajouter("success", "Connexion effectuée.");
        return $this->rediriger("afficherListe");
    }

    #[Route(path: '/deconnexion', name:'deconnecter', methods:["GET"])]
    public function deconnecter(): Response
    {
        if (!$this->connexionUtilisateurSession->estConnecte() && !$this->connexionUtilisateurJWT->estConnecte()) {
            MessageFlash::ajouter("error", "Utilisateur non connecté.");
            return $this->rediriger('afficherListe');
        }
        $this->connexionUtilisateurSession->deconnecter();
        $this->connexionUtilisateurJWT->deconnecter();
        MessageFlash::ajouter("success", "L'utilisateur a bien été déconnecté.");
        return $this->rediriger('afficherListe');
    }
}
