-- Kaveesha's Part- Part A


CREATE DATABASE ZelanceDB;
Go
USE ZelanceDB;


CREATE TABLE USERS (
    user_id INT IDENTITY(1,1) PRIMARY KEY,
    full_name NVARCHAR(100) NOT NULL,
    email NVARCHAR(150) UNIQUE NOT NULL,
    password_hash NVARCHAR(255) NOT NULL,
    role NVARCHAR(20) NOT NULL CHECK (role IN ('CLIENT', 'FREELANCER', 'ADMIN')),
    status NVARCHAR(20) DEFAULT 'ACTIVE' CHECK (status IN ('PENDING', 'ACTIVE', 'BLOCKED')),
    created_at DATETIME2 DEFAULT SYSDATETIME()
);


CREATE TABLE CLIENTS (
    client_id INT PRIMARY KEY FOREIGN KEY REFERENCES USERS(user_id),
    company_name NVARCHAR(150) NOT NULL,
    industry NVARCHAR(100) NOT NULL,
    company_address NVARCHAR(255) NOT NULL,
    verified_status NVARCHAR(20) DEFAULT 'UNVERIFIED',
    total_spent DECIMAL(10,2) DEFAULT 0.00
);




CREATE TABLE AI_SKILLS (
    skill_id INT IDENTITY(1,1) PRIMARY KEY,
    skill_name NVARCHAR(100) UNIQUE NOT NULL,
    ai_area NVARCHAR(30) CHECK (ai_area IN ('ML', 'DEEP_LEARNING', 'NLP', 'VISION', 'GENAI', 'DATA_ANALYTICS'))
);

CREATE TABLE AI_SERVICES (
    service_id INT IDENTITY(1,1) PRIMARY KEY,
    service_title NVARCHAR(150) UNIQUE NOT NULL,
    ai_area NVARCHAR(30) NOT NULL,
    description NVARCHAR(MAX),
    base_price DECIMAL(10,2) CHECK (base_price >= 0)
);


INSERT INTO USERS (full_name, email, password_hash, role, status)
VALUES
-- 10 Clients (user_id 1 to 10)
('Kaveesha Fernando',   'kaveeshafernando@gmail.com',     'hash_demo_123', 'CLIENT',     'ACTIVE'),
('Madusha Sewmina',     'madushasewmina@gmail.com',       'hash_demo_123', 'CLIENT',     'ACTIVE'),
('chamod Perera',       'chamodperera@gmail.com',         'hash_demo_123', 'CLIENT',     'ACTIVE'),
('Sithmi Manthirathna', 'sithmimanthirathna@outlook.com', 'hash_demo_123', 'CLIENT',     'ACTIVE'),
('Tharindu Rajapaksa',  'tharindu@kandyhealthai.lk',      'hash_demo_123', 'CLIENT',     'ACTIVE'),
('Malini Gunasekara',   'malini@gallelogistics.lk',       'hash_demo_123', 'CLIENT',     'ACTIVE'),
('Sanjeewa Bandara',    'sanjeewa@ceylonretail.lk',       'hash_demo_123', 'CLIENT',     'ACTIVE'),
('Kavindi Senanayake',  'kavindi@islandagritech.lk',      'hash_demo_123', 'CLIENT',     'ACTIVE'),
('Pradeep Fernando',    'pradeep@lankainsure.lk',         'hash_demo_123', 'CLIENT',     'ACTIVE'),
('Ruwan Dissanayake',   'ruwan@colomboporttech.lk',       'hash_demo_123', 'CLIENT',     'ACTIVE'),

-- 10 Freelancers (user_id 11 to 20)
('Ishara Fernando',     'ishara@zelance.hotmail.com',     'hash_demo_123', 'FREELANCER', 'ACTIVE'),
('Kasun Wijesinghe',    'kasun@zelance.dev',              'hash_demo_123', 'FREELANCER', 'ACTIVE'),
('Dilani Jayasuriya',   'dilani@zelance.dev',             'hash_demo_123', 'FREELANCER', 'ACTIVE'),
('Nuwan Perera',        'nuwan@zelance.dev',              'hash_demo_123', 'FREELANCER', 'ACTIVE'),
('Thilini Silva',       'thilini@zelance.dev',            'hash_demo_123', 'FREELANCER', 'ACTIVE'),
('Supun Ratnayake',     'supun@zelance.dev',              'hash_demo_123', 'FREELANCER', 'ACTIVE'),
('Ashani De Silva',     'ashani@zelance.dev',             'hash_demo_123', 'FREELANCER', 'ACTIVE'),
('Chathura Jayaweera',  'chathura@zelance.dev',           'hash_demo_123', 'FREELANCER', 'ACTIVE'),
('Nadeesha Kumari',     'nadeesha@zelance.dev',           'hash_demo_123', 'FREELANCER', 'ACTIVE'),
('Dinuka Samarasinghe', 'dinuka@zelance.dev',             'hash_demo_123', 'FREELANCER', 'ACTIVE'),

-- 1 Admin (user_id 21)
('System Admin',        'admin@zelance.dev',              '$2y$10$j69glEiWUKZul/aE2PmGxOEQXAQRjExy/fgnI365ZI93F3PnUYXGi', 'ADMIN',      'ACTIVE');




