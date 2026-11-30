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
    // Controle op de server: een medewerker kan dit niet omzeilen via F12
    if (!$isAdmin) {
        http_response_code(403);
        exit("Geen toegang: alleen admins mogen bewerken.");
    }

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

    try {
        if ($actie === "toevoegen" && $naam !== "" && $wachtwoord !== "") {
            $stmt = $pdo->prepare("INSERT INTO gebruikers (gebruikersnaam, wachtwoord, rol) VALUES (?, ?, ?)");
            $stmt->execute([$naam, password_hash($wachtwoord, PASSWORD_DEFAULT), $rol]);
        } elseif ($actie === "bewerken" && $naam !== "") {
            if ($wachtwoord !== "") {
                // Nieuw wachtwoord ingevuld: ook het wachtwoord aanpassen
                $stmt = $pdo->prepare("UPDATE gebruikers SET gebruikersnaam = ?, wachtwoord = ?, rol = ? WHERE id = ?");
                $stmt->execute([$naam, password_hash($wachtwoord, PASSWORD_DEFAULT), $rol, $id]);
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

    header("Location: testpagina.php");
    exit;
}

// ---------- Gebruikers ophalen (zonder wachtwoorden) ----------
$gebruikers = $pdo->query("SELECT id, gebruikersnaam, rol FROM gebruikers ORDER BY id")->fetchAll();
$bewerkId = $isAdmin ? (int) ($_GET["bewerk"] ?? 0) : 0;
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

        <?php if (isset($_GET["fout"])): ?>
            <p class="foutmelding">Die gebruikersnaam bestaat al.</p>
        <?php endif; ?>

        <div class="tabel-wrapper">
            <table class="tabel">
                <tr>
                    <th>ID</th>
                    <th>Gebruikersnaam</th>
                    <th>Rol</th>
                    <?php if ($isAdmin): ?><th>Acties</th><?php endif; ?>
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
                            <?php if ($isAdmin): ?>
                                <td class="acties">
                                    <a href="testpagina.php?bewerk=<?= $rij["id"] ?>">Bewerken</a>
                                    <form method="post">
                                        <input type="hidden" name="token" value="<?= e($_SESSION["token"]) ?>">
                                        <input type="hidden" name="actie" value="verwijderen">
                                        <input type="hidden" name="id" value="<?= $rij["id"] ?>">
                                        <button type="submit" class="verwijder-knop">Verwijderen</button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
            </table>
        </div>

        <?php if ($isAdmin): ?>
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
        <?php endif; ?>
    </div>

</body>

</html>
