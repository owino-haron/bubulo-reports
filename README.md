# Bubulo Secondary School — Report Card System

## Project Information

- **System Name:** Bubulo Report Card System
- **Institution:** Bubulo Secondary School, Manafwa District, Eastern Uganda
- **Type:** Web-Based Report Card & Academic Results Management System
- **URL (Local):** http://localhost/bubulo-reports/
- **Setup URL:** http://localhost/bubulo-reports/setup.php
- **Technologies:** PHP, MySQL, JavaScript, HTML, CSS
- **Curriculum:** Uganda New Lower Secondary Curriculum (O-Level & A-Level)
- **Prepared By:** Owino Haron

---

## Default Login Credentials

| Role    | Username  | Password |
|---------|-----------|----------|
| Admin   | admin     | password |
| Teacher | teacher1  | password |
| Student | student1  | password |

> Run `setup.php` first to create the database and seed default data.

---

## System Roles & Access

### Admin
Full control of the system.

| Feature | Description |
|---------|-------------|
| Dashboard | Stats: total students, teachers, subjects, results entered. Bar chart of students per class. Recent results table. Quick action links. |
| Manage Students | Add students manually (name, reg no, class, level, stream, fees). Import students via CSV. Filter by class. Record school fees payments per term. Delete students. |
| Manage Teachers | Add teacher accounts (name, username, email, password). Delete teachers. |
| Manage Classes | Add classes (S1–S6, O-Level/A-Level, stream). Delete classes. |
| Manage Subjects | Add subjects with code, level (O-Level/A-Level), compulsory flag. Delete subjects. |
| Manage Terms | Add terms with name, academic year, 4 date fields (begins, ends, closes, next term begins). Set active term. Edit term inline. Delete terms. |
| Enter Results | Select term + class to load all students. Enter BOT /20, AI /20, EOT /60 per subject per student. Auto-calculates total, grade, competency level. Auto-save on blur. Save all button. |
| Report Cards | Select term + class to list students with results. View individual report card. Print individual report card. Print all class report cards. |
| Analytics | Charts and statistics on academic performance. |

---

### Teacher
Read and enter results only. Cannot add students, teachers, or terms.

| Feature | Description |
|---------|-------------|
| Dashboard | Stats: results entered, active term. Quick links to Enter Results and View Reports. Class list with student counts. |
| Enter Results | Select term + class. Enter BOT /20, AI /20, EOT /60 per subject per student. Auto-calculates total, grade, remark. Auto-save on blur. Save all button. |
| View Reports | Select term + class. View all students' results in a table. Link to open individual report card. |

---

### Student
View-only access to own results.

| Feature | Description |
|---------|-------------|
| Dashboard | Displays own results for the active term: subject, BOT, AI, EOT, total, grade, remark. Shows average mark and overall grade. |

---

## Assessment Structure (New Uganda Curriculum)

| Component | Max Marks | Description |
|-----------|-----------|-------------|
| BOT | /20 | Beginning of Term assessment |
| AI | /20 | Activity of Integration |
| EOT | /60 | End of Term examination |
| **Total** | **/100** | BOT + AI + EOT |

---

## Grading Scale

### O-Level

| Grade | Marks | Remark |
|-------|-------|--------|
| D1 | 80–100 | Distinction |
| D2 | 75–79 | Distinction |
| C3 | 70–74 | Credit |
| C4 | 65–69 | Credit |
| C5 | 60–64 | Credit |
| C6 | 55–59 | Credit |
| P7 | 45–54 | Pass |
| P8 | 40–44 | Pass |
| F9 | 0–39 | Fail |

### A-Level

| Grade | Marks | Remark |
|-------|-------|--------|
| A | 80–100 | Distinction |
| B | 70–79 | Credit |
| C | 60–69 | Credit |
| D | 50–59 | Pass |
| E | 40–49 | Pass |
| O | 35–39 | Subsidiary |
| F | 0–34 | Fail |

### Competency Levels

| Code | Range | Label |
|------|-------|-------|
| EE | 80–100% | Exceeding Expectations |
| ME | 60–79% | Meeting Expectations |
| AE | 50–59% | Approaching Expectations |
| BE | 0–49% | Below Expectations |

---

## Report Card Contents

