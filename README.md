
# Student Attendance Management System

## Project Description

The **Student Attendance Management System** is a web-based application developed using PHP and MySQL. The system is designed to manage student information, academic records, classes, courses, and attendance efficiently.

It provides an organized platform where administrators, lecturers, and students can access the system according to their roles.

The project demonstrates PHP programming concepts, database management, CRUD operations, form validation, cookies, and sessions.

## Project Information

- **Project Name:** Student Attendance Management System
- **Class:** CA237
- **Department:** Computer Application
- **Faculty:** Computer and IT
- **University:** Jamhuriya University of Science and Technology
- **Project Type:** Group Project
- **Academic Year:** 2026
- **Submission Deadline:** December 30, 2026

## Technologies Used

- **Frontend:** HTML5, CSS3
- **Backend:** PHP
- **Database:** MySQL
- **Development Environment:** XAMPP
- **Database Management:** phpMyAdmin
- **Version Control:** Git and GitHub

## Main Features

1. **Home Page:** Provides information and navigation for public visitors.
2. **User Registration:** Allows users to register with their personal information.
3. **User Login:** Authenticates users using their usernames and passwords.
4. **Role-Based Access:** Provides different access permissions for Admins, Lecturers, and Students.
5. **Dashboard:** Provides a control panel for managing system activities.
6. **Student Management:** Allows administrators to add, view, update, and delete student records.
7. **Class Management:** Manages academic classes.
8. **Department Management:** Manages departments.
9. **Course Management:** Manages courses.
10. **Attendance Management:** Records and manages student attendance.
11. **Session Management:** Uses PHP sessions to track authenticated users.
12. **Remember Me:** Uses cookies and database tokens to maintain login sessions.
13. **Automatic Session Expiration:** Automatically expires inactive sessions after five minutes.
14. **Logout:** Securely terminates user sessions and removes authentication cookies.

## PHP and MySQL Concepts Implemented

- Database connectivity using MySQLi.
- SQL SELECT, INSERT, UPDATE, and DELETE statements.
- PHP variables, functions, loops, and conditional statements.
- Form handling using GET and POST methods.
- Server-side form validation.
- Prepared SQL statements.
- Password hashing and verification.
- PHP sessions and cookies.
- Role-based authentication and authorization.
- Including and reusing PHP files.

## Installation and Setup

1. Install XAMPP on your computer.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. Clone or download this repository.
4. Copy the project folder into the `htdocs` directory.
5. Open phpMyAdmin in your browser.
6. Create a MySQL database for the project.
7. Import the provided database SQL file.
8. Configure the database connection in `config/db.php`.
9. Open the project in your browser:

   `http://localhost/student_management_system/`

## Project Structure

```text
student_management_system/
│
├── assets/
│   └── css/
│       └── style.css
│
├── config/
│   └── db.php
│
├── dashboard/
│   ├── index.php
│   ├── teacher/
│   └── student/
│
├── includes/
├── admin/
├── index.php
├── login.php
├── register.php
├── logout.php
└── README.md
```

*Note: The project structure may be updated as development progresses.*

## Group Members

| No. | Full Name |
| 1 | [farhio Aadam] |
| 2 | [Muna Abdullahi] |
| 3 | [Abdiqani] |
| 4 | [Member 4 Name] |

## Project Supervisor

**Lecturer:** [Lecturer's Name Abdisalaam]

## Project Deadline

December 30, 2026

## Acknowledgement

We would like to express our appreciation to our lecturer for the guidance and knowledge provided throughout this project. This project is an opportunity to apply our practical knowledge of PHP, MySQL, and web development.

---

**Developed as a group academic project for Jamhuriya University of Science and Technology.**
