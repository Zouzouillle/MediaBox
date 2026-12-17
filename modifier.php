<?php
// 1. Initialisation
require_once "includes/fonctions.php";

$erreurs = [];
$id = filter_var($_GET["id"] ?? "", FILTER_VALIDATE_INT);

if ($id === false || $id === null || $id < 1) {
    exit("Identifiant invalide.");
}

$ressource = getDocumentById($id);

if ($ressource === null) {
    exit("Cette ressource n'existe pas.");
}

// Le type est lu depuis la ressource et ne peut pas être modifié ici.
$type = $ressource["type"];
$titre = $ressource["titre"] ?? "";
$motsCles = $ressource["mots-cles"] ?? "";
$description = $ressource["description"] ?? "";
$url = $ressource["url"] ?? "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 2. Récupérer les saisies du formulaire
    //    pour pouvoir les réafficher en cas d'erreur
    $titre = trim($_POST["titre"] ?? "");
    $motsCles = trim($_POST["mots-cles"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $url = trim($_POST["url"] ?? "");

    // 3. Vérifier les champs obligatoires et le caractère "
    if ($titre == "") {
        $erreurs[] = "Le titre est obligatoire.";
    }

    if ($type == "favori" && $url == "") {
        $erreurs[] = "L'URL est obligatoire pour un favori.";
    }

    if (
        strpos($titre, '"') !== false ||
        strpos($motsCles, '"') !== false ||
        strpos($description, '"') !== false ||
        strpos($url, '"') !== false
    ) {
        $erreurs[] = 'Le caractère " n’est pas autorisé dans les champs.';
    }

    // Pour un document, choisir un nouveau fichier est facultatif.
    // Sans nouveau fichier, l'ancien fichier sera conservé.
    $erreurUpload = $_FILES["fichier"]["error"] ?? UPLOAD_ERR_NO_FILE;
    $aNouveauFichier = $type == "document" && $erreurUpload != UPLOAD_ERR_NO_FILE;

    if ($aNouveauFichier && $erreurUpload != UPLOAD_ERR_OK) {
        $erreurs[] = "Le téléversement du nouveau fichier a échoué.";
    }

    $extensionsAutorisees = [
        "pdf", "jpg", "jpeg", "png", "gif",
        "mp3", "mp4", "txt", "docx", "odt"
    ];

    if ($aNouveauFichier && $erreurUpload == UPLOAD_ERR_OK) {
        $extension = extension($_FILES["fichier"]["name"]);

        if (!in_array($extension, $extensionsAutorisees, true)) {
            $erreurs[] = "Cette extension n'est pas autorisée.";
        }
    }

    // 4. Préparer et enregistrer les changements
    //    Le type et les champs absents du tableau restent inchangés.
    $miseAJour = [
        "titre" => $titre,
        "mots-cles" => $motsCles,
        "description" => $description
    ];

    if ($type == "favori") {
        $miseAJour["url"] = $url;
    }

    if ($aNouveauFichier && empty($erreurs)) {
        $nom = "document_" . $id . "."
            . extension($_FILES["fichier"]["name"]);

        if (move_uploaded_file(
            $_FILES["fichier"]["tmp_name"],
            "uploads/" . $nom
        )) {
            $miseAJour["fichier"] = $nom;
        } else {
            $erreurs[] = "Impossible d'enregistrer le nouveau fichier.";
        }
    }

    if (empty($erreurs) && modifier($id, $miseAJour)) {
        header("Location: index.php");
        exit;
    }

    if (empty($erreurs)) {
        $erreurs[] = "La ressource n'a pas pu être modifiée.";
    }
}
?>

<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Modifier une ressource</title>
    <link rel="stylesheet" href="style/style.css">
</head>
<body>
    <h1>Modifier une ressource</h1>

    <!-- Afficher les erreurs s'il y en a -->
    <?php
    if (!empty($erreurs)) {
        echo "<ul>";
        foreach ($erreurs as $erreur) {
        echo "<li>" . htmlspecialchars($erreur, ENT_QUOTES, "UTF-8") . "</li>";
        }
        echo "</ul>";
    }
    ?>

    <form action="modifier.php?id=<?= (int) $id ?>" method="post" enctype="multipart/form-data">
        <label>Type</label>
        <?= $type == "document" ? "Document" : "Favori" ?>

        <label>Titre</label>
        <input type="text" name="titre" value="<?= htmlspecialchars($titre, ENT_QUOTES, "UTF-8") ?>">
        <label>Mots-clés</label>
        <textarea name="mots-cles"><?= htmlspecialchars($motsCles, ENT_QUOTES, "UTF-8") ?></textarea>
        <label>Description</label>
        <textarea name="description"><?= htmlspecialchars($description, ENT_QUOTES, "UTF-8") ?></textarea>

        <?php
        if ($type == "document") {
            echo "<label>Fichier actuel</label>";
            echo htmlspecialchars(
                $ressource["fichier"] ?? "",
                ENT_QUOTES,
                "UTF-8"
            );
            echo '<label>Choisir un nouveau fichier (facultatif)</label>';
            echo '<input type="file" name="fichier" accept=".pdf,.jpg,.jpeg,.png,.gif,.mp3,.mp4,.txt,.docx,.odt">';
        }

        if ($type == "favori") {
            echo "<label>URL</label>";
            echo '<input type="text" name="url" value="'
                . htmlspecialchars($url, ENT_QUOTES, "UTF-8")
                . '">';
        }
        ?>

        <button type="submit">Modifier</button>
    </form>
</body>
</html>
