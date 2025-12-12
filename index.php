<?php
session_start();
$conn = new mysqli("localhost","root","","pool");
if($conn->connect_error) die("Ошибка подключения: " . $conn->connect_error);

// --- регистрация ---
if(isset($_POST['action']) && $_POST['action']=='register'){
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role']=='admin'?'admin':'user';
    $conn->query("INSERT INTO users(username,password,role) VALUES('$username','$password','$role')");
    echo "<p style='color:green;'>Пользователь зарегистрирован! Теперь войдите.</p>";
}

// --- вход ---
if(isset($_POST['action']) && $_POST['action']=='login'){
    $username = $_POST['username'];
    $password = $_POST['password'];
    $res = $conn->query("SELECT * FROM users WHERE username='$username'");
    if($res->num_rows>0){
        $user = $res->fetch_assoc();
        if(password_verify($password,$user['password'])){
            $_SESSION['user_id']=$user['id'];
            $_SESSION['username']=$user['username'];
            $_SESSION['role']=$user['role'];
            header("Location:index.php");
            exit;
        } else $error = "Неверный пароль";
    } else $error = "Пользователь не найден";
}

// --- выход ---
if(isset($_GET['logout'])){
    session_destroy();
    header("Location:index.php");
    exit;
}

// --- бронирование/отмена ---
if(isset($_POST['action']) && $_POST['action']=='book' && isset($_SESSION['user_id'])){
    $month = intval($_POST['month']);
    $day = intval($_POST['day']);
    $slot = $_POST['slot'];
    $user_id = $_SESSION['user_id'];

    $res = $conn->query("SELECT * FROM bookings WHERE month=$month AND day=$day AND slot='$slot'");
    if($res->num_rows>0){
        $booking = $res->fetch_assoc();
        if($booking['user_id']==$user_id){
            $conn->query("DELETE FROM bookings WHERE month=$month AND day=$day AND slot='$slot'");
        }
    } else {
        $conn->query("INSERT INTO bookings(user_id,month,day,slot) VALUES($user_id,$month,$day,'$slot')");
    }
    echo "ok"; exit;
}

// --- проверка слота ---
if(isset($_POST['action']) && $_POST['action']=='check'){
    $month=intval($_POST['month']); $day=intval($_POST['day']); $slot=$_POST['slot'];
    $res=$conn->query("SELECT * FROM bookings WHERE month=$month AND day=$day AND slot='$slot'");
    if($res->num_rows==0) echo 'free';
    else{
        $b=$res->fetch_assoc();
        echo $b['user_id']==$_SESSION['user_id']?'mine':'other';
    }
    exit;
}

// --- админ удаление ---
if(isset($_POST['action']) && $_POST['action']=='delete' && $_SESSION['role']=='admin'){
    $id = intval($_POST['id']);
    $conn->query("DELETE FROM bookings WHERE id=$id");
    echo "ok"; exit;
}

