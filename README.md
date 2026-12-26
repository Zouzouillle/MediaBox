# MediaBox
Projet 1sio

Lien commits :
https://github.com/Zouzouillle/MediaBox/commits

## Documentation des fonctions

Les fonctions ci-dessous proviennent de `includes/fonctions.php` et utilisent la constante `FICHIER_GED = 'data/ressources.txt'`.

### `lire($filtre='')`
* **Rôle :** Lit toutes les ressources enregistrées dans `data/ressources.txt` (en gérant les valeurs multilignes entre guillemets et la séparation par lignes vides), puis applique un filtre par mots-clés si un filtre est fourni. Affiche un message d'erreur et arrête le script (`exit`) si le fichier n'existe pas ou contient une ligne à la syntaxe invalide.
* **Paramètres :** `$filtre` (chaîne de caractères, optionnel, valeur par défaut `''`) — mots-clés saisis par l'utilisateur, séparés par des virgules.
* **Valeur retournée :** Un tableau (`array`) contenant les ressources lues (ou filtrées), ou un tableau vide `[]` si aucune ressource ne correspond.
* **Effet sur les fichiers :** Lecture seule de `data/ressources.txt` (aucune modification).

### `ecrire(array $documents)`
* **Rôle :** Convertit les retours à la ligne Windows (`\r\n`) en Unix (`\n`), formate chaque ressource en lignes `clé:"valeur"` séparées par une ligne vide, et sauvegarde l'ensemble.
* **Paramètres :** `$documents` (`array`, obligatoire) — tableau contenant toutes les ressources à enregistrer.
* **Valeur retournée :** Aucune.
* **Effet sur les fichiers :** Écrase et réécrit entièrement `data/ressources.txt` avec `file_put_contents()`.

### `getDocumentById($id)`
* **Rôle :** Recherche une ressource précise à partir de son identifiant en appelant `lire()` et en parcourant la liste.
* **Paramètres :** `$id` (obligatoire) — identifiant de la ressource recherchée (comparaison souple `==`).
* **Valeur retournée :** Le tableau associatif de la ressource trouvée, ou `null` si aucun identifiant ne correspond.
* **Effet sur les fichiers :** Lecture indirecte de `data/ressources.txt` via `lire()` (aucune modification).

