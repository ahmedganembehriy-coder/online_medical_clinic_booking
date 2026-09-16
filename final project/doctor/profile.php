<?php
require_once __DIR__ . '/../dbc/dbc.php';
require_once __DIR__ . '/../config.php';
require_role('doctor');
$pageTitle='My Profile';
$user=current_user();
$docKey=null; $doc=null;
foreach($_SESSION['doctors'] as $k=>$d){
    if((int)$d['user_id']===(int)$user['id']){$docKey=$k;$doc=$d;break;}
}
if(!$doc){ header('Location: dashboard.php'); exit; }

$saved=''; $error='';
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['delete_account'])){
    db_delete_user($user['id']);
    $_SESSION = [];
    session_destroy();
    header('Location: ../login.php');
    exit;
}
if($_SERVER['REQUEST_METHOD']==='POST' && !isset($_POST['delete_account'])){
    $name=trim($_POST['name'] ?? '');
    $phone=trim($_POST['phone'] ?? '');
    $email=trim($_POST['email'] ?? '');
    $specialization=trim($_POST['specialization'] ?? '');
    $address=trim($_POST['address'] ?? '');
    $description=trim($_POST['description'] ?? '');

    if(!$name || !filter_var($email,FILTER_VALIDATE_EMAIL) || !$specialization || !$address || !$description){
        $error='Please complete all required professional profile fields.';
    }

    if(!$error && isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE){
        $allowed=['image/jpeg','image/png','image/webp'];
        if($_FILES['image']['error']!==UPLOAD_ERR_OK || !in_array($_FILES['image']['type'],$allowed,true)){
            $error='Doctor photo must be a JPG, PNG, or WEBP image.';
        }elseif($_FILES['image']['size']>3*1024*1024){
            $error='Doctor photo must be smaller than 3 MB.';
        }
    }

    if(!$error){
        $_SESSION['users'][$user['id']]['name']=$name;
        $_SESSION['users'][$user['id']]['phone']=$phone;
        $_SESSION['users'][$user['id']]['email']=$email;
        $_SESSION['doctors'][$docKey]['specialization']=$specialization;
        $_SESSION['doctors'][$docKey]['address']=$address;
        $_SESSION['doctors'][$docKey]['description']=$description;

        if(isset($_FILES['image']) && $_FILES['image']['error']===UPLOAD_ERR_OK){
            $uploadDir=__DIR__.'/../uploads/doctors';
            if(!is_dir($uploadDir)) mkdir($uploadDir,0775,true);
            $extension=strtolower(pathinfo($_FILES['image']['name'],PATHINFO_EXTENSION));
            $filename='doctor_'.$user['id'].'_'.time().'.'.$extension;
            if(move_uploaded_file($_FILES['image']['tmp_name'],$uploadDir.'/'.$filename)){
                $_SESSION['doctors'][$docKey]['image']='../uploads/doctors/'.$filename;
            }
        }
        db_update_user($_SESSION['users'][$user['id']]);
        db_update_doctor($_SESSION['doctors'][$docKey]);
        $_SESSION['users'] = db_users();
        $_SESSION['doctors'] = db_doctors();
        $docKey = (int) $doc['id'];
        $doc=$_SESSION['doctors'][$docKey];
        $user=current_user();
        $saved='Your account and professional profile were updated successfully.';
    }
}
include __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="profile-head">
        <img class="profile-img" src="<?=htmlspecialchars($doc['image'])?>" alt="Doctor profile photo">
        <div>
            <span class="eyebrow">SELF-MANAGED PROFILE</span>
            <h2><?=htmlspecialchars($user['name'])?></h2>
            <p><?=htmlspecialchars($doc['specialization'])?> · <?=htmlspecialchars($doc['address'])?></p>
        </div>
    </div>

    <div class="notice"><strong>No Admin in this system.</strong> You are responsible for your own account, professional information, profile photo, and working schedule.</div>
    <?php if($saved):?><div class="alert success"><?=htmlspecialchars($saved)?></div><?php endif;?>
    <?php if($error):?><div class="alert danger"><?=htmlspecialchars($error)?></div><?php endif;?>

    <form method="post" enctype="multipart/form-data" class="form-grid">
        <div class="section-label"><span>ACCOUNT INFORMATION</span><small>Stored in USERS</small></div>
        <div class="form-grid two">
            <label>Doctor name<input name="name" value="<?=htmlspecialchars($user['name'])?>" required></label>
            <label>Phone<input name="phone" value="<?=htmlspecialchars($user['phone'])?>"></label>
        </div>
        <label>Email<input type="email" name="email" value="<?=htmlspecialchars($user['email'])?>" required></label>

        <div class="divider"></div>
        <div class="section-label"><span>PROFESSIONAL INFORMATION</span><small>Stored in DOCTORS</small></div>
        <div class="form-grid two">
            <label>Specialization<input name="specialization" value="<?=htmlspecialchars($doc['specialization'])?>" required></label>
            <label>Clinic address<input name="address" value="<?=htmlspecialchars($doc['address'])?>" required></label>
        </div>
        <label>Professional description<textarea name="description" required><?=htmlspecialchars($doc['description'])?></textarea></label>
        <label>Change profile photo <span class="optional">(JPG, PNG or WEBP — max 3 MB)</span><input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>

        <div class="actions-row">
            <a class="btn secondary" href="dashboard.php">Back to dashboard</a>
            <button class="btn primary" type="submit">Save all changes</button>
        </div>
    </form>
</div>

<div class="card danger-zone">
    <div class="section-label"><span style="color:var(--danger)">DANGER ZONE</span></div>
    <p class="muted" style="margin:8px 0 16px;font-size:13px">Deleting your account will permanently remove your profile, all your schedules, and any associated data. This action cannot be undone.</p>
    <form method="post" id="delete-form" class="form-grid">
        <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-size:13px;font-weight:600;color:var(--danger)">
            <input type="checkbox" id="confirm-delete" onchange="document.getElementById('delete-btn').disabled = !this.checked">
            I understand this action is permanent and cannot be reversed
        </label>
        <button id="delete-btn" class="btn danger full" name="delete_account" value="1" type="submit" disabled onclick="return confirm('Are you absolutely sure you want to delete your account?')">Delete my account permanently</button>
    </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
