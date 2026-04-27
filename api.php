<?php
header('Content-Type: application/json');
require 'config.php';

$action = $_POST['action'] ?? '';


if ($action == 'register') {
    $nama = $_POST['nama'];
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT); 
    $role = 'mahasiswa';
    
    $pairing_code = 'KOS-' . strtoupper(substr(md5(uniqid()), 0, 4));

    $cek = $conn->query("SELECT id FROM users WHERE username = '$username'");
    if ($cek->num_rows > 0) {
        echo json_encode(["status" => "error", "message" => "Username sudah digunakan!"]);
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO users (nama, username, password, role, pairing_code) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $nama, $username, $password, $role, $pairing_code);
    
    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "Akun berhasil dibuat!", "pairing_code" => $pairing_code]);
    } else {
        echo json_encode(["status" => "error", "message" => "Gagal membuat akun. Pastikan kolom database sudah ditambahkan."]);
    }
    $stmt->close();
}

elseif ($action == 'login_mahasiswa') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, nama, password, pairing_code, current_streak FROM users WHERE username = ? AND role = 'mahasiswa'");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            echo json_encode([
                "status" => "success", 
                "user_id" => $user['id'],
                "nama" => $user['nama'],
                "pairing_code" => $user['pairing_code'],
                "current_streak" => $user['current_streak']
            ]);
        } else {
            echo json_encode(["status" => "error", "message" => "Password salah!"]);
        }
    } else {
        echo json_encode(["status" => "error", "message" => "Username tidak ditemukan!"]);
    }
    $stmt->close();
}


elseif ($action == 'submit_log') {
    $user_id = (int)$_POST['user_id'];
    $sleep = (int)$_POST['sleep'];
    $veggie = $_POST['veggie'];
    $mood = $_POST['mood'];

    $cek = $conn->query("SELECT id FROM daily_logs WHERE user_id = $user_id AND tanggal = CURRENT_DATE");
    
    if ($cek->num_rows > 0) {
        $stmt = $conn->prepare("UPDATE daily_logs SET sleep_hours=?, veggie_intake=?, mood=?, is_validated=0 WHERE user_id=? AND tanggal=CURRENT_DATE");
        $stmt->bind_param("issi", $sleep, $veggie, $mood, $user_id);
    } else {
        $stmt = $conn->prepare("INSERT INTO daily_logs (user_id, sleep_hours, veggie_intake, mood, is_validated) VALUES (?, ?, ?, ?, 0)");
        $stmt->bind_param("iiss", $user_id, $sleep, $veggie, $mood);
    }

    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "Jurnal berhasil disimpan! Menunggu validasi Orang Tua."]);
    } else {
        echo json_encode(["status" => "error", "message" => "Gagal menyimpan data. Pastikan kolom is_validated sudah ada di tabel."]);
    }
    $stmt->close();
} 

elseif ($action == 'get_parent_status') {
    $pairing_code = $_POST['pairing_code'];

    $stmt = $conn->prepare("SELECT id, nama FROM users WHERE pairing_code = ? AND role = 'mahasiswa'");
    $stmt->bind_param("s", $pairing_code);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 0) {
        echo json_encode(["status" => "error", "message" => "Kode pairing tidak valid."]);
        exit;
    }

    $anak = $result->fetch_assoc();
    $anak_id = $anak['id'];

    $today_log = $conn->query("SELECT is_validated FROM daily_logs WHERE user_id = $anak_id AND tanggal = CURRENT_DATE");
    $needs_validation = false;
    if ($today_log->num_rows > 0) {
        $log_data = $today_log->fetch_assoc();
        if ($log_data['is_validated'] == 0) {
            $needs_validation = true; 
        }
    }

    $logs = $conn->query("SELECT sleep_hours, veggie_intake, mood FROM daily_logs WHERE user_id = $anak_id ORDER BY tanggal DESC LIMIT 3");
    
    if ($logs->num_rows == 0) {
         echo json_encode([
            "status" => "success", 
            "nama" => $anak['nama'],
            "color_code" => "yellow",
            "desc" => "Belum ada catatan kesehatan minggu ini.",
            "needs_validation" => false
        ]);
        exit;
    }

    $total_sleep = 0; $count = 0;
    while($row = $logs->fetch_assoc()) {
        $total_sleep += $row['sleep_hours'];
        $count++;
    }
    $avg_sleep = $total_sleep / $count;

    if ($avg_sleep >= 6) {
        $color = 'green';
        $desc = "Pola tidur dan nutrisi {$anak['nama']} cukup teratur. Tidak ada hal yang perlu dikhawatirkan.";
    } elseif ($avg_sleep >= 4) {
        $color = 'yellow';
        $desc = "Indikator stamina menurun. Kemungkinan karena kurang istirahat atau tugas kuliah menumpuk.";
    } else {
        $color = 'red';
        $desc = "Pola hidup sangat tidak teratur. Indikator menunjukkan akumulasi kurang tidur yang ekstrem.";
    }

    echo json_encode([
        "status" => "success",
        "nama" => $anak['nama'],
        "color_code" => $color,
        "desc" => $desc,
        "needs_validation" => $needs_validation 
    ]);
}


elseif ($action == 'validate_streak') {
    $pairing_code = $_POST['pairing_code'];
    $today = date('Y-m-d');

    $stmt = $conn->prepare("SELECT id, current_streak, last_log_date FROM users WHERE pairing_code = ? AND role = 'mahasiswa'");
    $stmt->bind_param("s", $pairing_code);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $anak = $result->fetch_assoc();
        $anak_id = $anak['id'];
        $streak = (int)$anak['current_streak'];
        $last_date = $anak['last_log_date'];

        $cek_log = $conn->query("SELECT id FROM daily_logs WHERE user_id = $anak_id AND tanggal = '$today' AND is_validated = 0");
        
        if ($cek_log->num_rows > 0) {
            
            if ($last_date == date('Y-m-d', strtotime('-1 day'))) {
                $streak++; 
            } elseif ($last_date != $today) {
                $streak = 1;
            }

            $conn->query("UPDATE users SET current_streak = $streak, last_log_date = '$today' WHERE id = $anak_id");
            $conn->query("UPDATE daily_logs SET is_validated = 1 WHERE user_id = $anak_id AND tanggal = '$today'");

            echo json_encode(["status" => "success", "new_streak" => $streak]);
        } else {
            echo json_encode(["status" => "error", "message" => "Jurnal sudah divalidasi atau belum diisi oleh anak."]);
        }
    } else {
        echo json_encode(["status" => "error", "message" => "Kode pairing tidak ditemukan."]);
    }
    $stmt->close(); 
}

elseif ($action == 'check_student_updates') {
    $user_id = (int)$_POST['user_id'];
    $today = date('Y-m-d');

    $stmt = $conn->query("SELECT is_validated FROM daily_logs WHERE user_id = $user_id AND tanggal = '$today'");
    $is_validated = 0;
    if ($stmt->num_rows > 0) {
        $log = $stmt->fetch_assoc();
        $is_validated = (int)$log['is_validated'];
    }

    $q_user = $conn->query("SELECT current_streak FROM users WHERE id = $user_id");
    $streak = 0;
    if ($q_user->num_rows > 0) {
        $u = $q_user->fetch_assoc();
        $streak = (int)$u['current_streak'];
    }

    echo json_encode([
        "status" => "success", 
        "is_validated" => $is_validated, 
        "current_streak" => $streak
    ]);
}

$conn->close();
?>