// --- отчет для админа ---
if(isset($_POST['action']) && $_POST['action']=='report'){
    if($_SESSION['role']=='admin') $res=$conn->query("SELECT b.id,u.username,b.month,b.day,b.slot FROM bookings b JOIN users u ON b.user_id=u.id ORDER BY month,day,slot");
    echo "<table border='1' style='border-collapse:collapse;padding:5px;'><tr><th>ID</th><th>Пользователь</th><th>Месяц</th><th>День</th><th>Слот</th><th>Удалить</th></tr>";
    while($r=$res->fetch_assoc()){
        echo "<tr><td>{$r['id']}</td><td>{$r['username']}</td><td>{$r['month']}</td><td>{$r['day']}</td><td>{$r['slot']}</td>";
        echo "<td><button onclick=\"fetch('index.php',{method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:'action=delete&id={$r['id']}'}).then(r=>r.text()).then(()=>renderReport())\">Удалить</button></td></tr>";
    }
    echo "</table>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Бассейн - Запись на тренировки</title>
<style>
body { font-family: Arial; background:#fff8f0; color:#4a3f35; }
.container { max-width:800px; margin:30px auto; padding:20px; background:#fff1e0; border-radius:10px; box-shadow:0 0 10px rgba(0,0,0,0.1); }
button { background:#f5d6a1; border:none; padding:8px 12px; margin:2px; border-radius:5px; cursor:pointer; }
button.mine { background:orange; color:#fff; }
button.other { background:red; color:#fff; }
button.free { background:green; color:#fff; }
select, table { margin-top:10px; width:100%; }
table { border-collapse: collapse; }
td, th { border:1px solid #f5d6a1; padding:8px; text-align:center; }
</style>
</head>
<body>
<div class="container">
<h1>Бассейн - Запись на тренировки</h1>

<?php if(!isset($_SESSION['user_id'])): ?>
<h2>Регистрация</h2>
<form method="post">
<input type="hidden" name="action" value="register">
<input type="text" name="username" placeholder="Имя пользователя" required>
<input type="password" name="password" placeholder="Пароль" required>
<label>Роль:
<select name="role">
<option value="user">Пользователь</option>
<option value="admin">Админ</option>
</select>
</label>
<button type="submit">Зарегистрироваться</button>
</form>

<h2>Вход</h2>
<form method="post">
<input type="hidden" name="action" value="login">
<input type="text" name="username" placeholder="Имя пользователя" required>
<input type="password" name="password" placeholder="Пароль" required>
<button type="submit">Войти</button>
</form>
<?php if(isset($error)) echo "<p style='color:red;'>$error</p>"; ?>

<?php else: ?>
<p>Привет, <b><?=$_SESSION['username']?></b>! (<a href="?logout=1">Выйти</a>)</p>

<?php if($_SESSION['role']=='user'): ?>
<label>Месяц: <select id="monthSelect"></select></label>
<label>День: <select id="daySelect"></select></label>
<div id="slots"></div>

<script>
let monthSelect=document.getElementById('monthSelect'), daySelect=document.getElementById('daySelect'), slotsDiv=document.getElementById('slots');

for(let m=1;m<=12;m++){ let o=document.createElement('option'); o.value=m;o.text=m; monthSelect.appendChild(o);}
monthSelect.addEventListener('change', renderDays);
daySelect.addEventListener('change', renderSlots);
renderDays();

function renderDays(){
    let month=parseInt(monthSelect.value);
    daySelect.innerHTML='';
    let days=new Date(2025,month,0).getDate();
    for(let d=1;d<=days;d++){ let o=document.createElement('option'); o.value=d;o.text=d; daySelect.appendChild(o);}
    renderSlots();
}

function renderSlots(){
    let month=monthSelect.value, day=daySelect.value;
    slotsDiv.innerHTML='';
    for(let h=8;h<=20;h++){
        let slot=h+":00";
        let btn=document.createElement('button');
        btn.textContent = slot;
        btn.classList.add('free');
        fetch('index.php', {
            method:'POST',
            headers:{'Content-Type':'application/x-www-form-urlencoded'},
            body:`action=check&month=${month}&day=${day}&slot=${slot}`
        }).then(r=>r.text()).then(status=>{
            btn.classList.remove('free','mine','other');
            btn.classList.add(status);
            if(status=='mine') btn.textContent = slot + " (Вы)";
            else if(status=='other') btn.textContent = slot + " (Занято)";
        });
        btn.onclick=()=>{
            fetch('index.php',{
                method:'POST',
                headers:{'Content-Type':'application/x-www-form-urlencoded'},
                body:`action=book&month=${month}&day=${day}&slot=${slot}`
            }).then(r=>r.text()).then(resp=>{
                renderSlots();
                alert('Бронь обновлена!');
            });
        };
        slotsDiv.appendChild(btn);
    }
}
</script>

<?php else: ?>
<h2>Админ - Все бронирования</h2>
<div id="reportDiv"></div>
<script>
function renderReport(){
    fetch('index.php',{method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},body:`action=report`})
    .then(r=>r.text()).then(html=>document.getElementById('reportDiv').innerHTML=html);
}
renderReport();
</script>
<?php endif; ?>

<?php endif; ?>
</div>
</body>
</html>