### `ajouter(array $document)`
* **Rôle :** Calcule un nouvel identifiant (`max` des ID existants + 1, ou `1` si le fichier est vide), place la clé `'id'` en première position, ajoute la ressource au tableau et sauvegarde.
* **Paramètres :** `$document` (`array`, obligatoire) — tableau associatif représentant la nouvelle ressource.
* **Valeur retournée :** Le nouvel identifiant généré (`$nouvelId`).
* **Effet sur les fichiers :** Lit puis réécrit `data/ressources.txt` via `ecrire()` (ne gère pas l'upload dans `uploads/`, effectué dans `ajouter.php`).

### `modifier($id, array $document)`
* **Rôle :** Parcourt la liste par référence (`&$doc`) et met à jour uniquement les champs fournis pour la ressource ayant l'ID `$id`, sans jamais modifier `'id'` ni supprimer les clés absentes (comme `type`).
* **Paramètres :** `$id` (obligatoire, identifiant de la ressource) ; `$document` (`array`, obligatoire, clés/valeurs à mettre à jour).
* **Valeur retournée :** Booléen (`true` si la ressource a été trouvée et modifiée, `false` sinon).
* **Effet sur les fichiers :** Lit puis réécrit `data/ressources.txt` via `ecrire()` uniquement si la ressource a été modifiée. N'agit pas sur `uploads/`.

### `supprimer($id)`
* **Rôle :** Reconstruit la liste sans la ressource correspondant à `$id` et supprime également son fichier physique s'il s'agit d'un document.
* **Paramètres :** `$id` (obligatoire) — identifiant de la ressource à supprimer.
* **Valeur retournée :** Booléen (`true` si une ressource a été supprimée, `false` sinon).
* **Effet sur les fichiers :** Supprime `uploads/<fichier>` via `unlink()` s'il existe et si `'fichier'` n'est pas vide, puis réécrit `data/ressources.txt` via `ecrire()` si la suppression a eu lieu.

### `normaliser(string $texte): string`
* **Rôle :** Prépare une chaîne pour des comparaisons insensibles aux espaces en début/fin (`trim()`), à la casse (`mb_strtolower()`) et aux accents (via `Normalizer::FORM_D` + expression régulière si l'extension `intl` est présente, sinon avec un tableau de secours `strtr()`).
* **Paramètres :** `$texte` (`string`, obligatoire) — texte à normaliser.
* **Valeur retournée :** La chaîne normalisée (`string`).
* **Effet sur les fichiers :** Aucun.

### `extension(string $nomFichier)`
* **Rôle :** Récupère l'extension d'un fichier (sans le point) grâce à `pathinfo()` et la convertit en minuscules.
* **Paramètres :** `$nomFichier` (`string`, obligatoire) — nom du fichier.
* **Valeur retournée :** L'extension en minuscules (`string`), ou une chaîne vide si le fichier n'a pas d'extension.
* **Effet sur les fichiers :** Aucun.

## Choix ergonomiques et techniques

* **Format de l'argument de `lire($filtre='')` :** Le filtre est passé sous forme de chaîne de caractères (valeur par défaut vide) directement depuis `$_GET['recherche'] ?? ''`. Cela garde `index.php` simple et conserve la compatibilité avec les appels `lire()` sans paramètre dans `getDocumentById()`, `ajouter()`, `modifier()` et `supprimer()`. La fonction `lire()` gère elle-même la normalisation, le découpage par virgules et la comparaison avec `array_diff()`, ce qui assure la logique **ET**, la correspondance exacte des mots (ex. `php` ne correspond pas à `phpmyadmin`) et la tolérance aux doublons.

* **Bascule du formulaire dans `ajouter.php` :** Un seul formulaire (`enctype="multipart/form-data"`) permet d'ajouter un document ou un favori. Quelques lignes de JavaScript écoutent le changement du `<select id="type">` pour afficher ou masquer les éléments `.fichier` et `.url` selon le type choisi.
* **Limites de caractères :** Dans `ajouter.php` et `modifier.php`, les champs sont limités à **100 caractères** pour le titre, **255 caractères** pour les mots-clés et **1 000 caractères** pour la description, côté HTML (`maxlength`) et côté PHP (`mb_strlen(..., "UTF-8")`).

* **Gestion des fichiers et des modifications :** Les fichiers téléversés sont renommés côté serveur sous la forme `document_<id>.<extension>` après vérification dans une liste blanche d'extensions. Dans `modifier.php`, le type n'est pas modifiable et l'ancien fichier est conservé si aucun nouveau n'est envoyé.

* **Interface et CSS :** Les ressources sont affichées sous forme de cartes en `flexbox` avec une icône identifiant le type (`document` ou `favori`). Les règles `overflow-wrap: anywhere;` et `word-break: break-word;` appliquées sur `article h1, article p, article a` évitent que les chaînes longues débordent des cartes. Le formulaire de recherche (`header form`) est stylé séparément de `body > form`, qui s'applique aux formulaires centrés d'ajout, de modification et de suppression, avec une palette sobre (`#eee`, `#ccc`, `#87b3e1`).

## Tests réalisés et résultats

Tous les tests fonctionnels ont été validés avec le professeur (M. Morin), à l'exception du cas des chaînes longues repéré lors de l'essai du camarade testeur.

| # | Fonctionnalité / Cas testé | Action effectuée | Résultat attendu | Résultat obtenu |
|---|---|---|---|---|
| 1 | Ajout d'un document | Formulaire d'ajout avec un fichier autorisé (et test d'une extension refusée) | Document ajouté et fichier renommé dans `uploads/` ; extension refusée bloquée | Conforme à l'attendu |
| 2 | Ajout d'un favori | Formulaire d'ajout en mode favori avec une URL | Favori enregistré dans `data/ressources.txt` et affiché dans `index.php` | Conforme à l'attendu |
| 3 | Modification sans changer le fichier | Édition du titre/description d'un document sans nouveau fichier | Champs mis à jour, type inchangé, ancien fichier conservé | Conforme à l'attendu |
| 4 | Modification avec nouveau fichier | Édition d'un document en sélectionnant un nouveau fichier autorisé | Données mises à jour et fichier remplacé dans `uploads/` | Conforme à l'attendu |
| 5 | Suppression — Annuler | Clic sur « Supprimer » puis « Annuler » | Retour sur `index.php`, ressource toujours présente | Conforme à l'attendu |
| 6 | Suppression — Confirmer | Clic sur « Supprimer » puis « Oui » sur un document | Ressource retirée de `index.php` et `data/ressources.txt`, fichier supprimé de `uploads/` | Conforme à l'attendu |
| 7 | Identifiant invalide ou absent | Accès à `modifier.php` ou `supprimer.php` sans `?id=` ou avec un faux ID | Message d'erreur propre sans plantage | Conforme à l'attendu |
| 8 | Recherche (cas standards) | Mot simple, 2 mots (logique ET), majuscules/accents, doublons et mot partiel (`php` vs `phpmyadmin`) | Filtrage exact, insensible à la casse et aux accents | Conforme à l'attendu |
| 9 | Recherche (cas limites) et réinitialisation | Espaces superflus, virgules doubles/finales, saisie vide, aucun résultat, puis réinitialisation | Gestion des cas limites, message d'absence de résultat et retour à la liste complète | Conforme à l'attendu |
| 10 | Chaînes de caractères longues | Saisie de textes longs dans titre, mots-clés et description | Saisie limitée (100 / 255 / 1 000 car.) et texte contenu dans les cartes | Non limité lors du test du camarade ; corrigé en CSS (`overflow-wrap: anywhere;`, `word-break: break-word;`) et limité via `maxlength` / `mb_strlen()` |

## Utilisation d'une IA

Un assistant IA (Gemini) a été utilisé dans ce projet à deux niveaux :
* **Pendant le développement :** pour expliquer les concepts et syntaxes (PHP, HTML, CSS, JavaScript), découper les tâches étape par étape, aider à comprendre les fonctions fournies et repérer des erreurs, sans copier-coller de code généré directement.
* **Pour ce `README.md` :** l'IA a rédigé et mis en forme la quasi-totalité du fichier (documentation des fonctions, choix ergonomiques et techniques, tableau de tests et structure générale) à partir des fichiers du projet, des tests réalisés avec M. Morin, du retour du camarade testeur et de la section « Difficultés rencontrées et solutions » rédigée par mes soins.

## Retour du camarade testeur

* **Problème bloquant / relevé :** Pas de limite de caractères dans le titre, les mots-clés ou la description.
* **Correction apportée :** Affichage des chaînes longues corrigé en CSS (`overflow-wrap: anywhere;`, `word-break: break-word;`) dans `style/style.css` et limites de caractères ajoutées dans `ajouter.php` et `modifier.php` (100 / 255 / 1 000 caractères).

## Difficultés rencontrées et solutions

Ma principale difficulté a été de réussir sans aide, car j'ai du mal à comprendre les syntaxes pour écrire seule.

Pour progresser, j'ai essayé plusieurs solutions :

* **Entraide humaine :** demander de l'aide à M. Morin (mon professeur), à mes amies de classe et à mes amies ingénieures.
* **Aide de l'IA :** lui demander de m'expliquer ce que je ne comprenais pas.
* **Apprentissage en autonomie :** lire de la documentation sur Internet et apprendre avec le site *coddy*.
