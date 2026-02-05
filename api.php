<?php
/**
 * Single API endpoint for Loan App – all actions via ?action=
 * Actions: documents, document-update, document-delete, save-loan, loans, loan-status
 *
 * KEY FIX: MongoDB PHP driver returns MongoDB\Model\BSONDocument / BSONArray objects,
 * NOT plain PHP arrays.  Every time we hand one of those to a PHP array function
 * (array_merge, array_keys, isset on nested keys, json_encode of sub-docs) we MUST
 * cast it with (array) first, otherwise you get silent failures or fatal errors.
 */
header('Content-Type: application/json');
require 'vendor/autoload.php';

try {
    $client = new MongoDB\Client("mongodb://localhost:27017");
    $db     = $client->loanDB;
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

if (empty($action)) {
    echo json_encode(['success' => false, 'message' => 'Missing action parameter']);
    exit;
}

/**
 * Recursively convert any BSONDocument / BSONArray anywhere in a value
 * down to plain PHP arrays so json_encode and array_* functions work.
 * Uses getArrayCopy() (ArrayObject) – BSONDocument/BSONArray do not have toArray().
 */
function bsonToArray($value)
{
    if ($value instanceof MongoDB\Model\BSONDocument || $value instanceof MongoDB\Model\BSONArray) {
        $value = $value->getArrayCopy();
    }
    if (is_array($value)) {
        foreach ($value as $k => &$v) {
            $v = bsonToArray($v);
        }
        unset($v);
    }
    return $value;
}

try {
    switch ($action) {

        /* ---------------------------------------------------------- */
        case 'documents':
        /* ---------------------------------------------------------- */
            $cursor    = $db->documentUploads->find([], ['sort' => ['uploadedAt' => -1]]);
            $documents = [];

            foreach ($cursor as $doc) {
                // Cast the whole top-level document to a plain array once
                $doc = bsonToArray($doc);

                $userId      = $doc['userId'] ?? '';
                $uploadedDocs = $doc['documents'] ?? [];   // now a plain array
                $uploadedAtStr = '';
                if (isset($doc['uploadedAt']) && $doc['uploadedAt'] instanceof \MongoDB\BSON\UTCDateTime) {
                    $uploadedAtStr = $doc['uploadedAt']->toDateTime()->format('Y-m-d\TH:i:s.v\Z');
                }

                foreach ($uploadedDocs as $docType => $docData) {
                    // docData is either a single-file associative array or an
                    // indexed array of file objects (for additionalDocs).
                    if (is_array($docData) && isset($docData[0]) && is_array($docData[0])) {
                        // Indexed array → multiple files for this type
                        foreach ($docData as $singleDoc) {
                            if (isset($singleDoc['fileId'])) {
                                $documents[] = array_merge(
                                    ['_id' => (string)$doc['_id'], 'userId' => $userId],
                                    $singleDoc,
                                    [
                                        'uploadedAt' => $uploadedAtStr,
                                        'status'     => $doc['status']     ?? 'uploaded',
                                        'remarks'    => $doc['remarks']    ?? ''
                                    ]
                                );
                            }
                        }
                    } elseif (is_array($docData) && isset($docData['fileId'])) {
                        // Single file object for this type
                        $documents[] = array_merge(
                            ['_id' => (string)$doc['_id'], 'userId' => $userId],
                            $docData,
                            [
                                'uploadedAt' => $uploadedAtStr,
                                'status'     => $doc['status']     ?? 'uploaded',
                                'remarks'    => $doc['remarks']    ?? ''
                            ]
                        );
                    }
                }
            }

            // Enrich documents with userEmail and userName from loanApplications (for filter/display)
            $userIds = array_unique(array_column($documents, 'userId'));
            $userInfo = [];
            foreach ($userIds as $uid) {
                if ($uid === '') continue;
                $loan = $db->loanApplications->findOne(['userId' => $uid], ['projection' => ['userEmail' => 1, 'name' => 1]]);
                if ($loan) {
                    $loan = bsonToArray($loan);
                    $userInfo[$uid] = [
                        'userEmail' => $loan['userEmail'] ?? '',
                        'userName'  => $loan['name'] ?? ''
                    ];
                } else {
                    $userInfo[$uid] = ['userEmail' => '', 'userName' => ''];
                }
            }
            foreach ($documents as &$d) {
                $uid = $d['userId'] ?? '';
                $d['userEmail'] = $userInfo[$uid]['userEmail'] ?? '';
                $d['userName']  = $userInfo[$uid]['userName'] ?? '';
            }
            unset($d);

            echo json_encode(['success' => true, 'documents' => $documents, 'count' => count($documents)]);
            break;

        /* ---------------------------------------------------------- */
        case 'document-update':
        /* ---------------------------------------------------------- */
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Invalid method']);
                exit;
            }

            $input  = json_decode(file_get_contents('php://input'), true) ?: [];
            $docId  = $input['docId']  ?? '';
            $status = $input['status'] ?? '';
            $remarks= $input['remarks']?? '';

            if (empty($docId)) {
                echo json_encode(['success' => false, 'message' => 'Document ID required']);
                exit;
            }

            $updateData = ['lastUpdated' => new MongoDB\BSON\UTCDateTime()];
            if ($status  !== '') $updateData['status']  = $status;
            if ($remarks !== '') $updateData['remarks'] = $remarks;

            $result = $db->documentUploads->updateOne(
                ['_id' => new MongoDB\BSON\ObjectId($docId)],
                ['$set' => $updateData]
            );

            echo json_encode([
                'success' => $result->getModifiedCount() > 0 || $result->getMatchedCount() > 0,
                'message' => $result->getModifiedCount() > 0 ? 'Document updated' : 'No changes'
            ]);
            break;

        /* ---------------------------------------------------------- */
        case 'document-delete':
        /* ---------------------------------------------------------- */
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Invalid method']);
                exit;
            }

            $input = json_decode(file_get_contents('php://input'), true) ?: [];
            $docId = $input['docId'] ?? '';

            if (empty($docId)) {
                echo json_encode(['success' => false, 'message' => 'Document ID required']);
                exit;
            }

            $document = $db->documentUploads->findOne(['_id' => new MongoDB\BSON\ObjectId($docId)]);

            if (!$document) {
                echo json_encode(['success' => false, 'message' => 'Document not found']);
                exit;
            }

            // Cast so we can safely iterate fileIds
            $document = bsonToArray($document);

            $bucket = $db->selectGridFSBucket();
            foreach ($document['fileIds'] ?? [] as $fileId) {
                try {
                    $bucket->delete(new MongoDB\BSON\ObjectId($fileId));
                } catch (Exception $e) {
                    error_log("GridFS delete failed for $fileId: " . $e->getMessage());
                }
            }

            $result = $db->documentUploads->deleteOne(['_id' => new MongoDB\BSON\ObjectId($docId)]);

            echo json_encode([
                'success' => $result->getDeletedCount() > 0,
                'message' => $result->getDeletedCount() > 0 ? 'Deleted' : 'Not found'
            ]);
            break;

        /* ---------------------------------------------------------- */
        case 'save-loan':
        /* ---------------------------------------------------------- */
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Invalid method']);
                exit;
            }

            $input = json_decode(file_get_contents('php://input'), true) ?: [];

            if (empty($input['userId'])) {
                echo json_encode(['success' => false, 'message' => 'User ID required']);
                exit;
            }

            $loanApplication = [
                'userId'        => $input['userId'],
                'userEmail'      => $input['userEmail']      ?? '',
                'name'           => $input['name']           ?? '',
                'mobile'         => $input['mobile']         ?? '',
                'email'          => $input['email']          ?? '',
                'employmentType' => $input['employmentType'] ?? '',
                'loanType'       => $input['loanType']       ?? '',
                'loanAmount'     => floatval($input['loanAmount']  ?? 0),
                'annualIncome'   => floatval($input['annualIncome'] ?? 0),
                'tenure'         => floatval($input['tenure'] ?? 5),
                'documents'      => $input['documents']      ?? [],
                'documentIds'    => $input['documentIds']    ?? [],
                'status'         => $input['status']         ?? 'Pending',
                'appliedDate'    => new MongoDB\BSON\UTCDateTime(strtotime($input['appliedDate'] ?? 'now') * 1000),
                'lastUpdated'    => new MongoDB\BSON\UTCDateTime(),
                'remarks'        => ''
            ];

            $result = $db->loanApplications->insertOne($loanApplication);

            echo json_encode([
                'success'  => $result->getInsertedCount() > 0,
                'message'  => 'Loan saved',
                'loanId'   => (string)$result->getInsertedId(),
                'mongoId'  => (string)$result->getInsertedId()
            ]);
            break;

        /* ---------------------------------------------------------- */
        case 'loans':
        /* ---------------------------------------------------------- */
            $status   = $_GET['status']   ?? '';
            $loanType = $_GET['loanType'] ?? '';
            $userId  = $_GET['userId']  ?? '';
            $page     = max(1, intval($_GET['page']  ?? 1));
            $limit    = min(100, max(1, intval($_GET['limit'] ?? 50)));
            $skip     = ($page - 1) * $limit;

            $query = [];
            if ($status   !== '') $query['status']   = $status;
            if ($loanType !== '') $query['loanType'] = $loanType;
            if ($userId  !== '') $query['userId']  = $userId;

            $cursor = $db->loanApplications->find($query, [
                'sort'  => ['appliedDate' => -1],
                'skip'  => $skip,
                'limit' => $limit
            ]);

            $loans = [];

            foreach ($cursor as $document) {
                // Cast entire document once – solves every nested BSONDocument issue
                $document = bsonToArray($document);

                $appliedDate  = null;
                $lastUpdated  = null;

                // appliedDate may still be a UTCDateTime object after bsonToArray
                if (isset($document['appliedDate'])) {
                    if ($document['appliedDate'] instanceof MongoDB\BSON\UTCDateTime) {
                        $appliedDate = $document['appliedDate']->toDateTime()->format('Y-m-d\TH:i:s\Z');
                    } elseif (is_string($document['appliedDate'])) {
                        $appliedDate = $document['appliedDate'];
                    }
                }

                if (isset($document['lastUpdated'])) {
                    if ($document['lastUpdated'] instanceof MongoDB\BSON\UTCDateTime) {
                        $lastUpdated = $document['lastUpdated']->toDateTime()->format('Y-m-d\TH:i:s\Z');
                    } elseif (is_string($document['lastUpdated'])) {
                        $lastUpdated = $document['lastUpdated'];
                    }
                }

                $loans[] = [
                    'id'             => (string)$document['_id'],
                    'userId'        => $document['userId']        ?? '',
                    'userEmail'      => $document['userEmail']      ?? '',
                    'name'           => $document['name']           ?? '',
                    'mobile'         => $document['mobile']         ?? '',
                    'email'          => $document['email']          ?? '',
                    'employmentType' => $document['employmentType'] ?? '',
                    'loanType'       => $document['loanType']       ?? '',
                    'loanAmount'     => $document['loanAmount']     ?? 0,
                    'annualIncome'   => $document['annualIncome']   ?? 0,
                    'status'         => $document['status']         ?? 'Pending',
                    'appliedDate'    => $appliedDate,
                    'lastUpdated'    => $lastUpdated,
                    'remarks'        => $document['remarks']        ?? '',
                    'documents'      => $document['documents']      ?? []
                ];
            }

            $total = $db->loanApplications->countDocuments($query);

            echo json_encode([
                'success'    => true,
                'data'       => $loans,
                'pagination' => [
                    'page'  => $page,
                    'limit' => $limit,
                    'total' => $total,
                    'pages' => ceil($total / $limit)
                ]
            ]);
            break;

        /* ---------------------------------------------------------- */
        case 'loan-status':
        /* ---------------------------------------------------------- */
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Invalid method']);
                exit;
            }

            $input   = json_decode(file_get_contents('php://input'), true) ?: [];
            $loanId  = $input['loanId']  ?? '';
            $status  = $input['status']  ?? '';
            $remarks = $input['remarks'] ?? '';

            if ($loanId === '' || $status === '') {
                echo json_encode(['success' => false, 'message' => 'Loan ID and status required']);
                exit;
            }

            $result = $db->loanApplications->updateOne(
                ['_id' => new MongoDB\BSON\ObjectId($loanId)],
                ['$set' => [
                    'status'      => $status,
                    'remarks'     => $remarks,
                    'lastUpdated' => new MongoDB\BSON\UTCDateTime()
                ]]
            );

            echo json_encode([
                'success' => $result->getModifiedCount() > 0,
                'message' => $result->getModifiedCount() > 0 ? 'Status updated' : 'No changes'
            ]);
            break;

        /* ---------------------------------------------------------- */
        case 'loan-withdraw':
        /* ---------------------------------------------------------- */
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Invalid method']);
                exit;
            }
            $input  = json_decode(file_get_contents('php://input'), true) ?: [];
            $loanId = $input['loanId'] ?? '';
            $userId = $input['userId'] ?? '';
            if ($loanId === '' || $userId === '') {
                echo json_encode(['success' => false, 'message' => 'Loan ID and User ID required']);
                exit;
            }
            $loan = $db->loanApplications->findOne(['_id' => new MongoDB\BSON\ObjectId($loanId)]);
            if (!$loan) {
                echo json_encode(['success' => false, 'message' => 'Loan not found']);
                exit;
            }
            if (($loan['userId'] ?? '') !== $userId) {
                echo json_encode(['success' => false, 'message' => 'You can only withdraw your own application']);
                exit;
            }
            $status = $loan['status'] ?? '';
            if ($status !== 'Pending' && $status !== 'Under Review') {
                echo json_encode(['success' => false, 'message' => 'Only Pending or Under Review applications can be withdrawn']);
                exit;
            }
            $result = $db->loanApplications->updateOne(
                ['_id' => new MongoDB\BSON\ObjectId($loanId)],
                ['$set' => [
                    'status'      => 'Withdrawn',
                    'remarks'     => ($loan['remarks'] ?? '') . ' [Customer withdrew]',
                    'lastUpdated' => new MongoDB\BSON\UTCDateTime()
                ]]
            );
            echo json_encode([
                'success' => $result->getModifiedCount() > 0,
                'message' => $result->getModifiedCount() > 0 ? 'Application withdrawn' : 'No changes'
            ]);
            break;

        /* ---------------------------------------------------------- */
        case 'loan-delete':
        /* ---------------------------------------------------------- */
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Invalid method']);
                exit;
            }
            $input  = json_decode(file_get_contents('php://input'), true) ?: [];
            $loanId = $input['loanId'] ?? '';
            if ($loanId === '') {
                echo json_encode(['success' => false, 'message' => 'Loan ID required']);
                exit;
            }
            $result = $db->loanApplications->deleteOne(['_id' => new MongoDB\BSON\ObjectId($loanId)]);
            echo json_encode([
                'success' => $result->getDeletedCount() > 0,
                'message' => $result->getDeletedCount() > 0 ? 'Loan deleted' : 'Loan not found'
            ]);
            break;

        /* ---------------------------------------------------------- */
        default:
            echo json_encode(['success' => false, 'message' => 'Unknown action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}