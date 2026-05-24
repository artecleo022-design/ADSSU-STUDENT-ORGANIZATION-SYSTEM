-- Insert 15 Organizations total (Adding 5 more to the existing 10)
INSERT INTO organizations (org_name, description, logo) VALUES 
('Supreme Student Council', 'The highest student governing body in the university.', 'ssc_logo.png'),
('Computer Studies Society', 'Organization for IT and Computer Science students.', 'css_logo.png'),
('Junior Philippine Institute of Accountants', 'For accountancy and finance students.', 'jpia_logo.png'),
('Future Educators Club', 'For students taking up education degrees.', 'fec_logo.png'),
('Engineering Student Council', 'The core organization for engineering students.', 'esc_logo.png'),
('Agriculture Students Association', 'For agriculture and forestry majors.', 'asa_logo.png'),
('University Arts and Dance Troupe', 'The official arts and dance organization.', 'uadt_logo.png'),
('Red Cross Youth', 'Humanitarian and health-related student volunteer group.', 'rcy_logo.png'),
('Peer Facilitators Club', 'Students trained for basic counseling and peer support.', 'pfc_logo.png'),
('Debate and Speech Society', 'For students passionate about debate, public speaking, and discourse.', 'dss_logo.png'),
('Eco-Warriors Alliance', 'Dedicated to environmental preservation and campus greening projects.', 'eco_logo.png'),
('Sports & Athletics Guild', 'For student-athletes and sports enthusiasts across all disciplines.', 'sports_logo.png'),
('Cultural Harmony Society', 'Promoting diverse cultures and indigenous heritage through events.', 'culture_logo.png'),
('Mathematics Enthusiasts Circle', 'A community for students who love solving complex problems.', 'math_logo.png'),
('University Press (The Flame)', 'The official student publication and journalism organization.', 'press_logo.png');

-- Ensure applications table has reason column
ALTER TABLE applications ADD COLUMN IF NOT EXISTS reason TEXT NULL AFTER org_id;

-- Insert a default Sub Admin for testing (Username: subadmin, Password: admin123)
-- Password hash: $2y$10$w/X5u/UqN7vV3S.Q.Lw63.Y1m8t89f2J9s/b49J9G6M3q6sJ.R18e
INSERT INTO users (username, email, password, role, status) VALUES 
('subadmin', 'subadmin@adssu.edu.ph', '$2y$10$w/X5u/UqN7vV3S.Q.Lw63.Y1m8t89f2J9s/b49J9G6M3q6sJ.R18e', 'Sub Admin', 'Active');

-- Get the ID of the new user and link to organization ID 1
INSERT INTO subadmins (user_id, org_id, first_name, last_name) VALUES 
((SELECT id FROM users WHERE username = 'subadmin'), 1, 'John', 'Subadmin');

