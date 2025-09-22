<?php
$xmlFilePath = $_POST['fileName'] ?? '';
$xmlFile = $_POST['fileMainName'] ?? '';
if (!file_exists($xmlFilePath)) {
    die('Error: XML file not found.');
}

$xml = simplexml_load_file($xmlFilePath);
if ($xml === false) {
    die('Error: Failed to parse XML.');
}

// Get all unique column names from XML
$firstRow = $xml->row[0];
$fields = array_keys((array)$firstRow);
$filters = $_POST['filters'] ?? [];
$selectedFields = $_POST['selectedFields'] ?? $fields;

function matchesFilters($row, $filters) {
    foreach ($filters as $filter) {
        $field = $filter['field'] ?? '';
        $value = strtolower(trim($filter['value'] ?? ''));
        $target = strtolower(trim((string)$row->$field));

        if ($value && strpos($target, $value) === false) {
            return false;
        }
    }
    return true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>XML Filter UI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>.select2-container .select2-selection--multiple { min-height: 38px; }</style>
</head>
<body class="p-4">
<div class="container">
    <h2 class="mb-4">Filter XML Data</h2>
    <form method="POST" class="mb-4" id="filterForm">
        <input type="hidden" name="fileName" value="<?= htmlspecialchars($xmlFilePath) ?>">

        <div class="mb-3">
            <label for="selectedFields" class="form-label">Select Columns to Display:</label>
            <select name="selectedFields[]" id="selectedFields" class="form-select select2" multiple>
                <?php foreach ($fields as $field): ?>
                    <option value="<?= $field ?>" <?= in_array($field, $selectedFields) ? 'selected' : '' ?>><?= $field ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div id="filter-container">
            <?php foreach ($filters as $i => $filter): ?>
                <div class="row mb-2 filter-group">
                    <div class="col-md-4">
                        <select name="filters[<?= $i ?>][field]" class="form-select select2">
                            <?php foreach ($fields as $field): ?>
                                <option value="<?= $field ?>" <?= $filter['field'] === $field ? 'selected' : '' ?>><?= $field ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <input type="text" name="filters[<?= $i ?>][value]" value="<?= htmlspecialchars($filter['value'] ?? '') ?>" class="form-control" placeholder="Enter value">
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn btn-danger remove-filter w-100">Remove</button>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (empty($filters)): ?>
                <div class="row mb-2 filter-group">
                    <div class="col-md-4">
                        <select name="filters[0][field]" class="form-select select2">
                            <?php foreach ($fields as $field): ?>
                                <option value="<?= $field ?>"><?= $field ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <input type="text" name="filters[0][value]" class="form-control" placeholder="Enter value">
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn btn-danger remove-filter w-100">Remove</button>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <button type="button" id="add-filter" class="btn btn-secondary mb-2">+ Add Condition</button>
        <button type="submit" class="btn btn-primary mb-2">Apply Filters</button>
        <button type="submit" formaction="export_filtered.php" class="btn btn-success mb-2">
    <i class="bi bi-download"></i> Download XLSX
</button>

    </form>

    <?php if (!empty($filters)): ?>
    <div class="table-responsive">
        <table class="table table-bordered table-hover">
            <thead class="table-dark">
            <tr>
                <?php foreach ($selectedFields as $field): ?>
                    <th><?= htmlspecialchars($field) ?></th>
                <?php endforeach; ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($xml->row as $row): ?>
                <?php if (!matchesFilters($row, $filters)) continue; ?>
                <tr>
                    <?php foreach ($selectedFields as $field): ?>
                        <td><?= htmlspecialchars((string)$row->$field ?? '') ?></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function () {
    $('.select2').select2();
    $('#add-filter').click(function () {
        let count = $('.filter-group').length;
        let newFilter = `
            <div class="row mb-2 filter-group">
                <div class="col-md-4">
                    <select name="filters[${count}][field]" class="form-select select2">
                        <?php foreach ($fields as $field): ?>
                        <option value="<?= $field ?>"><?= $field ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <input type="text" name="filters[${count}][value]" class="form-control" placeholder="Enter value">
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-danger remove-filter w-100">Remove</button>
                </div>
            </div>`;
        $('#filter-container').append(newFilter);
        $('.select2').select2();
    });
    $(document).on('click', '.remove-filter', function () {
        $(this).closest('.filter-group').remove();
    });
});
</script>
</body>
</html>
