<?php

namespace TheFeed\Controleur;


use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\UrlHelper;
use Symfony\Component\Routing\Exception\MethodNotAllowedException;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\HttpKernel\Controller\ArgumentResolver;
use Symfony\Component\HttpKernel\Controller\ControllerResolver;
use TheFeed\Lib\ConnexionUtilisateur;
use TheFeed\Lib\Conteneur;

use TheFeed\Lib\MessageFlash;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

class RouteurURL
{
    public static function traiterRequete()
    {
        $requete = Request::createFromGlobals();
        $contexteRequete = (new RequestContext())->fromRequest($requete);


        $routes = new RouteCollection();
        $route = new Route(
            path: "/publications",
            defaults: [
                "_controller" => "\TheFeed\Controleur\ControleurPublication::afficherListe",
            ], methods: [Request::METHOD_GET],
        );
        $routes->add("afficherListe", $route);
        $route = new Route(
            path: "/publications",
            defaults: [
                "_controller" => "\TheFeed\Controleur\ControleurPublication::creerDepuisFormulaire",
            ], methods: [Request::METHOD_POST],
        );
        $routes->add("creerDepuisFormulaire", $route);

        $route = new Route(
            path: "/",
            defaults: [
                "_controller" => "\TheFeed\Controleur\ControleurPublication::afficherListe",
            ]
        );
        $routes->add("/", $route);

        // Route afficherFormulaireConnexion
        $route = new Route(
            path: "/connexion",
            defaults: [
                "_controller" => "\TheFeed\Controleur\ControleurUtilisateur::afficherFormulaireConnexion",
                // Syntaxes équivalentes
                // "_controller" => ControleurUtilisateur::class . "::afficherFormulaireConnexion",
                // "_controller" => [ControleurUtilisateur::class, "afficherFormulaireConnexion"],
            ],
            methods: [Request::METHOD_GET]
        );
        $routes->add("afficherFormulaireConnexion", $route);

        $route = new Route(
            path: "/connexion",
            defaults: [
                "_controller" => [ControleurUtilisateur::class, 'connecter'],
            ],
            methods: [Request::METHOD_POST]
        );
        $routes->add("connecter", $route);

        $route = new Route(
            path: "/deconnexion",
            defaults: [
                "_controller" => [ControleurUtilisateur::class, 'deconnecter'],
            ],
            methods: [Request::METHOD_GET]
        );
        $routes->add("deconnecter", $route);

        $route = new Route(
            path: "/inscription",
            defaults: [
                "_controller" => [ControleurUtilisateur::class, 'afficherFormulaireCreation'],
            ],
            methods: [Request::METHOD_GET]
        );
        $routes->add("afficherFormulaireCreation", $route);
        $route = new Route(
            path: "/inscription",
            defaults: [
                "_controller" => [ControleurUtilisateur::class, 'creerDepuisFormulaire'],
            ],
            methods: [Request::METHOD_POST]
        );
        $routes->add("creerDepuisFormulaireInscription", $route);


        $route = new Route(
            path: "/utilisateurs/{idUtilisateur}/publications",
            defaults: [
                "_controller" => [ControleurUtilisateur::class, 'afficherPublications'],
            ], methods: [Request::METHOD_GET],
        );
        $routes->add("afficherPublications", $route);

        $generateurUrl = new UrlGenerator($routes, $contexteRequete);
        $assistantUrl = new UrlHelper(new RequestStack(), $contexteRequete);

        Conteneur::ajouterService("generateurUrl", $generateurUrl);
        Conteneur::ajouterService("assistantUrl", $assistantUrl);

        $twigLoader = new FilesystemLoader(__DIR__ . '/../vue/');
        $twig = new Environment(
            $twigLoader,
            [
                'autoescape' => 'html',
                'strict_variables' => true
            ]
        );
        $twig->addFunction(new TwigFunction('route', $generateurUrl->generate(...)));
        $twig->addFunction(new TwigFunction('asset', $assistantUrl->getAbsoluteUrl(...)));
        $twig->addGlobal('utilisateur', ConnexionUtilisateur::getIdUtilisateurConnecte());
        $twig->addGlobal('messagesFlash', new MessageFlash());
        Conteneur::ajouterService("twig", $twig);

        try {
// NoConfigurationException MethodNotAllowedException ResourceNotFoundException
            $associateurUrl = new UrlMatcher($routes, $contexteRequete);
            $donneesRoute = $associateurUrl->match($requete->getPathInfo());

            $requete->attributes->add($donneesRoute);
// BadRequestException
            $resolveurDeControleur = new ControllerResolver();
            $controleur = $resolveurDeControleur->getController($requete);
// RuntimeException
            $resolveurDArguments = new ArgumentResolver();
            $arguments = $resolveurDArguments->getArguments($requete, $controleur);

            $reponse = call_user_func_array($controleur, $arguments);
        } catch (MethodNotAllowedException $exception) {
            // Remplacez xxx par le bon code d'erreur
            $reponse = ControleurGenerique::afficherErreur($exception->getMessage(), 405);
        } catch (ResourceNotFoundException $exception) {
            // Remplacez xxx par le bon code d'erreur
            $reponse = ControleurGenerique::afficherErreur($exception->getMessage(), 404);
        } catch (\Exception $exception) {
            $reponse = ControleurGenerique::afficherErreur($exception->getMessage());
        }
        $reponse->send();
    }
}