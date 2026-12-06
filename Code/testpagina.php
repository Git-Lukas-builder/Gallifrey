<?php
session_start();

// Niet ingelogd? Terug naar de loginpagina
if (!isset($_SESSION["gebruiker"])) {
    header("Location: reallogin.php");
    exit;
}

require "db.php";

$isAdmin = $_SESSION["rol"] === "admin";
$rollen = ["admin", "medewerker"];

function e($tekst) {
    return htmlspecialchars($tekst ?? "");
}

// ---------- Wijzigingen opslaan (alleen admins) ----------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // LET OP (CTF): er wordt hier NIET gecontroleerd of je admin bent.
    // De admin-knoppen worden voor medewerkers alleen verborgen met het
    // "hidden" attribuut in de HTML. Haal dat weg via F12 (Inspect Element)
    // en een medewerker kan gebruikers toevoegen, bewerken en verwijderen,
    // en zichzelf zelfs admin maken.

    // Controleert of het formulier echt van deze site komt
    if (!hash_equals($_SESSION["token"], $_POST["token"] ?? "")) {
        http_response_code(400);
        exit("Ongeldig formulier, probeer het opnieuw.");
    }

    $actie = $_POST["actie"] ?? "";
    $id = (int) ($_POST["id"] ?? 0);
    $naam = trim($_POST["gebruikersnaam"] ?? "");
    $wachtwoord = $_POST["wachtwoord"] ?? "";
    $rol = in_array($_POST["rol"] ?? "", $rollen) ? $_POST["rol"] : "medewerker";

    // Wachtwoorden worden (met opzet, CTF) als gewone tekst opgeslagen,
    // net als in setup.sql, zodat de login-query ze kan vergelijken.
    try {
        if ($actie === "toevoegen" && $naam !== "" && $wachtwoord !== "") {
            $stmt = $pdo->prepare("INSERT INTO gebruikers (gebruikersnaam, wachtwoord, rol) VALUES (?, ?, ?)");
            $stmt->execute([$naam, $wachtwoord, $rol]);
        } elseif ($actie === "bewerken" && $naam !== "") {
            if ($wachtwoord !== "") {
                // Nieuw wachtwoord ingevuld: ook het wachtwoord aanpassen
                $stmt = $pdo->prepare("UPDATE gebruikers SET gebruikersnaam = ?, wachtwoord = ?, rol = ? WHERE id = ?");
                $stmt->execute([$naam, $wachtwoord, $rol, $id]);
            } else {
                // Wachtwoord leeg gelaten: oude wachtwoord houden
                $stmt = $pdo->prepare("UPDATE gebruikers SET gebruikersnaam = ?, rol = ? WHERE id = ?");
                $stmt->execute([$naam, $rol, $id]);
            }
        } elseif ($actie === "verwijderen") {
            $stmt = $pdo->prepare("DELETE FROM gebruikers WHERE id = ?");
            $stmt->execute([$id]);
        }
    } catch (PDOException $fout) {
        // Gebeurt als de gebruikersnaam al bestaat
        header("Location: testpagina.php?fout=1");
        exit;
    }

    // CTF: een medewerker heeft net een admin-actie uitgevoerd
    if (!$isAdmin) {
        $_SESSION["privesc"] = true;
    }

    header("Location: testpagina.php");
    exit;
}

// ---------- CTF flags ----------
$flags = [];
$echtWachtwoord = !empty($_SESSION["echt_wachtwoord"]);
// Ingelogd zonder het echte wachtwoord = via een SQL injection bypass
// (bijv. admin'--  of  ' OR '1'='1 ). Dan verschijnt deze flag.
if (!$echtWachtwoord) {
    $flags[] = "THM{sql_1nj3ct10n_l0g1n_byp4ss}";   // login via SQL injection
}
if ($_SESSION["gebruiker"] === "astronaut" && $echtWachtwoord) {
    $flags[] = "THM{st4rw4rs_st0nd_1n_r0cky0u}";   // brute force
}
if ($isAdmin && $echtWachtwoord) {
    $flags[] = "THM{4dm1n_w4chtw00rd_1n_pl41n_t3xt}";   // echte admin login
}
if (!empty($_SESSION["privesc"])) {
    $flags[] = "THM{m3d3w3rk3r_w3rd_b4as}";   // improper permissions
}

