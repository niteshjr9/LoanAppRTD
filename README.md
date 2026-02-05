# LoanBank – Loan Application System

GUI-based loan application using **MongoDB** (main storage) and **Firebase** (auth + real-time).  
Documents stored in MongoDB GridFS; visible in MongoDB Compass.

---

## File Structure (reduced)

| File | Purpose |
|------|--------|
| **Frontend** | |
| `login.html` | Customer login |
| `register.html` | Registration |
| `customer-home.html` | Customer dashboard |
| `apply-loan.html` | Loan application + document upload |
| `loan-status.html` | Loan status |
| `admin-dashboard.html` | Admin – loans list, status update |
| `admin-documents.html` | Admin – document CRUD |
| `admin-analytics.php` | Analytics + aggregation |
| **Backend** | |
| `api.php` | Single API: `?action=documents|document-update|document-delete|save-loan|loans|loan-status` |
| `uploadDocuments.php` | Document upload (multipart) → MongoDB GridFS |
| `viewDocument.php` | View/download file by id |
| `mongo.php` | MongoDB connection |
| `mongo-indexes.php` | Create indexes + explain() |
| `view-mongodb-documents.php` | List MongoDB docs in browser |
| **Assets** | |
| `firebase.js` | Firebase config |
| `app.js` | EMI calculator + eligibility (global classes) |
| `styles.css` | Styles |

---

## Setup

1. **PHP + MongoDB**  
   - PHP 7.4+, MongoDB extension, Composer.  
   - Run: `composer install`

2. **MongoDB**  
   - Start MongoDB.  
   - DB: `loanDB`.  
   - Collections: `loanApplications`, `documentUploads`, GridFS `fs.files` / `fs.chunks`.

3. **Firebase**  
   - Set config in `firebase.js`.  
   - Enable Email/Password auth and Firestore.

4. **Firestore rules (fix “Permission denied”)**  
   In Firebase Console → Firestore → Rules, use for **development**:

```javascript
rules_version = '2';
service cloud.firestore {
  match /databases/{database}/documents {
    match /{document=**} {
      allow read, write: if request.auth != null;
    }
  }
}
```

Publish and retry. (For production, restrict by `userId` and admin.)

5. **Indexes**  
   Open once: `http://localhost/LOANAPPRTD/mongo-indexes.php`

---

## API (api.php)

All JSON. Pass `action` in query or body.

- **GET** `api.php?action=documents` – list documents  
- **POST** `api.php?action=document-update` – body: `docId, status, remarks`  
- **POST** `api.php?action=document-delete` – body: `docId`  
- **POST** `api.php?action=save-loan` – body: loan fields (userId, name, loanType, etc.)  
- **GET** `api.php?action=loans` – list loans (optional: `status`, `loanType`, `userId`, `page`, `limit`)  
- **POST** `api.php?action=loan-status` – body: `loanId, status, remarks`  
- **POST** `api.php?action=loan-withdraw` – body: `loanId, userId` (customer only; Pending/Under Review → Withdrawn)  
- **POST** `api.php?action=loan-delete` – body: `loanId` (admin only; deletes loan)

---

## MongoDB / Compass

- **DB:** `loanDB`  
- **Collections:**  
  - `loanApplications` – loan data  
  - `documentUploads` – upload metadata  
  - `fs.files` / `fs.chunks` – GridFS (uploaded files)  
- **Compass:** Connect `mongodb://localhost:27017` → open `loanDB` → browse above collections.  
- **In browser:** `view-mongodb-documents.php` to see stored documents.

---

## Requirements checklist (guidelines compliance)

Use this to verify the project meets typical TYIT / academic guidelines.

| Requirement | Implementation | Where |
|-------------|----------------|-------|
| **MongoDB** | | |
| Single database | `loanDB` | `api.php`, `mongo.php`, `uploadDocuments.php`, `admin-analytics.php`, `mongo-indexes.php`, `view-mongodb-documents.php` |
| 2+ collections | `loanApplications`, `documentUploads`, `fs.files`, `fs.chunks` (GridFS) | All MongoDB files |
| **CRUD** | | |
| Create | Loan: `api.php?action=save-loan`. Documents: `uploadDocuments.php` → GridFS + `documentUploads` | `api.php`, `uploadDocuments.php`, `apply-loan.html` |
| Read | Loans: `api.php?action=loans`. Documents: `api.php?action=documents`. File: `viewDocument.php` | `api.php`, `viewDocument.php` |
| Update | Loan status: `api.php?action=loan-status`. Withdraw: `api.php?action=loan-withdraw`. Document metadata: `api.php?action=document-update` | `api.php`, `admin-dashboard.html`, `customer-home.html`, `loan-status.html`, `admin-documents.html` |
| Delete | Loan: `api.php?action=loan-delete`. Document: `api.php?action=document-delete` (metadata + GridFS file) | `api.php`, `admin-dashboard.html`, `admin-documents.html` |
| **Aggregation** | | |
| `$match` + `$group` | Status count, type count, approved by type, high-value by employment | `admin-analytics.php` (lines 5–20, 74–75) |
| **Indexing** | | |
| Index creation | `userId`, `status`+`loanType`, `appliedDate` | `mongo-indexes.php` |
| `explain()` | Query performance analysis for 3 queries | `mongo-indexes.php` (section 5) |
| **Firebase** | | |
| Email/Password auth | Sign in, sign up, sign out | `login.html`, `register.html`, `customer-home.html`, `admin-*.html`, `firebase.js` |
| Firestore | Optional dual-write on loan apply; auth-backed access | `apply-loan.html`, `register.html`, `firebase.js` |
| **GUI** | | |
| Login | Customer + admin (same page; admin redirect by email) | `login.html`, `auth-config.js` |
| Register | Email, password, name, mobile | `register.html` |
| Data entry | Loan form + document upload | `apply-loan.html` |
| Customer dashboard | Stats, recent applications, **Withdraw** (Update) for Pending/Under Review | `customer-home.html` |
| Loan status | View applications, **Withdraw** (Update) for Pending/Under Review | `loan-status.html` |
| Admin dashboard | Loan list, **Update** status, **Delete** loan, filters | `admin-dashboard.html` |
| Admin documents | Per-user sections (form + documents), filters, view/edit/delete | `admin-documents.html` |
| Admin analytics | Charts + aggregation results | `admin-analytics.php` |
| **Data model** | Hybrid: metadata in collections, files in GridFS | `documentUploads`, `fs.files`/`fs.chunks` |

---

## Errors to check

- **Permission denied:** Update Firestore rules (see above).  
- **Documents not in Compass:** Ensure MongoDB is running and uploads go to `uploadDocuments.php`; then check `loanDB.documentUploads` and `loanDB.fs.files`.  
- **API error:** Ensure `api.php?action=...` is correct and request body/headers are valid (e.g. JSON for POST).
