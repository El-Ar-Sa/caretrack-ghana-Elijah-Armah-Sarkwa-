-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 15, 2026 at 11:27 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `caretrack_gh`
--

-- --------------------------------------------------------

--
-- Table structure for table `appointments`
--

CREATE TABLE `appointments` (
  `appointment_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `facility_id` int(11) NOT NULL,
  `clinician_id` int(11) NOT NULL,
  `scheduled_at` datetime NOT NULL,
  `type` enum('Routine Review','Medication Refill','Post-Referral Follow-Up','Crisis Outreach') NOT NULL,
  `status` enum('Scheduled','Attended','Missed','Cancelled') NOT NULL DEFAULT 'Scheduled',
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `appointments`
--

INSERT INTO `appointments` (`appointment_id`, `patient_id`, `facility_id`, `clinician_id`, `scheduled_at`, `type`, `status`, `notes`) VALUES
(1, 1, 2, 2, '2026-11-03 18:03:00', 'Medication Refill', 'Missed', 'Check Carbamazephine supply'),
(2, 1, 2, 2, '2026-11-11 18:15:00', 'Routine Review', 'Missed', 'check supply of Chompazine');

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `log_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `entity` varchar(60) NOT NULL,
  `entity_id` int(11) DEFAULT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp(),
  `ip_address` varchar(45) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`log_id`, `user_id`, `action`, `entity`, `entity_id`, `timestamp`, `ip_address`) VALUES
