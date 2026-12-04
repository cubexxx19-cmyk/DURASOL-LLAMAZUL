<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Ingresar | DURASOL Gestión GLP</title>
<link rel="icon" href="{{ asset('img/durasol-logo.webp') }}">
<style>
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:grid;place-items:center;padding:20px;font-family:Arial,sans-serif;color:#1e2937;background:linear-gradient(112deg,#10243a 0%,#173b5d 52%,#142b46 100%)}
.card{width:100%;max-width:390px;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 18px 40px #0000004d}
.head{padding:22px 24px 18px;background:#142b46;color:#fff;display:flex;align-items:center;gap:13px;border-bottom:4px solid #ed963e}
.logo{width:62px;height:62px;flex:0 0 62px;border:2px solid #f3a34b;border-radius:14px;background:#fff;overflow:hidden}
.logo img{display:block;width:100%;height:100%;object-fit:contain}
.name{font-size:23px;font-weight:900;letter-spacing:.035em}.name span{color:#f5a34b}
.desc{margin-top:5px;color:#dce8f3;font-size:10px;font-weight:800;letter-spacing:.13em;text-transform:uppercase}
form{padding:22px 24px 24px;display:grid;gap:14px}
h1{margin:0;font-size:17px;color:#142b46}
label{display:grid;gap:6px;font-size:12px;font-weight:700;color:#3b4a5c}
input[type=email],input[type=password]{width:100%;padding:11px 12px;border:1px solid #cfd7e1;border-radius:9px;font-size:14px}
input:focus{outline:2px solid #ed963e55;border-color:#ed963e}
.remember{display:flex;align-items:center;gap:8px;font-weight:400}
button{border:0;border-radius:9px;padding:12px;background:#142b46;color:#fff;font-size:14px;font-weight:700;cursor:pointer;box-shadow:inset 0 -3px #ed963e}
button:hover{background:#173b5d}
.error{padding:10px 12px;border-radius:9px;background:#fdecec;color:#a12626;font-size:12px}
.ok{padding:10px 12px;border-radius:9px;background:#eaf6ee;color:#226b3a;font-size:12px}
.foot{padding:0 24px 18px;color:#8994a1;font-size:10px;text-align:center}
</style>
</head>
<body>
<main class="card">
  <div class="head">
    <div class="logo"><img src="{{ asset('img/durasol-logo.webp') }}" alt="DURASOL"></div>
    <div><div class="name">DURA<span>SOL</span></div><div class="desc">Gestión GLP</div></div>
  </div>
  <form method="POST" action="{{ url('/login') }}">
    @csrf
    <h1>Ingresar al sistema</h1>
    @if (session('logged_out'))
      <div class="ok">Sesión cerrada correctamente.</div>
    @endif
    @if ($errors->any())
      <div class="error">{{ $errors->first() }}</div>
    @endif
    <label>Correo
      <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
    </label>
    <label>Contraseña
      <input type="password" name="password" required autocomplete="current-password">
    </label>
    <label class="remember"><input type="checkbox" name="remember" value="1"> Mantener sesión iniciada</label>
    <button type="submit">Ingresar</button>
  </form>
  <div class="foot">DURASOL PERÚ · Liquidaciones · Créditos · Balones</div>
</main>
<script>
// Borra la copia local de los datos: al ingresar se vuelven a cargar desde la base de datos.
// Se conservan los cambios que no alcanzaron a guardarse (se envían al volver a entrar).
try{var p={};try{p=JSON.parse(localStorage.getItem('__glp_pending_sync__')||'{}')||{};}catch(e){}
Object.keys(localStorage).filter(function(k){return k.indexOf('glp_')===0&&!p[k];}).forEach(function(k){localStorage.removeItem(k);});}catch(e){}
</script>
</body>
</html>
