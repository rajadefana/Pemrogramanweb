CREATE DATABASE IF NOT EXISTS bimbingku CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bimbingku;

CREATE TABLE roles (
    role_id INT AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(30) NOT NULL UNIQUE
);

CREATE TABLE branches (
    branch_id INT AUTO_INCREMENT PRIMARY KEY,
    branch_name VARCHAR(100) NOT NULL,
    address TEXT,
    phone VARCHAR(20),
    email VARCHAR(100)
);

CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE,
    password VARCHAR(255) NOT NULL,
    role_id INT NOT NULL,
    branch_id INT NULL,
    status ENUM('aktif','nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(role_id),
    FOREIGN KEY (branch_id) REFERENCES branches(branch_id) ON DELETE SET NULL
);

CREATE TABLE students (
    student_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    birth_date DATE NOT NULL,
    address TEXT NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL,
    class_id INT NULL,
    branch_id INT NULL,
    photo VARCHAR(255),
    payment_proof VARCHAR(255),
    registration_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    status ENUM('Menunggu','Diterima','Ditolak') DEFAULT 'Menunggu',
    notes TEXT,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL,
    FOREIGN KEY (branch_id) REFERENCES branches(branch_id) ON DELETE SET NULL
);

CREATE TABLE teachers (
    teacher_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    specialization VARCHAR(100),
    experience_years INT DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

CREATE TABLE classes (
    class_id INT AUTO_INCREMENT PRIMARY KEY,
    class_name VARCHAR(100) NOT NULL,
    branch_id INT NOT NULL,
    teacher_id INT NOT NULL,
    schedule_day VARCHAR(20) NOT NULL,
    schedule_time TIME NOT NULL,
    status ENUM('aktif','nonaktif') DEFAULT 'aktif',
    FOREIGN KEY (branch_id) REFERENCES branches(branch_id),
    FOREIGN KEY (teacher_id) REFERENCES teachers(teacher_id)
);

ALTER TABLE students ADD FOREIGN KEY (class_id) REFERENCES classes(class_id) ON DELETE SET NULL;

CREATE TABLE enrollments (
    enrollment_id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    class_id INT NOT NULL,
    enrollment_date DATE DEFAULT (CURRENT_DATE),
    status ENUM('aktif','selesai') DEFAULT 'aktif',
    UNIQUE KEY unique_enrollment (student_id,class_id),
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(class_id) ON DELETE CASCADE
);

CREATE TABLE attendance (
    attendance_id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT NOT NULL,
    student_id INT NOT NULL,
    date DATE NOT NULL,
    status ENUM('Hadir','Izin','Alfa') NOT NULL,
    UNIQUE KEY unique_attendance (class_id,student_id,date),
    FOREIGN KEY (class_id) REFERENCES classes(class_id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE
);

CREATE TABLE grades (
    grade_id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT NOT NULL,
    student_id INT NOT NULL,
    assignment_score DECIMAL(5,2) DEFAULT 0,
    quiz_score DECIMAL(5,2) DEFAULT 0,
    exam_score DECIMAL(5,2) DEFAULT 0,
    final_score DECIMAL(5,2) DEFAULT 0,
    remark TEXT,
    UNIQUE KEY unique_grade (class_id,student_id),
    FOREIGN KEY (class_id) REFERENCES classes(class_id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE
);

CREATE TABLE payments (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    class_id INT NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    payment_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    proof_file VARCHAR(255) NOT NULL,
    status ENUM('Pending','Verified','Rejected') DEFAULT 'Pending',
    verified_by INT NULL,
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(class_id) ON DELETE CASCADE,
    FOREIGN KEY (verified_by) REFERENCES users(user_id) ON DELETE SET NULL
);

CREATE TABLE materials (
    material_id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT,
    file_path VARCHAR(255) NOT NULL,
    upload_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id) REFERENCES classes(class_id) ON DELETE CASCADE
);

CREATE TABLE announcements (
    announcement_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    content TEXT NOT NULL,
    target_role ENUM('Siswa','Pengajar','Semua') DEFAULT 'Semua',
    created_by INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE CASCADE
);

CREATE TABLE member_cards (
    card_id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL UNIQUE,
    card_number VARCHAR(50) NOT NULL UNIQUE,
    issue_date DATE DEFAULT (CURRENT_DATE),
    qr_code VARCHAR(255),
    pdf_card VARCHAR(255),
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE
);

INSERT INTO roles (role_name) VALUES ('admin'),('branch_manager'),('teacher'),('student'),('finance');

INSERT INTO branches (branch_name,address,phone,email) VALUES
('Cabang Pusat','Jl. Pendidikan No. 1','081200000001','pusat@bimbingku.test'),
('Cabang Surabaya','Jl. Raya Surabaya No. 10','081200000002','surabaya@bimbingku.test');

-- Password semua akun contoh: password
INSERT INTO users (name,email,password,role_id,branch_id,status) VALUES
('Admin Pusat','admin@bimbingku.test','$2y$12$DzZoTHinBepX8ZmgqMN68.CMuTkHD9mVxvol5BSY.nsM.Qc/EehoG',1,NULL,'aktif'),
('Admin Cabang','cabang@bimbingku.test','$2y$12$DzZoTHinBepX8ZmgqMN68.CMuTkHD9mVxvol5BSY.nsM.Qc/EehoG',2,2,'aktif'),
('Guru Matematika','guru@bimbingku.test','$2y$12$DzZoTHinBepX8ZmgqMN68.CMuTkHD9mVxvol5BSY.nsM.Qc/EehoG',3,2,'aktif'),
('Siswa Contoh','siswa@bimbingku.test','$2y$12$DzZoTHinBepX8ZmgqMN68.CMuTkHD9mVxvol5BSY.nsM.Qc/EehoG',4,2,'aktif'),
('Staff Keuangan','keuangan@bimbingku.test','$2y$12$DzZoTHinBepX8ZmgqMN68.CMuTkHD9mVxvol5BSY.nsM.Qc/EehoG',5,NULL,'aktif');

INSERT INTO teachers (user_id,specialization,experience_years) VALUES (3,'Matematika',5);

INSERT INTO classes (class_name,branch_id,teacher_id,schedule_day,schedule_time,status) VALUES
('Matematika Dasar',2,1,'Senin','15:00:00','aktif'),
('Persiapan Ujian',2,1,'Rabu','16:00:00','aktif');

INSERT INTO students (user_id,name,birth_date,address,phone,email,class_id,branch_id,registration_date,status) VALUES
(4,'Siswa Contoh','2010-01-01','Jl. Contoh No. 1','081234567890','siswa@bimbingku.test',1,2,NOW(),'Diterima');

INSERT INTO enrollments (student_id,class_id,enrollment_date,status) VALUES (1,1,CURRENT_DATE,'aktif');
INSERT INTO member_cards (student_id,card_number,issue_date) VALUES (1,'BK-000001',CURRENT_DATE);
