# ender/http-foundation

Minimal HTTP request and response objects.

PHP 8.4+, namespace `GalacticShrine\Ender\HttpFoundation\`, package autonome.

JsonResponse encode les données avec JSON_THROW_ON_ERROR et un type application/json par défaut. RedirectResponse fournit Location avec un statut 301/302/303/307/308, valide le format HTTP(S) ou le chemin absolu applicatif et refuse les caractères de contrôle. HttpException porte un statut d'erreur 400–599 ; HttpKernel produit une réponse générique avec ce statut et conserve l'événement d'exception.
