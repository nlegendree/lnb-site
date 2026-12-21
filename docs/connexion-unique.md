# Connexion unique avec l'espace ligue

Un membre du bureau se connecte à WordPress, et son compte ouvre aussi l'outil de la commission sportive (dépôt
`lnb-calendar`). Essai réussi en local le 21 décembre 2026 (WordPress dans Playground, outil avec les données de
démonstration) ; rien n'est en service.

## Comment ça marche

- WordPress dit **qui** est la personne ; l'outil garde ses **droits** (rôle, compétitions). Un compte WordPress sans
  compte dans l'outil n'y entre pas, et un message le dit.
- La première fois, l'outil retrouve le compte par l'adresse e-mail, puis retient le numéro du compte WordPress : si
  l'adresse change de mains, elle n'ouvre rien.
- La session de l'outil ouverte ainsi dure un jour, contre 30 avec son propre mot de passe.
- Le mot de passe de l'outil reste valable : c'est le secours si WordPress est en panne.
- Dans WordPress, « Espace ligue » (barre du haut) ouvre l'outil, déjà connecté.

- « Espace ligue », sur le site, mène à `/espace-ligue/` : connexion, puis « Commission sportive » ou « Modifier le site ».
  Un compte qui ne peut pas modifier le site va droit à l'outil.

## Réglages

1. Installer l'extension « OpenID Connect Server » (essayée en version 2.0.3).
2. Fabriquer les clés et le secret, à garder hors du site et hors du dépôt :

   ```
   openssl genrsa -out oidc.key 4096
   openssl rsa -in oidc.key -pubout -out oidc.pub
   openssl rand -hex 32
   ```

3. Dans `wp-config.php` :

   ```php
   define( 'OIDC_PRIVATE_KEY', file_get_contents( '/dossier-hors-du-site/oidc.key' ) );
   define( 'OIDC_PUBLIC_KEY', file_get_contents( '/dossier-hors-du-site/oidc.pub' ) );
   define( 'LNB_OUTIL_SECRET', '…' );
   ```

4. Dans « Infos de la ligue », donner l'adresse de l'espace ligue.
5. Côté outil, variables `LNB_WP_URL` (adresse du site, en https) et `LNB_WP_SECRET` (le même secret).

Sans ces réglages, rien ne change, ni sur le site ni dans l'outil.

## Reste à voir

- L'hébergement : l'outil doit pouvoir joindre le site, et le pare-feu de Wordfence laisser passer `/wp-json/openid-connect/`.
- Se déconnecter de l'outil ne déconnecte pas de WordPress, et inversement.
- Une personne retirée de WordPress garde sa session de l'outil jusqu'à un jour ; retirer son compte dans l'outil est immédiat.
- Délier un compte de l'outil de son compte WordPress se fait à la main (`wordpress_id` dans `data/accounts.json`).
