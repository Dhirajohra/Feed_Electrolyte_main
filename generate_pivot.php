<?php
$xmlFilePath = $_POST['fileName'] ?? '';
if (!file_exists($xmlFilePath)) {
    die('Error: XML file not found.');
}

$xml = simplexml_load_file($xmlFilePath);
if ($xml === false) {
    die('Error: Failed to parse XML.');
}

// Buckets: 0 = today, 1 = yesterday, etc.
$statusList = [0, 1, 2, 3, 6];
$pivot = [];
$grandTotal = array_fill_keys($statusList, 0);

$today = new DateTime();

foreach ($xml->row as $row) {
    $lineStatus = trim((string)$row->LineItem_Status);

    // Only include "New" cases
    if (strcasecmp($lineStatus, "New") !== 0) {
        continue;
    }

    $tech = trim((string)$row->Technician_Name);
    if ($tech === "") {
        $tech = "Unassigned";
    }

    $createdStr = (string)$row->Created_Date;
    if ($createdStr === "") continue;

    $created = new DateTime($createdStr);

    // Days difference (Created_Date → Today)
    $days = $created->diff($today)->days;

    // Map into defined buckets
    if ($days == 0) {
        $bucket = 0;
    } elseif ($days == 1) {
        $bucket = 1;
    } elseif ($days == 2) {
        $bucket = 2;
    } elseif ($days == 3) {
        $bucket = 3;
    } elseif ($days >= 6) {
        $bucket = 6;
    } else {
        continue;
    }

    // Initialize technician row if not exists
    if (!isset($pivot[$tech])) {
        $pivot[$tech] = array_fill_keys($statusList, 0);
    }

    // Increment counts
    $pivot[$tech][$bucket]++;
    $grandTotal[$bucket]++;
}

// Sort technicians alphabetically, with "Unassigned" last
uksort($pivot, function($a, $b) {
    if ($a === "Unassigned") return 1;
    if ($b === "Unassigned") return -1;
    return strcasecmp($a, $b);
});
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Pivot Table: Technician vs Days Elapsed (New Cases)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
    <div class="container">
        <h2 class="mb-2">Case Count by Technician (New Cases)</h2>

        <div class="table-responsive">
            <table class="table table-bordered text-center align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>Technician Name</th>
                        <?php foreach ($statusList as $status): ?>
                            <th><?= $status ?></th>
                        <?php endforeach; ?>
                        <th>Grand Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pivot as $tech => $counts): ?>
                        <tr>
                            <td><?= htmlspecialchars($tech) ?></td>
                            <?php 
                                $rowTotal = array_sum($counts);
                                foreach ($statusList as $status): ?>
                                    <td><?= $counts[$status] ?></td>
                            <?php endforeach; ?>
                            <td><strong><?= $rowTotal ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="table-secondary fw-bold">
                    <tr>
                        <td>Grand Total</td>
                        <?php 
                            $total = array_sum($grandTotal);
                            foreach ($statusList as $status): ?>
                                <td><?= $grandTotal[$status] ?></td>
                        <?php endforeach; ?>
                        <td><?= $total ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
   <form method="post" action="export.php">
    <input type="hidden" name="fileName" value="<?= htmlspecialchars($xmlFilePath) ?>">
    <input type="hidden" name="exportType" value="pivot">
    <button type="submit" class="btn btn-success">Download Pivot XLSX</button>
</form>

</body>
</html>
