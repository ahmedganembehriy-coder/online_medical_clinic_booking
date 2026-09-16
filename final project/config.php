<?php
session_start();

$_SESSION['users'] = db_users();
$_SESSION['doctors'] = db_doctors();

if (!$_SESSION['users']) {
    $patientId = db_create_user([
        'name' => 'Ahmed Mohamed', 'phone' => '01012345678',
        'email' => 'patient@medibook.test', 'password' => password_hash('123456', PASSWORD_DEFAULT),
        'role' => 'patient', 'created_at' => '2026-09-01'
    ]);
    $doctorUserId = db_create_user([
        'name' => 'Dr. Mohamed Hassan', 'phone' => '01098765432',
        'email' => 'doctor@medibook.test', 'password' => password_hash('123456', PASSWORD_DEFAULT),
        'role' => 'doctor', 'created_at' => '2026-09-01'
    ]);
    db_create_doctor([
        'user_id' => $doctorUserId, 'specialization' => 'Cardiology',
        'description' => 'Experienced cardiologist focused on preventive care and heart health.',
        'image' => 'https://i.pravatar.cc/300?img=12', 'address' => 'Nasr City, Cairo'
    ]);
    $_SESSION['users'] = db_users();
    $_SESSION['doctors'] = db_doctors();
}

$allSchedules = db_all_schedules();
if (empty($allSchedules)) {
    $defaultSchedules = [
        1 => [
            ['day'=>'Saturday','start'=>'10:00','end'=>'14:00','duration'=>30],
            ['day'=>'Monday','start'=>'16:00','end'=>'20:00','duration'=>30],
            ['day'=>'Wednesday','start'=>'10:00','end'=>'14:00','duration'=>30],
        ],
        2 => [
            ['day'=>'Sunday','start'=>'11:00','end'=>'15:00','duration'=>30],
            ['day'=>'Tuesday','start'=>'17:00','end'=>'21:00','duration'=>30],
        ],
        3 => [
            ['day'=>'Monday','start'=>'12:00','end'=>'16:00','duration'=>30],
            ['day'=>'Thursday','start'=>'16:00','end'=>'20:00','duration'=>30],
        ],
    ];
    foreach ($defaultSchedules as $docId => $slots) {
        if (isset($_SESSION['doctors'][$docId])) {
            foreach ($slots as $slot) {
                db_create_schedule(array_merge($slot, ['doctor_id' => $docId]));
            }
        }
    }
    $allSchedules = db_all_schedules();
}
$_SESSION['doctor_schedules'] = $allSchedules;

// Reload appointments from MySQL on every request so patients and doctors
// see the same data, even after logout or from different browsers.
if (empty(db_appointments())) {
    $seedAppointments = [
        ['user_id'=>1, 'doctor_id'=>1, 'appointment_date'=>'2026-09-07', 'appointment_time'=>'16:30', 'status'=>'confirmed', 'ticket_number'=>'MED-1001', 'created_at'=>'2026-09-03'],
        ['user_id'=>1, 'doctor_id'=>2, 'appointment_date'=>'2026-09-12', 'appointment_time'=>'11:30', 'status'=>'pending', 'ticket_number'=>'MED-1002', 'created_at'=>'2026-09-04'],
    ];
    foreach ($seedAppointments as $appointment) {
        if (isset($_SESSION['users'][$appointment['user_id']], $_SESSION['doctors'][$appointment['doctor_id']])) {
            db_create_appointment($appointment);
        }
    }
}
$_SESSION['appointments'] = db_appointments();

if (!isset($_SESSION['notifications'])) {
    $_SESSION['notifications'] = [
        1 => [
            ['id'=>1,'user_id'=>1,'appointment_id'=>1,'message'=>'Your appointment with Dr. Mohamed Hassan has been confirmed.','is_read'=>false,'created_at'=>'2026-09-04'],
            ['id'=>2,'user_id'=>1,'appointment_id'=>2,'message'=>'Your appointment request was created successfully.','is_read'=>true,'created_at'=>'2026-09-04'],
        ],
        2 => [
            ['id'=>3,'user_id'=>2,'appointment_id'=>1,'message'=>'A patient booked an appointment with you.','is_read'=>false,'created_at'=>'2026-09-04'],
        ],
    ];
}

function current_user(): ?array {
    if (!isset($_SESSION['user_id'])) return null;
    return $_SESSION['users'][$_SESSION['user_id']] ?? null;
}

function app_url(string $path = ''): string {
    $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
    if (basename($scriptDir) === 'doctor' || basename($scriptDir) === 'patient') {
        $base = dirname($scriptDir);
    } else {
        $base = $scriptDir;
    }
    $base = rtrim(str_replace('\\', '/', $base), '/');
    return ($base ? $base : '') . '/' . ltrim($path, '/');
}

function require_login(): void {
    if (!current_user()) {
        header('Location: ' . app_url('login.php'));
        exit;
    }
}

function require_role(string $role): void {
    require_login();
    if (current_user()['role'] !== $role) {
        header('Location: ' . app_url('index.php'));
        exit;
    }
}

function doctor_by_id(int $doctorId): ?array {
    foreach ($_SESSION['doctors'] as $doctor) {
        if ((int)$doctor['id'] === $doctorId) {
            $user = $_SESSION['users'][$doctor['user_id']] ?? [];
            return array_merge($doctor, ['name'=>$user['name'] ?? 'Doctor']);
        }
    }
    return null;
}

function doctors(): array {
    $result = [];
    foreach ($_SESSION['doctors'] as $doctor) {
        $user = $_SESSION['users'][$doctor['user_id']] ?? [];
        $result[] = array_merge($doctor, ['name'=>$user['name'] ?? 'Doctor']);
    }
    return $result;
}

function appointment_by_id(int $id): ?array {
    return $_SESSION['appointments'][$id] ?? null;
}

// Always read schedules from MySQL so a newly added schedule is visible
// immediately to both the doctor and patients, even when their session is old.
function schedules_for_doctor(int $doctorId): array {
    $schedules = db_schedules_by_doctor($doctorId);
    $_SESSION['doctor_schedules'][$doctorId] = $schedules;
    return $schedules;
}

function status_class(string $status): string {
    return match ($status) {
        'confirmed' => 'success',
        'completed' => 'info',
        'cancelled' => 'danger',
        default => 'warning',
    };
}
