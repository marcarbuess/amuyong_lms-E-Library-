-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 29, 2026 at 10:06 AM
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
-- Database: `amuyong_lms`
--

-- --------------------------------------------------------

--
-- Table structure for table `advisory_logs`
--

CREATE TABLE `advisory_logs` (
  `log_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `student_name` varchar(100) NOT NULL,
  `grade` varchar(20) NOT NULL,
  `section` varchar(50) NOT NULL,
  `book_id` int(11) DEFAULT NULL,
  `custom_book_title` varchar(255) DEFAULT NULL,
  `time_in` time DEFAULT NULL,
  `time_out` time DEFAULT NULL,
  `log_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `advisory_logs`
--

INSERT INTO `advisory_logs` (`log_id`, `teacher_id`, `student_name`, `grade`, `section`, `book_id`, `custom_book_title`, `time_in`, `time_out`, `log_date`) VALUES
(3, 6, 'Jose Reyes', 'Grade 1', 'Ace', NULL, 'Ang Mahiwang Viyulin', '01:54:29', NULL, '2026-11-24'),
(4, 6, 'Ana Garcia', 'Grade 1', 'Ace', NULL, 'Noli Me Tangere', '01:54:29', NULL, '2026-11-24'),
(5, 6, 'Pedro Mendoza', 'Grade 1', 'Ace', NULL, 'El Filibusterismo', '01:54:29', NULL, '2026-11-24'),
(6, 6, 'Rosa Flores', 'Grade 1', 'Ace', NULL, 'Ang Alamat Ng Pinya', '01:54:29', NULL, '2026-11-24'),
(7, 6, 'Miguel Ramos', 'Grade 1', 'Ace', NULL, 'Ang Alamat Ng Mangga', '01:54:29', NULL, '2026-11-24'),
(8, 6, 'Isabel Torres', 'Grade 1', 'Ace', NULL, 'Ang Batang Malusog', '01:54:29', NULL, '2026-11-24'),
(9, 6, 'Carlos Castillo', 'Grade 1', 'Ace', NULL, 'Ag Alamat Ng Saging', '01:54:29', NULL, '2026-11-24'),
(11, 6, 'Ramon Navarro', 'Grade 1', 'Ace', NULL, 'Little Red Riding Hood', '01:54:29', NULL, '2026-11-24'),
(12, 6, 'Carmen Bautista', 'Grade 1', 'Ace', NULL, 'The Three Little Pigs', '01:54:29', NULL, '2026-11-24'),
(13, 6, 'Andres Villanueva', 'Grade 1', 'Ace', NULL, 'Goldilocks And The Three Bears', '01:54:29', NULL, '2026-11-24'),
(14, 6, 'Pilar Fernandez', 'Grade 1', 'Ace', NULL, 'The Ugly Duckling', '01:54:29', NULL, '2026-11-24'),
(15, 6, 'Eduardo Morales', 'Grade 1', 'Ace', NULL, 'Cinderella', '01:54:29', NULL, '2026-11-24'),
(16, 6, 'Bryce Martinez', 'Grade 1', 'Ace', NULL, 'The Tortoise And The Hare', '01:54:29', NULL, '2026-11-24'),
(17, 6, 'Nhixxel Roplo', 'Grade 1', 'Ace', NULL, 'The Boy Who Cried Wolf', '01:54:29', NULL, '2026-11-24'),
(18, 6, 'Allen Bataclan', 'Grade 1', 'Ace', NULL, 'The Lion And The Mouse', '01:54:29', NULL, '2026-11-24'),
(19, 6, 'Brent Garcia', 'Grade 1', 'Ace', NULL, 'My First English Dictionary', '01:54:29', NULL, '2026-11-24');

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `log_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `log_time` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`log_id`, `user_id`, `action`, `log_time`) VALUES
(1, 3, 'Deleted user: Nenita Sabiado (Teacher)', '2026-11-23 18:22:18'),
(2, 3, 'Deleted user: Teacher Maria (Teacher)', '2026-11-23 18:22:20');

-- --------------------------------------------------------

--
-- Table structure for table `books`
--

CREATE TABLE `books` (
  `book_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `author` varchar(255) NOT NULL,
  `isbn` varchar(50) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `total_quantity` int(11) NOT NULL,
  `available_quantity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `borrowings`
--

CREATE TABLE `borrowings` (
  `borrow_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `borrow_date` date NOT NULL,
  `due_date` date NOT NULL,
  `return_date` date DEFAULT NULL,
  `status` enum('Borrowed','Returned') DEFAULT 'Borrowed',
  `student_name` varchar(100) DEFAULT NULL,
  `copy_number` int(11) DEFAULT 1,
  `borrower_type` enum('Teacher','Student') DEFAULT 'Student'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sections`
--

CREATE TABLE `sections` (
  `section_id` int(11) NOT NULL,
  `grade_level` varchar(20) NOT NULL,
  `section_name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `setting_key` varchar(50) NOT NULL,
  `setting_value` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('Admin','Librarian','Teacher') NOT NULL,
  `advisory_grade` varchar(20) DEFAULT NULL,
  `advisory_section` varchar(50) DEFAULT NULL,
  `status` enum('Active','Inactive') DEFAULT 'Active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `fullname`, `username`, `password`, `role`, `advisory_grade`, `advisory_section`, `status`) VALUES
(1, 'Nenita A. Sarabia', 'nenita.sarabia001@deped.gov.ph', '827ccb0eea8a706c4c34a16891f84e7b', 'Librarian', NULL, NULL, 'Active'),
(3, 'Admin User', 'admin1', '827ccb0eea8a706c4c34a16891f84e7b', 'Admin', NULL, NULL, 'Active'),
(6, 'Nenita A. Sarabia', 'nenita.sarabia@deped.gov.ph', '827ccb0eea8a706c4c34a16891f84e7b', 'Teacher', 'Grade 1', 'Ace', 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `visitor_logs`
--

CREATE TABLE `visitor_logs` (
  `visit_id` int(11) NOT NULL,
  `visitor_name` varchar(100) NOT NULL,
  `purpose` varchar(255) NOT NULL,
  `time_in` time NOT NULL,
  `time_out` time DEFAULT NULL,
  `log_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `advisory_logs`
--
ALTER TABLE `advisory_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `teacher_id` (`teacher_id`),
  ADD KEY `book_id` (`book_id`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`log_id`);

--
-- Indexes for table `books`
--
ALTER TABLE `books`
  ADD PRIMARY KEY (`book_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `borrowings`
--
ALTER TABLE `borrowings`
  ADD PRIMARY KEY (`borrow_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `book_id` (`book_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `category_name` (`category_name`);

--
-- Indexes for table `sections`
--
ALTER TABLE `sections`
  ADD PRIMARY KEY (`section_id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `visitor_logs`
--
ALTER TABLE `visitor_logs`
  ADD PRIMARY KEY (`visit_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `advisory_logs`
--
ALTER TABLE `advisory_logs`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `books`
--
ALTER TABLE `books`
  MODIFY `book_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `borrowings`
--
ALTER TABLE `borrowings`
  MODIFY `borrow_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sections`
--
ALTER TABLE `sections`
  MODIFY `section_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `visitor_logs`
--
ALTER TABLE `visitor_logs`
  MODIFY `visit_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `advisory_logs`
--
ALTER TABLE `advisory_logs`
  ADD CONSTRAINT `advisory_logs_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `advisory_logs_ibfk_2` FOREIGN KEY (`book_id`) REFERENCES `books` (`book_id`);

--
-- Constraints for table `books`
--
ALTER TABLE `books`
  ADD CONSTRAINT `books_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`);

--
-- Constraints for table `borrowings`
--
ALTER TABLE `borrowings`
  ADD CONSTRAINT `borrowings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `borrowings_ibfk_2` FOREIGN KEY (`book_id`) REFERENCES `books` (`book_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
