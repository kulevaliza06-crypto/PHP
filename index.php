<?php
require_once 'config.php';
$db1 = getDB(DB_PACIENTI);
$db2 = getDB(DB_INVESTIGATII);
$db3 = getDB(DB_REZULTATE);

$total_pacienti   = $db1->query("SELECT COUNT(*) c FROM Pacienti")->fetch_assoc()['c'];
$total_programari = $db1->query("SELECT COUNT(*) c FROM Programari WHERE Status='programat'")->fetch_assoc()['c'];
$total_nevi       = $db2->query("SELECT COUNT(*) c FROM Nevi_Melanocitari")->fetch_assoc()['c'];
$cazuri_risc      = $db2->query("SELECT COUNT(*) c FROM Analize WHERE Clasificare='high'")->fetch_assoc()['c'];
$necesita_control = $db3->query("SELECT COUNT(*) c FROM KPI WHERE Necesita_Control=1")->fetch_assoc()['c'];
$total_diagnostice= $db3->query("SELECT COUNT(*) c FROM Diagnostic")->fetch_assoc()['c'];

$pacienti_recenti = $db1->query("
    SELECT ID_Pacient, CONCAT(Nume,' ',Prenume) AS Nume, Sex,
    Tip_Piele_Fitzpatrick,
    JSON_UNQUOTE(JSON_EXTRACT(Contact,'$.oras')) AS Oras
    FROM Pacienti ORDER BY ID_Pacient DESC LIMIT 6
");

$risc_high = $db2->query("
    SELECT n.ID_Nev, n.Localizare, n.Tip_Nev,
    a.Probabilitate_Risc, a.Clasificare, a.Observatii
    FROM Nevi_Melanocitari n
    JOIN Scanari s ON n.ID_Nev=s.ID_Nev
    JOIN Analize a ON s.ID_Scanare=a.ID_Scanare
    WHERE a.Clasificare='high'
    ORDER BY a.Probabilitate_Risc DESC
");

$kpi_urgente = $db3->query("
    SELECT k.ID_Pacient, k.Numar_Nevi, k.Risc_Mediu, k.Ultima_Analiza,
    JSON_UNQUOTE(JSON_EXTRACT(i.Detalii,'$.actiune')) AS Actiune
    FROM KPI k
    JOIN Istoric_Medical i ON k.ID_Pacient=i.ID_Pacient
    WHERE k.Necesita_Control=1
    ORDER BY k.Risc_Mediu DESC LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="ro">
<head>
<meta charset="UTF-8">
<title>Saanatatea pielii</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="container">
    <h2>Dashboard general</h2>
    <div class="cards">
        <div class="card"><h3>Total pacienti</h3><div class="number"><?= $total_pacienti ?></div><p>inregistrati in sistem</p></div>
        <div class="card warning"><h3>Programari active</h3><div class="number"><?= $total_programari ?></div><p>in asteptare</p></div>
        <div class="card"><h3>Total nevi</h3><div class="number"><?= $total_nevi ?></div><p>identificati</p></div>
        <div class="card danger"><h3>Cazuri risc HIGH</h3><div class="number"><?= $cazuri_risc ?></div><p>necesita atentie urgenta</p></div>
        <div class="card warning"><h3>Necesita control</h3><div class="number"><?= $necesita_control ?></div><p>pacienti de reprogramat</p></div>
        <div class="card success"><h3>Total diagnostice</h3><div class="number"><?= $total_diagnostice ?></div><p>inregistrate</p></div>
    </div>

    <div class="section">
        <div class="section-header">
            <h2>Pacienti recenti</h2>
            <a href="pacienti.php" class="btn btn-primary">Vezi toti</a>
        </div>
        <table>
            <tr><th>ID</th><th>Nume complet</th><th>Sex</th><th>Tip piele</th><th>Oras</th><th>Actiuni</th></tr>
            <?php while($r=$pacienti_recenti->fetch_assoc()): ?>
            <tr>
                <td><?= $r['ID_Pacient'] ?></td>
                <td><?= htmlspecialchars($r['Nume']) ?></td>
                <td><?= $r['Sex'] ?></td>
                <td>Tip <?= $r['Tip_Piele_Fitzpatrick'] ?></td>
                <td><?= htmlspecialchars($r['Oras']) ?></td>
                <td class="actions">
                    <a href="pacienti.php?edit=<?= $r['ID_Pacient'] ?>" class="btn btn-warning">Edit</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>

    <div class="section">
        <h2>Cazuri cu risc ridicat (HIGH)</h2>
        <table>
            <tr><th>ID Nev</th><th>Localizare</th><th>Tip nev</th><th>Risc %</th><th>Clasificare</th><th>Observatii</th></tr>
            <?php while($r=$risc_high->fetch_assoc()): ?>
            <tr>
                <td><?= $r['ID_Nev'] ?></td>
                <td><?= htmlspecialchars($r['Localizare']) ?></td>
                <td><span class="badge <?= $r['Tip_Nev'] ?>"><?= $r['Tip_Nev'] ?></span></td>
                <td><strong><?= $r['Probabilitate_Risc'] ?>%</strong></td>
                <td><span class="badge <?= $r['Clasificare'] ?>"><?= strtoupper($r['Clasificare']) ?></span></td>
                <td><?= htmlspecialchars($r['Observatii']) ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>

    <div class="section">
        <h2>Pacienti urgenti (necesita control)</h2>
        <table>
            <tr><th>ID Pacient</th><th>Nr. nevi</th><th>Risc mediu</th><th>Ultima analiza</th><th>Actiune recomandata</th></tr>
            <?php while($r=$kpi_urgente->fetch_assoc()): ?>
            <tr>
                <td><?= $r['ID_Pacient'] ?></td>
                <td><?= $r['Numar_Nevi'] ?></td>
                <td><strong style="color:#e74c3c"><?= $r['Risc_Mediu'] ?>%</strong></td>
                <td><?= $r['Ultima_Analiza'] ?></td>
                <td><?= htmlspecialchars($r['Actiune']) ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</div>
</body>
</html>
