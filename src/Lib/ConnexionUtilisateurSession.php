<?php

namespace TheFeed\Lib;

use TheFeed\Modele\DataObject\Utilisateur;
use TheFeed\Modele\HTTP\Session;
use TheFeed\Modele\Repository\UtilisateurRepository;

class ConnexionUtilisateurSession implements ConnexionUtilisateurInterface
{
    private static string $cleConnexion = "_utilisateurConnecte";

    // Note : Classe trop couplée avec les sessions
    public function connecter(string $idUtilisateur): void
    {
        $session = Session::getInstance();
        $session->enregistrer(ConnexionUtilisateurSession::$cleConnexion, $idUtilisateur);
    }

    public function estConnecte(): bool
    {
        $session = Session::getInstance();
        return $session->existeCle(ConnexionUtilisateurSession::$cleConnexion);
    }

    public function deconnecter()
    {
        $session = Session::getInstance();
        $session->supprimer(ConnexionUtilisateurSession::$cleConnexion);
    }

    public function getIdUtilisateurConnecte(): ?string
    {
        $session = Session::getInstance();
        if ($session->existeCle(ConnexionUtilisateurSession::$cleConnexion)) {
            return $session->lire(ConnexionUtilisateurSession::$cleConnexion);
        } else
            return null;
    }
}
