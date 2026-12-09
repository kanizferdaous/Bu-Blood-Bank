# BU Blood Bank Management System

Web app for the Bangladesh University blood bank (CSE-4205 System Analysis and Design Lab).
Plain PHP 8.1+ and MySQL/MariaDB. No framework, no Composer, no build step.

## Run it on XAMPP

1. Copy the `bu-blood-bank` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open phpMyAdmin (http://localhost/phpmyadmin), click **Import**, choose `database/schema.sql`, and click **Go**.
   This creates the `bu_blood_bank` database with demo data.
4. Open http://localhost/bu-blood-bank/

If your MySQL root user has a password, or the folder has a different name, edit `config.php`.

### Demo accounts (password: `password123`)

| Role              | Login                |
|-------------------|----------------------|
| Admin             | admin@bu.edu.bd      |
| Inventory Manager | manager@bu.edu.bd    |
| Donor             | donor@bu.edu.bd (or Student ID 202321066010) |
| Patient           | patient@bu.edu.bd (or Patient ID P-2026-0001) |

`nusrat@bu.edu.bd` is a manager waiting for admin approval, so you can demo the approval flow.

## Folder layout

```
config.php            DB settings and medical rules (donation gap, shelf life, ...)
includes/
  bootstrap.php       session + PDO connection, loaded by every page
  helpers.php         escaping, CSRF, validation, formatting
  auth.php            login session, role guard
  blood.php           compatibility table, eligibility, stock, FEFO allocation, expiry sweep
  layout.php          page shell, sidebar, stock board
  users_admin.php     block / approve actions for admin pages
index.php             public live stock board
login / register / forgot / reset / profile / logout .php
donor/                overview, appointments, log a donation, donation history
patient/              overview, check availability, request blood, my requests (+ receive)
manager/              overview, requests (approve / issue / reject), inventory, expired, donor records
admin/                overview, donors, patients, staff, reports (CSV + PDF)
assets/css/app.css    all styling
assets/js/app.js      small enhancements (validation, confirm dialogs, live availability)
database/schema.sql   tables + demo data
```

## How the PDF maps to the app

| PDF activity | Where |
|---|---|
| Donor: Registration, Login, Profile | `register.php?role=donor`, `login.php`, `profile.php` |
| Donor: Request Donation Appointment | `donor/appointments.php` |
| Donor: Donate Blood | `donor/donate.php` (donor logs it) and Manager › Donor records › Record donation |
| Donor: View Donation History | `donor/history.php` |
| Patient: Check Blood Availability | `patient/availability.php` |
| Patient: Submit Blood Request (<<include>> availability) | `patient/request.php`, shows live availability beside the form |
| Patient: View Request Status, Receive Blood | `patient/requests.php` |
| Manager: Manage Blood Inventory | `manager/inventory.php` |
| Manager: Manage Donor Records | `manager/donors.php` |
| Manager: Manage Expired/Unavailable Blood (<<extend>> inventory) | `manager/expired.php`, "Take out" on inventory |
| Admin: Donor / Patient Management | `admin/donors.php`, `admin/patients.php` |
| Admin: Blood Inventory Management | `admin/index.php` + manager inventory pages |
| Admin: Generate Reports, Export PDF/Excel | `admin/reports.php` (CSV opens in Excel; "Save as PDF" uses the print stylesheet) |

## Improvements over the PDF (built in)

Ideas taken from comparable open-source blood bank projects, plus fixes for gaps in the spec.

1. **Compatibility matching.** Availability and issuing know who can receive from whom (O- to A-, etc.), using exact group first.
2. **Donor eligibility.** Age 18–60 and a 120-day gap after the last verified donation. Booking before that date is blocked and the donor sees the exact next date.
3. **Bag-level inventory with FEFO issuing.** Each row is one bag with its own ID, expiry and location. Issuing picks the bags that expire soonest, so less blood is wasted.
4. **Automatic expiry.** Bags past their date move to "Expired" by themselves; managers confirm disposal. Bags expiring within 7 days are flagged.
5. **Low-stock levels per group.** Each group has a safety level (`stock_thresholds` table). The board shows In stock, Running low or Out of stock.
6. **Urgent requests.** Patients can mark a request urgent; it goes to the top of the staff queue and is highlighted.
7. **Public stock board.** Anyone can see live stock per group without logging in, coloured like real ISBT 128 bag labels.
8. **Verified donations feed stock.** A donation only counts after staff verify it, and verifying creates the bag automatically.
9. **Staff approval.** Inventory managers can self-register (as in the PDF) but can't log in until an admin approves them.
10. **Security basics.** `password_hash`, PDO prepared statements everywhere, CSRF tokens on every form, session ID regeneration on login, role checks on every page, server-side validation of every field.

## Further ideas (not built)

- SMS or email alerts to matching donors when a group runs low (e.g. via a Bangladeshi SMS gateway).
- Audit log of every approve, issue and discard action with who and when.
- Separate component tracking (red cells, plasma, platelets) with different shelf lives.
- Health screening questionnaire before an appointment (weight, haemoglobin, recent illness).
- Donor badges and a campus leaderboard for blood drives.
- Charts on the admin dashboard (monthly donations vs requests).