INSERT INTO CLIENTS (client_id, company_name, industry, company_address, verified_status, total_spent)
VALUES
(1,  'Lanka Legal Tech',        'Legal Technology',   'No. 45, Galle Road, Colombo 03',          'VERIFIED',   0.00),
(2,  'Ceylon Tea Exports',      'Agriculture & Export', 'No. 18, Union Place, Colombo 02',       'VERIFIED',   180000.00),
(3,  'Colombo Media Lab',       'Digital Media',      'No. 92, Duplication Road, Colombo 04',    'VERIFIED',   120000.00),
(4,  'Serendib FinTech',        'Financial Services', 'Level 12, World Trade Center, Colombo 01','VERIFIED',   450000.00),
(5,  'Kandy Health AI',         'Healthcare Tech',    'No. 77, Peradeniya Road, Kandy',          'VERIFIED',   210000.00),
(6,  'Galle Logistics Ltd',     'Supply Chain',       'No. 14, Matara Road, Galle',              'UNVERIFIED', 0.00),
(7,  'Ceylon Retail Group',     'E-Commerce',         'No. 210, High Level Road, Nugegoda',      'VERIFIED',   95000.00),
(8,  'Island AgriTech',         'Smart Farming',      'No. 33, Negombo Road, Kurunegala',        'VERIFIED',   75000.00),
(9,  'Lanka Insure Corp',       'Insurance',          'No. 60, Dharmapala Mawatha, Colombo 07',  'VERIFIED',   310000.00),
(10, 'Colombo Port Tech',       'Maritime Systems',   'No. 08, Chaithya Road, Colombo 01',       'UNVERIFIED', 0.00);







INSERT INTO AI_SKILLS (skill_name, ai_area)
VALUES
('scikit-learn',              'ML'),
('XGBoost',                   'ML'),
('PyTorch',                   'DEEP_LEARNING'),
('TensorFlow',                'DEEP_LEARNING'),
('Hugging Face Transformers', 'NLP'),
('spaCy',                     'NLP'),
('YOLOv8',                    'VISION'),
('OpenCV',                    'VISION'),
('QLoRA Fine-Tuning',         'GENAI'),
('Pandas & NumPy',            'DATA_ANALYTICS');






INSERT INTO AI_SERVICES (service_title, ai_area, description, base_price)
VALUES
('Custom Predictive ML Model',          'ML',             'Build and train classification or regression models for business forecasting.', 85000.00),
('Customer Churn Prediction',           'ML',             'Predict customer drop-off using historical behavior and scikit-learn pipelines.', 75000.00),
('Deep Neural Network Training',        'DEEP_LEARNING',  'Design and optimize multi-layer PyTorch models on GPU.', 120000.00),
('Time-Series LSTM Forecasting',        'DEEP_LEARNING',  'Sequence modeling for demand, energy, or financial time-series data.', 110000.00),
('Sinhala & English Sentiment Engine',  'NLP',            'Text classification and sentiment analysis using Transformers.', 95000.00),
('Document Named Entity Extraction',    'NLP',            'Automatically extract names, dates, and clauses from PDFs and contracts.', 90000.00),
('YOLOv8 Visual Defect Detection',      'VISION',         'Real-time image and video object detection for quality inspection.', 130000.00),
('OCR & Invoice Scanning Pipeline',     'VISION',         'Extract structured text from scanned receipts and forms.', 80000.00),
('Private LLM Fine-Tuning (Llama 3)',   'GENAI',          'Fine-tune open-source LLMs with QLoRA on custom domain documents.', 160000.00),
('Business Data Cleaning & Dashboard',  'DATA_ANALYTICS', 'Clean raw datasets with Pandas and produce analytical summaries.', 55000.00);

--SELECT * FROM AI_SERVICES

USE ZelanceDB;

--Creating 5% paltform Fee
Go
CREATE FUNCTION fn_calculate_platform_fee (@amount DECIMAL(10,2))
RETURNS DECIMAL(10,2)
AS
BEGIN
    RETURN @amount * 0.05;
END;
Go

-- SELECT dbo.fn_calculate_platform_fee(100000.00) AS PlatformFee;

-- =============================================
-- PART B: FREELANCER TABLES
-- =============================================


USE ZelanceDB;
GO

-- =============================================
-- TABLE 1: FREELANCERS
-- =============================================

CREATE TABLE dbo.FREELANCERS
(
    freelancer_id INT NOT NULL,
    headline NVARCHAR(150) NOT NULL,
    bio_summary NVARCHAR(MAX) NULL,
    location NVARCHAR(100) NOT NULL,
    university NVARCHAR(150) NULL,
    years_experience INT NULL,
    github_url NVARCHAR(255) NULL,
    hourly_rate DECIMAL(10,2) NULL,
    availability NVARCHAR(50)
        DEFAULT 'Full time',
    total_earned DECIMAL(10,2)
        DEFAULT 0.00,

    CONSTRAINT PK_FREELANCERS
        PRIMARY KEY (freelancer_id),

    CONSTRAINT FK_FREELANCERS_USERS
        FOREIGN KEY (freelancer_id)
        REFERENCES dbo.USERS(user_id),

    CONSTRAINT CK_FREELANCERS_YEARS
        CHECK (years_experience >= 0),

    CONSTRAINT CK_FREELANCERS_RATE
        CHECK (hourly_rate >= 10)
);
GO