(1, NULL, 'FAILED_LOGIN_ATTEMPT: elijah.armah@stu.ucc.edu.gh', 'users', NULL, '2026-11-23 18:13:01', '::1'),
(2, 2, 'USER_LOGIN', 'users', 2, '2026-11-23 18:32:19', '::1'),
(3, 2, 'USER_LOGOUT', 'users', 2, '2026-11-23 18:34:00', '::1'),
(4, 3, 'USER_LOGIN', 'users', 3, '2026-11-23 18:34:24', '::1'),
(5, 3, 'USER_LOGOUT', 'users', 3, '2026-11-23 18:43:59', '::1'),
(6, 2, 'USER_LOGIN', 'users', 2, '2026-11-23 18:44:05', '::1'),
(7, 2, 'REGISTER_PATIENT', 'patients', 1, '2026-11-23 18:47:34', '::1'),
(8, 2, 'USER_LOGIN', 'users', 2, '2026-11-24 10:35:37', '::1'),
(9, 2, 'VIEW_PATIENT_PROFILE', 'patients', 1, '2026-11-24 11:32:06', '::1'),
(10, 2, 'VIEW_PATIENT_PROFILE', 'patients', 1, '2026-11-24 11:32:29', '::1'),
(11, 2, 'ADD_MEDICATION', 'patients', 1, '2026-11-24 11:46:55', '::1'),
(12, 2, 'VIEW_PATIENT_PROFILE', 'patients', 1, '2026-11-24 11:46:55', '::1'),
(13, 2, 'VIEW_PATIENT_PROFILE', 'patients', 1, '2026-11-24 11:47:31', '::1'),
(14, 2, 'USER_LOGIN', 'users', 2, '2026-11-24 17:28:00', '::1'),
(15, 2, 'USER_LOGOUT', 'users', 2, '2026-11-24 17:30:09', '::1'),
(16, 3, 'USER_LOGIN', 'users', 3, '2026-11-24 17:30:19', '::1'),
(17, 3, 'USER_LOGOUT', 'users', 3, '2026-11-24 17:31:54', '::1'),
(18, 2, 'USER_LOGIN', 'users', 2, '2026-11-24 17:33:24', '::1'),
(19, 2, 'VIEW_PATIENT_PROFILE', 'patients', 1, '2026-11-24 17:41:15', '::1'),
(20, 2, 'VIEW_PATIENT_PROFILE', 'patients', 1, '2026-11-24 17:41:34', '::1'),
(21, 2, 'VIEW_PATIENT_PROFILE', 'patients', 1, '2026-11-24 17:47:32', '::1'),
(22, 2, 'VIEW_PATIENT_PROFILE', 'patients', 1, '2026-11-24 17:47:34', '::1'),
(23, 2, 'CREATE_REFERRAL', 'referrals', 1, '2026-11-24 17:51:02', '::1'),
(24, 2, 'VIEW_PATIENT_PROFILE', 'patients', 1, '2026-11-24 17:51:19', '::1'),
(25, 2, 'USER_LOGOUT', 'users', 2, '2026-11-24 17:51:27', '::1'),
(26, 3, 'USER_LOGIN', 'users', 3, '2026-11-24 17:51:32', '::1'),
(27, 3, 'ACCEPT_REFERRAL', 'referrals', 1, '2026-11-24 17:51:51', '::1'),
(28, 3, 'CLOSE_REFERRAL_LOOP', 'referrals', 1, '2026-11-24 17:52:55', '::1'),
(29, 3, 'USER_LOGOUT', 'users', 3, '2026-11-24 17:55:04', '::1'),
(30, 2, 'USER_LOGIN', 'users', 2, '2026-11-24 17:55:08', '::1'),
(31, 2, 'SCHEDULE_APPOINTMENT', 'appointments', 1, '2026-11-24 18:04:14', '::1'),
(32, 2, 'USER_LOGOUT', 'users', 2, '2026-11-24 18:05:25', '::1'),
(33, 3, 'USER_LOGIN', 'users', 3, '2026-11-24 18:05:31', '::1'),
(34, 3, 'USER_LOGOUT', 'users', 3, '2026-11-24 18:06:38', '::1'),
(35, 2, 'USER_LOGIN', 'users', 2, '2026-11-24 18:06:43', '::1'),
(36, 2, 'MARK_APPOINTMENT_MISSED', 'appointments', 1, '2026-11-24 18:15:08', '::1'),
(37, 2, 'SCHEDULE_APPOINTMENT', 'appointments', 2, '2026-11-24 18:15:53', '::1'),
(38, 2, 'MARK_APPOINTMENT_MISSED', 'appointments', 2, '2026-11-24 18:16:12', '::1'),
(39, NULL, 'AUTO_RISK_FLAG_TRIGGERED', 'patients', 1, '2026-11-24 18:16:12', '::1'),
(40, 2, 'USER_LOGOUT', 'users', 2, '2026-11-24 18:47:54', '::1'),
(41, 1, 'USER_LOGIN', 'users', 1, '2026-11-24 18:48:00', '::1'),
(42, 1, 'VIEW_PATIENT_PROFILE', 'patients', 1, '2026-11-24 18:48:31', '::1'),
(43, 1, 'CLEAR_RISK_FLAG', 'risk_flags', 1, '2026-11-24 18:48:53', '::1'),
(44, 1, 'VIEW_PATIENT_PROFILE', 'patients', 1, '2026-11-24 18:48:53', '::1'),
(45, 1, 'EXPORT_REFERRAL_REPORT_CSV', 'reports', NULL, '2026-11-24 18:50:46', '::1'),
(46, 1, 'USER_LOGIN', 'users', 1, '2026-11-25 14:55:12', '::1'),
(47, 1, 'USER_LOGOUT', 'users', 1, '2026-11-25 14:55:45', '::1'),
(48, 1, 'USER_LOGIN', 'users', 1, '2026-11-25 14:55:58', '::1'),
(49, 1, 'USER_LOGIN', 'users', 1, '2026-11-25 16:23:47', '::1');

-- --------------------------------------------------------

--
-- Table structure for table `caregivers`
--

