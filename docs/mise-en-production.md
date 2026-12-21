# Mise en production

Rien n'est fait à ce jour : la ligue doit d'abord donner les accès. Ce document liste les étapes, il sera complété.

## Ce qu'il faut obtenir de la ligue

- L'accès à l'espace client OVH (hébergement, base de données, sauvegardes).
- Un compte administrateur WordPress.
- Son accord sur le tri du contenu (articles écartés, noms et photos) et sur les pages retirées.
- Les infos marquées [À CONFIRMER] : adresse e-mail publique, contacts, mentions légales.

## Étapes

1. **Sauvegarder** les fichiers et la base, et vérifier que la sauvegarde se restaure.
2. **Travailler sur une copie** du site, jamais directement sur le site en ligne.
3. **Mettre à jour PHP et WordPress.** Le site tourne en WordPress 5.1 (relevé du 15 décembre 2026) ; le thème demande
   WordPress 7.1 et PHP 8.1. Désactiver d'abord les extensions qui ne servent plus.
4. **Installer** Twenty Twenty-Five, puis les deux ZIP de `tools/paquets.sh` (thème LNB, extension LNB Core), et
   Contact Form 7.
5. **Mettre en place les pages** : compositions `lnb/...-contenu` dans les pages existantes, pages nouvelles, clubs,
   formulaire de contact. Le script de reprise reste à écrire ; l'aperçu le fait aujourd'hui dans le blueprint.
6. **Régler** l'adresse du calendrier et de l'espace ligue, puis forcer le passage en `https`.
7. **Vérifier** : toutes les adresses de `docs/adresses-des-pages.md`, le formulaire, l'accueil sur téléphone.
8. **Mettre en ligne**, en gardant l'ancienne version prête à être remise.

## À décider avant

- L'hébergement : l'outil du calendrier est en Python, que l'hébergement OVH actuel ne fait pas tourner.
- La connexion unique entre WordPress et l'espace ligue : proposée, pas encore essayée.
