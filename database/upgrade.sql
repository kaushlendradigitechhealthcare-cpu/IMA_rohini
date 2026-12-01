-- DoctorHub upgrade: redesigned committee module, menus, CMS pages, dynamic home sections
-- Run ONCE in phpMyAdmin on your existing `doctor_hub` database. Doctors, specialities, banners, gallery etc. are NOT touched.
-- NOTE: the old `team` table is replaced by Members / Groups / Designations (real directory data is seeded again).
USE `doctor_hub`;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS member_roles, members, member_groups, designations, menu_items, pages, home_sections;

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
(3,'about','About section','About Us',NULL,NULL,'Know More','about.php',3),
(4,'doctors','Doctors slider (pinned doctors)','Our Specialists','Meet Our Doctors','Consult experienced specialists across every discipline.','View All Doctors','doctors.php',4),
(5,'ads','Advertisement strip',NULL,NULL,NULL,NULL,NULL,5),
(6,'gallery','Gallery slider (pinned photos)','Gallery','Inside Our Hospital','A glimpse of our facilities and community.','View Gallery','gallery.php',6),
(7,'videos','Video slider (pinned videos)','Videos','Watch & Learn','Talks, awareness sessions and health tips.','All Videos','videos.php',7),
(8,'committee','Committee members','Leadership','Our Committee','Meet the people who guide the association.','Full Committee','team/directory-committee',8),
(9,'testimonials','Testimonials','Testimonials','What People Say','Kind words from the people we serve.',NULL,NULL,9),
(10,'blogs','Latest blogs (4)','Health Blog','Latest From Our Blog','Health advice and news from our doctors.','All Articles','blog.php',10),
(11,'cta','Call-to-action banner',NULL,NULL,NULL,NULL,NULL,11);

-- ---- Sample custom page (edit or delete in Admin > Pages) ----
INSERT INTO pages (slug,title,subtitle,content,meta_description) VALUES ('privacy-policy','Privacy Policy','How we handle the information you share with us','Your privacy matters to us. This page explains in plain language what information we collect through this website and how we use it.\n\nInformation we collect: details you submit in appointment requests and the contact form (name, phone, email, message). We use them only to respond to you.\n\nSharing: appointment details are shared only with the doctor you chose and our care team. We do not sell your information.\n\nContact us any time to correct or remove your details.','How this website collects and uses your information.');

-- keep the chairman message if you edited it in Site Settings
UPDATE members SET message = COALESCE((SELECT svalue FROM settings WHERE skey = 'chairman_message' LIMIT 1), message) WHERE id = 1;
DELETE FROM settings WHERE skey LIKE 'chairman\_%';
DROP TABLE IF EXISTS team;
SET FOREIGN_KEY_CHECKS = 1;