// ---------- Gebruikers ophalen (zonder wachtwoorden) ----------
$gebruikers = $pdo->query("SELECT id, gebruikersnaam, rol FROM gebruikers ORDER BY id")->fetchAll();
// Geen admin-check: ?bewerk=1 werkt ook voor medewerkers
$bewerkId = (int) ($_GET["bewerk"] ?? 0);
// Admin-onderdelen worden voor medewerkers alleen verborgen, niet weggelaten
$verborgen = $isAdmin ? "" : "hidden";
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

    <div class="paneel">
        <div class="paneel-kop">
            <div>
                <h1>Gebruikers</h1>
                <p>Ingelogd als <strong><?= e($_SESSION["gebruiker"]) ?></strong> (<?= e($_SESSION["rol"]) ?>)</p>
            </div>
            <a class="hero-knop" href="uitloggen.php">Uitloggen</a>
        </div>

        <?php foreach ($flags as $flag): ?>
            <p class="flag">🚩 <?= e($flag) ?></p>
        <?php endforeach; ?>

        <?php if (isset($_GET["fout"])): ?>
            <p class="foutmelding">Die gebruikersnaam bestaat al.</p>
        <?php endif; ?>

        <div class="tabel-wrapper">
            <table class="tabel">
                <tr>
                    <th>ID</th>
                    <th>Gebruikersnaam</th>
                    <th>Rol</th>
                    <th <?= $verborgen ?>>Acties</th>
                </tr>

                <?php foreach ($gebruikers as $rij): ?>
                    <?php if ((int) $rij["id"] === $bewerkId): ?>
                        <tr>
                            <td><?= $rij["id"] ?></td>
                            <td colspan="3">
                                <form class="rij-formulier" method="post">
                                    <input type="hidden" name="token" value="<?= e($_SESSION["token"]) ?>">
                                    <input type="hidden" name="actie" value="bewerken">
                                    <input type="hidden" name="id" value="<?= $rij["id"] ?>">
                                    <input name="gebruikersnaam" value="<?= e($rij["gebruikersnaam"]) ?>" required>
                                    <input type="password" name="wachtwoord" placeholder="Nieuw wachtwoord (leeg = houden)">
                                    <select name="rol">
                                        <?php foreach ($rollen as $r): ?>
                                            <option <?= $r === $rij["rol"] ? "selected" : "" ?>><?= $r ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit">Opslaan</button>
                                    <a href="testpagina.php">Annuleren</a>
                                </form>
                            </td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td><?= $rij["id"] ?></td>
                            <td><?= e($rij["gebruikersnaam"]) ?></td>
                            <td><?= e($rij["rol"]) ?></td>
                            <td class="acties" <?= $verborgen ?>>
                                <a href="testpagina.php?bewerk=<?= $rij["id"] ?>">Bewerken</a>
                                <form method="post">
                                    <input type="hidden" name="token" value="<?= e($_SESSION["token"]) ?>">
                                    <input type="hidden" name="actie" value="verwijderen">
                                    <input type="hidden" name="id" value="<?= $rij["id"] ?>">
                                    <button type="submit" class="verwijder-knop">Verwijderen</button>
                                </form>
                            </td>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
            </table>
        </div>

        <!-- alleen zichtbaar voor admins -->
        <div <?= $verborgen ?>>
            <h2>Gebruiker toevoegen</h2>
            <form class="rij-formulier" method="post">
                <input type="hidden" name="token" value="<?= e($_SESSION["token"]) ?>">
                <input type="hidden" name="actie" value="toevoegen">
                <input name="gebruikersnaam" placeholder="Gebruikersnaam" required>
                <input type="password" name="wachtwoord" placeholder="Wachtwoord" required>
                <select name="rol">
                    <?php foreach ($rollen as $r): ?>
                        <option><?= $r ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit">Toevoegen</button>
            </form>
        </div>
    </div>

</body>

</html>
