<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$connection = mysqli_connect('localhost', 'root', '');
mysqli_query($connection, "CREATE DATABASE IF NOT EXISTS medical_clinic_booking CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
mysqli_select_db($connection, 'medical_clinic_booking');
mysqli_set_charset($connection, 'utf8mb4');

mysqli_query($connection, "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    phone VARCHAR(30) DEFAULT '',
    email VARCHAR(190) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('patient','doctor') NOT NULL DEFAULT 'patient',
    created_at DATE NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

mysqli_query($connection, "CREATE TABLE IF NOT EXISTS doctors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    specialization VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    image VARCHAR(500) DEFAULT '',
    address VARCHAR(255) NOT NULL,
    CONSTRAINT fk_doctors_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

function db_users(): array {
    global $connection;
    $result = mysqli_query($connection, 'SELECT id, name, phone, email, password, role, created_at FROM users ORDER BY id');
    $users = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $row['id'] = (int) $row['id'];
        $users[$row['id']] = $row;
    }
    return $users;
}

function db_doctors(): array {
    global $connection;
    $result = mysqli_query($connection, 'SELECT id, user_id, specialization, description, image, address FROM doctors ORDER BY id');
    $doctors = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $row['id'] = (int) $row['id'];
        $row['user_id'] = (int) $row['user_id'];
        $doctors[$row['id']] = $row;
    }
    return $doctors;
}

function db_user_by_email(string $email): ?array {
    global $connection;
    $stmt = mysqli_prepare($connection, 'SELECT id, name, phone, email, password, role, created_at FROM users WHERE email = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    return $row ?: null;
}

function db_create_user(array $user): int {
    global $connection;
    $stmt = mysqli_prepare($connection, 'INSERT INTO users (name, phone, email, password, role, created_at) VALUES (?, ?, ?, ?, ?, ?)');
    mysqli_stmt_bind_param($stmt, 'ssssss', $user['name'], $user['phone'], $user['email'], $user['password'], $user['role'], $user['created_at']);
    mysqli_stmt_execute($stmt);
    return (int) mysqli_insert_id($connection);
}

function db_create_doctor(array $doctor): int {
    global $connection;
    $stmt = mysqli_prepare($connection, 'INSERT INTO doctors (user_id, specialization, description, image, address) VALUES (?, ?, ?, ?, ?)');
    mysqli_stmt_bind_param($stmt, 'issss', $doctor['user_id'], $doctor['specialization'], $doctor['description'], $doctor['image'], $doctor['address']);
    mysqli_stmt_execute($stmt);
    return (int) mysqli_insert_id($connection);
}

function db_update_user(array $user): void {
    global $connection;
    $stmt = mysqli_prepare($connection, 'UPDATE users SET name = ?, phone = ?, email = ? WHERE id = ?');
    mysqli_stmt_bind_param($stmt, 'sssi', $user['name'], $user['phone'], $user['email'], $user['id']);
    mysqli_stmt_execute($stmt);
}

function db_update_doctor(array $doctor): void {
    global $connection;
    $stmt = mysqli_prepare($connection, 'UPDATE doctors SET specialization = ?, description = ?, image = ?, address = ? WHERE id = ?');
    mysqli_stmt_bind_param($stmt, 'ssssi', $doctor['specialization'], $doctor['description'], $doctor['image'], $doctor['address'], $doctor['id']);
    mysqli_stmt_execute($stmt);
}



mysqli_query($connection, "CREATE TABLE IF NOT EXISTS doctor_schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    doctor_id INT NOT NULL,
    day VARCHAR(20) NOT NULL,
    start_time VARCHAR(10) NOT NULL,
    end_time VARCHAR(10) NOT NULL,
    duration INT NOT NULL DEFAULT 30,
    CONSTRAINT fk_schedules_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Appointments must be stored in the database, not in the PHP session.
// Sessions are private to one browser and are destroyed on logout.
mysqli_query($connection, "CREATE TABLE IF NOT EXISTS appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    doctor_id INT NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    status ENUM('pending','confirmed','completed','cancelled') NOT NULL DEFAULT 'pending',
    ticket_number VARCHAR(40) NOT NULL UNIQUE,
    created_at DATE NOT NULL,
    INDEX idx_appointments_doctor (doctor_id),
    INDEX idx_appointments_patient (user_id),
    INDEX idx_appointments_slot (doctor_id, appointment_date, appointment_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

function db_appointments(): array {
    global $connection;
    $result = mysqli_query($connection, 'SELECT id, user_id, doctor_id, appointment_date, TIME_FORMAT(appointment_time, "%H:%i") AS appointment_time, status, ticket_number, created_at FROM appointments ORDER BY appointment_date, appointment_time, id');
    $appointments = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $row['id'] = (int) $row['id'];
        $row['user_id'] = (int) $row['user_id'];
        $row['doctor_id'] = (int) $row['doctor_id'];
        $appointments[$row['id']] = $row;
    }
    return $appointments;
}

function db_create_appointment(array $appointment): int {
    global $connection;
    $stmt = mysqli_prepare($connection, 'INSERT INTO appointments (user_id, doctor_id, appointment_date, appointment_time, status, ticket_number, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
    mysqli_stmt_bind_param($stmt, 'iisssss', $appointment['user_id'], $appointment['doctor_id'], $appointment['appointment_date'], $appointment['appointment_time'], $appointment['status'], $appointment['ticket_number'], $appointment['created_at']);
    mysqli_stmt_execute($stmt);
    return (int) mysqli_insert_id($connection);
}

function db_update_appointment_status(int $appointmentId, string $status): void {
    global $connection;
    $stmt = mysqli_prepare($connection, 'UPDATE appointments SET status = ? WHERE id = ?');
    mysqli_stmt_bind_param($stmt, 'si', $status, $appointmentId);
    mysqli_stmt_execute($stmt);
}

function db_schedules_by_doctor(int $doctorId): array {
    global $connection;
    $stmt = mysqli_prepare($connection, 'SELECT id, doctor_id, day, start_time, end_time, duration FROM doctor_schedules WHERE doctor_id = ? ORDER BY FIELD(day, "Saturday","Sunday","Monday","Tuesday","Wednesday","Thursday","Friday"), start_time');
    mysqli_stmt_bind_param($stmt, 'i', $doctorId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $row['id'] = (int) $row['id'];
        $row['doctor_id'] = (int) $row['doctor_id'];
        $row['duration'] = (int) $row['duration'];

        $row['start'] = $row['start_time'];
        $row['end']   = $row['end_time'];
        $rows[] = $row;
    }
    return $rows;
}

function db_all_schedules(): array {
    global $connection;
    $result = mysqli_query($connection, 'SELECT id, doctor_id, day, start_time, end_time, duration FROM doctor_schedules ORDER BY doctor_id, id');
    $grouped = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $row['id'] = (int) $row['id'];
        $row['doctor_id'] = (int) $row['doctor_id'];
        $row['duration'] = (int) $row['duration'];
        $row['start'] = $row['start_time'];
        $row['end']   = $row['end_time'];
        $grouped[$row['doctor_id']][] = $row;
    }
    return $grouped;
}

function db_create_schedule(array $schedule): int {
    global $connection;
    $stmt = mysqli_prepare($connection, 'INSERT INTO doctor_schedules (doctor_id, day, start_time, end_time, duration) VALUES (?, ?, ?, ?, ?)');
    mysqli_stmt_bind_param($stmt, 'isssi', $schedule['doctor_id'], $schedule['day'], $schedule['start'], $schedule['end'], $schedule['duration']);
    mysqli_stmt_execute($stmt);
    return (int) mysqli_insert_id($connection);
}

function db_delete_schedule(int $scheduleId, int $doctorId): void {
    global $connection;
    $stmt = mysqli_prepare($connection, 'DELETE FROM doctor_schedules WHERE id = ? AND doctor_id = ?');
    mysqli_stmt_bind_param($stmt, 'ii', $scheduleId, $doctorId);
    mysqli_stmt_execute($stmt);
}

function db_delete_user(int $userId): void {
    global $connection;
    $stmt = mysqli_prepare($connection, 'DELETE FROM users WHERE id = ?');
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
}
