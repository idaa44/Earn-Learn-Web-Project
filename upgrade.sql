USE `earn&learndb`;

-- 1) Schema updates for JOB_POSTING 
ALTER TABLE `JOB_POSTING`
  ADD `WorkingEndDate` DATE NULL,
  ADD `Responsibilities` VARCHAR(1000) NOT NULL DEFAULT '',
  ADD `Qualifications` VARCHAR(1000) NOT NULL DEFAULT '';

-- 2) Profile photo column for PTJ_EMPLOYEE 
ALTER TABLE `PTJ_EMPLOYEE`
  ADD `ProfileImage` VARCHAR(255) NULL;

-- 3) Sample data for the new job columns 
UPDATE `JOB_POSTING` SET
  `JobCategory`='AJK Program',
  `WorkingEndDate`=`WorkingDate`,
  `ApplicationDeadline`=`WorkingDate` - INTERVAL 3 DAY,
  `JobDescription`='Support the promotion, logistics and management of university reading initiatives and literacy awareness programmes.',
  `Responsibilities`='Set up the event area, guide participants, and help with registration and tidying up.',
  `Requirements`='Able to work as part of a team and arrive on time.',
  `Qualifications`='Active UTeM student with good communication skills.'
WHERE `JobID`=1;

UPDATE `JOB_POSTING` SET
  `JobCategory`='AJK Sukan',
  `WorkingEndDate`=`WorkingDate`,
  `ApplicationDeadline`=`WorkingDate` - INTERVAL 3 DAY,
  `JobDescription`='Assist with venue preparation, event coordination and participant management for the inter-faculty games.',
  `Responsibilities`='Prepare the venue, guide teams and assist the program manager.',
  `Requirements`='Physically fit and able to stand for long periods.',
  `Qualifications`='Experience in sports or student events is an advantage.'
WHERE `JobID`=2;

UPDATE `JOB_POSTING` SET
  `JobCategory`='Medical & First Aid',
  `WorkingEndDate`=`WorkingDate`,
  `ApplicationDeadline`=`WorkingDate` - INTERVAL 3 DAY,
  `JobDescription`='Provide first-aid support and basic medical assistance during the Colour Fun Run.',
  `Responsibilities`='Monitor the route, give first aid and report incidents to the committee.',
  `Requirements`='Basic first-aid knowledge.',
  `Qualifications`='First-aid certificate or training is preferred.'
WHERE `JobID`=3;

UPDATE `JOB_POSTING` SET
  `JobCategory`='Campaign & Volunteering',
  `WorkingEndDate`=`WorkingDate`,
  `ApplicationDeadline`=`WorkingDate` - INTERVAL 3 DAY,
  `JobDescription`='Help run the Go Green campaign activities at the library.',
  `Responsibilities`='Hand out materials and keep the activity area clean.',
  `Requirements`='Interested in environmental activities.',
  `Qualifications`=''
WHERE `JobID`=4;

UPDATE `JOB_POSTING` SET
  `JobCategory`='Learning Assistant',
  `WorkingEndDate`=`WorkingDate`,
  `ApplicationDeadline`=`WorkingDate` - INTERVAL 3 DAY,
  `JobDescription`='Assist lecturers and students with learning activities at the faculty.',
  `Responsibilities`='Support classroom activities and prepare learning materials.',
  `Requirements`='Good academic standing.',
  `Qualifications`='Diploma or degree student in a related programme.'
WHERE `JobID`=5;