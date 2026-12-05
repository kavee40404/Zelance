# Zelance — AI Freelancing Marketplace Platform

**PUSL2019 (Information Management & Retrieval) — NSBM Green University**

## Team Members & GitHub Contributors

Every team member owns a vertical slice across the SQL Server database schema, PHP backend APIs, and HTML/JS frontend pages:

| Part | Contributor & GitHub Account | Scope | Frontend Pages (`frondend/`) | Backend Scripts (`backend/`) | Database Objects (`database/ZelanceDB.sql`) |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Part A** | **Kaveesha Fernando**<br>[@kavee40404](https://github.com/kavee40404) | Accounts, Authentication, Email OTP, Password Reset, Client Profile, AI Catalog & 5% Platform Fee | `01_Home_Landing.html`, `02_Login_Role.html`, `03_Freelancer_Register.html`, `04_Client_Register.html`, `05_Email_Verification.html`, `10_Client_Profile.php` | `db_connect.php`, `register_process.php`, `verify_code_process.php`, `login_process.php`, `logout.php`, `save_client_profile.php`, `forgot_password.php`, `mailer.php`, `mail_config.example.php` | **Tables:** `USERS`, `CLIENTS`, `AI_SKILLS`, `AI_SERVICES`<br>**Function:** `fn_calculate_platform_fee`<br>**View:** `vw_client_expenditure_summary` |
| **Part B** | **Madusha Sewmina**<br>[@madushasewmina456-pixel](https://github.com/madushasewmina456-pixel) | Freelancer Onboarding, Skills Selection, Freelancer Dashboard & Project Search | `06_Freelancer_Step1_Personal.html`, `07_Freelancer_Step2_Education.html`, `08_Freelancer_Step3_Preferences.html`, `09_Skills_And_Services.html`, `13_Freelancer_Dashboard.html`, `14_Freelancer_Browse_Projects.html` | `save_freelancer_profile.php`, `save_freelancer_education.php`, `save_freelancer_preferences.php`, `save_freelancer_skills.php`, `freelancer_dashboard.php` | **Tables:** `FREELANCERS`, `FREELANCER_SKILLS`, `FREELANCER_SERVICES`<br>**Function:** `fn_calculate_freelancer_avg_rating`<br>**SP:** `sp_match_freelancers_by_skills` |
| **Part C** | **Sithmi Manthrirathna**<br>[@binasham3](https://github.com/binasham3) | Client Project Posting, Proposal Review & Acceptance, Assignments & Progress Tracking | `11_Client_Post_Project.html`, `12_Client_Review_Proposals.html`, `12B_Project_Proposals.html`, `15_Project_Progress.html` | `save_project.php`, `load_client_proposals.php`, `accept_proposal.php`, `save_project_progress.php`, `load_project_progress.php`, `check_project_payment.php` | **Tables:** `PROJECTS`, `PROJECT_REQUIREMENTS`, `PROPOSALS`, `ASSIGNMENTS`, `PROJECT_PROGRESS`<br>**SP:** `sp_register_project`<br>**Trigger:** `trg_proposal_accepted_update_project` |
| **Part D** | **Chamod Maleesha**<br>[@Chamod-Maleesha](https://github.com/Chamod-Maleesha) | Checkout Payments, Client/Freelancer Reviews & Admin Dashboard | `16_payment.html`, `17_Payment_Done.html`, `18_Admin_Dashboard.html`, `19_Leave_Review.html` | `load_payment_data.php`, `save_payment.php`, `load_review_data.php`, `save_review.php`, `load_admin_dashboard.php`, `update_user_status.php` | **Tables:** `PAYMENTS`, `REVIEWS`<br>**View:** `vw_freelancer_project_summary`<br>**SP:** `sp_generate_revenue_report`<br>**Trigger:** `trg_payment_update_balance` |

---

## Project Overview

Zelance is a database-driven AI freelancing marketplace web application that connects enterprise/startup **Clients** seeking specialized AI expertise with skilled **Freelancers** across Machine Learning, Deep Learning, NLP, Computer Vision, Generative AI, and Data Analytics — complete with role-based onboarding, project bidding, contract assignment, milestone progress tracking, LKR payments (with automated 5% platform fee calculation), reviews, and administrative oversight.

---

## Core Features & Workflow

1. **Role-Based Auth & Real Email Verification:** Register as a **Freelancer** or **Client**, verify via 6-digit OTP (`mailer.php` over Gmail SMTP, with automatic fallback logging to `backend/sent_emails.log`), and log in securely with bcrypt `password_hash` / `password_verify` and PHP sessions. Includes password recovery via `forgot_password.php`.
2. **Freelancer Onboarding & Skill Matching:** 3-step onboarding (`06`–`08`) plus multi-skill assignment (`09`) persisted in `FREELANCER_SKILLS`, feeding skill-based matching (`sp_match_freelancers_by_skills`) and LKR project search filters (`?q=`, `?ai_area=`, `?project_id=`).
3. **End-to-End Project Lifecycle:** Clients post AI projects (`sp_register_project`) -> Freelancers submit bids -> Accepting a proposal (`accept_proposal.php`) fires `trg_proposal_accepted_update_project` to move the project to `IN_PROGRESS`, reject competing pending bids, and create the `ASSIGNMENTS` contract.
4. **Milestone Progress, Payments & Triggers:** Freelancers log milestone progress and payout bank requests (`15_Project_Progress.html`); Clients fund the contract (`16_payment.html`) with automatic 5% platform fee computation (`fn_calculate_platform_fee`), firing `trg_payment_update_balance` to update `FREELANCERS.total_earned` and `CLIENTS.total_spent`.
5. **Reviews & Admin Governance:** Clients submit 1–5 star reviews (`19_Leave_Review.html`), and Admins monitor platform users, contract activity, and AI-area revenue reports (`sp_generate_revenue_report`) from `18_Admin_Dashboard.html`.

---

## Tech Stack & Database Architecture

- **Database:** Microsoft SQL Server (`.\SQLEXPRESS`, Windows Authentication)
  - **14 Relational Tables** (`USERS`, `CLIENTS`, `AI_SKILLS`, `AI_SERVICES`, `FREELANCERS`, `FREELANCER_SKILLS`, `FREELANCER_SERVICES`, `PROJECTS`, `PROJECT_REQUIREMENTS`, `PROPOSALS`, `ASSIGNMENTS`, `PROJECT_PROGRESS`, `PAYMENTS`, `REVIEWS`)
  - **2 Views** (`vw_client_expenditure_summary`, `vw_freelancer_project_summary`)
  - **3 Stored Procedures** (`sp_register_project`, `sp_match_freelancers_by_skills`, `sp_generate_revenue_report`)
  - **2 Scalar Functions** (`fn_calculate_platform_fee`, `fn_calculate_freelancer_avg_rating`)
  - **2 `AFTER UPDATE` Triggers** (`trg_proposal_accepted_update_project`, `trg_payment_update_balance`)
- **Backend:** PHP (`pdo_odbc` with **ODBC Driver 17 for SQL Server** & `MARS_Connection=Yes`)
- **Frontend:** HTML5, shared stylesheet (`frondend/css/zelance.css`), and Vanilla JavaScript (`fetch` JSON APIs)

---

## Repository Structure

```text
Zelance/
├── database/
│   └── ZelanceDB.sql                         # Full schema, seed data, views, SPs, functions & triggers
├── backend/
│   ├── db_connect.php                        # PDO ODBC SQL Server connection (.\SQLEXPRESS)
│   ├── mailer.php                            # Gmail SMTP utility with local sent_emails.log fallback
│   ├── mail_config.example.php               # Template for optional local SMTP credentials
│   ├── Readme.txt                            # Quick setup reference
│   └── *.php                                 # Auth, onboarding, project, proposal, payment, review & admin APIs
├── frondend/
│   ├── css/zelance.css                       # Shared Noir & Sand design system stylesheet
│   ├── images/                               # Zelance brand logo & landing artwork
│   └── 01..19 *.html / 10_Client_Profile.php # Complete user, client, freelancer & admin UI flows
└── SQL Code execution Screenshots Wordfile/  # SQL execution proof documents per team member
```

---

## Local Setup & Run Instructions

### Prerequisites
- **SQL Server Express** (`.\SQLEXPRESS`) + **SQL Server Management Studio (SSMS)**
- **Microsoft ODBC Driver 17 for SQL Server**
- **PHP** (e.g. XAMPP PHP) with `extension=pdo_odbc` enabled in `php.ini`

### 1. Create the Database
1. Open `database/ZelanceDB.sql` in **SSMS**.
2. Execute the script (**F5**) to create `ZelanceDB` with all tables, sample data, views, stored procedures, functions, and triggers.
3. *(If your SQL Server instance is not `.\SQLEXPRESS`, update the `Server=...` string in `backend/db_connect.php`.)*

### 2. Optional Email Setup (OTP & Password Reset)
- Copy `backend/mail_config.example.php` to `backend/mail_config.php` and add your Gmail address and 16-character App Password (`mail_config.php` is excluded from Git via `.gitignore`).
- If skipped, verification and reset codes automatically save into `backend/sent_emails.log` so every flow can still be tested locally offline.

### 3. Launch the Application
From the repository root directory:

```powershell
php -S localhost:8000
```

Then open:

```text
http://localhost:8000/frondend/01_Home_Landing.html
```

> **Testing Tip:** Register a new **Freelancer** and a new **Client** via the UI to test real OTP verification and `password_verify()` login (the seeded sample users in `ZelanceDB.sql` use placeholder passwords, while `admin@zelance.dev` is configured for Admin access).