-- =============================================
-- TABLE 2: FREELANCER_SKILLS
-- =============================================

CREATE TABLE dbo.FREELANCER_SKILLS
(
    freelancer_id INT NOT NULL,
    skill_id INT NOT NULL,
    skill_level NVARCHAR(20) NULL,
    years_experience INT NULL,

    CONSTRAINT PK_FREELANCER_SKILLS
        PRIMARY KEY (freelancer_id, skill_id),

    CONSTRAINT FK_FREELANCER_SKILLS_FREELANCERS
        FOREIGN KEY (freelancer_id)
        REFERENCES dbo.FREELANCERS(freelancer_id),

    CONSTRAINT FK_FREELANCER_SKILLS_AI_SKILLS
        FOREIGN KEY (skill_id)
        REFERENCES dbo.AI_SKILLS(skill_id),

    CONSTRAINT CK_FREELANCER_SKILLS_LEVEL
        CHECK (skill_level IN
        ('Beginner', 'Intermediate', 'Expert')),

    CONSTRAINT CK_FREELANCER_SKILLS_YEARS
        CHECK (years_experience >= 0)
);
GO


-- =============================================
-- TABLE 3: FREELANCER_SERVICES
-- =============================================

CREATE TABLE dbo.FREELANCER_SERVICES
(
    freelancer_id INT NOT NULL,
    service_id INT NOT NULL,
    my_price DECIMAL(10,2) NULL,

    CONSTRAINT PK_FREELANCER_SERVICES
        PRIMARY KEY (freelancer_id, service_id),

    CONSTRAINT FK_FREELANCER_SERVICES_FREELANCERS
        FOREIGN KEY (freelancer_id)
        REFERENCES dbo.FREELANCERS(freelancer_id),

    CONSTRAINT FK_FREELANCER_SERVICES_AI_SERVICES
        FOREIGN KEY (service_id)
        REFERENCES dbo.AI_SERVICES(service_id),

    CONSTRAINT CK_FREELANCER_SERVICES_PRICE
        CHECK (my_price >= 0)
);
GO

PRINT 'Part B tables created successfully.';
GO




USE ZelanceDB;
GO

SELECT user_id, full_name, role
FROM USERS
ORDER BY user_id;
GO


USE ZelanceDB;
GO

INSERT INTO dbo.FREELANCERS
(
    freelancer_id,
    headline,
    bio_summary,
    location,
    university,
    years_experience,
    github_url,
    hourly_rate,
    availability
)
VALUES
(11, 'Machine Learning Engineer',
 'Experienced in building predictive models and machine learning solutions.',
 'Colombo, Sri Lanka', 'NSBM Green University',
 2, 'https://github.com/sample-freelancer1', 35.00, 'Full time'),

(12, 'Deep Learning Specialist',
 'Develops neural networks and deep learning applications.',
 'Kandy, Sri Lanka', 'University of Peradeniya',
 3, 'https://github.com/sample-freelancer2', 45.00, 'Part time'),

(13, 'NLP Engineer',
 'Works on text processing, chatbots and natural language applications.',
 'Galle, Sri Lanka', 'University of Moratuwa',
 2, 'https://github.com/sample-freelancer3', 40.00, 'Full time'),

(14, 'Computer Vision Developer',
 'Builds image recognition and computer vision systems.',
 'Negombo, Sri Lanka', 'NSBM Green University',
 4, 'https://github.com/sample-freelancer4', 50.00, 'Full time'),

(15, 'Generative AI Developer',
 'Creates AI-powered applications using generative AI technologies.',
 'Kurunegala, Sri Lanka', 'SLIIT',
 2, 'https://github.com/sample-freelancer5', 55.00, 'Part time'),

(16, 'Data Analytics Specialist',
 'Provides data analysis, visualization and business insights.',
 'Matara, Sri Lanka', 'University of Ruhuna',
 3, 'https://github.com/sample-freelancer6', 30.00, 'Full time'),

(17, 'AI Research Assistant',
 'Supports AI research, experimentation and model evaluation.',
 'Colombo, Sri Lanka', 'University of Colombo',
 1, 'https://github.com/sample-freelancer7', 25.00, 'Part time'),

(18, 'AI Automation Developer',
 'Develops automation solutions using AI and machine learning.',
 'Ja-Ela, Sri Lanka', 'NSBM Green University',
 3, 'https://github.com/sample-freelancer8', 42.00, 'Full time'),

(19, 'AI Model Deployment Engineer',
 'Deploys and maintains machine learning models in production.',
 'Panadura, Sri Lanka', 'SLIIT',
 4, 'https://github.com/sample-freelancer9', 60.00, 'Full time'),

(20, 'AI Data Scientist',
 'Builds data-driven models and performs statistical analysis.',
 'Nuwara Eliya, Sri Lanka', 'University of Peradeniya',
 2, 'https://github.com/sample-freelancer10', 38.00, 'Part time');
