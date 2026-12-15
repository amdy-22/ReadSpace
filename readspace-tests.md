# ReadSpace — Checklist de test

Conseil : garde **deux navigateurs** ouverts (ou un normal + un en navigation privée). Un pour l'admin, un pour un compte lecteur/auteur, ça évite de te déconnecter/reconnecter sans arrêt.

URL de base : `http://localhost/readspace/`

---

## 0. Préparation (à vérifier avant de commencer)

- [ ] `composer install` a bien créé le dossier `vendor/` (PHPMailer + Parsedown)
- [ ] `config/secrets.php` existe et contient tes vraies valeurs (DB, clé API, SMTP)
- [ ] Les tables `password_resets` et `login_attempts` existent dans la base
- [ ] Le dossier `uploads/` existe à la racine et est inscriptible
- [ ] La page d'accueil s'ouvre sans erreur : `http://localhost/readspace/`

---

## 1. Lecture publique (déconnecté)

- [ ] La page d'accueil s'affiche (nav, bandeau défilant, catégories dans la sidebar)
- [ ] Sans article publié, un état vide propre s'affiche (normal au début)
- [ ] La nav montre « Connexion » et « S'inscrire » (pas de cloche, pas d'espace auteur)
- [ ] Cliquer une catégorie dans la sidebar ouvre `category.php` sans erreur
- [ ] Une catégorie vide affiche « Aucun article dans cette catégorie »
- [ ] Ouvrir un slug bidon (`category.php?slug=xxx`) affiche une 404 stylée
- [ ] Ouvrir un article inexistant (`article.php?id=9999`) affiche une 404 stylée

---

## 2. Inscription d'un lecteur

- [ ] Cliquer « S'inscrire »
- [ ] Soumettre avec un mot de passe < 8 caractères → message d'erreur
- [ ] Soumettre avec deux mots de passe différents → message d'erreur
- [ ] Cocher « Je souhaite devenir auteur » fait apparaître le champ Motivation
- [ ] S'inscrire **sans** cocher auteur, avec des infos valides
- [ ] Après inscription, tu es connecté et redirigé vers l'accueil (message de bienvenue)
- [ ] La nav montre maintenant la cloche, ton pseudo, « Devenir auteur », « Déconnexion »
- [ ] (Si SMTP configuré) un email de bienvenue arrive

---

## 3. Connexion / déconnexion

- [ ] Se déconnecter → retour à l'accueil en mode invité
- [ ] Se connecter avec l'**email** → fonctionne
- [ ] Se déconnecter, se reconnecter avec le **nom d'utilisateur** → fonctionne aussi
- [ ] Saisir un mauvais mot de passe → « Identifiant ou mot de passe incorrect »
- [ ] Se tromper 5 fois de suite → message « Trop de tentatives échouées »
- [ ] Attendre (ou vider `login_attempts`) puis se reconnecter → OK

### Mot de passe oublié
- [ ] Sur le login, cliquer « Mot de passe oublié ? »
- [ ] Saisir un email inexistant → message neutre (ne révèle pas si le compte existe)
- [ ] Saisir ton vrai email → même message ; (si SMTP) un email avec lien arrive
- [ ] Ouvrir le lien reçu → formulaire de nouveau mot de passe
- [ ] Rouvrir le **même** lien après usage → « lien invalide ou expiré »
- [ ] Se connecter avec le nouveau mot de passe → OK

---

## 4. Devenir auteur (compte lecteur connecté)

- [ ] Cliquer « Devenir auteur »
- [ ] Soumettre une motivation < 30 caractères → message d'erreur
- [ ] Soumettre une motivation valide → « Demande envoyée »
- [ ] Recharger la page → l'état « Demande en cours d'examen » s'affiche
- [ ] (Admin) la cloche/dashboard admin signale une nouvelle demande

---

## 5. Admin — demandes d'auteur (2e navigateur)

- [ ] Se connecter en admin (`admin@readspace.com`) → redirigé vers `admin/dashboard.php`
- [ ] La demande du lecteur apparaît dans « Demandes auteur en attente »
- [ ] **Test refus** : refuser une demande avec un motif → l'utilisateur repasse « refusée » et peut resoumettre
- [ ] **Test approbation** : approuver la demande
- [ ] Côté lecteur, **recharger une page** : la nav passe de « Devenir auteur » à « ✍️ Écrire » **sans reconnexion** (test de la session rafraîchie)

---

## 6. Auteur — rédaction et brouillon

- [ ] Aller sur l'espace auteur (« Écrire » ou `author/dashboard.php`)
- [ ] Ouvrir l'éditeur
- [ ] Saisir **seulement un titre**, cliquer « Sauvegarder brouillon » → enregistré
- [ ] Le brouillon apparaît dans le dashboard avec le statut « Brouillon »
- [ ] « Modifier » rouvre le brouillon avec le contenu
- [ ] Ajouter une **image de couverture** (< 3 Mo) et re-sauvegarder → l'aperçu s'affiche
- [ ] Écrire un contenu avec titre `##`, gras `**`, une liste `-`, un **lien** `[texte](https://exemple.com)` et un petit tableau
- [ ] Le compteur de caractères et l'estimation de lecture se mettent à jour

---

## 7. Modération (le cœur)

