-- DoctorHub database (MySQL 5.7+/MariaDB 10.3+) - import in phpMyAdmin
CREATE DATABASE IF NOT EXISTS `doctor_hub` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `doctor_hub`;
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS member_roles, members, member_groups, designations, menu_items, pages, home_sections,
  doctor_specialties, doctors, specialties, banners, ads, gallery, videos, team,
  testimonials, blogs, events, popups, about_sections, bot_faqs, appointments, inquiries, settings, admin_permissions, admins;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('super','staff') NOT NULL DEFAULT 'staff',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  last_login DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE admin_permissions (
  admin_id INT UNSIGNED NOT NULL,
  page VARCHAR(60) NOT NULL,
  can_view TINYINT(1) NOT NULL DEFAULT 0,
  can_add TINYINT(1) NOT NULL DEFAULT 0,
  can_edit TINYINT(1) NOT NULL DEFAULT 0,
  can_delete TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (admin_id, page),
  FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE settings (
  skey VARCHAR(100) PRIMARY KEY,
  svalue MEDIUMTEXT NULL
) ENGINE=InnoDB;

CREATE TABLE banners (            -- hero slider
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(190) NOT NULL,
  image VARCHAR(255) NOT NULL,
  alt VARCHAR(255) NULL,
  link VARCHAR(500) NULL,
  button_text VARCHAR(60) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_active_sort (is_active, sort_order)
) ENGINE=InnoDB;

CREATE TABLE ads (                -- advertisement strip
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(190) NOT NULL,
  image VARCHAR(255) NOT NULL,
  alt VARCHAR(255) NULL,
  link VARCHAR(500) NULL,
  button_text VARCHAR(60) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  show_from DATE NULL,
  show_until DATE NULL,
  KEY idx_active_sort (is_active, sort_order)
) ENGINE=InnoDB;

CREATE TABLE specialties (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  slug VARCHAR(170) NOT NULL UNIQUE,
  keywords VARCHAR(600) NULL,      -- related search words: "cancer, oncology, tumor, chemo"
  image VARCHAR(255) NULL,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  KEY idx_name (name),
  KEY idx_featured (is_featured, sort_order)
) ENGINE=InnoDB;

CREATE TABLE doctors (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(190) NOT NULL UNIQUE,
  name VARCHAR(190) NOT NULL,
  designation VARCHAR(190) NULL,
  experience_years SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  qualifications VARCHAR(500) NULL,
  expertise VARCHAR(1000) NULL,        -- "Area one | Area two"
  location VARCHAR(190) NULL,          -- hospital / branch
  dmc_reg_no VARCHAR(60) NULL,         -- DMC registration number
  address VARCHAR(500) NULL,           -- hospital / clinic address
  image VARCHAR(255) NULL,
  photo_url VARCHAR(500) NULL,         -- Google Drive photo link (used when no upload)
  spouse_name VARCHAR(190) NULL,
  spouse_speciality VARCHAR(190) NULL,
  spouse_dmc_reg_no VARCHAR(60) NULL,
  spouse_phone VARCHAR(30) NULL,       -- admin only, never shown publicly
  spouse_address VARCHAR(500) NULL,    -- admin only, never shown publicly
  spouse_image VARCHAR(255) NULL,
  spouse_photo_url VARCHAR(500) NULL,
  show_spouse TINYINT(1) NOT NULL DEFAULT 0,
  about TEXT NULL,
  education TEXT NULL,                 -- one per line
  work_experience TEXT NULL,           -- one per line
  treatments TEXT NULL,                -- one per line
  awards TEXT NULL,                    -- one per line
  memberships TEXT NULL,               -- one per line
  languages VARCHAR(255) NULL,
  opd_timings TEXT NULL,               -- "Mon - Fri : 10:00 AM - 2:00 PM" per line
  phone VARCHAR(30) NULL,
  whatsapp VARCHAR(30) NULL,           -- doctor's own WhatsApp (appointments go here only)
  email VARCHAR(190) NULL,
  facebook VARCHAR(500) NULL,
  instagram VARCHAR(500) NULL,
  twitter VARCHAR(500) NULL,
  linkedin VARCHAR(500) NULL,
  youtube VARCHAR(500) NULL,
  is_pinned TINYINT(1) NOT NULL DEFAULT 0,
  pin_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_active_name (is_active, name),
  KEY idx_active_exp (is_active, experience_years),
  KEY idx_pinned (is_pinned, is_active, pin_order),
  KEY idx_location (location)
) ENGINE=InnoDB;

CREATE TABLE doctor_specialties (
  doctor_id INT UNSIGNED NOT NULL,
  specialty_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (doctor_id, specialty_id),
  KEY idx_spec_doctor (specialty_id, doctor_id),
  CONSTRAINT fk_ds_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
  CONSTRAINT fk_ds_spec FOREIGN KEY (specialty_id) REFERENCES specialties(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE gallery (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(190) NULL,
  image VARCHAR(255) NOT NULL,
  alt VARCHAR(255) NOT NULL,
  is_pinned TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_pinned (is_pinned, is_active, sort_order),
  KEY idx_active (is_active, id)
) ENGINE=InnoDB;

CREATE TABLE videos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(190) NOT NULL,
  youtube_url VARCHAR(500) NOT NULL,
  thumbnail VARCHAR(255) NULL,       -- optional; YouTube thumbnail is used if empty
  is_pinned TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_pinned (is_pinned, is_active, sort_order),
  KEY idx_active (is_active, id)
) ENGINE=InnoDB;

CREATE TABLE member_groups (          -- e.g. Directory Committee / Patrons / Past Presidents
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  slug VARCHAR(170) NOT NULL UNIQUE,
  layout ENUM('org','grid') NOT NULL DEFAULT 'grid',   -- org = tiered chart (rows by designation tier), grid = simple grid
  show_term TINYINT(1) NOT NULL DEFAULT 0,
  intro VARCHAR(500) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  KEY idx_active_sort (is_active, sort_order)
) ENGINE=InnoDB;

CREATE TABLE designations (           -- Chairman, Co-Chairman, Director Finance ...
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL UNIQUE,
  tier SMALLINT NOT NULL DEFAULT 10,   -- designations with the same tier share a row in the org chart (1 = top)
  sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE members (                -- one profile per person
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(190) NOT NULL UNIQUE,
  name VARCHAR(190) NOT NULL,
  qualification VARCHAR(255) NULL,
  specialization VARCHAR(255) NULL,
  organization VARCHAR(190) NULL,
  city VARCHAR(120) NULL,
  bio TEXT NULL,
  message TEXT NULL,                   -- shown on the "Messages" page + profile
  phone VARCHAR(30) NULL,
  email VARCHAR(190) NULL,
  whatsapp VARCHAR(30) NULL,
  facebook VARCHAR(500) NULL,
  instagram VARCHAR(500) NULL,
  twitter VARCHAR(500) NULL,
  linkedin VARCHAR(500) NULL,
  image VARCHAR(255) NULL,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,   -- show on home page
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_active_sort (is_active, sort_order),
  KEY idx_featured (is_featured, is_active, sort_order)
) ENGINE=InnoDB;

CREATE TABLE member_roles (           -- a person can hold many roles (group + designation + term)
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  member_id INT UNSIGNED NOT NULL,
  group_id INT UNSIGNED NOT NULL,
  designation_id INT UNSIGNED NULL,
  term VARCHAR(80) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  KEY idx_group (group_id, sort_order),
  KEY idx_member (member_id),
  CONSTRAINT fk_mr_member FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
  CONSTRAINT fk_mr_group FOREIGN KEY (group_id) REFERENCES member_groups(id) ON DELETE CASCADE,
  CONSTRAINT fk_mr_des FOREIGN KEY (designation_id) REFERENCES designations(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE menu_items (             -- header + footer navigation (1 level of dropdown)
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  location ENUM('header','footer') NOT NULL DEFAULT 'header',
  parent_id INT UNSIGNED NULL,
  label VARCHAR(80) NOT NULL,
  url VARCHAR(300) NOT NULL,
  open_new TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  KEY idx_loc (location, is_active, sort_order),
  CONSTRAINT fk_menu_parent FOREIGN KEY (parent_id) REFERENCES menu_items(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE pages (                  -- custom pages created in the admin (/p/slug)
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(190) NOT NULL UNIQUE,
  title VARCHAR(190) NOT NULL,
  subtitle VARCHAR(300) NULL,
  content MEDIUMTEXT NULL,
  image VARCHAR(255) NULL,
  meta_description VARCHAR(300) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE home_sections (          -- order / visibility / headings of every home page section
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  skey VARCHAR(40) NOT NULL UNIQUE,
  label VARCHAR(80) NOT NULL,
  eyebrow VARCHAR(80) NULL,
  title VARCHAR(190) NULL,
  subtitle VARCHAR(400) NULL,
  btn_text VARCHAR(60) NULL,
  btn_link VARCHAR(300) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE testimonials (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  subtitle VARCHAR(190) NULL,
  message TEXT NOT NULL,
  image VARCHAR(255) NULL,
  rating TINYINT UNSIGNED NOT NULL DEFAULT 5,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  KEY idx_active_sort (is_active, sort_order)
) ENGINE=InnoDB;

CREATE TABLE blogs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(220) NOT NULL UNIQUE,
  title VARCHAR(220) NOT NULL,
  excerpt VARCHAR(400) NULL,
  content MEDIUMTEXT NULL,
  image VARCHAR(255) NULL,
  author VARCHAR(120) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_active_date (is_active, created_at)
) ENGINE=InnoDB;

CREATE TABLE events (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(220) NOT NULL,
  image VARCHAR(255) NOT NULL,
  alt VARCHAR(255) NULL,
  event_date DATE NULL,
  location VARCHAR(190) NULL,
  description TEXT NULL,
  link VARCHAR(500) NULL,
  is_popup TINYINT(1) NOT NULL DEFAULT 0,   -- pinned => shows as popup banner on the home page
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  show_from DATE NULL,
  show_until DATE NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_active_date (is_active, event_date),
  KEY idx_popup (is_popup, is_active)
) ENGINE=InnoDB;

CREATE TABLE popups (               -- promo popup (timer)
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(190) NULL,
  description VARCHAR(500) NULL,
  image VARCHAR(255) NOT NULL,
  link VARCHAR(500) NULL,
  button_text VARCHAR(60) NULL,
  delay_seconds SMALLINT UNSIGNED NOT NULL DEFAULT 5,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  show_from DATE NULL,
  show_until DATE NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE about_sections (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  section_type ENUM('value','why','milestone') NOT NULL DEFAULT 'value',
  title VARCHAR(190) NOT NULL,
  content TEXT NULL,
  image VARCHAR(255) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  KEY idx_type (section_type, is_active, sort_order)
) ENGINE=InnoDB;

CREATE TABLE bot_faqs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  keywords VARCHAR(300) NOT NULL,
  question VARCHAR(255) NOT NULL,
  answer TEXT NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE appointments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  doctor_id INT UNSIGNED NULL,
  doctor_name VARCHAR(190) NULL,
  name VARCHAR(150) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  email VARCHAR(190) NULL,
  preferred_date DATE NULL,
  message TEXT NULL,
  status ENUM('new','contacted','confirmed','cancelled') NOT NULL DEFAULT 'new',
  ip VARCHAR(45) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_status_date (status, created_at),
  KEY idx_doctor (doctor_id)
) ENGINE=InnoDB;

CREATE TABLE inquiries (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  phone VARCHAR(30) NULL,
  email VARCHAR(190) NULL,
  subject VARCHAR(190) NULL,
  message TEXT NOT NULL,
  status ENUM('new','contacted','closed') NOT NULL DEFAULT 'new',
  ip VARCHAR(45) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_status_date (status, created_at)
) ENGINE=InnoDB;

/* ====================== DEMO / STARTER DATA ====================== */

-- Admin login:  admin@example.com  /  Admin@123   (CHANGE AFTER FIRST LOGIN)
INSERT INTO admins (name, email, password, role) VALUES ('Administrator', 'admin@example.com', '$2y$10$Q08cYc2v/cbo1JrDwZGFVOe79ZJFMamiJJQ7MDF/l9zR53yInMVf6', 'super');

INSERT INTO settings (skey, svalue) VALUES
('site_name', 'CarePlus Hospitals'),
('tagline', 'Compassionate care. Trusted doctors.'),
('phone', '+91 98765 43210'),
('whatsapp', '919876543210'),
('email', 'info@careplus.example'),
('address', '12, Health Avenue, Sector 62, Noida, Uttar Pradesh 201301'),
('working_hours', 'Mon - Sat: 8:00 AM - 8:00 PM | Emergency: 24x7'),
('facebook', 'https://facebook.com/'),
('instagram', 'https://instagram.com/'),
('twitter', 'https://x.com/'),
('linkedin', 'https://linkedin.com/'),
('youtube', 'https://youtube.com/'),
('meta_description', 'Find and book appointments with top specialist doctors. Search by name, speciality or hospital.'),
('about_title', 'A hospital that puts patients first'),
('about_text', 'For over two decades our multi-speciality hospital has combined advanced medical technology with a deeply human approach to care.\n\nOur panel of 2000+ doctors across 50+ specialities works as one team, so every patient gets the right expert, the right diagnosis and the right treatment plan.'),
('about_points', 'Experienced and certified specialists\n24x7 emergency and critical care\nTransparent treatment plans and pricing\nModern diagnostics and operation theatres'),
('cta_title', 'Need to consult a specialist?'),
('cta_text', 'Book an appointment in under a minute. Our care team will confirm your slot on call or WhatsApp.'),
('cta_button', 'Book Appointment'),
('show_chatbot', '1'),
('hero_interval', '5000'),
('event_popup_delay', '4'),
('popup_dates_v1', '1'),
('story', 'CarePlus began as a 50-bed community hospital with a simple promise: no patient should have to search for the right doctor. Today we are a network of hospitals and clinics with thousands of clinicians, advanced technology and a culture built on empathy.\n\nWe invest continuously in people, research and infrastructure so that world-class treatment is available close to home.'),
('mission', 'To deliver safe, ethical and affordable healthcare that is centred around the patient and delivered by compassionate professionals.'),
('vision', 'To be the most trusted healthcare network, known for clinical excellence, innovation and human warmth.'),
('stat1_num', '2000+'), ('stat1_label', 'Expert Doctors'),
('stat2_num', '50+'),   ('stat2_label', 'Specialities'),
('stat3_num', '25+'),   ('stat3_label', 'Years of Care'),
('stat4_num', '1M+'),   ('stat4_label', 'Happy Patients'),
('accreditations', 'NABH Accredited\nNABL Certified Laboratory\nISO 9001:2015\nJCI Standards Followed');

INSERT INTO specialties (name, slug, keywords, is_featured, sort_order) VALUES
('Cardiology','cardiology','heart, cardiac, cardiologist, bp, blood pressure, chest pain',1,1),
('Nephrology','nephrology','kidney, renal, dialysis, kidney failure',1,2),
('Orthopaedics','orthopaedics','bone, joint, knee, hip, spine, fracture, ortho, sports injury',1,3),
('Neurology','neurology','brain, nerve, stroke, epilepsy, migraine, neurologist',1,4),
('Gastro Sciences','gastro-sciences','stomach, digestion, gastro, intestine, acidity, endoscopy',1,5),
('Cancer Care','cancer-care','cancer, oncology, oncologist, tumor, tumour, chemotherapy, radiation',1,6),
('Paediatric Medicine','paediatric-medicine','child, children, kids, baby, pediatric, paediatrician',1,7),
('Urology','urology','kidney stone, prostate, urinary, bladder, prostate cancer, kidney cancer',1,8),
('Medical Oncology','medical-oncology','cancer, oncology, chemotherapy, immunotherapy, tumor, oncologist',0,10),
('Surgical Oncology','surgical-oncology','cancer, oncology, tumor surgery, cancer surgery, oncosurgeon',0,11),
('Radiation Oncology','radiation-oncology','cancer, oncology, radiotherapy, radiation therapy, tumor',0,12),
('Haemato-Oncology','haemato-oncology','blood cancer, leukemia, lymphoma, myeloma, cancer, bone marrow transplant',0,13),
('Gynaecologic Oncology','gynaecologic-oncology','cancer, ovarian cancer, cervical cancer, uterine cancer, breast cancer, oncology',0,14),
('Head And Neck Oncology','head-and-neck-oncology','cancer, oral cancer, throat cancer, thyroid cancer, oncology',0,15),
('Gastrointestinal Oncology','gastrointestinal-oncology','cancer, liver cancer, stomach cancer, colon cancer, pancreatic cancer, oncology',0,16),
('Hepatology & Liver Transplant Hepatology','hepatology-liver-transplant','liver, liver cancer, hepatitis, cirrhosis, liver transplant, cancer',0,17),
('Breast Oncology','breast-oncology','breast cancer, cancer, mammography, oncology',0,18),
('Neuro Oncology','neuro-oncology','brain tumor, brain cancer, cancer, oncology',0,19),
('General Medicine','general-medicine','fever, physician, diabetes, infection, general physician',0,20),
('General Surgery','general-surgery','surgery, hernia, appendix, gallbladder, laparoscopic',0,21),
('General & Gi Surgery','general-gi-surgery','surgery, gi surgery, hernia, gallbladder, intestine',0,22),
('Gynaecology','gynaecology','women, pregnancy, obstetrics, pcos, gynecology, maternity',0,23),
('Geriatric Medicine','geriatric-medicine','elderly, old age, senior citizen',0,24),
('Haematology','haematology','blood, anaemia, platelets, thalassemia, hemophilia',0,25),
('Headache & Facial Pain','headache-facial-pain','headache, migraine, facial pain, trigeminal neuralgia',0,26),
('Infectious Diseases','infectious-diseases','infection, fever, tuberculosis, hiv, dengue, malaria',0,27),
('Imaging & Nuclear Medicine','imaging-nuclear-medicine','mri, ct scan, pet scan, radiology, x-ray, nuclear medicine',0,28),
('Interventional & Endovascular Radiology','interventional-endovascular-radiology','embolisation, angioplasty, radiology, liver cancer treatment, tace',0,29),
('Anaesthesiology','anaesthesiology','anesthesia, anaesthetist, pain management, icu',0,30),
('Dermatology','dermatology','skin, hair, acne, allergy, cosmetology',0,31),
('ENT','ent','ear, nose, throat, hearing, sinus, tonsil',0,32),
('Ophthalmology','ophthalmology','eye, vision, cataract, lasik, retina',0,33),
('Psychiatry','psychiatry','mental health, depression, anxiety, psychiatrist, therapy',0,34),
('Pulmonology','pulmonology','lungs, asthma, copd, breathing, chest, lung cancer',0,35),
('Endocrinology','endocrinology','diabetes, thyroid, hormones, obesity',0,36),
('Neurosurgery','neurosurgery','brain surgery, spine surgery, brain tumor',0,37),
('Plastic & Reconstructive Surgery','plastic-reconstructive-surgery','cosmetic, burns, reconstruction, breast reconstruction',0,38),
('Dental Sciences','dental-sciences','teeth, dentist, oral, implants, orthodontics',0,39),
('Paediatric Critical Care Medicine','paediatric-critical-care','nicu, picu, child icu, newborn',0,40);

INSERT INTO doctors (slug,name,designation,experience_years,qualifications,expertise,location,about,education,work_experience,treatments,awards,memberships,languages,opd_timings,phone,whatsapp,is_pinned,pin_order) VALUES
('dr-anil-sharma','Dr. Anil Sharma','Senior Consultant, Cardiology',22,'MBBS, MD (Medicine), DM (Cardiology)','Interventional Cardiology | Heart Failure | Coronary Angioplasty','CarePlus Hospital - Noida','Dr. Anil Sharma is a senior interventional cardiologist with over two decades of experience in complex angioplasty, structural heart procedures and preventive cardiology.\n\nHe has performed more than 8,000 cardiac procedures and is known for his patient-first, evidence-based approach.','MBBS - AIIMS, New Delhi\nMD (Medicine) - PGIMER, Chandigarh\nDM (Cardiology) - AIIMS, New Delhi','Senior Consultant, CarePlus Hospital (2012 - Present)\nConsultant Cardiologist, Max Healthcare (2005 - 2012)','Coronary Angioplasty\nBypass Surgery Evaluation\nPacemaker Implantation\nHeart Failure Management\nPreventive Cardiology','Best Interventional Cardiologist Award 2019\nFellow, European Society of Cardiology','Cardiological Society of India\nEuropean Society of Cardiology','English, Hindi','Mon - Fri : 10:00 AM - 2:00 PM\nSat : 10:00 AM - 12:00 PM','+91 98765 00001','919876500001',1,1),
('dr-meera-nair','Dr. Meera Nair','Director, Medical Oncology',18,'MBBS, MD (Internal Medicine), DM (Medical Oncology)','Breast Cancer | Liver Cancer | Immunotherapy | Targeted Therapy','CarePlus Cancer Institute','Dr. Meera Nair leads the medical oncology programme and specialises in personalised cancer treatment using targeted therapy and immunotherapy.','MBBS - Kasturba Medical College\nMD - CMC Vellore\nDM (Medical Oncology) - Tata Memorial Centre','Director, CarePlus Cancer Institute (2016 - Present)\nConsultant, Tata Memorial Hospital (2008 - 2016)','Chemotherapy\nImmunotherapy\nTargeted Therapy\nBreast Cancer Treatment\nLiver Cancer Treatment','Oncology Excellence Award 2021','ESMO\nIndian Society of Medical and Paediatric Oncology','English, Hindi, Malayalam','Mon - Sat : 11:00 AM - 4:00 PM','+91 98765 00002','919876500002',1,2),
('dr-rohan-mehta','Dr. Rohan Mehta','Senior Consultant, Surgical Oncology',15,'MBBS, MS (General Surgery), MCh (Surgical Oncology)','Gastrointestinal Cancer Surgery | Liver Cancer Surgery | Robotic Oncosurgery','CarePlus Cancer Institute','Dr. Rohan Mehta is a surgical oncologist focused on minimally invasive and robotic surgery for gastrointestinal and hepatobiliary cancers.','MBBS - Grant Medical College\nMS - KEM Hospital\nMCh (Surgical Oncology) - Tata Memorial Centre','Senior Consultant, CarePlus Cancer Institute (2015 - Present)','Liver Cancer Surgery\nColorectal Cancer Surgery\nRobotic Surgery\nHIPEC','','ASCO, ISO','English, Hindi, Marathi','Tue - Sat : 10:00 AM - 1:00 PM','+91 98765 00003','919876500003',1,3),
('dr-priya-kapoor','Dr. Priya Kapoor','Consultant, Radiation Oncology',12,'MBBS, MD (Radiotherapy)','Stereotactic Radiotherapy | IMRT | Head and Neck Cancer','CarePlus Cancer Institute','Dr. Priya Kapoor delivers precise radiation treatment using advanced IMRT, IGRT and stereotactic techniques.','MBBS - Lady Hardinge Medical College\nMD (Radiotherapy) - AIIMS','Consultant, CarePlus Cancer Institute (2018 - Present)','IMRT\nIGRT\nStereotactic Radiosurgery\nBrachytherapy','','ESTRO, AROI','English, Hindi','Mon - Fri : 9:00 AM - 1:00 PM','+91 98765 00004','919876500004',0,0),
('dr-sanjay-gupta','Dr. Sanjay Gupta','Head of Nephrology',20,'MBBS, MD, DM (Nephrology)','Kidney Transplant | Dialysis | Chronic Kidney Disease','CarePlus Hospital - Noida','Dr. Sanjay Gupta heads the nephrology and kidney transplant unit with a focus on preserving kidney function and safe transplantation.','MBBS - MAMC Delhi\nMD - AIIMS\nDM (Nephrology) - SGPGI Lucknow','Head of Nephrology, CarePlus Hospital (2010 - Present)','Kidney Transplant\nHaemodialysis\nPeritoneal Dialysis\nCKD Clinic','Excellence in Transplantation 2018','Indian Society of Nephrology','English, Hindi','Mon - Sat : 9:00 AM - 12:00 PM','+91 98765 00005','919876500005',1,4),
('dr-kavita-rao','Dr. Kavita Rao','Senior Consultant, Orthopaedics',17,'MBBS, MS (Orthopaedics), Fellowship in Joint Replacement','Knee Replacement | Hip Replacement | Sports Injury','CarePlus Hospital - Noida','Dr. Kavita Rao is an orthopaedic surgeon specialising in robotic-assisted joint replacement and sports medicine.','MBBS - JIPMER\nMS (Orthopaedics) - AIIMS\nFellowship - Sydney, Australia','Senior Consultant, CarePlus Hospital (2014 - Present)','Total Knee Replacement\nHip Replacement\nArthroscopy\nSports Injury','','Indian Orthopaedic Association','English, Hindi, Telugu','Mon - Fri : 2:00 PM - 6:00 PM','+91 98765 00006','919876500006',1,5),
('dr-vikram-singh','Dr. Vikram Singh','Consultant, Neurology',14,'MBBS, MD, DM (Neurology)','Stroke | Epilepsy | Headache & Migraine | Movement Disorders','CarePlus Hospital - Noida','Dr. Vikram Singh treats a wide range of neurological conditions with an emphasis on stroke care and epilepsy management.','MBBS - KGMU Lucknow\nMD - PGIMER\nDM (Neurology) - NIMHANS','Consultant Neurologist, CarePlus Hospital (2016 - Present)','Stroke Thrombolysis\nEpilepsy Management\nMigraine Clinic\nParkinson Disease','','Indian Academy of Neurology','English, Hindi, Punjabi','Mon - Sat : 4:00 PM - 7:00 PM','+91 98765 00007','919876500007',1,6),
('dr-ananya-iyer','Dr. Ananya Iyer','Senior Consultant, Paediatrics',16,'MBBS, MD (Paediatrics), DCH','Newborn Care | Childhood Infections | Vaccination | Growth & Development','CarePlus Women & Child Centre','Dr. Ananya Iyer is a caring paediatrician who partners with parents to keep children healthy from birth through adolescence.','MBBS - Madras Medical College\nMD (Paediatrics) - AIIMS\nDCH - London','Senior Consultant, CarePlus (2013 - Present)','Vaccination\nNewborn Screening\nGrowth Monitoring\nPaediatric Asthma','','Indian Academy of Paediatrics','English, Hindi, Tamil','Mon - Sat : 9:00 AM - 1:00 PM','+91 98765 00008','919876500008',1,7),
('dr-arjun-malhotra','Dr. Arjun Malhotra','Consultant, Urology',13,'MBBS, MS, MCh (Urology)','Kidney Stones | Prostate Cancer | Laser Urology | Andrology','CarePlus Hospital - Noida','Dr. Arjun Malhotra specialises in minimally invasive and laser procedures for stones, prostate disease and urological cancers.','MBBS - Maulana Azad Medical College\nMS - AIIMS\nMCh (Urology) - SGPGI','Consultant Urologist, CarePlus Hospital (2017 - Present)','RIRS & PCNL\nHoLEP Laser Prostate Surgery\nUrological Cancer Surgery','','Urological Society of India','English, Hindi','Mon - Fri : 11:00 AM - 3:00 PM','+91 98765 00009','919876500009',0,0),
('dr-neha-verma','Dr. Neha Verma','Senior Consultant, Gastroenterology & Hepatology',15,'MBBS, MD, DM (Gastroenterology)','Liver Diseases | Endoscopy | Liver Transplant Hepatology | IBD','CarePlus Hospital - Noida','Dr. Neha Verma manages complex liver and digestive disorders and runs the advanced endoscopy suite.','MBBS - AIIMS\nMD - PGIMER\nDM (Gastroenterology) - AIIMS','Senior Consultant, CarePlus Hospital (2015 - Present)','Therapeutic Endoscopy\nHepatitis Management\nCirrhosis Care\nLiver Transplant Evaluation','','Indian National Association for Study of the Liver','English, Hindi','Mon - Sat : 10:00 AM - 1:00 PM','+91 98765 00010','919876500010',0,0),
('dr-farhan-ali','Dr. Farhan Ali','Consultant, Haemato-Oncology',11,'MBBS, MD, DM (Clinical Haematology)','Leukaemia | Lymphoma | Bone Marrow Transplant','CarePlus Cancer Institute','Dr. Farhan Ali treats blood cancers and disorders and is part of the bone marrow transplant team.','MBBS - Aligarh Muslim University\nMD - AIIMS\nDM - CMC Vellore','Consultant, CarePlus Cancer Institute (2019 - Present)','Bone Marrow Transplant\nLeukaemia Treatment\nLymphoma Treatment','','Indian Society of Haematology','English, Hindi, Urdu','Tue - Sat : 2:00 PM - 5:00 PM','+91 98765 00011','919876500011',0,0),
('dr-sunita-bose','Dr. Sunita Bose','Senior Consultant, Gynaecologic Oncology',19,'MBBS, MS (Obstetrics & Gynaecology), MCh (Gynaecologic Oncology)','Ovarian Cancer | Cervical Cancer | Uterine Cancer | Robotic Surgery','CarePlus Cancer Institute','Dr. Sunita Bose is a gynaecologic oncologist with extensive experience in surgical treatment of cancers of the female reproductive tract.','MBBS - Calcutta Medical College\nMS - AIIMS\nMCh - Tata Memorial Centre','Senior Consultant, CarePlus Cancer Institute (2014 - Present)','Cytoreductive Surgery\nRobotic Hysterectomy\nFertility-sparing Cancer Surgery','','International Gynecologic Cancer Society','English, Hindi, Bengali','Mon - Fri : 10:00 AM - 2:00 PM','+91 98765 00012','919876500012',0,0);

INSERT INTO doctor_specialties (doctor_id, specialty_id)
SELECT d.id, s.id FROM doctors d JOIN specialties s ON
 (d.slug='dr-anil-sharma' AND s.slug IN ('cardiology')) OR
 (d.slug='dr-meera-nair' AND s.slug IN ('cancer-care','medical-oncology','breast-oncology','gastrointestinal-oncology')) OR
 (d.slug='dr-rohan-mehta' AND s.slug IN ('cancer-care','surgical-oncology','gastrointestinal-oncology')) OR
 (d.slug='dr-priya-kapoor' AND s.slug IN ('cancer-care','radiation-oncology','head-and-neck-oncology')) OR
 (d.slug='dr-sanjay-gupta' AND s.slug IN ('nephrology')) OR
 (d.slug='dr-kavita-rao' AND s.slug IN ('orthopaedics')) OR
 (d.slug='dr-vikram-singh' AND s.slug IN ('neurology','headache-facial-pain')) OR
 (d.slug='dr-ananya-iyer' AND s.slug IN ('paediatric-medicine')) OR
 (d.slug='dr-arjun-malhotra' AND s.slug IN ('urology')) OR
 (d.slug='dr-neha-verma' AND s.slug IN ('gastro-sciences','hepatology-liver-transplant')) OR
 (d.slug='dr-farhan-ali' AND s.slug IN ('cancer-care','haemato-oncology','haematology')) OR
 (d.slug='dr-sunita-bose' AND s.slug IN ('cancer-care','gynaecologic-oncology'));

INSERT INTO banners (title,image,alt,link,button_text,sort_order) VALUES
('Expert care','demo/banner-1.svg','Expert doctors ready to help','doctors.php','Find a Doctor',1),
('Cancer care','demo/banner-2.svg','Advanced cancer care institute','doctors.php?q=cancer','Explore Cancer Care',2),
('Plain banner (no link)','demo/banner-3.svg','Hospital campus banner – no link, so no button is shown',NULL,NULL,3);

INSERT INTO ads (title,image,alt,link,button_text,sort_order) VALUES
('Health checkup','demo/ad-1.svg','Master health checkup package','contact.php','Book a Checkup',1);

INSERT INTO gallery (title,image,alt,is_pinned,sort_order) VALUES
('Reception','demo/gallery-1.svg','Hospital reception area',1,1),
('Operation theatre','demo/gallery-2.svg','Modern operation theatre',1,2),
('Patient room','demo/gallery-3.svg','Comfortable private patient room',1,3),
('Diagnostics lab','demo/gallery-4.svg','Advanced diagnostics laboratory',1,4),
('Pharmacy','demo/gallery-5.svg','In-house pharmacy',1,5),
('Cafeteria','demo/gallery-6.svg','Hospital cafeteria',0,6);


INSERT INTO testimonials (name,subtitle,message,rating,sort_order) VALUES
('Rakesh Kumar','Cardiology patient','The entire team was caring and professional. My angioplasty was explained step by step and I was home in two days.',5,1),
('Sunita Devi','Mother of a paediatric patient','Dr. Iyer was wonderfully patient with my daughter. Booking the appointment online was quick and easy.',5,2),
('Mohammed Imran','Oncology patient family','From diagnosis to treatment the care team supported us at every step. We are grateful.',5,3),
('Anjali Shah','Orthopaedics patient','My knee replacement was painless and recovery was faster than I expected. Highly recommended.',4,4);

INSERT INTO blogs (slug,title,excerpt,content,author,created_at) VALUES
('10-heart-healthy-habits','10 heart-healthy habits you can start today','Small daily choices make a big difference to your cardiovascular health. Here is where to begin.','Heart disease remains a leading cause of death, but most risk factors are in your control.\n\nStart with regular movement, a balanced plate, enough sleep and annual health checks. Avoid tobacco and limit alcohol.\n\nIf you have a family history of heart disease, speak to a cardiologist about screening.','Dr. Anil Sharma','2026-10-01 10:00:00'),
('early-signs-of-cancer','Early signs of cancer you should never ignore','Detecting cancer early dramatically improves outcomes. Learn which symptoms need a prompt check-up.','Persistent cough, unexplained weight loss, lumps, non-healing sores or unusual bleeding should always be evaluated.\n\nRegular screening such as mammography, Pap smear and colonoscopy can find cancer before symptoms appear.','Dr. Meera Nair','2026-10-05 10:00:00'),
('kidney-care-tips','Kidney care: simple tips to protect your kidneys','Your kidneys work 24x7. Here is how to keep them healthy for life.','Stay hydrated, keep blood pressure and blood sugar under control, avoid over-the-counter painkillers and get a yearly kidney function test if you are at risk.','Dr. Sanjay Gupta','2026-10-09 10:00:00'),
('child-vaccination-guide','A parent\'s guide to child vaccinations','Which vaccines does your child need, and when? A simple schedule for parents.','Vaccines protect children from serious diseases. Follow the national immunisation schedule and keep your child\'s vaccination card updated.\n\nTalk to your paediatrician about optional vaccines.','Dr. Ananya Iyer','2026-10-12 10:00:00'),
('joint-pain-relief','When is joint pain a sign you need an orthopaedic consult?','Not all joint pain is normal ageing. Know the red flags.','Swelling, night pain, stiffness that lasts for more than an hour in the morning or reduced movement should be checked by an orthopaedic specialist.','Dr. Kavita Rao','2026-10-15 10:00:00');

INSERT INTO events (title,image,alt,event_date,location,description,is_popup) VALUES
('Free Heart Check-up Camp','demo/event-1.svg','Free heart check-up camp banner','2026-11-10','CarePlus Hospital, Noida','Free ECG, BP and cardiology consultation for everyone. Registration is open.',1),
('Cancer Awareness Walk','demo/event-2.svg','Cancer awareness walk banner','2026-11-22','Sector 62 Park, Noida','Join our doctors and survivors for a walk to spread awareness about early detection.',0),
('Diabetes Care Workshop','demo/event-3.svg','Diabetes care workshop banner','2026-12-05','CarePlus Auditorium','Learn diet, exercise and medication tips from our endocrinologists.',0);

INSERT INTO popups (title,description,image,link,button_text,delay_seconds,is_active) VALUES
('Master Health Checkup','Comprehensive packages starting at just ₹1,999.','demo/popup-1.svg','contact.php','Book Now',6,1);

INSERT INTO about_sections (section_type,title,content,sort_order) VALUES
('value','Compassion','We treat every patient with empathy, dignity and respect.',1),
('value','Excellence','We pursue the highest clinical standards and continuous learning.',2),
('value','Integrity','Honest advice, transparent pricing and ethical practice always.',3),
('value','Innovation','We adopt proven new technology that improves outcomes.',4),
('why','Multi-speciality expertise','50+ specialities under one roof so you never have to search for the right doctor.',1),
('why','24x7 emergency care','Round-the-clock emergency, ICU and ambulance services.',2),
('why','Advanced technology','Robotic surgery, advanced imaging and a fully digital hospital.',3),
('why','Patient-first process','Easy online booking, cashless insurance support and clear communication.',4),
('milestone','1999','Founded as a 50-bed community hospital.',1),
('milestone','2008','Opened the first dedicated cancer institute.',2),
('milestone','2016','Launched robotic surgery and the kidney transplant programme.',3),
('milestone','2024','Crossed 2000 empanelled specialist doctors.',4);

INSERT INTO bot_faqs (keywords,question,answer) VALUES
('appointment, book, booking, consult','How do I book an appointment?','Open the <a href="doctors.php">Our Doctors</a> page, choose a doctor and click <b>Book Appointment</b>. Your request will be sent to the doctor on WhatsApp.'),
('timing, hours, open, time','What are your timings?','OPD runs Mon - Sat, 8:00 AM - 8:00 PM. Emergency services are open 24x7.'),
('emergency, ambulance','Emergency / ambulance','For emergencies please call us immediately using the green call button on this page.'),
('address, location, where, direction','Where are you located?','You will find our address and map on the <a href="contact.php">Contact</a> page.'),
('cancer, oncology','Cancer treatment','Search "cancer" on the <a href="doctors.php?q=cancer">Our Doctors</a> page to see all oncology specialists.'),
('insurance, cashless, tpa','Do you accept insurance?','Yes, we support cashless treatment with most major insurers. Please contact our front desk for details.');

-- ---- Leadership (real data from the 2019 directory) ----
INSERT INTO member_groups (id,name,slug,layout,show_term,intro,sort_order) VALUES
(1,'Directory Committee','directory-committee','org',0,'The people who guide and govern our directory and association.',1),
(2,'Patrons','patrons','grid',0,'Senior members whose guidance and support we gratefully acknowledge.',2),
(3,'Past Presidents','past-presidents','grid',1,'Presidents who have led the association since 1994.',3);
INSERT INTO designations (id,name,tier,sort_order) VALUES
(1,'Chairman',1,1),
(2,'Co-Chairman',2,2),
(3,'Director Advt.',3,3),
(4,'Director Finance',3,4),
(5,'Director Admn.',3,5),
(6,'Patron',4,6),
(7,'President',5,7);
INSERT INTO members (id,slug,name,message,image,is_featured,sort_order) VALUES
(1,'manikant-singhal','Dr. Manikant Singhal','Dear friends\n\nIt\'s an honour for me to present this 2019 edition of the directory of Indian Medical Association Rohini zone. There was an acute need for updation of the last directory in view of fast expansion in last 2 years.\n\nIn the era of Google and easy availability of Internet, a print directory may seem to be a futile exercise. But this compendium gives us a feeling of belonging to an association.\n\nIt has been a "task extra ordinary" to compile all the data from all members and we have succeeded to do this to a large extent. However there might be some errors and omissions which could not be corrected. I request all members to communicate such errors to the office so that corrections can be taken care of. An eversion of the directory will be available to members soon.\n\nI am thankful to all my team of office bearers and Mr Alok Agrawal for their kind cooperation and support in bringing out this directory. I am also thankful to all members and advertisers who have given us funds to bring out this document in present shape.\n\nI hope this will serve the purpose of members for their day to day need.\n\nWith warm regards\n\nDr. M K Singhal\nChairman, Directory Committee','members/manikant-singhal.jpg',1,1),
(2,'vikas-sharma','Dr. Vikas Sharma',NULL,'members/vikas-sharma.jpg',1,2),
(3,'rakesh-bindal','Dr. Rakesh Bindal',NULL,'members/rakesh-bindal.jpg',1,3),
(4,'naveen-rana','Dr. Naveen Rana',NULL,'members/naveen-rana.jpg',1,4),
(5,'ruchi-singhal','Dr. Ruchi Singhal',NULL,'members/ruchi-singhal.jpg',1,5),
(6,'rupesh-sharma','Dr. Rupesh Sharma',NULL,'members/rupesh-sharma.jpg',1,6),
(7,'amardeep-sachdeva','Dr. Amardeep Sachdeva',NULL,'members/amardeep-sachdeva.jpg',1,7),
(8,'kd-tiwari','Dr. K. D. Tiwari',NULL,'members/kd-tiwari.jpg',0,8),
(9,'ajay-gambhir','Dr. Ajay Gambhir',NULL,'members/ajay-gambhir.jpg',0,9),
(10,'rakesh-gupta','Dr. Rakesh Gupta',NULL,'members/rakesh-gupta.jpg',0,10),
(11,'vp-thakral','Dr. V. P. Thakral',NULL,'members/vp-thakral.jpg',0,11),
(12,'vk-kohli','Dr. V. K. Kohli',NULL,'members/vk-kohli.jpg',0,12),
(13,'jk-khatri','Dr. J. K. Khatri',NULL,'members/jk-khatri.jpg',0,13),
(14,'rajiv-chawla','Dr. Rajiv Chawla',NULL,'members/rajiv-chawla.jpg',0,14),
(15,'arinjaya-jain','Dr. Arinjaya Jain',NULL,'members/arinjaya-jain.jpg',0,15),
(16,'ravi-gupta','Dr. Ravi Gupta',NULL,'members/ravi-gupta.jpg',0,16),
(17,'tarun-dubey','Dr. Tarun Dubey',NULL,'members/tarun-dubey.jpg',0,17),
(18,'amareshwar-narayan','Dr. Amareshwar Narayan',NULL,'members/amareshwar-narayan.jpg',0,18),
(19,'atul-goel','Dr. Atul Goel',NULL,'members/atul-goel.jpg',0,19),
(20,'gp-cally','Dr. G. P. Cally',NULL,'members/gp-cally.jpg',0,20),
(21,'gp-kaushal','Dr. G. P. Kaushal',NULL,'members/gp-kaushal.jpg',0,21),
(22,'kuldeep-singh','Dr. Kuldeep Singh',NULL,'members/kuldeep-singh.jpg',0,22);
INSERT INTO member_roles (member_id,group_id,designation_id,term,sort_order) VALUES
(1,1,1,NULL,1),
(2,1,2,NULL,2),
(3,1,2,NULL,3),
(4,1,3,NULL,4),
(5,1,4,NULL,5),
(6,1,5,NULL,6),
(7,1,4,NULL,7),
(8,2,6,NULL,1),
(9,2,6,NULL,2),
(10,2,6,NULL,3),
(11,2,6,NULL,4),
(12,2,6,NULL,5),
(8,3,7,'1994-1995 & 2014-2015',1),
(9,3,7,'1995-1996',2),
(13,3,7,'1996-1997 & 2001-2002',3),
(11,3,7,'1997-1998',4),
(12,3,7,'1998-1999 & 2004-2005',5),
(14,3,7,'1999-2000',6),
(15,3,7,'2000-2001',7),
(16,3,7,'2002-2003',8),
(17,3,7,'2003-2004',9),
(10,3,7,'2005-2006',10),
(18,3,7,'2006-2007',11),
(1,3,7,'2007-2008',12),
(19,3,7,'2008-2009 & 2016-2017',13),
(20,3,7,'2009-2010',14),
(21,3,7,'2010-2012',15),
(5,3,7,NULL,16),
(7,3,7,NULL,17),
(22,3,7,'2015-2016',18),
(2,3,7,'2017-2019',19),
(3,3,7,'2019-2020',20);

-- ---- Navigation ----
INSERT INTO menu_items (id,location,parent_id,label,url,sort_order) VALUES
(1,'header',NULL,'Home','/',1),
(2,'header',NULL,'About Us','about.php',2),
(3,'header',NULL,'Our Doctors','doctors.php',3),
(4,'header',NULL,'Our Team','team/directory-committee',4),
(5,'header',NULL,'Media','gallery.php',5),
(6,'header',NULL,'Blog','blog.php',6),
(7,'header',NULL,'Contact Us','contact.php',7),
(8,'header',4,'Directory Committee','team/directory-committee',1),
(9,'header',4,'Patrons','team/patrons',2),
(10,'header',4,'Past Presidents','team/past-presidents',3),
(11,'header',4,'Chairman\'s Message','message.php',4),
(12,'header',5,'Photo Gallery','gallery.php',1),
(13,'header',5,'Videos','videos.php',2),
(14,'header',5,'Events','events.php',3),
(15,'footer',NULL,'Home','/',1),
(16,'footer',NULL,'About Us','about.php',2),
(17,'footer',NULL,'Our Doctors','doctors.php',3),
(18,'footer',NULL,'Directory Committee','team/directory-committee',4),
(19,'footer',NULL,'Gallery','gallery.php',5),
(20,'footer',NULL,'Events','events.php',6),
(21,'footer',NULL,'Blog','blog.php',7),
(22,'footer',NULL,'Contact Us','contact.php',8),
(23,'footer',NULL,'Privacy Policy','p/privacy-policy',9);

-- ---- Home page sections ----
INSERT INTO home_sections (id,skey,label,eyebrow,title,subtitle,btn_text,btn_link,sort_order) VALUES
(1,'hero','Hero banner slider',NULL,NULL,NULL,NULL,NULL,1),
(2,'search','Quick doctor search',NULL,NULL,NULL,NULL,NULL,2),
(12,'stats','Hospital stats counters',NULL,NULL,NULL,NULL,NULL,3),
(3,'about','About section','About Us',NULL,NULL,'Know More','about.php',4),
(13,'specialties','Specialities grid','Departments','Our Specialities','Expert care across every discipline – pick one to find your doctor.','All Doctors','doctors.php',5),
(4,'doctors','Doctors slider (pinned doctors)','Our Specialists','Meet Our Doctors','Consult experienced specialists across every discipline.','View All Doctors','doctors.php',6),
(14,'emergency','Emergency helpline strip',NULL,'Medical emergency? We are here 24x7','Call our helpline any time – ambulance, ICU and emergency doctors on standby.',NULL,NULL,7),
(15,'why','Why choose us (cards)','Why Us','Why Choose Us','What makes us the trusted choice for families.',NULL,NULL,8),
(16,'steps','How it works (steps)','Simple Process','How to Book Your Visit','Four easy steps from search to consultation.','Book Appointment',NULL,9),
(5,'ads','Advertisement strip',NULL,NULL,NULL,NULL,NULL,10),
(6,'gallery','Gallery slider (pinned photos)','Gallery','Inside Our Hospital','A glimpse of our facilities and community.','View Gallery','gallery.php',11),
(7,'videos','Video slider (pinned videos)','Videos','Watch & Learn','Talks, awareness sessions and health tips.','All Videos','videos.php',12),
(8,'committee','Committee members','Leadership','Our Committee','Meet the people who guide the association.','Full Committee','team/directory-committee',13),
(17,'events','Events & health camps','Events','Events & Health Camps','Upcoming camps, workshops and recent highlights.','All Events','events.php',14),
(9,'testimonials','Testimonials','Testimonials','What People Say','Kind words from the people we serve.',NULL,NULL,15),
(10,'blogs','Latest blogs (4)','Health Blog','Latest From Our Blog','Health advice and news from our doctors.','All Articles','blog.php',16),
(18,'faq','FAQ accordion','FAQ','Frequently Asked Questions','Quick answers before you visit.',NULL,NULL,17),
(19,'visit','Visit us (address + map)','Find Us','Visit Our Hospital','Easy to reach – get directions in one tap.',NULL,NULL,18),
(11,'cta','Call-to-action banner',NULL,NULL,NULL,NULL,NULL,19);

INSERT IGNORE INTO settings (skey, svalue) VALUES
('home_steps', 'Find your doctor | Search by name, speciality or condition.\nBook an appointment | Choose a doctor and send your request in a minute.\nWe confirm your slot | Our care team calls or WhatsApps you to confirm the time.\nVisit & get treated | Come at your slot and meet your doctor without the long wait.'),
('home_faq', 'How do I book an appointment? | Click “Book Appointment”, choose your doctor and share your details – our team will confirm your slot shortly.\nIs emergency care available at night? | Please call our emergency helpline shown on this page – our team will guide you immediately.\nCan you help with insurance or cashless treatment? | Our team can guide you on insurance support. Please call or WhatsApp us before your visit.\nWhat should I carry for my first visit? | A photo ID, previous reports and prescriptions, and your insurance card if you have one.');

-- ---- Sample custom page (edit or delete in Admin > Pages) ----
INSERT INTO pages (slug,title,subtitle,content,meta_description) VALUES ('privacy-policy','Privacy Policy','How we handle the information you share with us','Your privacy matters to us. This page explains in plain language what information we collect through this website and how we use it.\n\nInformation we collect: details you submit in appointment requests and the contact form (name, phone, email, message). We use them only to respond to you.\n\nSharing: appointment details are shared only with the doctor you chose and our care team. We do not sell your information.\n\nContact us any time to correct or remove your details.','How this website collects and uses your information.');
