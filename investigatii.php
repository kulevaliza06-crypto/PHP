<?php
require_once 'config.php';
$db = getDB(DB_INVESTIGATII);
$msg = '';
$msgType = '';

// DELETE nev
if (isset($_GET['delete_nev'])) {
    $id = (int)$_GET['delete_nev'];
    $db->query("DELETE FROM Nevi_Melanocitari WHERE ID_Nev=$id");
    if ($db->error) {
        $msg = "Nu se poate sterge: nevul are scanari asociate!";
        $msgType = 'error';
    } else {
        $msg = "Nevul a fost sters.";
        $msgType = 'success';
    }
}

// UPDATE risc analiza
if (isset($_POST['update_analiza'])) {
    $id   = (int)$_POST['id_analiza'];
    $risc = (float)$_POST['probabilitate_risc'];
    $cls  = $db->real_escape_string($_POST['clasificare']);
    $obs  = $db->real_escape_string($_POST['observatii']);
    $db->query("UPDATE Analize SET Probabilitate_Risc=$risc, Clasificare='$cls', Observatii='$obs' WHERE ID_Analiza=$id");
    $msg = "Analiza actualizata cu succes!";
    $msgType = 'success';
}

// INSERT nev nou
if (isset($_POST['add_nev'])) {
    $dosar = (int)$_POST['id_dosar'];
    $loc   = $db->real_escape_string($_POST['localizare']);
    $diam  = (float)$_POST['diametru'];
    $tip   = $db->real_escape_string($_POST['tip_nev']);
    $data  = $db->real_escape_string($_POST['data_id']);
    $culoare = $db->real_escape_string($_POST['culoare']);
    $margini = $db->real_escape_string($_POST['margini']);
    $simetrie = $_POST['simetrie'] === 'true' ? 'true' : 'false';
    $caract = '{"culoare":"'.$culoare.'","margini":"'.$margini.'","simetrie":'.$simetrie.'}';
    $db->query("INSERT INTO Nevi_Melanocitari (ID_Dosar,Localizare,Diametru_mm,Tip_Nev,Data_Identificare,Caracteristici)
        VALUES ($dosar,'$loc',$diam,'$tip','$data','$caract')");
    $msg = "Nevul a fost adaugat cu succes!";
    $msgType = 'success';
}

// READ — nevi cu analize
$nevi = $db->query("
    SELECT n.ID_Nev, n.ID_Dosar, n.Localizare, n.Diametru_mm, n.Tip_Nev, n.Data_Identificare,
    JSON_UNQUOTE(JSON_EXTRACT(n.Caracteristici,'$.culoare')) AS Culoare,
    JSON_UNQUOTE(JSON_EXTRACT(n.Caracteristici,'$.margini')) AS Margini,
    JSON_UNQUOTE(JSON_EXTRACT(n.Caracteristici,'$.simetrie')) AS Simetrie,
    s.ID_Scanare, s.Data_Scanare,
    JSON_UNQUOTE(JSON_EXTRACT(s.Metadata_Scanare,'$.dispozitiv')) AS Dispozitiv,
    a.ID_Analiza, a.Probabilitate_Risc, a.Clasificare, a.Observatii,
    JSON_UNQUOTE(JSON_EXTRACT(a.Date_Analiza,'$.metoda')) AS Metoda
    FROM Nevi_Melanocitari n
    LEFT JOIN Scanari s ON n.ID_Nev=s.ID_Nev
    LEFT JOIN Analize a ON s.ID_Scanare=a.ID_Scanare
    ORDER BY a.Probabilitate_Risc DESC
");

// Stats
$stats = $db->query("
    SELECT Clasificare, COUNT(*) AS total, ROUND(AVG(Probabilitate_Risc),1) AS risc_mediu
    FROM Analize GROUP BY Clasificare
");
?>
<!DOCTYPE html>
<html lang="ro">
<head>
<meta charset="UTF-8">
<title>Investigatii — Melanom</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="container">
    <div class="section-header" style="margin-bottom:20px">
        <h2>Investigatii — Nevi, Scanari, Analize</h2>
        <button class="btn btn-success" onclick="document.getElementById('modal-nev').classList.add('open')">+ Nev nou</button>
    </div>

    <?php if($msg): ?>
    <div class="alert <?= $msgType ?>"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <!-- Stats cards -->
    <div class="cards" style="grid-template-columns:repeat(3,1fr)">
        <?php
        $stats_data = ['high'=>['label'=>'Risc HIGH','cls'=>'danger'],'medium'=>['label'=>'Risc MEDIUM','cls'=>'warning'],'low'=>['label'=>'Risc LOW','cls'=>'success']];
        $stats_rows = [];
        while($r=$stats->fetch_assoc()) $stats_rows[$r['Clasificare']]=$r;
        foreach($stats_data as $k=>$v):
        $total = $stats_rows[$k]['total'] ?? 0;
        $mediu = $stats_rows[$k]['risc_mediu'] ?? 0;
        ?>
        <div class="card <?= $v['cls'] ?>">
            <h3><?= $v['label'] ?></h3>
            <div class="number"><?= $total ?></div>
            <p>risc mediu: <?= $mediu ?>%</p>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Tabel nevi -->
    <div class="section">
        <h3>Toate investigatiile</h3>
        <table>
            <tr>
                <th>ID Nev</th><th>Localizare</th><th>Tip</th><th>Diam. mm</th>
                <th>Culoare</th><th>Margini</th><th>Dispozitiv</th>
                <th>Risc %</th><th>Clasificare</th><th>Observatii</th><th>Actiuni</th>
            </tr>
            <?php while($r=$nevi->fetch_assoc()): ?>
            <tr>
                <td><?= $r['ID_Nev'] ?></td>
                <td><?= htmlspecialchars($r['Localizare']) ?></td>
                <td><span class="badge <?= $r['Tip_Nev'] ?>"><?= $r['Tip_Nev'] ?></span></td>
                <td><?= $r['Diametru_mm'] ?></td>
                <td><?= htmlspecialchars($r['Culoare'] ?? '-') ?></td>
                <td><?= htmlspecialchars($r['Margini'] ?? '-') ?></td>
                <td><?= htmlspecialchars($r['Dispozitiv'] ?? '-') ?></td>
                <td><strong><?= $r['Probabilitate_Risc'] ?? '-' ?>%</strong></td>
                <td><?php if($r['Clasificare']): ?><span class="badge <?= $r['Clasificare'] ?>"><?= strtoupper($r['Clasificare']) ?></span><?php endif; ?></td>
                <td style="max-width:180px;font-size:12px"><?= htmlspecialchars($r['Observatii'] ?? '-') ?></td>
                <td class="actions">
                    <?php if($r['ID_Analiza']): ?>
                    <button class="btn btn-warning" onclick='openEditAnaliza(<?= json_encode($r) ?>)'>Edit</button>
                    <?php endif; ?>
                    <a href="investigatii.php?delete_nev=<?= $r['ID_Nev'] ?>" class="btn btn-danger"
                       onclick="return confirm('Stergi nevul si toate datele asociate?')">Sterge</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</div>

<!-- MODAL: Add nev -->
<div class="modal-overlay" id="modal-nev">
    <div class="modal">
        <h3>Adauga nev nou</h3>
        <form method="POST">
            <input type="hidden" name="add_nev" value="1">
            <div class="form-row">
                <div class="form-group">
                    <label>ID Dosar</label>
                    <input type="number" name="id_dosar" required placeholder="ex: 1">
                </div>
                <div class="form-group">
                    <label>Localizare</label>
                    <input type="text" name="localizare" required placeholder="ex: spate">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Diametru (mm)</label>
                    <input type="number" step="0.1" name="diametru" required>
                </div>
                <div class="form-group">
                    <label>Tip nev</label>
                    <select name="tip_nev">
                        <option value="benign">Benign</option>
                        <option value="atipic">Atipic</option>
                        <option value="malign">Malign</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Data identificare</label>
                <input type="date" name="data_id" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Culoare</label>
                    <input type="text" name="culoare" placeholder="ex: maro">
                </div>
                <div class="form-group">
                    <label>Margini</label>
                    <select name="margini">
                        <option value="regulate">Regulate</option>
                        <option value="neregulate">Neregulate</option>
                        <option value="foarte_neregulate">Foarte neregulate</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Simetrie</label>
                <select name="simetrie">
                    <option value="true">Simetric</option>
                    <option value="false">Asimetric</option>
                </select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger" onclick="document.getElementById('modal-nev').classList.remove('open')">Anuleaza</button>
                <button type="submit" class="btn btn-success">Salveaza</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: Edit analiza -->
<div class="modal-overlay" id="modal-analiza">
    <div class="modal">
        <h3>Editeaza analiza</h3>
        <form method="POST">
            <input type="hidden" name="update_analiza" value="1">
            <input type="hidden" name="id_analiza" id="ea-id">
            <div class="form-group">
                <label>Probabilitate risc (%)</label>
                <input type="number" step="0.01" name="probabilitate_risc" id="ea-risc" required>
            </div>
            <div class="form-group">
                <label>Clasificare</label>
                <select name="clasificare" id="ea-cls">
                    <option value="low">LOW</option>
                    <option value="medium">MEDIUM</option>
                    <option value="high">HIGH</option>
                </select>
            </div>
            <div class="form-group">
                <label>Observatii</label>
                <textarea name="observatii" id="ea-obs" rows="3"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger" onclick="document.getElementById('modal-analiza').classList.remove('open')">Anuleaza</button>
                <button type="submit" class="btn btn-success">Salveaza</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditAnaliza(r) {
    document.getElementById('ea-id').value = r.ID_Analiza;
    document.getElementById('ea-risc').value = r.Probabilitate_Risc;
    document.getElementById('ea-cls').value = r.Clasificare;
    document.getElementById('ea-obs').value = r.Observatii;
    document.getElementById('modal-analiza').classList.add('open');
}
</script>
</body>
</html>
