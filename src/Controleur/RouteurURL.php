<?php

namespace TheFeed\Controleur;


use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\UrlHelper;
use Symfony\Component\HttpKernel\Controller\ContainerControllerResolver;
use Symfony\Component\Routing\Exception\MethodNotAllowedException;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\HttpKernel\Controller\ArgumentResolver;
use TheFeed\Lib\ConnexionUtilisateurSession;
use TheFeed\Lib\Conteneur;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\Routing\Loader\AttributeDirectoryLoader;
use TheFeed\Lib\AttributeRouteControllerLoader;

use TheFeed\Lib\MessageFlash;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

//TD4
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

class RouteurURL
{
    public static function traiterRequete(Request $requete): Response
    {


        $contexteRequete = (new RequestContext())->fromRequest($requete);



        //TD4
        $conteneur = new ContainerBuilder();
//On indique au FileLocator de chercher à partir du dossier de configuration
        $loader = new YamlFileLoader($conteneur, new FileLocator(__DIR__."/../Configuration"));
//On remplit le conteneur avec les données fournies dans le fichier de configuration
        $loader->load("conteneur.yml");
        $conteneur->setParameter('project_root', __DIR__.'/../..');
        //TD4


        $fileLocator = new FileLocator(__DIR__);
        $attrClassLoader = new AttributeRouteControllerLoader();
        $routes = (new AttributeDirectoryLoader($fileLocator, $attrClassLoader))->load(__DIR__);

        $generateurUrl = new UrlGenerator($routes, $contexteRequete);
        $assistantUrl = new UrlHelper(new RequestStack(), $contexteRequete);

        $conteneur->set(UrlGenerator::class, $generateurUrl);

        Conteneur::ajouterService("generateurUrl", $generateurUrl);

        $twig=$conteneur->get('Twig\Environment');
        $twig->addFunction(new TwigFunction('route', $generateurUrl->generate(...)));
        $twig->addFunction(new TwigFunction('asset', $assistantUrl->getAbsoluteUrl(...)));
        $twig->addGlobal('connexionUtilisateur', new ConnexionUtilisateurSession());
        $twig->addGlobal('messagesFlash', new MessageFlash());

        try {
// NoConfigurationException MethodNotAllowedException ResourceNotFoundException
            $associateurUrl = new UrlMatcher($routes, $contexteRequete);
            $donneesRoute = $associateurUrl->match($requete->getPathInfo());

            $requete->attributes->add($donneesRoute);
// BadRequestException
            $resolveurDeControleur = new ContainerControllerResolver($conteneur);
            $controleur = $resolveurDeControleur->getController($requete);
// RuntimeException
            $resolveurDArguments = new ArgumentResolver();
            $arguments = $resolveurDArguments->getArguments($requete, $controleur);

            $reponse = call_user_func_array($controleur, $arguments);
        } catch (MethodNotAllowedException $exception) {
            // Remplacez xxx par le bon code d'erreur
            $reponse = $conteneur->get("TheFeed\Controleur\ControleurGenerique")->afficherErreur($exception->getMessage(), 405);
        } catch (ResourceNotFoundException $exception) {
            // Remplacez xxx par le bon code d'erreur
            $reponse = $conteneur->get("TheFeed\Controleur\ControleurGenerique")->afficherErreur($exception->getMessage(), 404);
        } catch (\Exception $exception) {
            $reponse = $conteneur->get("TheFeed\Controleur\ControleurGenerique")->afficherErreur($exception->getMessage());
        }
        return $reponse;
    }
}