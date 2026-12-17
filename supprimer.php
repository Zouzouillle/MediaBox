<?php
// 1. Initialisation
require_once "includes/fonctions.php";

// 2. Récupérer l'identifiant de la ressource à supprimer

$id = filter_var($_GET["id"] ?? "", FILTER_VALIDATE_INT);

if ($id === false || $id === null || $id < 1) {
    exit("Identifiant invalide.");
}

// 3. Vérifier que la ressource existe
$ressource = getDocumentById($id);

if ($ressource === null) {
    exit("Ressource non trouvée.");
}

// 4. Supprimer la ressource si le formulaire est soumis

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // supprimer la ressource de la base de données .txt
    $supprimer = supprimer($id);
    header("Location: index.php");
    exit;
}

?>

<!doctype html>

<!-- // 5. html pour afficher le formulaire de confirmation de suppression -->

<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Supprimer une ressource</title>
    <link rel="stylesheet" href="style/style.css">
</head>
<body>
    <h1>Supprimer une ressource</h1>

<!-- // 7. formulaire de confirmation de suppression -->

    <form method="post">
        <!-- // 6. afficher le titre de la ressource à supprimer -->

    <p>Êtes-vous sûr de vouloir supprimer la ressource suivante ?</p>
    <p><strong><?php echo htmlspecialchars($ressource["titre"]); ?></strong></p>

        <button type="submit">Oui</button>
        <a href="index.php">Annuler</a>
    </form>

</body>
</html>