Le comportement dépend de ta clé API :

**Avec une clé API valide :**
- [ ] Soumettre un article normal (≥ 2500 caractères) → publié directement, redirection accueil
- [ ] Soumettre un article contenant un terme sensible (ex. « attentat ») → passe en « En attente »
- [ ] Soumettre un texte clairement problématique → refusé avec explication

**Test du fail-closed (sans clé ou clé invalide) :**
- [ ] Couper la clé API (ou le réseau) et soumettre un article → il part en « En attente » (jamais publié tout seul)

---

## 8. Admin — modération manuelle

- [ ] Aller sur `admin/dashboard.php` puis « Modération » (ou `admin/review.php`)
- [ ] Les articles « En attente » sont listés avec score IA et signalements
- [ ] Cliquer « Examiner → » ouvre le détail avec le contenu complet
- [ ] **Publier** un article en attente → il apparaît sur l'accueil, l'auteur reçoit une notification
- [ ] **Refuser** un autre avec un motif → l'auteur est notifié, statut « Refusé »

---

## 9. Page article (contenu publié)

- [ ] Ouvrir un article publié
- [ ] Le **rendu Parsedown** est correct : titres, gras, liste, **lien cliquable**, tableau
- [ ] La barre de progression avance au défilement
- [ ] L'encadré auteur et les articles similaires s'affichent
- [ ] **Vues** : recharger la page plusieurs fois → le compteur **n'augmente pas** (1 par session)

---

## 10. Réactions et commentaires

En **invité** (navigation privée) :
- [ ] Cliquer « J'aime » → redirigé vers la page d'**inscription**
- [ ] S'inscrire → tu reviens **sur l'article** où tu voulais réagir
- [ ] Cliquer « J'aime » (connecté) → le compteur augmente, le bouton passe à « Aimé »
- [ ] Recliquer → le like s'enlève (bascule)
- [ ] Poster un commentaire → il apparaît en haut de la liste
- [ ] Le nombre de réactions et de commentaires s'affiche aussi sur les **cartes** de l'accueil

---

## 11. Notifications

- [ ] La cloche affiche une pastille avec le nombre de non-lues (ex. après publication/refus)
- [ ] Cliquer la cloche ouvre `notifications.php`
- [ ] Les non-lues sont mises en évidence, puis marquées lues (la cloche se vide)
- [ ] Une notification d'article publié est cliquable et mène à l'article
- [ ] La cloche est présente aussi sur les barres auteur et admin

---

## 12. Catégories, pagination, recherche

- [ ] Publier assez d'articles pour dépasser 12 (ou baisser `$perPage` temporairement)
- [ ] Accueil : les liens « Précédent / Suivant » apparaissent et fonctionnent
- [ ] Catégorie : le compteur du titre montre le **total**, pas seulement la page
- [ ] Barre de recherche (nav) : chercher un mot du titre → résultats corrects
- [ ] Chercher le nom d'un auteur → ses articles remontent
- [ ] Chercher un mot inexistant → « Aucun résultat »

---

## 13. Profil

- [ ] Ouvrir `profile.php` (via son pseudo dans la nav)
- [ ] Modifier la bio → enregistré, visible immédiatement
- [ ] Téléverser une **photo de profil** (fichier) → l'avatar s'affiche partout (nav commentaires, encadré auteur)
- [ ] Cocher « Retirer ma photo » → l'avatar redevient l'initiale
- [ ] (Auteur) les stats et la liste des articles récents s'affichent

---

## 14. Édition / suppression d'un article publié

- [ ] Dans le dashboard auteur, « Modifier » sur un article **publié**
- [ ] Un bandeau prévient que la modif repassera par la modération ; le bouton dit « Mettre à jour »
- [ ] Mettre à jour → l'article est re-modéré ; s'il reste publié, il **garde sa date d'origine**
- [ ] « Supprimer » (avec confirmation) retire l'article, ses likes et commentaires

---

## 15. Modération des commentaires (admin)

- [ ] Aller sur `admin/comments.php` (lien « Commentaires » dans la nav admin)
- [ ] « Masquer » un commentaire → il disparaît de la page article
- [ ] « Réafficher » → il revient
- [ ] « Supprimer » (avec confirmation) → il disparaît définitivement

---

## 16. Contrôles de sécurité (rapides)

- [ ] Déconnecté, ouvrir directement `author/write.php` → redirigé vers login
- [ ] Déconnecté, ouvrir directement `admin/dashboard.php` → redirigé vers login
- [ ] Connecté en lecteur simple, ouvrir `admin/dashboard.php` → renvoyé à l'accueil
- [ ] Un lien de retour après login (`login.php?redirect=...`) ne fonctionne que vers l'interne
- [ ] Après déconnexion, le bouton « Précédent » du navigateur ne redonne pas accès aux pages protégées

---

## Notes

- Sans SMTP configuré, tous les envois d'emails échouent en silence (les fonctions renvoient `false`) sans bloquer les pages. Les notifications internes, elles, fonctionnent quand même.
- Sans clé API valide, la modération bascule tout en « En attente » : c'est le fail-closed, ce n'est pas un bug.
- Pense à repasser `$perPage` à 12 si tu l'as baissé pour tester la pagination.
