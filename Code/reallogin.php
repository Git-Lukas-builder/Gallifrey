<?php
session_start();

// Al ingelogd? Dan meteen door naar de testpagina
if (isset($_SESSION["gebruiker"])) {
    header("Location: testpagina.php");
    exit;
}

$foutmelding = "";

// Is het formulier verstuurd?
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    require "db.php";

    // Zoek de gebruiker op (prepare + ? voorkomt SQL injection)
    $stmt = $pdo->prepare("SELECT * FROM gebruikers WHERE gebruikersnaam = ?");
    $stmt->execute([$_POST["gebruikersnaam"] ?? ""]);
    $gebruiker = $stmt->fetch();

    // Klopt het wachtwoord met de hash in de database?
    if ($gebruiker && password_verify($_POST["wachtwoord"] ?? "", $gebruiker["wachtwoord"])) {
        session_regenerate_id(true);
        $_SESSION["gebruiker"] = $gebruiker["gebruikersnaam"];
        $_SESSION["rol"] = $gebruiker["rol"];
        $_SESSION["token"] = bin2hex(random_bytes(32));
        header("Location: testpagina.php");
        exit;
    }

    $foutmelding = "Verkeerde gebruikersnaam of wachtwoord";
}
?>
<!DOCTYPE html>
<html>

<head>
    <title>Galifrey</title>
    <link rel="stylesheet" href="styles.css">
</head>


<body>
    <ul class="navigatie">
        <li><a href="index.html">Home</a></li>
        <li><a href="overons.html">Over ons</a></li>
        <li><a href="downloads.html">Downloads</a></li>
        <li class="rechts"><a href="contact.html">Contact</a></li>
        <li><a href="login.html">Login</a></li>
    </ul>

    <form class="login" method="post" action="reallogin.php">
        <h1>Login</h1>

        <p class="foutmelding"><?= htmlspecialchars($foutmelding) ?></p>

        <label for="gebruikersnaam">Gebruikersnaam</label>
        <input type="text" id="gebruikersnaam" name="gebruikersnaam" required>

        <label for="wachtwoord">Wachtwoord</label>
        <input type="password" id="wachtwoord" name="wachtwoord" required>

        <button type="submit">Inloggen</button>
    </form>

</body>

</html>
