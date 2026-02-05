<?php
include 'mongo.php';

$fileId = $_GET['id'] ?? '';

if (empty($fileId)) {
    header("HTTP/1.0 404 Not Found");
    echo "File not found";
    exit;
}

try {
    $objectId = new MongoDB\BSON\ObjectId($fileId);
    $stream = $bucket->openDownloadStream($objectId);
    
    // Get file metadata
    $fileDocument = $bucket->findOne(['_id' => $objectId]);
    
    if ($fileDocument) {
        $metadata = (array)($fileDocument['metadata'] ?? []);
        $contentType = $metadata['fileType'] ?? 'application/octet-stream';
        
        header("Content-Type: " . $contentType);
        header("Content-Disposition: inline; filename=\"" . ($metadata['originalFileName'] ?? 'document') . "\"");
        
        fpassthru($stream);
    } else {
        header("HTTP/1.0 404 Not Found");
        echo "File not found";
    }
} catch (Exception $e) {
    header("HTTP/1.0 500 Internal Server Error");
    echo "Error: " . $e->getMessage();
}
?>