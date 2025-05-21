<?php

namespace TheFeed\Controleur;

use Symfony\Component\HttpFoundation\RedirectResponse;
use TheFeed\Lib\MessageFlash;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;
use Symfony\Component\DependencyInjection\ContainerInterface;

class  ControleurGenerique {

    public function __construct(private ContainerInterface $container){}

    protected function afficherVue(string $cheminVue, array $parametres = []): Response
    {
        extract($parametres);
        $messagesFlash = MessageFlash::lireTousMessages();
        ob_start();
        require __DIR__ . "/../vue/$cheminVue";
        $corpsReponse = ob_get_clean();
        return new Response($corpsReponse);
    }

    // https://stackoverflow.com/questions/768431/how-do-i-make-a-redirect-in-php
    protected function rediriger(string $route = "/", array $parametres = []): RedirectResponse
    {
        global $generateurUrl;
        $generateurUrl = $this->container->get("Symfony\Component\Routing\Generator\UrlGenerator");
        $url = $generateurUrl->generate($route);
        foreach ($parametres as $key => $value) {
            $url = str_replace("{" . $key . "}", $value, $url);
        }

        // L'en-tête 'Location' permet d'effectuer une redirection
        // https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/Location
        return new RedirectResponse($url);
    }

    public function afficherErreur($messageErreur = "", $statusCode = 400): Response
    {
//        $reponse = ControleurGenerique::afficherVue('vueGenerale.php', [
//            "pagetitle" => "Problème",
//            "cheminVueBody" => "erreur.php",
//            "errorMessage" => $messageErreur
//        ]);
        $reponse = ControleurGenerique::afficherTwig("erreur.html.twig",["messageErreur" => $messageErreur]);

        $reponse->setStatusCode($statusCode);
        return $reponse;
    }

    protected function afficherTwig(string $cheminVue, array $parametres = []): Response
    {
        /** @var Environment $twig */
        $twig = $this->container->get("Twig\Environment");
        $corpsReponse = $twig->render($cheminVue, $parametres);
        return new Response($corpsReponse);
    }

}