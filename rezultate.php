<?php
require_once 'config.php';
$db = getDB(DB_REZULTATE);
$msg = '';
$msgType = '';

// UPDATE KPI
if (isset($_POST['update_kpi'])) {
    $id    = (int)$_POST['id_pacient'];
    $nevi  = (int)$_POST['numar_nevi'];
    $scan  = (int)$_POST['numar_scanari'];
    $risc  = (float)$_POST['risc_mediu'];
    $data  = $db->real_escape_string($_POST['ultima_analiza']);
    $ctrl  = isset($_POST['necesita_control']) ? 1 : 0;
    $db->query("UPDATE KPI SET Numar_Nevi=$nevi, Numar_Scanari=$scan,
        Risc_Mediu=$risc, Ultima_Analiza='$data', Necesita_Control=$ctrl
        WHERE ID_Pacient=$id");
    $msg = "KPI actualizat cu succes!";
    $msgType = 'success';
}

// INSERT diagnostic
if (isset($_POST['add_diagnostic'])) {
    $id_analiza = (int)$_POST['id_analiza'];
    $tip  = $db->real_escape_string($_POST['tip_diagnostic']);
    $rec  = $db->real_escape_string($_POST['recomandare']);
    $data = $db->real_escape_string($_POST['data_diagnostic']);
    $db->query("INSERT INTO Diagnostic (ID_Analiza,Tip_Diagnostic,Recomandare,Data_Diagnostic)
        VALUES ($id_analiza,'$tip','$rec','$data')");
    $msg = "Diagnostic adaugat cu succes!";
    $msgType = 'success';
}

// DELETE diagnostic
if (isset($_GET['delete_diag'])) {
    $id = (int)$_GET['delete_diag'];
    $db->query("DELETE FROM Diagnostic WHERE ID_Diagnostic=$id");
    $msg = "Diagnostic sters.";
    $msgType = 'success';
}

// READ
$diagnostice = $db->query("
    SELECT ID_Diagnostic, ID_Analiza, Tip_Diagnostic, Recomandare, Data_Diagnostic
    FROM Diagnostic ORDER BY Data_Diagnostic DESC
");

$kpi = $db->query("
    SELECT k.*, JSON_UNQUOTE(JSON_EXTRACT(i.Detalii,'$.medic')) AS Medic,
    JSON_UNQUOTE(JSON_EXTRACT(i.Detalii,'$.actiune')) AS Actiune,
    JSON_UNQUOTE(JSON_EXTRACT(i.Detalii,'$.rezultat')) AS Rezultat
    FROM KPI k
    LEFT JOIN Istoric_Medical i ON k.ID_Pacient=i.ID_Pacient
    ORDER BY k.Risc_Mediu DESC
");

$istoric = $db->query("
    SELECT ID_Istoric, ID_Pacient, Data_Inregistrare, Eveniment,
    JSON_UNQUOTE(JSON_EXTRACT(Detalii,'$.rezultat')) AS Rezultat,
    JSON_UNQUOTE(JSON_EXTRACT(Detalii,'$.medic')) AS Medic,
    JSON_UNQUOTE(JSON_EXTRACT(Detalii,'$.actiune')) AS Actiune
    FROM Istoric_Medical ORDER BY Data_Inregistrare DESC
");

// KPI edit preload
$kpiEdit = null;
if (isset($_GET['edit_kpi'])) {
    $id = (int)$_GET['edit_kpi'];
    $kpiEdit = $db->query("SELECT * FROM KPI WHERE ID_Pacient=$id")->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="ro">
<head>
<meta charset="UTF-8">
<title>Rezultate — Melanom</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="container">
    <h2>Rezultate — Diagnostic, Istoric, KPI</h2>

    <?php if($msg): ?>
    <div class="alert <?= $msgType ?>"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <!-- KPI -->
    <div class="section">
        <div class="section-header">
            <h3>Indicatori KPI per pacient</h3>
        </div>
        <table>
            <tr>
                <th>ID Pacient</th><th>Nr. nevi</th><th>Nr. scanari</th>
                <th>Risc mediu</th><th>Ultima analiza</th>
                <th>Necesita control</th><th>Medic</th><th>Actiune</th><th>Edit</th>
            </tr>
            <?php while($r=$kpi->fetch_assoc()): ?>
            <tr>
                <td><?= $r['ID_Pacient'] ?></td>
                <td><?= $r['Numar_Nevi'] ?></td>
                <td><?= $r['Numar_Scanari'] ?></td>
                <td>
                    <strong style="color:<?= $r['Risc_Mediu']>50?'#e74c3c':($r['Risc_Mediu']>20?'#f39c12':'#27ae60') ?>">
                        <?= $r['Risc_Mediu'] ?>%
                    </strong>
                </td>
                <td><?= $r['Ultima_Analiza'] ?></td>
                <td>
                    <?php if($r['Necesita_Control']): ?>
                    <span class="badge high">DA</span>
                    <?php else: ?>
                    <span class="badge low">NU</span>
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($r['Medic'] ?? '-') ?></td>
                <td style="font-size:12px"><?= htmlspecialchars($r['Actiune'] ?? '-') ?></td>
                <td>
                    <a href="rezultate.php?edit_kpi=<?= $r['ID_Pacient'] ?>" class="btn btn-warning">Edit</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>

    <!-- Diagnostice -->
    <div class="section">
        <div class="section-header">
            <h3>Diagnostice</h3>
            <button class="btn btn-success" onclick="document.getElementById('modal-diag').classList.add('open')">+ Diagnostic nou</button>
        </div>
        <table>
            <tr><th>ID</th><th>ID Analiza</th><th>Tip diagnostic</th><th>Recomandare</th><th>Data</th><th>Actiuni</th></tr>
            <?php while($r=$diagnostice->fetch_assoc()): ?>
            <tr>
                <td><?= $r['ID_Diagnostic'] ?></td>
                <td><?= $r['ID_Analiza'] ?></td>
                <td><?= htmlspecialchars($r['Tip_Diagnostic']) ?></td>
                <td style="font-size:12px"><?= htmlspecialchars($r['Recomandare']) ?></td>
                <td><?= $r['Data_Diagnostic'] ?></td>
                <td>
                    <a href="rezultate.php?delete_diag=<?= $r['ID_Diagnostic'] ?>" class="btn btn-danger"
                       onclick="return confirm('Stergi diagnosticul?')">Sterge</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>

    <!-- Istoric medical -->
    <div class="section">
        <h3>Istoric medical (date JSON)</h3>
        <table>
            <tr><th>ID</th><th>ID Pacient</th><th>Data</th><th>Eveniment</th><th>Rezultat</th><th>Medic</th><th>Actiune</th></tr>
            <?php while($r=$istoric->fetch_assoc()): ?>
            <tr>
                <td><?= $r['ID_Istoric'] ?></td>
                <td><?= $r['ID_Pacient'] ?></td>
                <td><?= $r['Data_Inregistrare'] ?></td>
                <td><?= htmlspecialchars($r['Eveniment']) ?></td>
                <td><?= htmlspecialchars($r['Rezultat'] ?? '-') ?></td>
                <td><?= htmlspecialchars($r['Medic'] ?? '-') ?></td>
                <td style="font-size:12px"><?= htmlspecialchars($r['Actiune'] ?? '-') ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</div>

<!-- MODAL: Edit KPI -->
<div class="modal-overlay <?= $kpiEdit ? 'open' : '' ?>" id="modal-kpi">
    <div class="modal">
        <h3>Editeaza KPI — Pacient <?= $kpiEdit['ID_Pacient'] ?? '' ?></h3>
        <form method="POST">
            <input type="hidden" name="update_kpi" value="1">
            <input type="hidden" name="id_pacient" value="<?= $kpiEdit['ID_Pacient'] ?? '' ?>">
            <div class="form-row">
                <div class="form-group">
                    <label>Numar nevi</label>
                    <input type="number" name="numar_nevi" value="<?= $kpiEdit['Numar_Nevi'] ?? 0 ?>">
                </div>
                <div class="form-group">
                    <label>Numar scanari</label>
                    <input type="number" name="numar_scanari" value="<?= $kpiEdit['Numar_Scanari'] ?? 0 ?>">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Risc mediu (%)</label>
                    <input type="number" step="0.01" name="risc_mediu" value="<?= $kpiEdit['Risc_Mediu'] ?? 0 ?>">
                </div>
                <div class="form-group">
                    <label>Ultima analiza</label>
                    <input type="date" name="ultima_analiza" value="<?= $kpiEdit['Ultima_Analiza'] ?? '' ?>">
                </div>
            </div>
            <div class="form-group">
                <label>
                    <input type="checkbox" name="necesita_control" value="1" <?= ($kpiEdit['Necesita_Control'] ?? 0) ? 'checked' : '' ?>>
                    Necesita control
                </label>
            </div>
            <div class="modal-footer">
                <a href="rezultate.php" class="btn btn-danger">Anuleaza</a>
                <button type="submit" class="btn btn-success">Salveaza</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: Add diagnostic -->
<div class="modal-overlay" id="modal-diag">
    <div class="modal">
        <h3>Adauga diagnostic nou</h3>
        <form method="POST">
            <input type="hidden" name="add_diagnostic" value="1">
            <div class="form-group">
                <label>ID Analiza</label>
                <input type="number" name="id_analiza" required placeholder="ex: 1">
            </div>
            <div class="form-group">
                <label>Tip diagnostic</label>
                <input type="text" name="tip_diagnostic" required placeholder="ex: Nev atipic grad II">
            </div>
            <div class="form-group">
                <label>Recomandare</label>
                <textarea name="recomandare" rows="3" placeholder="ex: Excizie chirurgicala recomandata"></textarea>
            </div>
            <div class="form-group">
                <label>Data diagnostic</label>
                <input type="date" name="data_diagnostic" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger" onclick="document.getElementById('modal-diag').classList.remove('open')">Anuleaza</button>
                <button type="submit" class="btn btn-success">Salveaza</button>
            </div>
        </form>
    </div>
</div>

<script>
<?php if($kpiEdit): ?>
document.getElementById('modal-kpi').classList.add('open');
<?php endif; ?>
</script>
</body>
</html>
