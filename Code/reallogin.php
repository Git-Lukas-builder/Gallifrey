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

    $gebruikersnaam = $_POST["gebruikersnaam"] ?? "";
    $wachtwoord = $_POST["wachtwoord"] ?? "";

    // LET OP (CTF): de invoer wordt rechtstreeks in de query geplakt.
    // Dit is met opzet kwetsbaar voor SQL injection, bijv:
    //   gebruikersnaam:  admin' --
    //   wachtwoord:      (laat leeg of vul iets in)
    // De "-- " commentaart de rest van de query weg, dus de
    // wachtwoordcontrole wordt overgeslagen.
    $sql = "SELECT * FROM gebruikers WHERE gebruikersnaam = '$gebruikersnaam ' AND wachtwoord = '$wachtwoord '";
    $gebruiker = $pdo->query($sql)->fetch();

    // Ingelogd zodra er een rij terugkomt (geen aparte wachtwoordcheck meer)
    if ($gebruiker) {
        session_regenerate_id(true);
        $_SESSION["gebruiker"] = $gebruiker["gebruikersnaam"];
        $_SESSION["rol"] = $gebruiker["rol"];
        $_SESSION["token"] = bin2hex(random_bytes(32));
        // CTF: onthoudt of er met het ECHTE wachtwoord is ingelogd (dus niet
        // via een SQL injection bypass). Sommige flags verschijnen alleen dan.
        $_SESSION["echt_wachtwoord"] = isset($gebruiker["wachtwoord"]) && $gebruiker["wachtwoord"] === $wachtwoord;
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
        <input type="password" id="wachtwoord" name="wachtwoord">

        <button type="submit">Inloggen</button>
    </form>

</body>

</html>
