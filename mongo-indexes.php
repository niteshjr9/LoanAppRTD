<?php
/**
 * MongoDB Index Creation and Query Performance Analysis
 */
require 'vendor/autoload.php';

$client = new MongoDB\Client("mongodb://localhost:27017");
$db = $client->loanDB;
$collection = $db->loanApplications;

echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>MongoDB Indexes</title>';
echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet"></head><body>';
echo '<nav class="navbar navbar-expand-lg navbar-dark bg-primary"><div class="container"><a class="navbar-brand" href="admin-analytics.php">LoanBank</a><a href="admin-analytics.php" class="btn btn-light btn-sm">Back to Analytics</a></div></nav>';
echo '<div class="container mt-4 mb-4">';
echo "<h2 class=\"mb-4\">MongoDB Index Creation and Performance Analysis</h2>";

// 1. Create Index on userId field (for faster user queries)
echo "<h3>1. Creating Index on 'userId' field</h3>";
try {
    $result = $collection->createIndex(['userId' => 1]);
    echo "<p style='color: green;'>✓ Index created successfully: $result</p>";
} catch (Exception $e) {
    echo "<p style='color: orange;'>Index may already exist: " . $e->getMessage() . "</p>";
}

// 2. Create Compound Index on status and loanType (for filtering)
echo "<h3>2. Creating Compound Index on 'status' and 'loanType'</h3>";
try {
    $result = $collection->createIndex(['status' => 1, 'loanType' => 1]);
    echo "<p style='color: green;'>✓ Compound index created successfully: $result</p>";
} catch (Exception $e) {
    echo "<p style='color: orange;'>Index may already exist: " . $e->getMessage() . "</p>";
}

// 3. Create Index on appliedDate (for sorting)
echo "<h3>3. Creating Index on 'appliedDate' field (descending)</h3>";
try {
    $result = $collection->createIndex(['appliedDate' => -1]);
    echo "<p style='color: green;'>✓ Index created successfully: $result</p>";
} catch (Exception $e) {
    echo "<p style='color: orange;'>Index may already exist: " . $e->getMessage() . "</p>";
}

// 4. List all indexes
echo "<h3>4. List of All Indexes</h3>";
$indexes = $collection->listIndexes();
echo "<table class='table table-bordered'><thead><tr><th>Index Name</th><th>Key</th><th>Options</th></tr></thead><tbody>";
foreach ($indexes as $index) {
    echo "<tr>";
    echo "<td>" . $index->getName() . "</td>";
    echo "<td>" . json_encode($index->getKey()) . "</td>";
    echo "<td>" . json_encode($index->getOptions()) . "</td>";
    echo "</tr>";
}
echo "</tbody></table>";

// 5. Query Performance Analysis using explain()
echo "<h3>5. Query Performance Analysis (explain())</h3>";

// Query 1: Find loans by userId (uses userId index)
echo "<h4>Query 1: Find loans by userId</h4>";
$query1 = ['userId' => 'testUser123'];
$explain1 = $collection->find($query1)->explain();
echo "<pre style='background: #f5f5f5; padding: 10px; border-radius: 5px;'>";
echo "Query: " . json_encode($query1, JSON_PRETTY_PRINT) . "\n\n";
echo "Execution Stats:\n";
echo "  - Execution Time: " . ($explain1['executionStats']['executionTimeMillis'] ?? 'N/A') . " ms\n";
echo "  - Documents Examined: " . ($explain1['executionStats']['totalDocsExamined'] ?? 'N/A') . "\n";
echo "  - Documents Returned: " . ($explain1['executionStats']['nReturned'] ?? 'N/A') . "\n";
echo "  - Index Used: " . (isset($explain1['executionStats']['executionStages']['indexName']) ? 
    $explain1['executionStats']['executionStages']['indexName'] : 'Collection Scan') . "\n";
echo "</pre>";

// Query 2: Find loans by status and loanType (uses compound index)
echo "<h4>Query 2: Find loans by status and loanType</h4>";
$query2 = ['status' => 'Pending', 'loanType' => 'Home Loan'];
$explain2 = $collection->find($query2)->explain();
echo "<pre style='background: #f5f5f5; padding: 10px; border-radius: 5px;'>";
echo "Query: " . json_encode($query2, JSON_PRETTY_PRINT) . "\n\n";
echo "Execution Stats:\n";
echo "  - Execution Time: " . ($explain2['executionStats']['executionTimeMillis'] ?? 'N/A') . " ms\n";
echo "  - Documents Examined: " . ($explain2['executionStats']['totalDocsExamined'] ?? 'N/A') . "\n";
echo "  - Documents Returned: " . ($explain2['executionStats']['nReturned'] ?? 'N/A') . "\n";
echo "  - Index Used: " . (isset($explain2['executionStats']['executionStages']['indexName']) ? 
    $explain2['executionStats']['executionStages']['indexName'] : 'Collection Scan') . "\n";
echo "</pre>";

// Query 3: Sort by appliedDate (uses appliedDate index)
echo "<h4>Query 3: Sort by appliedDate (descending)</h4>";
$query3 = [];
$explain3 = $collection->find($query3)->sort(['appliedDate' => -1])->limit(10)->explain();
echo "<pre style='background: #f5f5f5; padding: 10px; border-radius: 5px;'>";
echo "Query: Find all, sort by appliedDate DESC, limit 10\n\n";
echo "Execution Stats:\n";
echo "  - Execution Time: " . ($explain3['executionStats']['executionTimeMillis'] ?? 'N/A') . " ms\n";
echo "  - Documents Examined: " . ($explain3['executionStats']['totalDocsExamined'] ?? 'N/A') . "\n";
echo "  - Documents Returned: " . ($explain3['executionStats']['nReturned'] ?? 'N/A') . "\n";
echo "  - Index Used: " . (isset($explain3['executionStats']['executionStages']['indexName']) ? 
    $explain3['executionStats']['executionStages']['indexName'] : 'Collection Scan') . "\n";
echo "</pre>";

// 6. Comparison: Query with and without index
echo "<h3>6. Performance Comparison</h3>";
echo "<p><strong>Benefits of Indexing:</strong></p>";
echo "<ul>";
echo "<li>Faster query execution (reduced execution time)</li>";
echo "<li>Fewer documents examined (index scan vs collection scan)</li>";
echo "<li>Better performance for filtering and sorting operations</li>";
echo "<li>Efficient compound queries (multiple field filters)</li>";
echo "</ul>";

echo "<hr>";
echo "<p><strong>Note:</strong> Run this file to create indexes and analyze query performance.</p>";
echo "<p><a href='mongo-indexes.php' class='btn btn-outline-primary'>Refresh</a></p>";
echo "</div><script src=\"https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js\"></script></body></html>";
?>
