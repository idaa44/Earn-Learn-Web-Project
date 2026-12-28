USE `earn&learndb`;

INSERT INTO `STUDENT` (`StudentMatric`, `StudentName`, `Email`, `Faculty`, `PhoneNumber`, `Password`, `Programme`) 
    VALUES  ('D032310245', 'Nur Aisyah Rahman', 'aisyah.rahman@student.utem.edu.my', 'FTMK', '012-3456781', '$2y$10$DfNApoxrVq8BdSBQmIUakuR5am2KeYydnUyjr9xX88Qw9tUSvPoY2', ' Diploma in Computer Science'),
            ('B042210189', 'Muhammad Hakim Zulkifli', 'hakim.zulkifli@student.utem.edu.my', 'FTKEK', '012-3456782', '$2y$10$DfNApoxrVq8BdSBQmIUakuR5am2KeYydnUyjr9xX88Qw9tUSvPoY2', 'Bachelor of Electronics Engineering'),
            ('B032310657', 'Siti Nur Athirah', 'athirah@student.utem.edu.my', 'FTMK', '012-3456783', '$2y$10$DfNApoxrVq8BdSBQmIUakuR5am2KeYydnUyjr9xX88Qw9tUSvPoY2', 'Bachelor in Software Engineering'),
            ('B065210321', 'Daniel Lim Wei Sheng', 'daniel.lim@student.utem.edu.my', 'FTMK', '012-3456784', '$2y$10$DfNApoxrVq8BdSBQmIUakuR5am2KeYydnUyjr9xX88Qw9tUSvPoY2', 'Bachelor of Information Technology');

INSERT INTO `HEPA` (`HEPAID`, `AdminName`, `Email`, `PhoneNumber`, `Password`)
    VALUES  (1, 'Siti Hajar Ahmad', 'siti.hajar@utem.edu.my', '06-2701001', '$2y$10$R415jV6qTa/.17N7.2mbjuRWkgClH4cTaX0735Ez5Fu84NREvNPwC');

INSERT INTO `PTJ` (`PTJID`, `HEPAID`, `PTJName`, `PTJCode`, `Representative`) 
    VALUES  (1, 1, 'Fakulti Teknologi Maklumat dan Komunikasi', 'FTMK', 'Dr. Farid Rahman'),
            (2, 1, 'Perpustakaan Laman Hikmah', 'PLH', 'En. Salman Osman'),
            (3, 1, 'Pusat Sukan UTeM', 'PSU', 'En. Hakim Zainal');

INSERT INTO `PTJ_EMPLOYEE` (`PTJEmployeeID`, `PTJID`, `PTJEmployeeName`, `Email`, `PhoneNumber`, `Password`, `Faculty`) 
    VALUES  (1, 1, 'Dr. Farid Rahman', 'farid.rahman@utem.edu.my', '012-3456789', '$2y$10$q6TCyVVotMGSVtDBTlMaG.kJ3K4GJOJmz6JI08tApm00bQZVyweTe', 'FTMK'),
            (2, 2, 'En. Salman Osman', 'salman.osman@utem.edu.my', '012-3456790', '$2y$10$q6TCyVVotMGSVtDBTlMaG.kJ3K4GJOJmz6JI08tApm00bQZVyweTe', 'PLH'),
            (3, 3, 'En. Hakim Zainal', 'hakim.zainal@utem.edu.my', '012-3456791', '$2y$10$q6TCyVVotMGSVtDBTlMaG.kJ3K4GJOJmz6JI08tApm00bQZVyweTe', 'PSU');

INSERT INTO `JOB_POSTING` (
  `JobID`, `PTJID`, `JobPosition`, `JobCategory`, `JobDescription`,
  `Location`, `WorkingDate`, `ApplicationDeadline`, `Schedule`,
  `PaymentPerHour`, `JobVacancy`, `JobStatus`
) VALUES (1, 1, 'AJK Program UTeM Membaca', 'AJK Program', 'Support the reading campaign.', 'Perpustakaan Laman Hikmah', '2027-03-10', '2027-02-20', 'Wed, 9:00 AM - 12:00 PM', 6.00, 2, 'Open'),
        (2, 1, 'AJK Program Colour Fun Run (Medic)', 'Medical & First Aid', 'Provide first-aid support.', 'Fakulti Teknologi Kejuruteraan Mekanikal', '2027-03-15', '2027-02-20', 'Mon, 9:00 AM - 1:00 PM', 6.00, 2, 'Open'),
        (3, 2, 'Pembantu Perpustakaan', 'Learning Assistant', 'Help students and arrange books.', 'Perpustakaan Laman Hikmah', '2027-03-20', '2027-02-25', 'Sat, 10:00 AM - 2:00 PM', 6.00, 10, 'Open'),
        (4, 3, 'AJK Sukan Antara Fakulti', 'AJK Sukan', 'Prepare venues and guide teams.', 'Pusat Sukan', '2027-03-12', '2027-02-22', 'Fri, 9:00 AM - 12:00 PM', 6.00, 3, 'Open'),
        (5, 3, 'AJK Program Go Green', 'Campaign & Volunteering', 'Help run the campaign.', 'Pusat Sukan', '2027-01-08', '2026-12-20', 'Fri, 2:00 PM - 5:00 PM', 6.00, 1, 'Closed');

INSERT INTO `APPLICATION` (`ApplicationID`, `StudentMatric`, `JobID`, `ApplicationDate`, `ApplicationStatus`, `ApplicationDescription`) 
    VALUES  (1, 'D032310245', 1, '2026-12-20 10:15:00', 'Pending', 'Tersedia pada waktu pagi sebelum kelas petang.'),
            (2, 'B042210189', 4, '2026-12-19 14:20:00', 'Approved', 'Berpengalaman mengendalikan program.'),
            (3, 'B032310657', 2, '2026-12-18 16:05:00', 'Pending', 'Mahir suntingan poster dan media sosial; mempunyai asas pertolongan cemas.'),
            (4, 'B065210321', 3, '2026-12-17 11:30:00', 'Rejected', 'Boleh membantu pelajar untuk menangkap pembelajaran dengan cepat.');

INSERT INTO `NOTIFICATIONS` (`NotificationID`, `StudentMatric`, `PTJID`, `HEPAID`, `ApplicationID`, `NotificationTitle`, `NotificationMessage`, `NotificationDateTime`, `ReadStatus`) 
    VALUES  (NULL,1,1,1,'New student application','Nur Aisyah Rahman applied for AJK Program UTeM Membaca.'),
            (NULL,1,1,3,'New student application','Siti Nur Athirah applied for Colour Fun Run (Medic).'),
            ('B042210189',NULL,NULL,2,'Application Approved','Your application for AJK Sukan Antara Fakulti was approved.'),
            ('B065210321',NULL,NULL,4,'Application Rejected','Your application for Pembantu Perpustakaan was rejected.');