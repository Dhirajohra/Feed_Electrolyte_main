<?php
// Path to exe file on the server
$exePath = "./Atomberg_Report";

// Run exe
$output = [];
$returnCode = 0;
exec("\"$exePath\" 2>&1", $output, $returnCode);

if ($returnCode === 0) {
    header("Location:./index.php");
} else {
    echo "<pre>Error running EXE:\n" . implode("\n", $output) . "</pre>";
}
?>