GO


USE ZelanceDB;
GO

INSERT INTO dbo.FREELANCER_SKILLS
(
    freelancer_id,
    skill_id,
    skill_level,
    years_experience
)
VALUES
(11, 1, 'Expert', 2),
(11, 2, 'Intermediate', 1),
(12, 3, 'Expert', 3),
(12, 4, 'Intermediate', 2),
(13, 5, 'Expert', 2),
(13, 6, 'Intermediate', 1),
(14, 7, 'Expert', 4),
(14, 8, 'Intermediate', 2),
(15, 9, 'Expert', 2),
(16, 10, 'Expert', 3),
(17, 1, 'Beginner', 1),
(17, 5, 'Intermediate', 1),
(18, 2, 'Expert', 3),
(18, 9, 'Intermediate', 2),
(19, 3, 'Expert', 4),
(19, 7, 'Intermediate', 2),
(20, 6, 'Expert', 2),
(20, 10, 'Intermediate', 1);
GO

SELECT *
FROM dbo.FREELANCER_SKILLS
ORDER BY freelancer_id, skill_id;
GO


INSERT INTO dbo.FREELANCER_SERVICES
(
    freelancer_id,
    service_id,
    my_price
)
VALUES
(11, 1, 18000.00),
(11, 2, 14000.00),
(12, 3, 28000.00),
(12, 4, 22000.00),
(13, 5, 17000.00),
(13, 6, 19000.00),
(14, 7, 23000.00),
(14, 8, 13000.00),
(15, 9, 27000.00),
(16, 10, 12000.00),
(17, 1, 16000.00),
(17, 5, 15000.00),
(18, 2, 13500.00),
(18, 9, 24000.00),
(19, 3, 30000.00),
(19, 7, 21000.00),
(20, 6, 18500.00),
(20, 10, 11000.00);
GO

SELECT *
FROM dbo.FREELANCER_SERVICES
ORDER BY freelancer_id, service_id;
GO



-- PART C: CLIENT PROJECTS TABLES


