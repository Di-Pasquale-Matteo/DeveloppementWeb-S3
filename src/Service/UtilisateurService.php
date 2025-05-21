<?php

namespace TheFeed\Service;

use TheFeed\Lib\ConnexionUtilisateur;
use TheFeed\Lib\MotDePasse;
use TheFeed\Modele\DataObject\Utilisateur;
use TheFeed\Modele\Repository\UtilisateurRepository;
use TheFeed\Modele\Repository\UtilisateurRepositoryInterface;
use TheFeed\Service\Exception\ServiceException;

class UtilisateurService implements UtilisateurServiceInterface
{

    private UtilisateurRepository $utilisateurRepository;

    public function __construct(UtilisateurRepositoryInterface $utilisateurRepository, private String $dossierPhotoDeProfil, private FileMovingServiceInterface $fileMovingService) {
        $this->utilisateurRepository = $utilisateurRepository;
    }

    /**
     * @throws ServiceException
     */
    public function recupererUtilisateurParId($idUtilisateur, $autoriserNull): ?Utilisateur {
        $utilisateur = $this->utilisateurRepository->recupererParClePrimaire($idUtilisateur);
        if (!$autoriserNull && $utilisateur == null) {
            throw new ServiceException("L'utilisateur n'existe pas!");
        }
        return $utilisateur;
    }

    /**
     * @throws ServiceException
     */
    public function creerUtilisateur($login, $motDePasse, $email, $donneesPhotoDeProfil): void {
        if (
            isset($login) && isset($motDePasse) && isset($email)
            && isset($donneesPhotoDeProfil)
        ) {
            if (strlen($login) < 4 || strlen($login) > 20) {
                throw new ServiceException("Le login doit être compris entre 4 et 20 caractères!");
            }
            if (!preg_match("#^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,20}$#", $motDePasse)) {
                throw new ServiceException("Mot de passe invalide!");
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new ServiceException("L'adresse mail est incorrecte!");
            }

            $utilisateur = $this->utilisateurRepository->recupererParLogin($login);
            if ($utilisateur != null) {
                throw new ServiceException("Ce login est déjà pris!");
            }

            $utilisateur = $this->utilisateurRepository->recupererParEmail($email);
            if ($utilisateur != null) {
                throw new ServiceException("Un compte est déjà enregistré avec cette adresse mail!");
            }

            $mdpHache = MotDePasse::hacher($motDePasse);

            // On récupère l'extension du fichier
            $explosion = explode('.', $donneesPhotoDeProfil['name']);
            $extensionFichier = end($explosion);
            if (!in_array($extensionFichier, ['png', 'jpg', 'jpeg'])) {
                throw new ServiceException("La photo de profil n'est pas au bon format!");
            }
            // La photo de profil sera enregistrée avec un nom de fichier aléatoire
            $nomFichierPhoto = uniqid() . '.' . $extensionFichier;
            $source = $donneesPhotoDeProfil['tmp_name'];
            $destination = "$this->dossierPhotoDeProfil/$nomFichierPhoto";
            $this->fileMovingService->moveFile($source, $destination);

            $utilisateur = Utilisateur::construire($login, $mdpHache, $email, $nomFichierPhoto);
            $this->utilisateurRepository->ajouter($utilisateur);
        } else {
            throw new ServiceException("Login, nom, prenom ou mot de passe manquant.");
        }
    }

    /**
     * @throws ServiceException
     */
    public function connecterUtilisateur($login, $motDePasse): void {
        if (!(isset($login) && isset($motDePasse))) {
            throw new ServiceException("Login ou mot de passe manquant.");
        }

        /** @var Utilisateur $utilisateur */
        $utilisateur = $this->utilisateurRepository->recupererParLogin($login);

        if ($utilisateur == null) {
            throw new ServiceException("Login inconnu.");
        }

        if (!MotDePasse::verifier($motDePasse, $utilisateur->getMdpHache())) {
            throw new ServiceException("Mot de passe incorrect.");
        }

        ConnexionUtilisateur::connecter($utilisateur->getIdUtilisateur());
    }

    /**
     * @throws ServiceException
     */
    public function deconnecterUtilisateur(): void {
        if (!ConnexionUtilisateur::estConnecte()) {
            throw new ServiceException("Utilisateur non connecté.");
        }
        ConnexionUtilisateur::deconnecter();
    }
}