CREATE TABLE `caregivers` (
  `caregiver_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL,
  `relationship` varchar(60) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `email` varchar(120) DEFAULT NULL,
  `is_primary` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `caregivers`
--

INSERT INTO `caregivers` (`caregiver_id`, `patient_id`, `name`, `relationship`, `phone`, `email`, `is_primary`) VALUES
(1, 1, 'MR. PROSPER TANDOH', 'BROTHER', '0563637383', 'ntos@3gmail.com', 1);

-- --------------------------------------------------------

--
-- Table structure for table `diagnoses`
--

CREATE TABLE `diagnoses` (
  `diagnosis_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `recorded_by` int(11) NOT NULL,
  `condition_category` enum('Epilepsy','Psychiatric','Comorbid') NOT NULL,
  `condition_name` varchar(150) NOT NULL,
  `onset_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `date_recorded` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `diagnoses`
--

INSERT INTO `diagnoses` (`diagnosis_id`, `patient_id`, `recorded_by`, `condition_category`, `condition_name`, `onset_date`, `notes`, `date_recorded`) VALUES
(1, 1, 2, 'Psychiatric', 'Tonic-clipsy Epillepsy', '2026-11-04', 'Mental Illlness occured , casjcbhjsdbvkj', '2026-11-23 18:47:34');

-- --------------------------------------------------------

--
-- Table structure for table `facilities`
--

CREATE TABLE `facilities` (
  `facility_id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `level` enum('CHPS','Health Center','District Hospital','Regional Hospital','Specialized Tertiary') NOT NULL,
  `district` varchar(100) NOT NULL,
  `region` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `status` enum('Active','Inactive') DEFAULT 'Active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `facilities`
--

INSERT INTO `facilities` (`facility_id`, `name`, `level`, `district`, `region`, `phone`, `status`) VALUES
(1, 'Cape Coast Metro Health Directorate (Admin)', 'District Hospital', 'Cape Coast Metropolitan', 'Central', '0332132000', 'Active'),
(2, 'Abura CHPS Compound', 'CHPS', 'Cape Coast Metropolitan', 'Central', '0244000001', 'Active'),
(3, 'Ankaful Psychiatric Hospital', 'Specialized Tertiary', 'Komenda-Edina-Eguafo-Abrem', 'Central', '0332134111', 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `medications`
--

CREATE TABLE `medications` (
  `medication_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `prescribed_by` int(11) NOT NULL,
  `drug_name` varchar(120) NOT NULL,
  `dose` varchar(60) NOT NULL,
  `frequency` varchar(80) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `adverse_reaction_notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `medications`
--

INSERT INTO `medications` (`medication_id`, `patient_id`, `prescribed_by`, `drug_name`, `dose`, `frequency`, `start_date`, `end_date`, `adverse_reaction_notes`) VALUES
(1, 1, 2, 'Carbamazepine', '200mg', 'Twice Daily', '2026-11-24', NULL, 'Must eat before taking any food');

-- --------------------------------------------------------

--
-- Table structure for table `patients`
--

CREATE TABLE `patients` (
  `patient_id` int(11) NOT NULL,
  `facility_id` int(11) NOT NULL,
  `assigned_cmho_id` int(11) NOT NULL,
  `patient_number` varchar(30) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `sex` enum('Male','Female','Other') NOT NULL,
  `date_of_birth` date NOT NULL,
  `address` text DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `consent_contact` tinyint(1) DEFAULT 0,
  `status` enum('Active','Discharged','Deceased','Transferred') DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `patients`
--

INSERT INTO `patients` (`patient_id`, `facility_id`, `assigned_cmho_id`, `patient_number`, `full_name`, `sex`, `date_of_birth`, `address`, `phone`, `consent_contact`, `status`, `created_at`) VALUES
(1, 2, 2, 'PT-2026-7943', 'KWEKU NTOS', 'Male', '0002-12-01', 'CC-43553-99', '02443536637', 1, 'Active', '2026-11-23 18:47:34');

-- --------------------------------------------------------

--
-- Table structure for table `referrals`
--

CREATE TABLE `referrals` (
  `referral_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `from_facility_id` int(11) NOT NULL,
  `to_facility_id` int(11) NOT NULL,
  `referred_by` int(11) NOT NULL,
  `urgency` enum('Routine','Urgent','Emergency') NOT NULL DEFAULT 'Routine',
  `reason` varchar(255) NOT NULL,
  `clinical_summary` text NOT NULL,
  `status` enum('Pending','Accepted','Rejected','Completed') NOT NULL DEFAULT 'Pending',
  `rejection_reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `responded_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `referrals`
--

INSERT INTO `referrals` (`referral_id`, `patient_id`, `from_facility_id`, `to_facility_id`, `referred_by`, `urgency`, `reason`, `clinical_summary`, `status`, `rejection_reason`, `created_at`, `responded_at`, `completed_at`) VALUES
(1, 1, 2, 3, 2, 'Urgent', 'Uncontrolled seizure , despite Carbamazepine, needs specialist review', '• Identifying Information & Chief Complaint: Patient details, visit date, primary concerns, and main reason for care.\r\n• History & Collateral Context: Relevant psychiatric, medical, substance, and social history, supported by collateral input from family or caregivers when appropriate.\r\n• Mental Status Examination (MSE): Current observations of appearance, behavior, speech, mood and affect, thought process and content, perception, cognition, insight, and judgment.\r\n• Risk & Safety Assessment: Evaluation of suicide, self-harm, violence, or neglect risks, along with protective factors and safety measures.\r\n• Diagnosis & Formulation: Working or primary psychiatric diagnosis (such as DSM-5 / ICD classifications) and a brief clinical explanation linking symptoms, history, and stressors', 'Completed', NULL, '2026-11-24 17:51:02', '2026-11-24 17:51:51', '2026-11-24 17:52:55');

-- --------------------------------------------------------

--
-- Table structure for table `referral_feedback`
--

CREATE TABLE `referral_feedback` (
  `feedback_id` int(11) NOT NULL,
  `referral_id` int(11) NOT NULL,
  `provided_by` int(11) NOT NULL,
  `outcome` enum('Admitted','Treated and Returned','Medication Adjusted','Did Not Attend','Other') NOT NULL,
  `clinical_notes` text NOT NULL,
  `follow_up_plan` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `referral_feedback`
--

INSERT INTO `referral_feedback` (`feedback_id`, `referral_id`, `provided_by`, `outcome`, `clinical_notes`, `follow_up_plan`, `created_at`) VALUES
(1, 1, 3, 'Treated and Returned', 'He has to be chained', 'Continue, Relevant psychiatric, medical, substance, and social history, supported by collateral input from family or caregivers when appropriate.', '2026-11-24 17:52:55');

-- --------------------------------------------------------

--
-- Table structure for table `reminders`
--

CREATE TABLE `reminders` (
  `reminder_id` int(11) NOT NULL,
  `appointment_id` int(11) NOT NULL,
  `channel` enum('SMS','Email') NOT NULL,
  `recipient` varchar(120) NOT NULL,
  `send_at` datetime NOT NULL,
  `delivery_status` enum('Queued','Sent','Failed','Confirmed') DEFAULT 'Queued'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reminders`
--

INSERT INTO `reminders` (`reminder_id`, `appointment_id`, `channel`, `recipient`, `send_at`, `delivery_status`) VALUES
(1, 1, 'SMS', '0563637383', '2026-11-02 18:03:00', 'Confirmed'),
(2, 2, 'SMS', '0563637383', '2026-11-10 18:15:00', 'Confirmed');

-- --------------------------------------------------------

--
-- Table structure for table `risk_flags`
--

CREATE TABLE `risk_flags` (
  `flag_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `set_by` int(11) DEFAULT NULL,
  `flag_type` enum('Manual','Automatic') NOT NULL,
  `reason_category` enum('Consecutive Missed Appointments','Severe Relapse Risk','Suicidal Ideation','Treatment-Resistant Epilepsy','Medication Default') NOT NULL,
  `status` enum('Active','Cleared') NOT NULL DEFAULT 'Active',
  `set_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `cleared_at` timestamp NULL DEFAULT NULL,
  `cleared_by` int(11) DEFAULT NULL,
  `clearing_note` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `risk_flags`
--

INSERT INTO `risk_flags` (`flag_id`, `patient_id`, `set_by`, `flag_type`, `reason_category`, `status`, `set_at`, `cleared_at`, `cleared_by`, `clearing_note`) VALUES
(1, 1, NULL, 'Automatic', 'Consecutive Missed Appointments', 'Cleared', '2026-11-24 18:16:12', '2026-11-24 18:48:53', 1, 'Home Appointment');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `role_id` int(11) NOT NULL,
  `role_name` varchar(50) NOT NULL,
  `description` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`role_id`, `role_name`, `description`) VALUES
(1, 'Administrator', 'System and facility administration, user management, and district analytics'),
(2, 'CMHO', 'Community Mental Health Officer managing community follow-ups and referrals'),
(3, 'Specialist', 'Psychiatrist or Medical Officer receiving referrals and recording clinical outcomes');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `role_id` int(11) NOT NULL,
  `facility_id` int(11) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `email` varchar(120) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `status` enum('Active','Inactive') DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `role_id`, `facility_id`, `full_name`, `email`, `phone`, `password_hash`, `status`, `created_at`) VALUES
(1, 1, 1, 'Kwame Mensah (Admin)', 'admin@ghs.gov.gh', '0244111111', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Active', '2026-11-23 17:52:36'),
(2, 2, 2, 'Abena Osei (CMHO)', 'cmho@ghs.gov.gh', '0244222222', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Active', '2026-11-23 17:52:36'),
(3, 3, 3, 'Dr. Kofi Boateng (Psychiatrist)', 'specialist@ghs.gov.gh', '0244333333', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Active', '2026-11-23 17:52:36');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `appointments`
--
ALTER TABLE `appointments`
  ADD PRIMARY KEY (`appointment_id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `facility_id` (`facility_id`),
  ADD KEY `clinician_id` (`clinician_id`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `caregivers`
--
ALTER TABLE `caregivers`
  ADD PRIMARY KEY (`caregiver_id`),
  ADD KEY `patient_id` (`patient_id`);

--
-- Indexes for table `diagnoses`
--
ALTER TABLE `diagnoses`
  ADD PRIMARY KEY (`diagnosis_id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `recorded_by` (`recorded_by`);

--
-- Indexes for table `facilities`
--
ALTER TABLE `facilities`
  ADD PRIMARY KEY (`facility_id`);

--
-- Indexes for table `medications`
--
ALTER TABLE `medications`
  ADD PRIMARY KEY (`medication_id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `prescribed_by` (`prescribed_by`);

--
-- Indexes for table `patients`
--
ALTER TABLE `patients`
  ADD PRIMARY KEY (`patient_id`),
  ADD UNIQUE KEY `patient_number` (`patient_number`),
  ADD KEY `facility_id` (`facility_id`),
  ADD KEY `assigned_cmho_id` (`assigned_cmho_id`);

--
-- Indexes for table `referrals`
--
ALTER TABLE `referrals`
  ADD PRIMARY KEY (`referral_id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `from_facility_id` (`from_facility_id`),
  ADD KEY `to_facility_id` (`to_facility_id`),
  ADD KEY `referred_by` (`referred_by`);

--
-- Indexes for table `referral_feedback`
--
ALTER TABLE `referral_feedback`
  ADD PRIMARY KEY (`feedback_id`),
  ADD KEY `referral_id` (`referral_id`),
  ADD KEY `provided_by` (`provided_by`);

--
-- Indexes for table `reminders`
--
ALTER TABLE `reminders`
  ADD PRIMARY KEY (`reminder_id`),
  ADD KEY `appointment_id` (`appointment_id`);

--
-- Indexes for table `risk_flags`
--
ALTER TABLE `risk_flags`
  ADD PRIMARY KEY (`flag_id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `set_by` (`set_by`),
  ADD KEY `cleared_by` (`cleared_by`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`role_id`),
  ADD UNIQUE KEY `role_name` (`role_name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `role_id` (`role_id`),
  ADD KEY `facility_id` (`facility_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `appointments`
--
ALTER TABLE `appointments`
  MODIFY `appointment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=50;

--
-- AUTO_INCREMENT for table `caregivers`
--
ALTER TABLE `caregivers`
  MODIFY `caregiver_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `diagnoses`
--
ALTER TABLE `diagnoses`
  MODIFY `diagnosis_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `facilities`
--
ALTER TABLE `facilities`
  MODIFY `facility_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `medications`
--
ALTER TABLE `medications`
  MODIFY `medication_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `patients`
--
ALTER TABLE `patients`
  MODIFY `patient_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `referrals`
--
ALTER TABLE `referrals`
  MODIFY `referral_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `referral_feedback`
--
ALTER TABLE `referral_feedback`
  MODIFY `feedback_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `reminders`
--
ALTER TABLE `reminders`
  MODIFY `reminder_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `risk_flags`
--
ALTER TABLE `risk_flags`
  MODIFY `flag_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `role_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `appointments`
--
ALTER TABLE `appointments`
  ADD CONSTRAINT `appointments_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`),
  ADD CONSTRAINT `appointments_ibfk_2` FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`facility_id`),
  ADD CONSTRAINT `appointments_ibfk_3` FOREIGN KEY (`clinician_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `caregivers`
--
ALTER TABLE `caregivers`
  ADD CONSTRAINT `caregivers_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`);

--
-- Constraints for table `diagnoses`
--
ALTER TABLE `diagnoses`
  ADD CONSTRAINT `diagnoses_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`),
  ADD CONSTRAINT `diagnoses_ibfk_2` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `medications`
--
ALTER TABLE `medications`
  ADD CONSTRAINT `medications_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`),
  ADD CONSTRAINT `medications_ibfk_2` FOREIGN KEY (`prescribed_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `patients`
--
ALTER TABLE `patients`
  ADD CONSTRAINT `patients_ibfk_1` FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`facility_id`),
  ADD CONSTRAINT `patients_ibfk_2` FOREIGN KEY (`assigned_cmho_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `referrals`
--
ALTER TABLE `referrals`
  ADD CONSTRAINT `referrals_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`),
  ADD CONSTRAINT `referrals_ibfk_2` FOREIGN KEY (`from_facility_id`) REFERENCES `facilities` (`facility_id`),
  ADD CONSTRAINT `referrals_ibfk_3` FOREIGN KEY (`to_facility_id`) REFERENCES `facilities` (`facility_id`),
  ADD CONSTRAINT `referrals_ibfk_4` FOREIGN KEY (`referred_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `referral_feedback`
--
ALTER TABLE `referral_feedback`
  ADD CONSTRAINT `referral_feedback_ibfk_1` FOREIGN KEY (`referral_id`) REFERENCES `referrals` (`referral_id`),
  ADD CONSTRAINT `referral_feedback_ibfk_2` FOREIGN KEY (`provided_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `reminders`
--
ALTER TABLE `reminders`
  ADD CONSTRAINT `reminders_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`appointment_id`);

--
-- Constraints for table `risk_flags`
--
ALTER TABLE `risk_flags`
  ADD CONSTRAINT `risk_flags_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`),
  ADD CONSTRAINT `risk_flags_ibfk_2` FOREIGN KEY (`set_by`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `risk_flags_ibfk_3` FOREIGN KEY (`cleared_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`),
  ADD CONSTRAINT `users_ibfk_2` FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`facility_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
