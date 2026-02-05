<?php
header('Content-Type: application/json');
include 'mongo.php';

$userId = $_POST['userId'] ?? '';

if (empty($userId)) {
    echo json_encode([
        "status" => "error",
        "message" => "User ID is required"
    ]);
    exit;
}

$fileIds = [];
$documents = [];

// Document types mapping
$documentTypes = [
    'aadhaar' => 'Aadhaar Card',
    'pan' => 'PAN Card',
    'incomeProof' => 'Income Proof',
    'bankStatement' => 'Bank Statement',
    'photo' => 'Passport Photo',
    'signature' => 'Signature',
    'additionalDocs' => 'Additional Documents'
];

// Function to upload file to GridFS
function uploadFile($tmpPath, $fileName, $userId, $docType, $bucket) {
    // Validate file size (5MB max)
    $fileSize = filesize($tmpPath);
    if ($fileSize > 5 * 1024 * 1024) {
        return null; // File too large
    }
    
    // Validate file type
    $allowedTypes = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
    $fileType = mime_content_type($tmpPath);
    
    if (!in_array($fileType, $allowedTypes)) {
        return null; // Invalid file type
    }
    
    try {
        $stream = fopen($tmpPath, 'rb');
        
        // Create unique filename
        $uniqueFileName = $userId . '_' . str_replace(' ', '', $docType) . '_' . time() . '_' . $fileName;
        
        $fileId = $bucket->uploadFromStream(
            $uniqueFileName,
            $stream,
            [
                'metadata' => [
                    'userId' => $userId,
                    'documentType' => $docType,
                    'originalFileName' => $fileName,
                    'fileSize' => $fileSize,
                    'fileType' => $fileType,
                    'uploadedAt' => new MongoDB\BSON\UTCDateTime()
                ]
            ]
        );
        
        fclose($stream);
        
        return [
            'fileId' => (string)$fileId,
            'fileName' => $fileName,
            'documentType' => $docType,
            'fileSize' => $fileSize,
            'fileType' => $fileType,
            'uploadedAt' => date('Y-m-d H:i:s')
        ];
    } catch (Exception $e) {
        error_log("Upload error: " . $e->getMessage());
        return null;
    }
}

// Process each document type
foreach ($documentTypes as $fieldName => $docType) {
    if (isset($_FILES[$fieldName]) && $_FILES[$fieldName]['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES[$fieldName];
        
        // Handle single file or multiple files
        if (is_array($file['tmp_name'])) {
            // Multiple files (like additionalDocs)
            foreach ($file['tmp_name'] as $key => $tmp) {
                if ($file['error'][$key] === UPLOAD_ERR_OK) {
                    $uploadedFile = uploadFile($tmp, $file['name'][$key], $userId, $docType, $bucket);
                    if ($uploadedFile) {
                        $fileIds[] = $uploadedFile['fileId'];
                        if (!isset($documents[$docType])) {
                            $documents[$docType] = [];
                        }
                        $documents[$docType][] = $uploadedFile;
                    }
                }
            }
        } else {
            // Single file
            $uploadedFile = uploadFile($file['tmp_name'], $file['name'], $userId, $docType, $bucket);
            if ($uploadedFile) {
                $fileIds[] = $uploadedFile['fileId'];
                $documents[$docType] = $uploadedFile;
            }
        }
    }
}

// Save document metadata to MongoDB collection
try {
    $documentMetadata = [
        'userId' => $userId,
        'documents' => $documents,
        'fileIds' => $fileIds,
        'uploadedAt' => new MongoDB\BSON\UTCDateTime(),
        'status' => 'uploaded'
    ];
    
    $db->documentUploads->insertOne($documentMetadata);
} catch (Exception $e) {
    error_log("Metadata save error: " . $e->getMessage());
}

echo json_encode([
    "status" => "success",
    "message" => "Documents uploaded successfully",
    "fileIds" => $fileIds,
    "documents" => $documents,
    "count" => count($fileIds)
]);
?>