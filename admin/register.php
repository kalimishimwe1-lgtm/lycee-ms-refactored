<?php
require_once 'config.php';
$error=''; $success=''; $regData=null;
$provinces=getRwandanProvinces();

if($_SERVER['REQUEST_METHOD']=='POST'){
    $first=sanitize($_POST['first_name']); $last=sanitize($_POST['last_name']); $email=sanitize($_POST['email']); $phone=sanitize($_POST['phone']);
    $level=sanitize($_POST['level']); $parent=sanitize($_POST['parent_name']); $parent_phone=sanitize($_POST['parent_phone']);
    $province=sanitize($_POST['province']); $district=sanitize($_POST['district']); $sector=sanitize($_POST['sector']); $cell=sanitize($_POST['cell']); $village=sanitize($_POST['village']);
    $address="Province: $province, District: $district, Sector: $sector, Cell: $cell, Village: $village";
    $errors=[];
    if(strlen($first)<2) $errors[]="First name too short";
    if(strlen($last)<2) $errors[]="Last name too short";
    if(!filter_var($email,FILTER_VALIDATE_EMAIL)) $errors[]="Invalid email";
    if(strlen($phone)<10) $errors[]="Phone too short";
    if(!$level) $errors[]="Select level";
    if(strlen($parent)<3) $errors[]="Parent name required";
    if(strlen($parent_phone)<10) $errors[]="Parent phone required";
    $check=$conn->prepare("SELECT id FROM students WHERE email=?");
    $check->bind_param("s",$email);$check->execute();if($check->get_result()->num_rows>0) $errors[]="Email already registered";
    if(empty($errors)){
        $code=generateRegistrationCode();
        $stmt=$conn->prepare("INSERT INTO students (first_name,last_name,email,phone,level,parent_name,parent_phone,province,district,sector,cell,village,address,registration_code) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("ssssssssssssss",$first,$last,$email,$phone,$level,$parent,$parent_phone,$province,$district,$sector,$cell,$village,$address,$code);
        if($stmt->execute()){
            $regData=['id'=>$stmt->insert_id,'first_name'=>$first,'last_name'=>$last,'email'=>$email,'phone'=>$phone,'level'=>$level,'parent_name'=>$parent,'address'=>$address,'registration_code'=>$code,'created_at'=>date('Y-m-d H:i:s')];
            showToast("Registration successful! Pending admin approval. Code: $code","success");
        } else $error="DB error";
    } else $error=implode("<br>",$errors);
}
?>
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><title>Register - Lycee de Muhura</title><link href="https://fonts.googleapis.com/css2?family=Playfair+Display&family=DM+Sans&display=swap" rel="stylesheet"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"><style>
*{margin:0;padding:0;box-sizing:border-box}body{font-family:'DM Sans',sans-serif;background:linear-gradient(135deg,#0f2e2e,#1a4a4a);padding:100px 20px 60px}
.navbar{position:fixed;top:0;left:0;right:0;background:rgba(10,10,10,0.95);backdrop-filter:blur(20px);border-bottom:1px solid #2a2a2a;padding:0 2rem;height:70px;display:flex;align-items:center;justify-content:space-between}
.nav-brand{display:flex;align-items:center;gap:12px;text-decoration:none}.nav-brand-text{font-family:'Playfair Display',serif;font-weight:700;color:#f0ece4}.nav-brand-text span{color:#c9a84c}
.nav-links{display:flex;gap:8px;list-style:none}.nav-links a{text-decoration:none;color:#8a8578;padding:8px 16px;border-radius:10px}.nav-links a:hover,.nav-links a.active{color:#c9a84c;background:rgba(201,168,76,0.1)}.btn-admin{background:#c9a84c;color:#0a0a0a!important}
.mobile-toggle{display:none}.register-container{max-width:900px;margin:0 auto;background:#fff;border-radius:28px;overflow:hidden}.register-header{background:linear-gradient(135deg,#c9a84c,#b8922e);padding:30px;text-align:center}.register-header h1{font-family:'Playfair Display',serif;color:#1e3c3c}
.register-body{padding:35px}.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px}.form-group{margin-bottom:5px}.form-group label{font-weight:600;color:#1e3c3c}.form-group input,.form-group select{width:100%;padding:12px;border:2px solid #e5e7eb;border-radius:12px}.btn-register{width:100%;background:linear-gradient(135deg,#c9a84c,#b8922e);color:#1e3c3c;border:none;padding:15px;border-radius:14px;font-weight:700;margin-top:20px;cursor:pointer}
.alert{padding:12px;border-radius:12px;margin-bottom:20px}.alert-error{background:#fee2e2;color:#991b1b}.registration-card{background:#fef9e6;border-radius:16px;padding:20px;text-align:center}.reg-code{font-size:24px;font-weight:bold;color:#c9a84c}.btn-print{background:#1e3c3c;color:white;padding:10px 20px;border-radius:10px;display:inline-flex;gap:8px;margin-top:15px;cursor:pointer}
.toast-container{position:fixed;top:80px;right:20px;z-index:2000}.toast{background:#fff;border-radius:10px;padding:12px 20px;border-left:4px solid #10b981}
@media(max-width:768px){.mobile-toggle{display:block}.nav-links{display:none;position:fixed;top:70px;left:0;right:0;background:#0a0a0a;flex-direction:column;padding:1rem}.nav-links.open{display:flex}.form-grid{grid-template-columns:1fr}}
</style></head>
<body>
<div class="toast-container"><?= displayToast() ?></div>
<nav class="navbar"><a class="nav-brand" href="index.php"><svg width="40" height="40" viewBox="0 0 100 100"><path d="M50 5 L90 20 L90 55 Q90 85 50 97 Q10 85 10 55 L10 20 Z" fill="none" stroke="#c9a84c" stroke-width="2.5"/></svg><div class="nav-brand-text">Lycee de Muhura<br><span>Registration</span></div></a><button class="mobile-toggle" onclick="document.getElementById('navLinks').classList.toggle('open')"><i class="fas fa-bars"></i></button><ul class="nav-links" id="navLinks"><li><a href="index.php">Home</a></li><li><a href="register.php" class="active">Register</a></li><li><a href="about.php">About</a></li><li><a href="news.php">News</a></li><li><a href="entertainment.php">Entertainment</a></li><li><a href="student-status.php">Check Status</a></li><li><a href="admin-login.php" class="btn-admin">Admin</a></li></ul></nav>
<div class="register-container"><div class="register-header"><svg width="50" viewBox="0 0 100 100"><path d="M50 5 L90 20 L90 55 Q90 85 50 97 Q10 85 10 55 L10 20 Z" fill="none" stroke="#1e3c3c" stroke-width="2.5"/></svg><h1>Student Registration</h1></div>
<div class="register-body">
<?php if($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>
<?php if($regData): ?>
<div id="printArea" class="registration-card"><h3><i class="fas fa-check-circle"></i> Registration Successful!</h3><p>Your application is pending admin approval.</p><div class="reg-code"><?= $regData['registration_code'] ?></div><p><strong>Name:</strong> <?= $regData['first_name'].' '.$regData['last_name'] ?></p><p><strong>Email:</strong> <?= $regData['email'] ?></p><p><strong>Level:</strong> <?= $regData['level'] ?></p><p><strong>Status:</strong> <span style="color:#f39c12">Pending Approval</span></p><button onclick="printRegistration()" class="btn-print"><i class="fas fa-print"></i> Print / Save PDF</button></div>
<?php else: ?>
<form method="POST" onsubmit="return validateForm()"><div class="form-grid">
<div class="form-group"><label>First Name *</label><input type="text" name="first_name" id="fn" required></div>
<div class="form-group"><label>Last Name *</label><input type="text" name="last_name" id="ln" required></div>
<div class="form-group"><label>Email *</label><input type="email" name="email" id="em" required></div>
<div class="form-group"><label>Phone *</label><input type="tel" name="phone" id="ph" required></div>
<div class="form-group"><label>Level *</label><select name="level" id="lv" required><option value="">Select</option><option>Level 3</option><option>Level 4</option><option>Level 5</option></select></div>
<div class="form-group"><label>Parent Name *</label><input type="text" name="parent_name" id="pn" required></div>
<div class="form-group"><label>Parent Phone *</label><input type="tel" name="parent_phone" id="pp" required></div>
<div class="form-group"><label>Province *</label><select name="province" id="province" onchange="updateDistricts()" required><option value="">Select Province</option><?php foreach($provinces as $p=>$d): ?><option value="<?= $p ?>"><?= $p ?></option><?php endforeach; ?></select></div>
<div class="form-group"><label>District *</label><select name="district" id="district" required><option value="">Select District</option></select></div>
<div class="form-group"><label>Sector</label><input type="text" name="sector"></div>
<div class="form-group"><label>Cell</label><input type="text" name="cell"></div>
<div class="form-group"><label>Village</label><input type="text" name="village"></div>
</div><button type="submit" class="btn-register"><i class="fas fa-paper-plane"></i> Submit Application</button></form>
<?php endif; ?>
</div></div>
<script>
const districtsData = <?= json_encode($provinces) ?>;
function updateDistricts(){let prov=document.getElementById('province').value;let dist=document.getElementById('district');dist.innerHTML='<option value="">Select District</option>';if(prov && districtsData[prov]){districtsData[prov].forEach(d=>{let opt=document.createElement('option');opt.value=d;opt.textContent=d;dist.appendChild(opt);})}}
function validateForm(){if(document.getElementById('fn').value.length<2){alert('First name too short');return false} if(document.getElementById('ln').value.length<2){alert('Last name too short');return false} let email=document.getElementById('em').value; if(!email.includes('@')||!email.includes('.')){alert('Invalid email');return false} if(document.getElementById('ph').value.length<10){alert('Phone too short');return false} if(document.getElementById('pn').value.length<3){alert('Parent name required');return false} if(document.getElementById('pp').value.length<10){alert('Parent phone required');return false} if(!document.getElementById('lv').value){alert('Select level');return false} if(!document.getElementById('province').value){alert('Select province');return false} return true}
function printRegistration(){let content=document.getElementById('printArea').innerHTML;let w=window.open('','_blank');w.document.write('<html><head><title>Registration Confirmation</title><link href="https://fonts.googleapis.com/css2?family=Playfair+Display&family=DM+Sans&display=swap" rel="stylesheet"><style>body{font-family:"DM Sans",sans-serif;padding:40px}.card{max-width:600px;margin:0 auto;border:1px solid #ccc;padding:30px;border-radius:16px}.reg-code{font-size:24px;color:#c9a84c}</style></head><body><div class="card">'+content+'<div class="footer" style="margin-top:30px;font-size:12px;color:#666">Lycee de Muhura - Official Registration</div></div><script>window.onload=function(){window.print();setTimeout(function(){window.close()},500)}<\/script></body></html>');w.document.close();}
</script>
</body>
</html>