-- DoctorHub: new home sections (stats, specialities, emergency strip, why-us, steps, events, FAQ, visit-us map).
-- Run ONCE in phpMyAdmin on your existing `doctor_hub` database. Nothing is deleted; it is safe to run again.
-- Afterwards delete the files in the /cache folder (or just press Save on any admin page) so the home page picks up the new sections.
USE `doctor_hub`;

INSERT INTO home_sections (skey,label,eyebrow,title,subtitle,btn_text,btn_link,sort_order,is_active) VALUES
('stats','Hospital stats counters',NULL,NULL,NULL,NULL,NULL,3,1),
('specialties','Specialities grid','Departments','Our Specialities','Expert care across every discipline – pick one to find your doctor.','All Doctors','doctors.php',5,1),
('emergency','Emergency helpline strip',NULL,'Medical emergency? We are here 24x7','Call our helpline any time – ambulance, ICU and emergency doctors on standby.',NULL,NULL,7,1),
('why','Why choose us (cards)','Why Us','Why Choose Us','What makes us the trusted choice for families.',NULL,NULL,8,1),
('steps','How it works (steps)','Simple Process','How to Book Your Visit','Four easy steps from search to consultation.','Book Appointment',NULL,9,1),
('events','Events & health camps','Events','Events & Health Camps','Upcoming camps, workshops and recent highlights.','All Events','events.php',14,1),
('faq','FAQ accordion','FAQ','Frequently Asked Questions','Quick answers before you visit.',NULL,NULL,17,1),
('visit','Visit us (address + map)','Find Us','Visit Our Hospital','Easy to reach – get directions in one tap.',NULL,NULL,18,1)
ON DUPLICATE KEY UPDATE label = VALUES(label);

-- Sample content for the two text-based sections (edit in Admin > Site Settings > Home page lists). Existing values are kept.
INSERT IGNORE INTO settings (skey, svalue) VALUES
('home_steps', 'Find your doctor | Search by name, speciality or condition.\nBook an appointment | Choose a doctor and send your request in a minute.\nWe confirm your slot | Our care team calls or WhatsApps you to confirm the time.\nVisit & get treated | Come at your slot and meet your doctor without the long wait.'),
('home_faq', 'How do I book an appointment? | Click “Book Appointment”, choose your doctor and share your details – our team will confirm your slot shortly.\nIs emergency care available at night? | Please call our emergency helpline shown on this page – our team will guide you immediately.\nCan you help with insurance or cashless treatment? | Our team can guide you on insurance support. Please call or WhatsApp us before your visit.\nWhat should I carry for my first visit? | A photo ID, previous reports and prescriptions, and your insurance card if you have one.');

-- Final order of the home page (lower = higher on the page). Skip this statement if you want to keep your own order and arrange the
-- new sections yourself in Admin > Home Sections.
UPDATE home_sections SET sort_order = CASE skey
  WHEN 'hero' THEN 1 WHEN 'search' THEN 2 WHEN 'stats' THEN 3 WHEN 'about' THEN 4 WHEN 'specialties' THEN 5 WHEN 'doctors' THEN 6
  WHEN 'emergency' THEN 7 WHEN 'why' THEN 8 WHEN 'steps' THEN 9 WHEN 'ads' THEN 10 WHEN 'gallery' THEN 11 WHEN 'videos' THEN 12
  WHEN 'committee' THEN 13 WHEN 'events' THEN 14 WHEN 'testimonials' THEN 15 WHEN 'blogs' THEN 16 WHEN 'faq' THEN 17 WHEN 'visit' THEN 18
  WHEN 'cta' THEN 19 ELSE sort_order END;
