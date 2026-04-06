<?php
require_once 'config.php';
$db = getDB(DB_PACIENTI);
$msg = '';
$msgType = '';

// DELETE
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $res = $db->query("DELETE FROM Pacienti WHERE ID_Pacient=$id");
    if ($db->error) {
        $msg = "Nu se poate sterge: pacientul are dosare/programari asociate!";
        $msgType = 'error';
    } else {
        $msg = "Pacientul a fost sters cu succes.";
        $msgType = 'success';
    }
}

// CREATE / UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id      = (int)($_POST['id'] ?? 0);
    $nume    = $db->real_escape_string($_POST['nume']);
    $prenume = $db->real_escape_string($_POST['prenume']);
    $data_n  = $db->real_escape_string($_POST['data_nasterii']);
    $sex     = $db->real_escape_string($_POST['sex']);
    $tip     = (int)$_POST['tip_piele'];
    $tel     = $db->real_escape_string($_POST['telefon']);
    $email   = $db->real_escape_string($_POST['email']);
    $oras    = $db->real_escape_string($_POST['oras']);
    $contact = json_encode(['telefon'=>$tel,'email'=>$email,'oras'=>$oras]);

    if ($id > 0) {
        $db->query("UPDATE Pacienti SET
            Nume='$nume', Prenume='$prenume', Data_Nasterii='$data_n',
            Sex='$sex', Tip_Piele_Fitzpatrick=$tip, Contact='$contact'
            WHERE ID_Pacient=$id");
        $msg = "Pacientul a fost actualizat cu succes!";
    } else {
        $db->query("INSERT INTO Pacienti (Nume,Prenume,Data_Nasterii,Sex,Tip_Piele_Fitzpatrick,Contact)
            VALUES ('$nume','$prenume','$data_n','$sex',$tip,'$contact')");
        $msg = "Pacientul a fost adaugat cu succes!";
    }
    $msgType = 'success';
}

// EDIT — preload data
$editData = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $r = $db->query("SELECT * FROM Pacienti WHERE ID_Pacient=$id")->fetch_assoc();
    if ($r) {
        $c = json_decode($r['Contact'], true);
        $editData = array_merge($r, $c ?? []);
    }
}

// READ ALL
$pacienti = $db->query("
    SELECT p.ID_Pacient, CONCAT(p.Nume,' ',p.Prenume) AS Nume,
    p.Sex, p.Tip_Piele_Fitzpatrick, p.Data_Nasterii,
    JSON_UNQUOTE(JSON_EXTRACT(p.Contact,'$.oras')) AS Oras,
    JSON_UNQUOTE(JSON_EXTRACT(p.Contact,'$.telefon')) AS Telefon,
    d.Status AS Dosar_Status
    FROM Pacienti p
    LEFT JOIN Dosare_Medicale d ON p.ID_Pacient=d.ID_Pacient
    ORDER BY p.ID_Pacient DESC
");
?>
<!DOCTYPE html>
<html lang="ro">
<head>
<meta charset="UTF-8">
<title>Pacienti — Melanom</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="container">
    <div class="section-header" style="margin-bottom:20px">
        <h2>Gestionare Pacienti</h2>
        <button class="btn btn-success" onclick="openModal()">+ Pacient nou</button>
    </div>

    <?php if($msg): ?>
    <div class="alert <?= $msgType ?>"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <div class="section">
        <table>
            <tr>
                <th>ID</th><th>Nume complet</th><th>Sex</th><th>Data nasterii</th>
                <th>Tip piele</th><th>Oras</th><th>Telefon</th><th>Dosar</th><th>Actiuni</th>
            </tr>
            <?php while($r=$pacienti->fetch_assoc()): ?>
            <tr>
                <td><?= $r['ID_Pacient'] ?></td>
                <td><?= htmlspecialchars($r['Nume']) ?></td>
                <td><?= $r['Sex'] ?></td>
                <td><?= $r['Data_Nasterii'] ?></td>
                <td>Tip <?= $r['Tip_Piele_Fitzpatrick'] ?></td>
                <td><?= htmlspecialchars($r['Oras'] ?? '-') ?></td>
                <td><?= htmlspecialchars($r['Telefon'] ?? '-') ?></td>
                <td><span class="badge <?= $r['Dosar_Status'] ?? 'inchis' ?>"><?= $r['Dosar_Status'] ?? 'fara' ?></span></td>
                <td class="actions">
                    <a href="pacienti.php?edit=<?= $r['ID_Pacient'] ?>" class="btn btn-warning">Edit</a>
                    <a href="pacienti.php?delete=<?= $r['ID_Pacient'] ?>" class="btn btn-danger"
                       onclick="return confirm('Sigur vrei sa stergi acest pacient?')">Sterge</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</div>

<!-- MODAL ADD/EDIT -->
<div class="modal-overlay <?= $editData ? 'open' : '' ?>" id="modal">
    <div class="modal">
        <h3><?= $editData ? 'Editeaza pacient' : 'Adauga pacient nou' ?></h3>
        <form method="POST" action="pacienti.php">
            <input type="hidden" name="id" value="<?= $editData['ID_Pacient'] ?? 0 ?>">
            <div class="form-row">
                <div class="form-group">
                    <label>Nume</label>
                    <input type="text" name="nume" required value="<?= htmlspecialchars($editData['Nume'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Prenume</label>
                    <input type="text" name="prenume" required value="<?= htmlspecialchars($editData['Prenume'] ?? '') ?>">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Data nasterii</label>
                    <input type="date" name="data_nasterii" required value="<?= $editData['Data_Nasterii'] ?? '' ?>">
                </div>
                <div class="form-group">
                    <label>Sex</label>
                    <select name="sex">
                        <option value="M" <?= ($editData['Sex']??'')=='M'?'selected':'' ?>>Masculin</option>
                        <option value="F" <?= ($editData['Sex']??'')=='F'?'selected':'' ?>>Feminin</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Tip piele Fitzpatrick (1-6)</label>
                <input type="number" name="tip_piele" min="1" max="6" required value="<?= $editData['Tip_Piele_Fitzpatrick'] ?? 2 ?>">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Telefon</label>
                    <input type="text" name="telefon" value="<?= htmlspecialchars($editData['telefon'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Oras</label>
                    <input type="text" name="oras" value="<?= htmlspecialchars($editData['oras'] ?? '') ?>">
                </div>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" value="<?= htmlspecialchars($editData['email'] ?? '') ?>">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger" onclick="closeModal()">Anuleaza</button>
                <button type="submit" class="btn btn-success">Salveaza</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal() { document.getElementById('modal').classList.add('open'); }
function closeModal() { document.getElementById('modal').classList.remove('open'); }
</script>
</body>
</html>
