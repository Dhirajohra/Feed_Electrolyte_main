<?php


$xml = simplexml_load_file("C:/Users/taniy/Documents/Feed_Electrolyte-main/output/report1746181318255.xml");
if ($xml === false) {
    die('Error: Failed to parse XML.');
}
$row;
foreach ($xml->row as $row) {
// Define the two dates
$date1 = new DateTime($row->Created_Date);
$date2 = new DateTime($row->End_date);

// Calculate the difference
$interval = $date1->diff($date2);

// Access the components of the difference
echo "\n Difference in years: " . $interval->y . "\n";
echo "Difference in months: " . $interval->m . "\n";
echo "Difference in days: " . $interval->d . "\n";
echo "Difference in hours: " . $interval->h . "\n";
echo "Difference in minutes: " . $interval->i . "\n";
echo "Difference in seconds: " . $interval->s . "\n";

// You can also format the interval as a string
echo "Formatted difference: " . $interval->format('%R%a days') . "\n"; // %a for total days, %R for sign (+/-)
}
?>