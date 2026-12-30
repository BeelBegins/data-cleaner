<?php

// ===================================================================
// ==          DATABASE DIAGNOSTIC SCRIPT (PRE-FILLED)            ==
// ===================================================================

// Set headers to display errors and text cleanly in the browser.
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
header('Content-Type: text/plain; charset=utf-8');

// --- Your database credentials from your .env file ---
$serverName = "sto,8070";
$database   = "ConsolidatedDB";
$username   = "sa";
$password   = getenv('DB_PASSWORD') ?: '';
// ---------------------------------------------------

$connectionOptions = [
    "Database" => $database,
    "Uid"      => $username,
    "PWD"      => $password,
    // Adding a timeout to prevent long waits on connection failure
    "LoginTimeout" => 5,
];

echo "Attempting to connect to SQL Server...\n";
echo "Server: " . $serverName . "\n";
echo "Database: " . $database . "\n\n";

// Attempt the database connection
$conn = sqlsrv_connect($serverName, $connectionOptions);

// Check if the connection failed and provide detailed errors
if ($conn === false) {
    echo "----------------------------------------\n";
    echo "---   DATABASE CONNECTION FAILED     ---\n";
    echo "----------------------------------------\n\n";
    echo "The application CANNOT connect to the database.\n";
    echo "This is likely due to one of these reasons:\n";
    echo "1. The SQL Server is not running or is not accessible from XAMPP.\n";
    echo "2. The username or password is incorrect.\n";
    echo "3. A firewall is blocking the connection on port 8070.\n";
    echo "4. The required 'sqlsrv' PHP driver is not installed/enabled in XAMPP (see previous instructions).\n\n";
    echo "Here are the specific error messages from the driver:\n\n";
    
    // sqlsrv_errors() returns an array of errors, so we print them all.
    $errors = sqlsrv_errors();
    if ($errors) {
        print_r($errors);
    } else {
        echo "No detailed error messages were returned by the driver.\n";
    }
    die(); // Stop the script
}

echo "----------------------------------------\n";
echo "---   DATABASE CONNECTION SUCCESSFUL!  ---\n";
echo "----------------------------------------\n\n";
echo "Now, attempting to run the hierarchy query...\n\n";


// The complex query we need to test
$complexQuery = "
    SELECT
        p_dept.Name AS Department,
        p_cat.Name AS Category,
        p_sub.Name AS SubCategory
    FROM ProductHierarchy AS p_dept
    LEFT JOIN ProductHierarchy AS p_cat ON p_cat.ParentID = p_dept.ID AND p_cat.Level = 1
    LEFT JOIN ProductHierarchy AS p_sub ON p_sub.ParentID = p_cat.ID AND p_sub.Level = 2
    WHERE p_dept.Level = 0 ORDER BY Department, Category, SubCategory
";

$stmt = sqlsrv_query($conn, $complexQuery);

if ($stmt === false) {
    echo "QUERY FAILED.\n";
    echo "The connection was successful, but the query itself has an error.\n\n";
    echo "Here is the error message:\n";
    print_r(sqlsrv_errors());
    die();
}

$results = [];
while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $results[] = $row;
}

if (empty($results)) {
    echo "--------------------------------------------------------------------------\n";
    echo "---  DIAGNOSIS: The query ran successfully but returned ZERO results.  ---\n";
    echo "--------------------------------------------------------------------------\n\n";
    echo "This means the LEFT JOIN logic is not matching any records.\n";
    echo "This is my fault. It confirms the query is wrong for your data.\n";
    echo "We will use a simpler method in the PHP controller to fix this.\n\n";
    
} else {
    echo "----------------------------------------------------------------------\n";
    echo "---  DIAGNOSIS: SUCCESS! The query works and fetched data.          ---\n";
    echo "----------------------------------------------------------------------\n\n";
    echo "This means the database and query are correct, and the problem is within the Laravel application code.\n\n";
    echo "Total rows fetched: " . count($results) . "\n\n";
    echo "Sample data:\n";
    print_r(array_slice($results, 0, 10)); // Show the first 10 results
}

sqlsrv_free_stmt($stmt);
sqlsrv_close($conn);
?>