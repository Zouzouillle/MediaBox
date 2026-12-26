<?php
// 1. Initialisation
require_once "includes/fonctions.php";

$erreurs = [];          // messages d'erreur à afficher
$type = "document";     // valeurs par défaut du formulaire
$titre = "";
$motsCles = "";
$description = "";
$url = "";

$limiteTitre = 100;
$limiteMotsCles = 255;
$limiteDescription = 1000;


if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 2. Récupérer les saisies du formulaire
    //    (pour pouvoir les réafficher en cas d'erreur)
    $type        = $_POST["type"] ?? "";
    $titre       = trim($_POST["titre"] ?? "");
    $motsCles    = trim($_POST["mots-cles"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $url         = trim($_POST["url"] ?? "");

    // 3. Vérifier les saisies
    //    - champs obligatoires selon le type de ressource
    //    - extension du fichier (si document)
    //    Chaque problème ajoute un message au tableau des erreurs.
    if ($type != "document" && $type != "favori") {
        $erreurs[] = "Le type de ressource est invalide.";
    }

    if ($titre === "") {
        $erreurs[] = "Le titre est obligatoire.";
    } elseif (mb_strlen($titre, "UTF-8") > $limiteTitre) {
        $erreurs[] = "Le titre ne doit pas dépasser $limiteTitre caractères.";
    }

    if (mb_strlen($motsCles, "UTF-8") > $limiteMotsCles) {
        $erreurs[] = "Les mots-clés ne doivent pas dépasser $limiteMotsCles caractères.";
    }

    if (mb_strlen($description, "UTF-8") > $limiteDescription) {
        $erreurs[] = "La description ne doit pas dépasser $limiteDescription caractères.";
    }

    if (strpos($titre, '"') !== false ||
        strpos($motsCles, '"') !== false ||
        strpos($description, '"') !== false ||
        strpos($url, '"') !== false
    ) {
        $erreurs[] = 'Le caractère " n’est pas autorisé dans les champs.';
    }

    if ($type === "favori" && $url === "") {
        $erreurs[] = "L'URL est obligatoire pour un favori.";
    }

    // 4. S'il n'y a aucune erreur :
    //    - téléverser le fichier (si document)
    //    - enregistrer la ressource
    //    - rediriger vers la liste
    //    Sinon : on continue, la page se réaffiche avec les erreurs.

    if ($type === "document") {
        $extensionsAutorisees = [
            "pdf", "jpg", "jpeg", "png", "gif",
            "mp3", "mp4", "txt", "docx", "odt"
        ];

        if (!isset($_FILES["fichier"]) ||
            $_FILES["fichier"]["error"] === UPLOAD_ERR_NO_FILE) {
            $erreurs[] = "Veuillez sélectionner un fichier.";
        } elseif ($_FILES["fichier"]["error"] !== UPLOAD_ERR_OK) {
            $erreurs[] = "Le téléversement du fichier a échoué.";
        } else {

            $extension = extension($_FILES["fichier"]["name"]);

            if (!in_array($extension, $extensionsAutorisees, true)) {
                $erreurs[] = "Cette extension n'est pas autorisée.";
            }
        }
    }
    
    if (empty($erreurs)) {
        $_POST['date'] = date("Y-m-d");
        $id = ajouter ($_POST);
        if ($type === "document") {
            $extension = extension($_FILES["fichier"]["name"]);
            $nom = "document_".$id.".".$extension;
            modifier($id, ["fichier" => $nom]);
            move_uploaded_file($_FILES["fichier"]["tmp_name"], "uploads/".$nom);
        }
        header("Location: index.php");
        exit;
    }
}
?>

<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Titre de la page</title>
    <link rel="stylesheet" href="style/style.css">
</head>
<body>
    <!-- Afficher les erreurs s'il y en a (une liste, par exemple) -->

<?php if (!empty($erreurs)): ?>
    <ul>
        <?php foreach ($erreurs as $erreur): ?>
            <li><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

    <!-- Le formulaire :
         - un seul formulaire pour les deux types
         - valeurs saisies réaffichées
         - attention à l'attribut enctype pour l'envoi de fichier -->

<form action="ajouter.php" method="post" enctype="multipart/form-data">
<!-- enctype="multipart/form-data" :Sans cet attribut, PHP ne recevra pas le fichier dans $_FILES. -->
    
    <label>Type</label>
    <select id="type" name="type">
        <option value="document">Document</option>
        <option value="favori">Favori</option>
    </select>

    <label>Titre</label>
    <input type="text" name="titre" maxlength="<?= $limiteTitre ?>" value="<?= htmlspecialchars($titre, ENT_QUOTES, "UTF-8") ?>" required>

    <label>Mots-clés</label>
    <textarea name="mots-cles" maxlength="<?= $limiteMotsCles ?>"><?= htmlspecialchars($motsCles, ENT_QUOTES, "UTF-8") ?></textarea>

    <label>Description</label>
    <textarea name="description" maxlength="<?= $limiteDescription ?>"><?= htmlspecialchars($description, ENT_QUOTES, "UTF-8") ?></textarea>

    <label class="fichier">Fichier</label>
    <input class="fichier" type="file" name="fichier">

    <label class="url">Url</label>
    <input class="url" type="text" name="url">
    <button type="submit">Ajouter</button>

</form>

    <!-- Script de bascule : afficher le champ fichier ou le champ URL selon le type
         (penser à l'état du formulaire au chargement de la page) -->
<script>

    const selectType = document.getElementById('type');
    selectType.addEventListener('change', () => {
        const doc = document.querySelectorAll('.fichier');
        const favori = document.querySelectorAll('.url');
        if (selectType.value == "document") {
            
            doc.forEach((element) => {
                element.style.display="block";
            });
            
            favori.forEach((element) => {
                element.style.display="none";
            });
        }
        else {
            
            doc.forEach((element) => {
                element.style.display="none";
            });
            
            favori.forEach((element) => {
                element.style.display="block";
            });
        }
    });
</script>

</body>
</html>