CREATE TABLE dbo.PROJECTS
(
    project_id INT IDENTITY(1,1) PRIMARY KEY,
    client_id INT NOT NULL
        CONSTRAINT FK_PROJECTS_CLIENTS FOREIGN KEY REFERENCES dbo.CLIENTS(client_id),
    project_title NVARCHAR(200) NOT NULL,
    description NVARCHAR(MAX) NOT NULL,
    ai_area NVARCHAR(30) NOT NULL
        CONSTRAINT CK_PROJECTS_AI_AREA CHECK (ai_area IN ('ML', 'DEEP_LEARNING', 'NLP', 'VISION', 'GENAI', 'DATA_ANALYTICS')),
    budget DECIMAL(10,2) NOT NULL
        CONSTRAINT CK_PROJECTS_BUDGET CHECK (budget >= 50.00),
    deadline_date DATE NOT NULL,
    project_status NVARCHAR(20) NOT NULL DEFAULT 'OPEN'
        CONSTRAINT CK_PROJECTS_STATUS CHECK (project_status IN ('OPEN', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED')),
    posted_date DATETIME2 NOT NULL DEFAULT SYSDATETIME()
);
GO

CREATE TABLE dbo.PROJECT_REQUIREMENTS
(
    requirement_id INT IDENTITY(1,1) PRIMARY KEY,
    project_id INT NOT NULL
        CONSTRAINT FK_REQ_PROJECTS FOREIGN KEY REFERENCES dbo.PROJECTS(project_id),
    skill_id INT NOT NULL
        CONSTRAINT FK_REQ_SKILLS FOREIGN KEY REFERENCES dbo.AI_SKILLS(skill_id),
    requirement_note NVARCHAR(255) NULL
);
GO

CREATE TABLE dbo.PROPOSALS
(
    proposal_id INT IDENTITY(1,1) PRIMARY KEY,
    project_id INT NOT NULL
        CONSTRAINT FK_PROPOSALS_PROJECTS FOREIGN KEY REFERENCES dbo.PROJECTS(project_id),
    freelancer_id INT NOT NULL
        CONSTRAINT FK_PROPOSALS_FREELANCERS FOREIGN KEY REFERENCES dbo.FREELANCERS(freelancer_id),
    bid_amount DECIMAL(10,2) NOT NULL
        CONSTRAINT CK_PROPOSALS_BID CHECK (bid_amount >= 10.00),
    delivery_days INT NOT NULL
        CONSTRAINT CK_PROPOSALS_DAYS CHECK (delivery_days >= 1),
    message NVARCHAR(MAX) NOT NULL,
    proposal_status NVARCHAR(20) NOT NULL DEFAULT 'PENDING'
        CONSTRAINT CK_PROPOSALS_STATUS CHECK (proposal_status IN ('PENDING', 'ACCEPTED', 'REJECTED')),
    submitted_date DATETIME2 NOT NULL DEFAULT SYSDATETIME(),
    CONSTRAINT UQ_PROPOSALS_PROJECT_FREELANCER UNIQUE (project_id, freelancer_id)
);
GO


-- PART C: SAMPLE DATA (10+ ROWS PER TABLE)


INSERT INTO dbo.PROJECTS (client_id, project_title, description, ai_area, budget, deadline_date, project_status)
VALUES
(1,  'Fine-tune Llama 3 for Legal Contracts',    'Fine-tune open LLM with QLoRA for contract clause review and extraction.', 'GENAI',          3500.00, '2026-12-20', 'OPEN'),
(2,  'Detect Defects on Tea Leaves with YOLOv8',  'Real-time defect detection on tea leaves from conveyor camera feeds.',     'VISION',         1800.00, '2026-12-22', 'OPEN'),
(3,  'Sinhala Sentiment Analysis',                'Classify sentiment across Sinhala news and social media posts.',            'NLP',            1200.00, '2026-12-18', 'OPEN'),
(4,  'Credit Risk Scoring Model',                 'Build gradient boosted credit risk model for loan applicants.',             'ML',             2400.00, '2026-12-25', 'OPEN'),
(5,  'Clinical Triage Time-Series Forecast',      'Forecast patient arrival spikes using sequence deep learning models.',     'DEEP_LEARNING',  2900.00, '2026-12-28', 'OPEN'),
(6,  'Container Route Delay Predictor',           'Predict port-to-warehouse shipment delays using historical transit logs.', 'ML',             1500.00, '2026-12-19', 'OPEN'),
(7,  'Customer Churn Early Warning',              'Identify at-risk retail customers from purchase frequency and returns.',   'ML',             1100.00, '2026-12-17', 'OPEN'),
(8,  'Crop Yield & Rainfall Analytics',           'Clean regional weather and harvest data and build summary dashboards.',  'DATA_ANALYTICS',  950.00, '2026-12-16', 'OPEN'),
(9,  'Claim Document Entity Extractor',           'Extract policy numbers, dates, and claim amounts from PDF forms.',       'NLP',            1750.00, '2026-12-24', 'OPEN'),
(10, 'Vessel Berthing Vision Monitor',            'Detect berth occupancy and crane activity from harbor video streams.',    'VISION',         2600.00, '2026-12-30', 'OPEN');
GO

INSERT INTO dbo.PROJECT_REQUIREMENTS (project_id, skill_id, requirement_note)
VALUES
(1,  9,  'QLoRA fine-tuning on legal contract dataset'),
(1,  5,  'Transformer evaluation and prompt tuning'),
(2,  7,  'YOLOv8 training and export for edge inference'),
(2,  8,  'Image preprocessing and augmentation pipeline'),
(3,  5,  'Multilingual Transformer fine-tuning'),
(4,  2,  'XGBoost model training and SHAP explainability'),
(5,  3,  'PyTorch sequence model training'),
(6,  1,  'Scikit-learn baseline and feature pipeline'),
(7,  1,  'Churn classification model'),
(8,  10, 'Pandas cleaning and summary reporting'),
(9,  6,  'spaCy entity extraction pipeline'),
(10, 7,  'YOLOv8 object detection for port cameras');
GO

INSERT INTO dbo.PROPOSALS (project_id, freelancer_id, bid_amount, delivery_days, message, proposal_status)
VALUES
(1, 11, 3200.00, 14, 'Experienced in QLoRA fine-tuning and legal NLP pipelines; 14-day delivery.', 'PENDING'),
(1, 12, 3400.00, 12, 'Can deliver quantized fine-tuned model and evaluation benchmark in 12 days.', 'PENDING'),
(1, 13, 3000.00, 18, 'Strong NLP background with transformer text extraction pipelines.', 'PENDING'),
(2, 14, 1750.00, 10, 'Built YOLOv8 inspection models for industrial visual quality checks.', 'PENDING'),
(3, 13, 1150.00, 8,  'Experienced with transformer classification on low-resource text.', 'PENDING'),
(4, 11, 2300.00, 12, 'Strong experience with tabular ML and feature engineering.', 'PENDING'),
(5, 12, 2800.00, 15, 'Experienced in PyTorch deep learning training and tuning.', 'PENDING'),
(6, 16, 1450.00, 9,  'Can analyze transit logs and build predictive features.', 'PENDING'),
(7, 18, 1050.00, 7,  'Ready to deliver churn scoring pipeline with clear metrics.', 'PENDING'),
(8, 16, 900.00,  6,  'Will clean raw CSVs in Pandas and summarize key trends.', 'PENDING'),
(9, 20, 1700.00, 10, 'Experienced with spaCy custom entity extraction workflows.', 'PENDING');
GO


-- PART C: STORED PROCEDURE


CREATE PROCEDURE dbo.sp_register_project
    @client_id INT,
    @project_title NVARCHAR(200),
    @description NVARCHAR(MAX),
    @ai_area NVARCHAR(30),
    @budget DECIMAL(10,2),
    @deadline_date DATE,
    @skill_id INT,
    @requirement_note NVARCHAR(255) = NULL
AS
BEGIN
    SET NOCOUNT ON;

    BEGIN TRY
        BEGIN TRANSACTION;

        INSERT INTO dbo.PROJECTS
            (client_id, project_title, description, ai_area, budget, deadline_date, project_status)
        VALUES
            (@client_id, @project_title, @description, @ai_area, @budget, @deadline_date, 'OPEN');

        DECLARE @new_project_id INT = SCOPE_IDENTITY();

        INSERT INTO dbo.PROJECT_REQUIREMENTS
            (project_id, skill_id, requirement_note)
        VALUES
            (@new_project_id, @skill_id, @requirement_note);

        COMMIT TRANSACTION;

        SELECT @new_project_id AS created_project_id;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0
            ROLLBACK TRANSACTION;

        THROW;
    END CATCH
END;
GO


GO
-- Kaveesha's Part - Part A View
CREATE VIEW vw_client_expenditure_summary AS
SELECT 
    c.client_id,
    c.company_name,
    c.total_spent,
    COUNT(DISTINCT CASE WHEN p.project_status = 'OPEN' THEN p.project_id END) AS open_projects,
    COUNT(DISTINCT pr.proposal_id) AS total_proposals
FROM CLIENTS c
LEFT JOIN PROJECTS p ON c.client_id = p.client_id
LEFT JOIN PROPOSALS pr ON p.project_id = pr.project_id
GROUP BY c.client_id, c.company_name, c.total_spent;
GO


-- SELECT * FROM vw_client_expenditure_summary;


 
IF OBJECT_ID('dbo.ASSIGNMENTS', 'U') IS NULL
BEGIN
    CREATE TABLE dbo.ASSIGNMENTS (
        assignment_id INT IDENTITY(1,1) PRIMARY KEY,
        project_id INT NOT NULL UNIQUE
            CONSTRAINT FK_ASSIGNMENTS_PROJECTS FOREIGN KEY REFERENCES dbo.PROJECTS(project_id),
        freelancer_id INT NOT NULL
            CONSTRAINT FK_ASSIGNMENTS_FREELANCERS FOREIGN KEY REFERENCES dbo.FREELANCERS(freelancer_id),
        agreed_amount DECIMAL(10,2) NOT NULL
            CONSTRAINT CK_ASSIGNMENTS_AMOUNT CHECK (agreed_amount >= 10.00),
        start_date DATE NOT NULL,
        end_date DATE NULL,
        contract_status NVARCHAR(20) NOT NULL DEFAULT 'ACTIVE'
            CONSTRAINT CK_ASSIGNMENTS_STATUS CHECK (contract_status IN ('ACTIVE', 'COMPLETED', 'DISPUTED'))
    );
END
GO


CREATE TRIGGER dbo.trg_proposal_accepted_update_project
ON dbo.PROPOSALS
AFTER UPDATE
AS
BEGIN
    SET NOCOUNT ON;

    
    IF UPDATE(proposal_status) AND EXISTS (SELECT 1 FROM inserted WHERE proposal_status = 'ACCEPTED')
    BEGIN
        
        UPDATE p
        SET p.project_status = 'IN_PROGRESS'
        FROM dbo.PROJECTS p
        INNER JOIN inserted i ON p.project_id = i.project_id
        WHERE i.proposal_status = 'ACCEPTED';

        
        UPDATE pr
        SET pr.proposal_status = 'REJECTED'
        FROM dbo.PROPOSALS pr
        INNER JOIN inserted i ON pr.project_id = i.project_id
        WHERE i.proposal_status = 'ACCEPTED'
          AND pr.proposal_id <> i.proposal_id
          AND pr.proposal_status = 'PENDING';

        
        INSERT INTO dbo.ASSIGNMENTS (project_id, freelancer_id, agreed_amount, start_date, contract_status)
        SELECT
            i.project_id,
            i.freelancer_id,
            i.bid_amount,
            CAST(GETDATE() AS DATE),
            'ACTIVE'
        FROM inserted i
        WHERE i.proposal_status = 'ACCEPTED'
          AND NOT EXISTS (
              SELECT 1 FROM dbo.ASSIGNMENTS a WHERE a.project_id = i.project_id
          );
    END
END;
GO

USE ZelanceDB;
GO

CREATE TABLE dbo.PAYMENTS
(
    payment_id INT IDENTITY(1,1) PRIMARY KEY,
    assignment_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    platform_fee DECIMAL(10,2) NOT NULL,
    payment_method NVARCHAR(30) NOT NULL,
    payment_status NVARCHAR(20) DEFAULT 'PENDING',
    payment_date DATETIME2 DEFAULT SYSDATETIME(),

    FOREIGN KEY (assignment_id)
        REFERENCES dbo.ASSIGNMENTS(assignment_id),

    CHECK (amount >= 0),
    CHECK (platform_fee >= 0)
);

USE ZelanceDB;
GO

CREATE TABLE dbo.REVIEWS
(
    review_id INT IDENTITY(1,1) PRIMARY KEY,
    assignment_id INT NOT NULL,
    reviewer_id INT NOT NULL,
    reviewee_id INT NOT NULL,
    rating INT NOT NULL,
    comment NVARCHAR(500),

    review_date DATETIME2 DEFAULT SYSDATETIME(),

    FOREIGN KEY (assignment_id)
        REFERENCES dbo.ASSIGNMENTS(assignment_id),

    FOREIGN KEY (reviewer_id)
        REFERENCES dbo.USERS(user_id),

    FOREIGN KEY (reviewee_id)
        REFERENCES dbo.USERS(user_id),

    CHECK (rating BETWEEN 1 AND 5)
);
GO

INSERT INTO dbo.ASSIGNMENTS
(project_id, freelancer_id, agreed_amount, start_date, end_date, contract_status)
VALUES
(1,  11, 3200.00, '2026-11-10', '2026-11-24', 'COMPLETED'),
(2,  12, 1700.00, '2026-11-11', '2026-11-25', 'COMPLETED'),
(3,  13, 900.00,  '2026-11-12', NULL,         'ACTIVE'),
(4,  14, 1050.00, '2026-11-13', '2026-11-26', 'COMPLETED'),
(5,  15, 1200.00, '2026-11-14', NULL,         'ACTIVE'),
(6,  16, 2300.00, '2026-11-15', '2026-11-27', 'COMPLETED'),
(7,  18, 2800.00, '2026-11-16', '2026-11-28', 'COMPLETED'),
(8,  16, 1450.00, '2026-11-17', NULL,         'ACTIVE'),
(9,  20, 1050.00, '2026-11-18', '2026-11-29', 'COMPLETED'),
(10, 17, 950.00,  '2026-11-19', NULL,         'ACTIVE');
GO

INSERT INTO dbo.PAYMENTS
(assignment_id, amount, platform_fee, payment_method, payment_status)
VALUES
(1, 3200, 160, 'CARD', 'COMPLETED'),
(2, 1700, 85, 'BANK', 'COMPLETED'),
(3, 900, 45, 'CARD', 'PENDING'),
(4, 1050, 52.50, 'BANK', 'COMPLETED'),
(5, 1200, 60, 'CARD', 'PENDING'),
(6, 2300, 115, 'BANK', 'COMPLETED'),
(7, 2800, 140, 'CARD', 'COMPLETED'),
(8, 1450, 72.50, 'BANK', 'PENDING'),
(9, 1050, 52.50, 'CARD', 'COMPLETED'),
(10, 950, 47.50, 'BANK', 'PENDING');
GO

INSERT INTO dbo.REVIEWS
(assignment_id, reviewer_id, reviewee_id, rating, comment)
VALUES
(1, 1, 11, 5, 'Excellent work'),
(2, 2, 12, 4, 'Good service'),
(3, 3, 13, 5, 'Great experience'),
(4, 4, 14, 4, 'Good quality'),
(5, 5, 15, 5, 'Very professional'),
(6, 6, 16, 4, 'Completed well'),
(7, 7, 18, 5, 'Excellent results'),
(8, 8, 16, 4, 'Good work'),
(9, 9, 20, 5, 'Highly recommended'),
(10, 10, 17, 4, 'Satisfied with work');
GO

-- =============================================
-- PART D: TRIGGER, PROCEDURE & VIEW (Chamod)
-- =============================================

CREATE TRIGGER dbo.trg_payment_update_balance
ON dbo.PAYMENTS
AFTER UPDATE
AS
BEGIN
    SET NOCOUNT ON;

    IF UPDATE(payment_status)
    BEGIN
        -- Add paid amount to freelancer total_earned when status becomes COMPLETED
        UPDATE f
        SET f.total_earned = f.total_earned + t.paid_amount
        FROM dbo.FREELANCERS f
        INNER JOIN (
            SELECT a.freelancer_id, SUM(i.amount) AS paid_amount
            FROM inserted i
            INNER JOIN deleted d ON i.payment_id = d.payment_id
            INNER JOIN dbo.ASSIGNMENTS a ON i.assignment_id = a.assignment_id
            WHERE i.payment_status = 'COMPLETED'
              AND ISNULL(d.payment_status, '') <> 'COMPLETED'
            GROUP BY a.freelancer_id
        ) t ON f.freelancer_id = t.freelancer_id;

        -- Add (amount + platform_fee) to client total_spent when status becomes COMPLETED
        UPDATE c
        SET c.total_spent = c.total_spent + t.total_charge
        FROM dbo.CLIENTS c
        INNER JOIN (
            SELECT p.client_id, SUM(i.amount + i.platform_fee) AS total_charge
            FROM inserted i
            INNER JOIN deleted d ON i.payment_id = d.payment_id
            INNER JOIN dbo.ASSIGNMENTS a ON i.assignment_id = a.assignment_id
            INNER JOIN dbo.PROJECTS p ON a.project_id = p.project_id
            WHERE i.payment_status = 'COMPLETED'
              AND ISNULL(d.payment_status, '') <> 'COMPLETED'
            GROUP BY p.client_id
        ) t ON c.client_id = t.client_id;
    END
END;
GO

CREATE PROCEDURE dbo.sp_generate_revenue_report
    @start_date DATE,
    @end_date   DATE
AS
BEGIN
    SET NOCOUNT ON;

    SELECT
        p.ai_area,
        COUNT(pay.payment_id) AS total_payments,
        SUM(pay.amount) AS total_volume,
        SUM(pay.platform_fee) AS platform_fee_income,
        SUM(pay.amount + pay.platform_fee) AS total_collected
    FROM dbo.PAYMENTS pay
    INNER JOIN dbo.ASSIGNMENTS a ON pay.assignment_id = a.assignment_id
    INNER JOIN dbo.PROJECTS p ON a.project_id = p.project_id
    WHERE pay.payment_status = 'COMPLETED'
      AND CAST(pay.payment_date AS DATE) BETWEEN @start_date AND @end_date
    GROUP BY p.ai_area
    ORDER BY platform_fee_income DESC;
END;
GO

CREATE VIEW dbo.vw_freelancer_project_summary AS
SELECT
    f.freelancer_id,
    u.full_name AS freelancer_name,
    f.headline,
    COUNT(DISTINCT CASE WHEN a.contract_status = 'ACTIVE' THEN a.assignment_id END) AS active_projects,
    COUNT(DISTINCT CASE WHEN a.contract_status = 'COMPLETED' THEN a.assignment_id END) AS completed_projects,
    CAST(AVG(CAST(r.rating AS DECIMAL(4,2))) AS DECIMAL(4,2)) AS avg_rating,
    f.total_earned
FROM dbo.FREELANCERS f
INNER JOIN dbo.USERS u ON f.freelancer_id = u.user_id
LEFT JOIN dbo.ASSIGNMENTS a ON f.freelancer_id = a.freelancer_id
LEFT JOIN dbo.REVIEWS r ON f.freelancer_id = r.reviewee_id
GROUP BY f.freelancer_id, u.full_name, f.headline, f.total_earned;
GO


-- =================================================
-- PART B Freelancer average rating & skill-matching
-- =================================================


USE ZelanceDB;
GO

CREATE OR ALTER FUNCTION dbo.fn_calculate_freelancer_avg_rating
(
    @freelancer_id INT
)
RETURNS DECIMAL(3,2)
AS
BEGIN
    DECLARE @avg_rating DECIMAL(3,2);

    SELECT
        @avg_rating = CAST(
            AVG(CAST(rating AS DECIMAL(3,2)))
            AS DECIMAL(3,2)
        )
    FROM dbo.REVIEWS
    WHERE reviewee_id = @freelancer_id;

    RETURN @avg_rating;
END;
GO



USE ZelanceDB;
GO

CREATE OR ALTER PROCEDURE dbo.sp_match_freelancers_by_skills
    @project_id INT
AS
BEGIN
    SET NOCOUNT ON;

    ;WITH RequiredSkills AS
    (
        SELECT DISTINCT skill_id
        FROM dbo.PROJECT_REQUIREMENTS
        WHERE project_id = @project_id
    ),
    TotalRequired AS
    (
        SELECT COUNT(*) AS total_required_skills
        FROM RequiredSkills
    ),
    FreelancerMatches AS
    (
        SELECT
            f.freelancer_id,
            f.headline,
            f.location,
            f.hourly_rate,
            COUNT(DISTINCT rs.skill_id) AS matched_skills
        FROM dbo.FREELANCERS f
        INNER JOIN dbo.FREELANCER_SKILLS fs
            ON f.freelancer_id = fs.freelancer_id
        INNER JOIN RequiredSkills rs
            ON fs.skill_id = rs.skill_id
        GROUP BY
            f.freelancer_id,
            f.headline,
            f.location,
            f.hourly_rate
    )
    SELECT TOP 10
        fm.freelancer_id,
        fm.headline,
        fm.location,
        fm.hourly_rate,
        fm.matched_skills,
        tr.total_required_skills,
        CAST(
            fm.matched_skills * 100.0 /
            NULLIF(tr.total_required_skills, 0)
            AS DECIMAL(5,2)
        ) AS match_percentage
    FROM FreelancerMatches fm
    CROSS JOIN TotalRequired tr
    ORDER BY
        fm.matched_skills DESC,
        match_percentage DESC;
END;
GO


USE ZelanceDB;
GO

ALTER TABLE dbo.FREELANCERS
ADD
    engagement_type NVARCHAR(50) NULL,
    minimum_budget DECIMAL(10,2) NULL;
GO

USE ZelanceDB;
GO

IF OBJECT_ID('dbo.PROJECT_PROGRESS', 'U') IS NULL
BEGIN
    CREATE TABLE dbo.PROJECT_PROGRESS
    (
        progress_id INT IDENTITY(1,1) PRIMARY KEY,
        project_id INT NOT NULL UNIQUE
            CONSTRAINT FK_PROGRESS_PROJECTS FOREIGN KEY REFERENCES dbo.PROJECTS(project_id),
        proposal_id INT NULL,
        freelancer_id INT NULL
            CONSTRAINT FK_PROGRESS_FREELANCERS FOREIGN KEY REFERENCES dbo.FREELANCERS(freelancer_id),
        progress_percent INT NOT NULL DEFAULT 0
            CONSTRAINT CK_PROGRESS_PCT CHECK (progress_percent BETWEEN 0 AND 100),
        progress_notes NVARCHAR(MAX) NOT NULL,
        deliverable_url NVARCHAR(500) NULL,
        updated_at DATETIME2(0) NOT NULL DEFAULT SYSDATETIME()
    );
END
GO