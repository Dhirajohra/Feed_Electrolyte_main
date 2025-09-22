<?php
date_default_timezone_set('Asia/Kolkata');

$xmlFilePath = '';
$xml = null;

if (isset($_POST['fileName'])) {
    $xmlFilePath = $_POST['fileName'];
}

if (!file_exists($xmlFilePath)) {
    die('Error: The specified XML file does not exist.');
} else {
    libxml_use_internal_errors(true);
    $xml = simplexml_load_file($xmlFilePath);

    if ($xml === false) {
        echo "Failed loading XML:";
        foreach (libxml_get_errors() as $error) {
            echo "<br>", $error->message;
        }
        exit;
    }
}

// Parse complaint date (supports d/m/Y, d-m-Y, with/without time)
function parseFlexibleDate(?string $raw): ?DateTime {
    if ($raw === null) return null;
    $s = html_entity_decode((string)$raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $s = preg_replace('/\x{00A0}|\x{2007}|\x{202F}/u', ' ', $s); // clean weird spaces
    $s = trim(preg_replace('/\s+/', ' ', $s));
    if ($s === '' || strcasecmp($s, 'null') === 0 || strcasecmp($s, 'n/a') === 0) return null;

    // Common formats
    $formats = [
        'd/m/Y', 'd-m-Y',
        'd/m/Y H:i', 'd-m-Y H:i',
        'd/m/Y H:i:s', 'd-m-Y H:i:s',
        'Y-m-d', 'Y-m-d H:i:s'
    ];

    foreach ($formats as $fmt) {
        $dt = DateTime::createFromFormat($fmt, $s);
        if ($dt !== false) {
            $errors = DateTime::getLastErrors();
            if (($errors['warning_count'] ?? 0) === 0 && ($errors['error_count'] ?? 0) === 0) {
                return $dt;
            }
        }
    }

    // Fallback: strtotime
    $ts = strtotime($s);
    if ($ts !== false) {
        return (new DateTime())->setTimestamp($ts);
    }

    return null;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>XML Data Table</title>
    <link rel="stylesheet" href="./css/styles.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .sla-green { color: #198754; font-weight: 600; }   /* Bootstrap-ish green */
        .sla-orange { color: #fd7e14; font-weight: 600; }
        .sla-red { background-color: #dc3545; font-weight: 600; }

        .badge-status { display:inline-block; padding:.35em .6em; border-radius:1rem; font-size:.85rem; text-transform:capitalize; }
        .status-on-hold { background:#fff3cd; color:#664d03; }
        .status-new { background:#cff4fc; color:#055160; }
        .status-reopened { background:#fde2e1; color:#7f1d1d; }

        .toolbar { display:flex; gap:.5rem; flex-wrap:wrap; margin-bottom:1rem; }
    </style>
</head>

<body class="p-4">
    <div class="container">
        <h2 class="mb-3">Customer Case Details</h2>

        <?php $matchCount = 0; ?>

        <!-- Sorting controls -->
        <div class="toolbar">
            <button id="sortColor" class="btn btn-outline-danger btn-sm" type="button">Group by Color (Red→Orange→Green)</button>
            <button id="sortSlaDesc" class="btn btn-outline-secondary btn-sm" type="button">SLA: High → Low</button>
            <button id="sortSlaAsc" class="btn btn-outline-secondary btn-sm" type="button">SLA: Low → High</button>
            <button id="sortReset" class="btn btn-outline-dark btn-sm" type="button">Reset (Original)</button>
        </div>

        <div class="table-container">
            <div class="table-responsive">
                <table id="casesTable" class="table table-bordered table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Case Number</th>
                            <th>SLA (Days)</th>
                            <th>Customer Name</th>
                            <th>Customer Phone</th>
                            <th>Street</th>
                            <th>Zip/Postal Code</th>
                            <th class="wrap">Customer Complaint</th>
                            <th class="wrap">Product Description</th>
                            <th>LineItem Status</th>
                            <th class="wrap">Technician Remarks</th>
                            <th>Technician Name</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($xml->row as $row):
                            $status = strtolower(trim((string)$row->LineItem_Status));
                            if (in_array($status, ['on hold', 'new', 'reopened'])):
                                $matchCount++;
                                $statusClass = 'status-' . str_replace(' ', '-', $status);

                                // SLA: Current date - Created_Date
                                $createdDateRaw = (string)$row->Created_Date;
                                $createdDate = parseFlexibleDate($createdDateRaw);

                                $sla = '';
                                $slaClass = '';
                                $slaColorKey = 'invalid'; // for sorting by color
                                if ($createdDate instanceof DateTime) {
                                    $today = new DateTime();
                                    $interval = $createdDate->diff($today);
                                    $sla = $interval->days;

                                    if ($sla <= 7) {
                                        $slaClass = 'sla-green';
                                        $slaColorKey = 'green';
                                    } elseif ($sla <= 30) {
                                        $slaClass = 'sla-orange';
                                        $slaColorKey = 'orange';
                                    } else {
                                        $slaClass = 'sla-red';
                                        $slaColorKey = 'red';
                                    }
                                } else {
                                    $sla = 'Invalid Date';
                                    $slaColorKey = 'invalid';
                                }

                                // numeric value for JS sorting (-1 for invalid so it goes last on numeric sorts)
                                $slaNumeric = is_numeric($sla) ? (int)$sla : -1;
                        ?>
                        <tr
                            data-original-order="<?= $matchCount ?>" 
                            data-sla-days="<?= htmlspecialchars($slaNumeric) ?>"
                            data-sla-color="<?= htmlspecialchars($slaColorKey) ?>"
                        >
                            <td><?= htmlspecialchars($row->Case_Number ?? '') ?></td>
                            <td class="<?= $slaClass ?>" title="<?= htmlspecialchars($createdDateRaw) ?>">
                                <?= htmlspecialchars($sla) ?>
                            </td>
                            <td><?= htmlspecialchars($row->Customer_Name ?? '') ?></td>
                            <td><?= htmlspecialchars($row->Customer_Phone ?? '') ?></td>
                            <td><?= htmlspecialchars($row->Street ?? '') ?></td>
                            <td><?= htmlspecialchars($row->Zip_Postal_Code ?? '') ?></td>
                            <td class="wrap"><?= htmlspecialchars($row->Customer_Complaint ?? '') ?></td>
                            <td class="wrap"><?= htmlspecialchars($row->Product_Description ?? '') ?></td>
                            <td><span class="badge-status <?= $statusClass ?>"><?= htmlspecialchars($status) ?></span></td>
                            <td class="wrap"><?= htmlspecialchars($row->Technician_Remarks ?? '') ?></td>
                            <td><?= htmlspecialchars($row->Technician_Name ?? '') ?></td>
                        </tr>
                        <?php endif; endforeach; ?>
                    </tbody>
                </table>

                <form method="post" action="export.php">
                    <input type="hidden" name="fileName" value="<?= htmlspecialchars($xmlFilePath) ?>">
                    <input type="hidden" name="exportType" value="cases">
                    <button type="submit" class="btn btn-success">Download Cases XLSX</button>
                </form>
            </div>
        </div>

        <p class="mt-3"><strong>Matching rows (On Hold, New, Reopened): <?= $matchCount ?></strong></p>
    </div>

    <script>
        (function() {
            const table = document.getElementById('casesTable');
            const tbody = table.querySelector('tbody');
            const rowsOriginal = Array.from(tbody.querySelectorAll('tr'));

            function reattach(rows) {
                rows.forEach(r => tbody.appendChild(r));
            }

            function sortByColor() {
                // Desired order: red → orange → green → invalid
                const order = { red: 0, orange: 1, green: 2, invalid: 3 };
                const rows = Array.from(tbody.querySelectorAll('tr'));
                rows.sort((a, b) => {
                    const aKey = a.getAttribute('data-sla-color') || 'invalid';
                    const bKey = b.getAttribute('data-sla-color') || 'invalid';
                    const aRank = order[aKey] ?? 3;
                    const bRank = order[bKey] ?? 3;
                    if (aRank !== bRank) return aRank - bRank;

                    // Tie-breaker: higher SLA first within same color
                    const aDays = parseInt(a.getAttribute('data-sla-days'), 10);
                    const bDays = parseInt(b.getAttribute('data-sla-days'), 10);
                    return bDays - aDays;
                });
                reattach(rows);
            }

            function sortSlaDesc() {
                const rows = Array.from(tbody.querySelectorAll('tr'));
                rows.sort((a, b) => {
                    const aDays = parseInt(a.getAttribute('data-sla-days'), 10);
                    const bDays = parseInt(b.getAttribute('data-sla-days'), 10);
                    return (bDays) - (aDays);
                });
                reattach(rows);
            }

            function sortSlaAsc() {
                const rows = Array.from(tbody.querySelectorAll('tr'));
                rows.sort((a, b) => {
                    const aDays = parseInt(a.getAttribute('data-sla-days'), 10);
                    const bDays = parseInt(b.getAttribute('data-sla-days'), 10);
                    return (aDays) - (bDays);
                });
                reattach(rows);
            }

            function resetOrder() {
                // Sort by original appearance
                const rows = Array.from(tbody.querySelectorAll('tr'));
                rows.sort((a, b) => {
                    const aIdx = parseInt(a.getAttribute('data-original-order'), 10) || 0;
                    const bIdx = parseInt(b.getAttribute('data-original-order'), 10) || 0;
                    return aIdx - bIdx;
                });
                reattach(rows);
            }

            document.getElementById('sortColor').addEventListener('click', sortByColor);
            document.getElementById('sortSlaDesc').addEventListener('click', sortSlaDesc);
            document.getElementById('sortSlaAsc').addEventListener('click', sortSlaAsc);
            document.getElementById('sortReset').addEventListener('click', resetOrder);
        })();
    </script>
</body>
</html>