Each printed report card includes:

1. School logo (centered, on top) + school name + address
2. Term banner — term name, begins date, closes date, next term date
3. Student info — name, reg no, class, level, position, academic year
4. Results table — BOT, AI, EOT, Total, Grade, Competency Level, Remark per subject
5. Summary boxes — subjects sat, average, overall grade, aggregate (O-Level best 8)
6. School fees status — total fees, amount paid, balance
7. Grading scale reference
8. Class teacher & head teacher remarks (signature lines)
9. Competency level descriptors
10. Signature lines — class teacher & head teacher

---

## Database Tables

| Table | Purpose |
|-------|---------|
| users | All system users (admin, teacher, student) with hashed passwords |
| students | Student records — name, reg no, class, level, stream, fees |
| teachers | Teacher records linked to user accounts |
| classes | Classes S1–S6 with level and stream |
| subjects | Subjects with code, level, compulsory flag |
| terms | Academic terms with 4 date fields and active flag |
| results | Results per student per subject per term — BOT, AI, EOT, total, grade, remark |
| teacher_subjects | Teacher-subject-class assignments |
| student_subjects | Student subject enrollments |
| fees_payments | School fees payment records per student per term |
| notifications | System notifications per user |

---

## File Structure

```
bubulo-reports/
├── index.php                  # Login page
├── setup.php                  # Database setup & seeding
├── admin/
│   ├── dashboard.php          # Admin dashboard
│   ├── manage_students.php    # Add/import/delete students, record fees
│   ├── manage_teachers.php    # Add/delete teacher accounts
│   ├── manage_classes.php     # Add/delete classes
│   ├── manage_subjects.php    # Add/delete subjects
│   ├── manage_terms.php       # Add/edit/delete terms, set active
│   ├── enter_results.php      # Enter BOT/AI/EOT marks per class
│   ├── view_reports.php       # List students with results, open report cards
│   ├── report_card.php        # Individual printable report card
│   ├── print_class_report.php # Print all report cards for a class
│   ├── analytics.php          # Performance charts & statistics
│   ├── enroll_subjects.php    # Enroll students in subjects
│   └── logout.php
├── teacher/
│   ├── dashboard.php          # Teacher dashboard
│   ├── enter_results.php      # Enter results (teacher view)
│   ├── view_results.php       # View all students' results
│   └── logout.php
├── student/
│   ├── dashboard.php          # Student results dashboard
│   └── logout.php
├── includes/
│   ├── db.php                 # PDO database connection (bubulo_reports)
│   ├── functions.php          # Grading, competency, helper functions
│   ├── sidebar_admin.php      # Admin navigation sidebar
│   ├── sidebar_teacher.php    # Teacher navigation sidebar (Enter Results + View Reports only)
│   ├── sidebar_student.php    # Student navigation sidebar
│   ├── save_result_ajax.php   # AJAX auto-save endpoint for results
│   └── notifications.php     # Notification helpers
└── assets/
    ├── css/style.css          # Global stylesheet
    └── images/
        ├── LOGO.png           # School logo
        └── LOGO.ico
```

---

## Installation

1. Install XAMPP and start Apache + MySQL
2. Copy the `bubulo-reports` folder to `C:\xampp\htdocs\`
3. Open browser and go to: `http://localhost/bubulo-reports/setup.php`
4. Setup will create the `bubulo_reports` database and seed default data
5. Click **Go to Login** and sign in with admin / password

---

## Security

- Passwords hashed with `password_hash()` (bcrypt)
- Role-based access: each role can only access its own pages
- PDO prepared statements prevent SQL injection
- Session-based authentication with `check_login()` and `check_role()` guards on every page
- Teachers cannot access admin pages; students cannot access teacher or admin pages

---

## Notes

- The active term controls which term is pre-selected on Enter Results and Report Cards
- Only one term can be active at a time — setting a new active term deactivates all others
- Teachers can enter results for any class/term but cannot add students or manage terms
- The CSV import for students expects columns: Name, Class, Reg No, Level, Total Fees, Fees Paid
- Report cards print in A4 portrait format with school logo centered on top

---

*© <?php echo date('Y'); ?> Bubulo Secondary School — Report Card System. Developed by Owino Haron, Busitema University.*
