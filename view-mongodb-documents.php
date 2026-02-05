<?php
/**
 * View Documents in MongoDB
 * This page shows all documents stored in MongoDB GridFS
 * Useful for viewing in browser and understanding MongoDB Compass structure
 */

require 'vendor/autoload.php';

$client = new MongoDB\Client("mongodb://localhost:27017");
$db = $client->loanDB;
$bucket = $db->selectGridFSBucket();

/** Convert BSON document/array to plain PHP array for array_keys, count, etc. */
function bsonToArray($value) {
    if ($value instanceof \MongoDB\Model\BSONDocument || $value instanceof \MongoDB\Model\BSONArray) {
        return $value->getArrayCopy();
    }
    return is_array($value) ? $value : [];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MongoDB Documents Viewer</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="view-mongodb-documents.php"><i class="fas fa-database"></i> MongoDB Documents Viewer</a>
            <div>
                <a href="admin-documents.html" class="btn btn-light btn-sm">
                    <i class="fas fa-arrow-left"></i> Back to Admin
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-5 mb-5">
        <div class="card shadow">
            <div class="card-header">
                <h4 class="mb-0"><i class="fas fa-info-circle"></i> MongoDB Storage Information</h4>
            </div>
            <div class="card-body">
                <div class="alert alert-info">
                    <h5><i class="fas fa-database"></i> Documents are stored in MongoDB</h5>
                    <p><strong>Database:</strong> loanDB</p>
                    <p><strong>Collections:</strong></p>
                    <ul>
                        <li><code>loanApplications</code> - Loan application data</li>
                        <li><code>documentUploads</code> - Document metadata</li>
                        <li><code>fs.files</code> - GridFS file metadata (visible in MongoDB Compass)</li>
                        <li><code>fs.chunks</code> - GridFS file chunks (visible in MongoDB Compass)</li>
                    </ul>
                    <p><strong>How to view in MongoDB Compass:</strong></p>
                    <ol>
                        <li>Open MongoDB Compass</li>
                        <li>Connect to: <code>mongodb://localhost:27017</code></li>
                        <li>Select database: <code>loanDB</code></li>
                        <li>View collections:
                            <ul>
                                <li><code>loanApplications</code> - See all loan applications</li>
                                <li><code>documentUploads</code> - See document metadata</li>
                                <li><code>fs.files</code> - See all uploaded files (GridFS)</li>
                            </ul>
                        </li>
                    </ol>
                </div>
            </div>
        </div>

        <!-- Document Uploads Collection -->
        <div class="card shadow mt-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-folder"></i> documentUploads Collection</h5>
            </div>
            <div class="card-body">
                <?php
                try {
                    $uploads = $db->documentUploads->find([], ['sort' => ['uploadedAt' => -1], 'limit' => 10]);
                    $uploadCount = $db->documentUploads->countDocuments([]);
                    echo "<p><strong>Total Records:</strong> $uploadCount</p>";
                    
                    if ($uploadCount > 0) {
                        echo '<div class="table-responsive"><table class="table table-bordered">';
                        echo '<thead><tr><th>User ID</th><th>Document Types</th><th>File Count</th><th>Uploaded At</th><th>Status</th></tr></thead><tbody>';
                        
                        foreach ($uploads as $upload) {
                            $docTypes = array_keys(bsonToArray($upload['documents'] ?? []));
                            $fileCount = count(bsonToArray($upload['fileIds'] ?? []));
                            $uploadedAt = isset($upload['uploadedAt']) ? 
                                $upload['uploadedAt']->toDateTime()->format('Y-m-d H:i:s') : 'N/A';
                            
                            echo '<tr>';
                            echo '<td>' . htmlspecialchars($upload['userId'] ?? 'N/A') . '</td>';
                            echo '<td>' . implode(', ', $docTypes) . '</td>';
                            echo '<td>' . $fileCount . '</td>';
                            echo '<td>' . $uploadedAt . '</td>';
                            echo '<td><span class="badge bg-secondary">' . ($upload['status'] ?? 'uploaded') . '</span></td>';
                            echo '</tr>';
                        }
                        
                        echo '</tbody></table></div>';
                    } else {
                        echo '<div class="alert alert-warning">No documents found in documentUploads collection.</div>';
                    }
                } catch (Exception $e) {
                    echo '<div class="alert alert-danger">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
                }
                ?>
            </div>
        </div>

        <!-- GridFS Files -->
        <div class="card shadow mt-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-file"></i> GridFS Files (fs.files collection)</h5>
            </div>
            <div class="card-body">
                <?php
                try {
                    $files = $db->selectCollection('fs.files')->find([], ['sort' => ['uploadDate' => -1], 'limit' => 20]);
                    $fileCount = $db->selectCollection('fs.files')->countDocuments([]);
                    echo "<p><strong>Total Files:</strong> $fileCount</p>";
                    
                    if ($fileCount > 0) {
                        echo '<div class="table-responsive"><table class="table table-bordered">';
                        echo '<thead><tr><th>File ID</th><th>Filename</th><th>Document Type</th><th>Size</th><th>Upload Date</th><th>User ID</th><th>Actions</th></tr></thead><tbody>';
                        
                        foreach ($files as $file) {
                            $fileId = (string)$file['_id'];
                            $filename = $file['filename'] ?? 'Unknown';
                            $size = isset($file['length']) ? number_format($file['length'] / 1024, 2) . ' KB' : 'N/A';
                            $uploadDate = isset($file['uploadDate']) ? 
                                $file['uploadDate']->toDateTime()->format('Y-m-d H:i:s') : 'N/A';
                            $metadata = bsonToArray($file['metadata'] ?? []);
                            $docType = $metadata['documentType'] ?? 'N/A';
                            $userId = $metadata['userId'] ?? 'N/A';
                            
                            echo '<tr>';
                            echo '<td><small>' . substr($fileId, 0, 12) . '...</small></td>';
                            echo '<td>' . htmlspecialchars($filename) . '</td>';
                            echo '<td>' . htmlspecialchars($docType) . '</td>';
                            echo '<td>' . $size . '</td>';
                            echo '<td>' . $uploadDate . '</td>';
                            echo '<td>' . htmlspecialchars($userId) . '</td>';
                            echo '<td><a href="viewDocument.php?id=' . $fileId . '" class="btn btn-sm btn-primary" target="_blank">View</a></td>';
                            echo '</tr>';
                        }
                        
                        echo '</tbody></table></div>';
                        echo '<div class="alert alert-info mt-3">';
                        echo '<strong>Note:</strong> These files are stored in MongoDB GridFS and visible in MongoDB Compass under <code>fs.files</code> and <code>fs.chunks</code> collections.';
                        echo '</div>';
                    } else {
                        echo '<div class="alert alert-warning">No files found in GridFS. Upload documents to see them here.</div>';
                    }
                } catch (Exception $e) {
                    echo '<div class="alert alert-danger">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
                }
                ?>
            </div>
        </div>

        <!-- Loan Applications -->
        <div class="card shadow mt-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-file-alt"></i> loanApplications Collection</h5>
            </div>
            <div class="card-body">
                <?php
                try {
                    $loans = $db->loanApplications->find([], ['sort' => ['appliedDate' => -1], 'limit' => 10]);
                    $loanCount = $db->loanApplications->countDocuments([]);
                    echo "<p><strong>Total Applications:</strong> $loanCount</p>";
                    
                    if ($loanCount > 0) {
                        echo '<div class="table-responsive"><table class="table table-bordered">';
                        echo '<thead><tr><th>User ID</th><th>Name</th><th>Loan Type</th><th>Amount</th><th>Status</th><th>Applied Date</th></tr></thead><tbody>';
                        
                        foreach ($loans as $loan) {
                            $appliedDate = isset($loan['appliedDate']) ? 
                                $loan['appliedDate']->toDateTime()->format('Y-m-d H:i:s') : 'N/A';
                            
                            echo '<tr>';
                            echo '<td>' . htmlspecialchars($loan['userId'] ?? 'N/A') . '</td>';
                            echo '<td>' . htmlspecialchars($loan['name'] ?? 'N/A') . '</td>';
                            echo '<td>' . htmlspecialchars($loan['loanType'] ?? 'N/A') . '</td>';
                            echo '<td>₹' . number_format($loan['loanAmount'] ?? 0) . '</td>';
                            echo '<td><span class="badge bg-warning">' . ($loan['status'] ?? 'Pending') . '</span></td>';
                            echo '<td>' . $appliedDate . '</td>';
                            echo '</tr>';
                        }
                        
                        echo '</tbody></table></div>';
                    } else {
                        echo '<div class="alert alert-warning">No loan applications found.</div>';
                    }
                } catch (Exception $e) {
                    echo '<div class="alert alert-danger">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
                }
                ?>
            </div>
        </div>

        <!-- MongoDB Compass Instructions -->
        <div class="card shadow mt-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-compass"></i> MongoDB Compass Viewing Instructions</h5>
            </div>
            <div class="card-body">
                <h6>Step-by-Step Guide:</h6>
                <ol>
                    <li><strong>Open MongoDB Compass</strong></li>
                    <li><strong>Connect:</strong> Use connection string: <code>mongodb://localhost:27017</code></li>
                    <li><strong>Select Database:</strong> Click on <code>loanDB</code></li>
                    <li><strong>View Collections:</strong>
                        <ul>
                            <li><strong>loanApplications</strong> - Contains all loan application data</li>
                            <li><strong>documentUploads</strong> - Contains document metadata</li>
                            <li><strong>fs.files</strong> - GridFS file metadata (all uploaded documents)</li>
                            <li><strong>fs.chunks</strong> - GridFS file chunks (binary data)</li>
                        </ul>
                    </li>
                    <li><strong>View Documents:</strong>
                        <ul>
                            <li>Click on any collection to view documents</li>
                            <li>In <code>fs.files</code>, you'll see all uploaded files with metadata</li>
                            <li>Each file has: filename, size, uploadDate, metadata (userId, documentType, etc.)</li>
                        </ul>
                    </li>
                </ol>
                
                <div class="alert alert-success mt-3">
                    <strong>✅ All documents are stored in MongoDB and visible in Compass!</strong><br>
                    Files are stored using GridFS, which creates two collections:
                    <ul class="mb-0">
                        <li><code>fs.files</code> - File metadata (visible in Compass)</li>
                        <li><code>fs.chunks</code> - File binary data (visible in Compass)</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
