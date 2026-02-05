# LoanBank – Loan Application System  
## Project Report

---

## INTRODUCTION

**LoanBank** is a web-based loan application system that allows customers to apply for loans online and administrators to manage applications, verify documents, and track analytics. The system is built with a focus on modern web technologies: **MongoDB** as the primary database for storing loan data and document metadata, **Firebase** for user authentication (Email/Password) and optional real-time capabilities, and **PHP** for the backend API and server-side logic.

The application provides a clear separation between **customer** and **admin** roles. Customers can register, log in, apply for various loan types (Home, Education, Personal, Car, Business), upload supporting documents (Aadhaar, PAN, income proof, bank statement, etc.), and view their application status. Administrators use a dedicated admin panel to view all applications, update loan status (Pending, Under Review, Approved, Rejected), manage and verify uploaded documents, and view analytics such as applications by status, loan type, and high-value loans.

The project demonstrates the use of a **NoSQL database** (MongoDB) with multiple collections, **CRUD** operations, **aggregation pipelines** (`$match`, `$group`), **indexing** and query performance analysis (`explain()`), and a **hybrid data model** where file binaries are stored in MongoDB GridFS while metadata is stored in regular collections. This report covers the objectives, concepts used, a SWOT analysis, and a conclusion.

---

## OBJECTIVES

1. **To build a functional loan application system** where users can submit loan applications with personal and financial details and attach supporting documents (PDF/images) through a web interface.

2. **To use MongoDB as the main data store** with at least one database, multiple collections (e.g. `loanApplications`, `documentUploads`, GridFS for files), and to implement full **CRUD** (Create, Read, Update, Delete) for both loan applications and document metadata.

3. **To implement Firebase Authentication** (Email/Password) for secure login and registration, and to support both customer and admin roles (admin access based on configured email list).

4. **To provide an admin panel** for managing loan applications (view, filter, update status and remarks) and documents (view, update status/remarks, delete), with data presented in a user-centric way (sections per user showing their form details and documents).

5. **To demonstrate MongoDB aggregation** using `$match` and `$group` for analytics (e.g. count by status, by loan type, approved loans by type, high-value loans by employment type) and to display results in charts and tables.

6. **To implement indexing** on the MongoDB collections (e.g. `userId`, `status`, `loanType`, `appliedDate`) and to use **explain()** for query performance analysis.

7. **To use a hybrid data model** where document files are stored in MongoDB GridFS (`fs.files`, `fs.chunks`) and metadata is stored in a `documentUploads` collection, making data visible and manageable in tools like MongoDB Compass.

8. **To deliver a responsive, easy-to-use GUI** for login, registration, loan application, customer dashboard, loan status, admin dashboard, document management, and analytics.

---

## CONCEPT USED

| Concept | Description | Usage in Project |
|--------|-------------|-------------------|
| **MongoDB (NoSQL)** | Document-oriented database storing JSON-like BSON documents. | Primary database `loanDB`; collections: `loanApplications`, `documentUploads`, GridFS `fs.files` / `fs.chunks`. All loan and document metadata stored here. |
| **CRUD** | Create, Read, Update, Delete operations on data. | **Create:** Loan via `api.php?action=save-loan`, documents via `uploadDocuments.php`. **Read:** `api.php?action=loans`, `action=documents`, `viewDocument.php`. **Update:** `api.php?action=loan-status`, `action=document-update`. **Delete:** `api.php?action=document-delete`. |
| **Aggregation pipeline** | MongoDB pipeline with stages such as `$match` (filter) and `$group` (group and aggregate). | In `admin-analytics.php`: group by status, by loan type; `$match` (e.g. status = Approved, loanAmount ≥ 5L) then `$group` for counts and sums. |
| **Indexing** | Indexes on fields to speed up queries. | `mongo-indexes.php`: indexes on `userId`, compound `status` + `loanType`, `appliedDate`; used for faster filters and sorting. |
| **explain()** | MongoDB method to analyze how a query is executed (index usage, docs examined). | In `mongo-indexes.php`: `find(...)->explain()` to show execution time, documents examined, and index used. |
| **GridFS** | MongoDB specification for storing files larger than 16 MB (or binary blobs) in chunks. | Document uploads (PDF, images) stored in GridFS; metadata in `documentUploads` and `fs.files`. View via `viewDocument.php` and `view-mongodb-documents.php`. |
| **Firebase Authentication** | Service for user identity (Email/Password, etc.). | Login (`login.html`), Register (`register.html`), Logout on customer and admin pages; session handled by Firebase SDK. |
| **Firestore** | NoSQL cloud database by Firebase; optional real-time sync. | Optional dual-write of loan data from `apply-loan.html`; primary storage remains MongoDB. |
| **REST-style API** | Single backend endpoint with action parameter; JSON request/response. | `api.php` with `?action=documents|document-update|document-delete|save-loan|loans|loan-status`; used by admin and customer pages. |
| **Role-based access** | Different views and actions for customer vs admin. | Admin emails in `auth-config.js`; login redirects admin to admin-dashboard, customer to customer-home; admin pages check `isAdminEmail()`. |
| **Hybrid data model** | Mix of embedded/referenced data and separate storage for binaries. | Loan and document metadata in collections; file content in GridFS; references (e.g. `fileId`) link metadata to files. |

---

## SWOT ANALYSIS

| | **Strengths** | **Weaknesses** |
|---|---------------|----------------|
| **Internal** | • Single, well-structured API (`api.php`) for all backend actions.<br>• MongoDB + GridFS for scalable document storage; data visible in Compass.<br>• Clear separation: customer (apply, status) vs admin (manage, analytics).<br>• Admin document view grouped by user (form + documents per user).<br>• Aggregation and indexing demonstrated with real pipelines and explain().<br>• Firebase Auth for secure login; admin role via email list.<br>• Responsive UI with Bootstrap; EMI calculator and eligibility in frontend. | • Firestore used only optionally; real-time sync not central.<br>• Admin PHP pages (analytics, view-mongodb-documents) not protected by Firebase (rely on admin HTML checks).<br>• No forgot-password flow; no email verification.<br>• Loan delete not implemented (only document delete). |
| **External** | **Opportunities** | **Threats** |
| | • Extend with SMS/email notifications on status change.<br>• Add more analytics (trends, disbursement reports).<br>• Use Firebase custom claims for admin instead of email list.<br>• Add OTP or document verification workflows.<br>• Deploy on cloud (e.g. shared hosting + MongoDB Atlas + Firebase). | • Dependency on Firebase and MongoDB availability.<br>• If Firestore rules are misconfigured, permission errors can block optional features.<br>• Large file uploads need size/type limits and validation (partially done). |

---

## CONCLUSION

The **LoanBank** project successfully implements a loan application system that meets the stated objectives. It uses **MongoDB** as the primary database with multiple collections and GridFS for document storage, implements full **CRUD** for loans and documents, and demonstrates **aggregation** (`$match`, `$group`) and **indexing** with **explain()** for performance analysis. **Firebase** is used for authentication (Email/Password) and optional Firestore integration. The **GUI** covers login, registration, loan application with document upload, customer dashboard, loan status, admin dashboard, document management (with per-user sections), and analytics.

The system is suitable as a learning or submission project and can be extended with stronger security (e.g. token-based protection for PHP admin pages), password reset, and richer notifications. The concepts used—NoSQL data modelling, aggregation pipelines, indexing, hybrid storage with GridFS, and role-based access—align well with typical academic or TYIT guidelines for a full-stack web application using MongoDB and Firebase.
