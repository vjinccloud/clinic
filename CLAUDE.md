# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

A PHP-based clinic management system (診所系統 v1.0) for managing patient records, appointments, and medical data. The system uses MySQL for data storage and is designed for Traditional Chinese environments (Asia/Taipei timezone).

## Setup and Installation

1. **Database Setup**: Import the database schema from `dump-clinic_system-202509172333.sql` or `shop_order_system.sql`
2. **Configuration**: Update database credentials in `config.php`:
   - Default DB name: `clinic_system`
   - Default credentials: root/root (update as needed)
   - Base URL configured at `/cs`
3. **Default Login**: Username `admin`, Password `admin123`
4. **Uploads Directory**: Ensure `uploads/medical_files/` exists and is writable for medical file uploads

## Architecture

### Core Files

- **config.php**: Database configuration, timezone (Asia/Taipei), and global constants
- **db.php**: Database connection initialization, table creation, and `safe_value()` SQL injection protection
- **auth.php**: Session management, login/logout functions, and `check_login()` authentication guard
- **header.php**: Common layout with sidebar navigation, requires active session
- **footer.php**: Closes HTML layout

### Main Modules

**1. Dashboard (index.php)**
- System overview with statistics from `medicals` table
- Quick links to common operations

**2. Appointments Management (orders.php)**
- Create/edit/delete appointment records
- Auto-creates patient records if case number doesn't exist
- Stores in `orders` table with appointment date/time, doctor, and type (初診/複診/取消)

**3. Medical Records Management (medicals.php)**
- Comprehensive medical visit tracking
- File upload support (jpg, jpeg, png, pdf, doc, docx) to `uploads/medical_files/`
- Calculates genetic height based on parents' heights:
  - Male: `((father_height + mother_height + 13) / 2)`
  - Female: `((father_height + mother_height - 13) / 2)`
- Tracks: bone age, current height/weight, medical notes

**4. Patient Management (patients.php)**
- Patient master data management
- Case number format: `YYYYMMDD` (generated from birthday)
- Auto-calculates physiological age from birthday
- Links to genetic height calculations

**5. User Management (admin.php)**
- Admin account management with password hashing (PHP `password_hash()`)

### Database Schema

**Key Tables:**

- **admin**: User authentication (id, username, password_hash, created_at)
- **patients**: Patient master data (id, case_number [unique, YYYYMMDD format], member_name, gender, birthday, physiological_age, father_height, mother_height, height0, height1)
- **orders**: Appointment records (id, order_number, patient_id, appointment_date, appointment_time, doctor, appointment_type, gender, birthday, member_name)
- **medicals**: Medical visit records (id, order_number, case_number, patient_id, status, amount, estimated_bone_age, current_height, current_weight, father_height, mother_height, genetic_height, notes, uploaded files)

**Relationships:**
- `patients.case_number` → `medicals.case_number` and `orders` auto-create logic
- `patients.id` → `medicals.patient_id` and `orders.patient_id`

### Security Patterns

- All pages use `define('ACCESS', true)` and check for direct access prevention
- `check_login()` called on protected pages to enforce authentication
- `safe_value($conn, $value)` wrapper for SQL escaping (use `mysqli::real_escape_string`)
- Password hashing with `password_hash()` and `password_verify()`
- File upload restrictions: jpg, jpeg, png, pdf, doc, docx only

### Common Patterns

- **Pagination**: 10 records per page using `$offset = ($page - 1) * $records_per_page`
- **Form Processing**: POST with `action` parameter in URL (add/edit/delete)
- **Flash Messages**: Use `$_SESSION['success_msg']` and `$_SESSION['error_msg']`
- **Date Calculations**: Uses PHP `DateTime` for age and case number generation
- **File Uploads**: Unique filename format: `YmdHis_uniqid.ext`

## Development Notes

- The system uses inline PHP in HTML rather than a template engine
- Character encoding: UTF-8 throughout
- Database charset: utf8mb4 with unicode collation
- All user-facing text is in Traditional Chinese
- Status values are in Chinese: 待付款/已付款/已发货/已完成/已取消
- Appointment types: 初診 (initial visit) / 複診 (follow-up) / 取消 (cancelled)
