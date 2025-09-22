<?php
$uploadDir = "uploads/";
$uploadedFileName = "";

if (isset($_GET['file'])) {
    $uploadedFileName = $_GET['file'];
    $filepath = $uploadDir . $uploadedFileName;
    $xmlOutputPath = './output/' . pathinfo($uploadedFileName, PATHINFO_FILENAME) . '.xml';

    if (!file_exists($filepath)) {
        die("Error: File not found.");
    }

    // Ensure output folder exists
    if (!file_exists(dirname($xmlOutputPath))) {
        mkdir(dirname($xmlOutputPath), 0777, true);
    }

    $handle = fopen($filepath, "r");
    if ($handle === false) {
        die("Error: Could not open the file.");
    }

    $xml = new SimpleXMLElement('<?xml version="1.0"?><rows></rows>');
    $headers = fgetcsv($handle); // First row as headers

    while (($row = fgetcsv($handle)) !== false) {
        if (count($row) !== count($headers)) continue;

        $rowElement = $xml->addChild("row");
        foreach ($headers as $i => $header) {
            $cleanHeader = preg_replace('/[^a-zA-Z0-9_]/', '_', trim($header));
            $value = trim($row[$i]);

            // Check if column is end_date or created_date
            if (in_array(strtolower($cleanHeader), ['end_date', 'created_date']) && !empty($value)) {
                $formattedDate = null;

                // Remove commas and extra spaces before parsing
                $normalized = trim(str_replace(',', '', $value));

                // Try multiple formats
                $formats = [
                    'Y-m-d',         // 2023-07-13
                    'd/m/Y',         // 13/07/2023
                    'd/m/Y g:i a',   // 13/07/2023 5:30 pm
                    'd-m-Y',         // 13-07-2023
                    'd-m-Y g:i a'    // 13-07-2023 5:30 pm
                ];

                foreach ($formats as $format) {
                    $dt = DateTime::createFromFormat($format, $normalized);
                    if ($dt !== false) {
                        $formattedDate = $dt->format('Y-m-d H:i:s'); // Final format
                        break;
                    }
                }

                // If all else fails, try strtotime
                if (!$formattedDate) {
                    $timestamp = strtotime($value);
                    if ($timestamp !== false) {
                        $formattedDate = date("Y-m-d H:i:s", $timestamp);
                    }
                }

                if ($formattedDate) {
                    $value = $formattedDate;
                }
            }

            $rowElement->addChild($cleanHeader, htmlspecialchars($value));
        }
    }

    fclose($handle);

    // Save XML
    $dom = new DOMDocument('1.0');
    $dom->preserveWhiteSpace = false;
    $dom->formatOutput = true;
    $dom->loadXML($xml->asXML());
    $dom->save($xmlOutputPath);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Actions</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center" style="min-height: 100vh;">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-6 bg-white p-5 rounded shadow text-center">
        <h3 class="mb-4">File Uploaded Successfully</h3>
        <p><strong>File:</strong> <?= htmlspecialchars($uploadedFileName) ?></p>

        <div class="d-grid gap-3 mt-4">
          <form action="generate_output.php" method="POST">
            <input type="hidden" name="fileName" value="<?= $xmlOutputPath ?>">
            <button type="submit" class="btn btn-success">Generate Specified Output</button>
          </form>

          <form action="generate_pivot.php" method="POST">
            <input type="hidden" name="fileName" value="<?= $xmlOutputPath ?>">
            <button type="submit" class="btn btn-warning">Generate Pivot Table</button>
          </form>

          <form action="filter_result.php" method="POST">
            <input type="hidden" name="fileMainName" value="<?= $uploadedFileName ?>">
            <input type="hidden" name="fileName" value="<?= $xmlOutputPath ?>">
            <button type="submit" class="btn btn-info">Filter According to Input</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
