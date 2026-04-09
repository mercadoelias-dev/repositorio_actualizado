<?php
require_once __DIR__.'/../src/auth.php';
require_once __DIR__.'/../src/helpers.php';
requireLogin();
requireRole($pdo, 'ADMINISTRADOR');

$admin_id = $_SESSION['user_id'];
$flash = get_flash();

// ── Acciones POST ─────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        http_response_code(403);
        echo 'Token de seguridad inválido';
        exit;
    }

    $accion     = $_POST['accion'] ?? '';
    $target_id  = intval($_POST['profesor_id'] ?? 0);

    // No permitir actuar sobre sí mismo
    if ($target_id === $admin_id) {
        flash('No puedes modificar tu propia cuenta.');
        header('Location: admin_usuarios.php');
        exit;
    }

    if ($accion === 'crear_usuario') {
        $primer_nombre    = trim($_POST['primer_nombre'] ?? '');
        $segundo_nombre   = trim($_POST['segundo_nombre'] ?? '');
        $primer_apellido  = trim($_POST['primer_apellido'] ?? '');
        $segundo_apellido = trim($_POST['segundo_apellido'] ?? '');
        $email  = trim($_POST['email'] ?? '');
        $pass   = $_POST['password'] ?? '';
        $pass2  = $_POST['password2'] ?? '';
        $rol    = in_array($_POST['rol'] ?? '', ['ADMINISTRADOR','SOLICITANTE']) ? $_POST['rol'] : 'SOLICITANTE';
        $err = [];
        if (empty($primer_nombre))   $err[] = 'El primer nombre es obligatorio.';
        if (empty($primer_apellido)) $err[] = 'El primer apellido es obligatorio.';
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $err[] = 'Correo no válido.';
        if (strlen($pass) < 8)              $err[] = 'Mínimo 8 caracteres.';
        if (!preg_match('/[A-Z]/', $pass))  $err[] = 'Debe tener una mayúscula.';
        if (!preg_match('/[a-z]/', $pass))  $err[] = 'Debe tener una minúscula.';
        if (!preg_match('/[0-9]/', $pass))  $err[] = 'Debe tener un número.';
        if (!preg_match('/[\W_]/', $pass))  $err[] = 'Debe tener un carácter especial.';
        if ($pass !== $pass2)               $err[] = 'Las contraseñas no coinciden.';
        if (empty($err)) {
            $chk = $pdo->prepare("SELECT profesor_id FROM profesores WHERE email=?");
            $chk->execute([$email]);
            if ($chk->fetch()) { $err[] = 'El correo ya está registrado.'; }
        }
        if (empty($err)) {
            $pdo->prepare("INSERT INTO profesores (primer_nombre,segundo_nombre,primer_apellido,segundo_apellido,email,password_hash,rol) VALUES (?,?,?,?,?,?,?)")
                ->execute([$primer_nombre, $segundo_nombre ?: null, $primer_apellido, $segundo_apellido ?: null, $email, password_hash($pass, PASSWORD_DEFAULT), $rol]);
            flash('Usuario creado correctamente.');
            header('Location: admin_usuarios.php'); exit;
        } else {
            flash('Error: ' . implode(' | ', $err));
            header('Location: admin_usuarios.php'); exit;
        }
    }

    if ($accion === 'reset_password' && $target_id > 0) {
        $nueva = $_POST['nueva_pass'] ?? '';
        $conf  = $_POST['conf_pass'] ?? '';
        $err = [];
        if (strlen($nueva) < 8)             $err[] = 'Mínimo 8 caracteres.';
        if (!preg_match('/[A-Z]/', $nueva))  $err[] = 'Debe tener una mayúscula.';
        if (!preg_match('/[a-z]/', $nueva))  $err[] = 'Debe tener una minúscula.';
        if (!preg_match('/[0-9]/', $nueva))  $err[] = 'Debe tener un número.';
        if (!preg_match('/[\W_]/', $nueva))  $err[] = 'Debe tener un carácter especial.';
        if ($nueva !== $conf)                $err[] = 'Las contraseñas no coinciden.';
        if (empty($err)) {
            $pdo->prepare("UPDATE profesores SET password_hash=? WHERE profesor_id=?")
                ->execute([password_hash($nueva, PASSWORD_DEFAULT), $target_id]);
            flash('Contraseña actualizada correctamente.');
        } else {
            flash('Error: ' . implode(' | ', $err));
        }
        header('Location: admin_usuarios.php'); exit;
    }

    if ($accion === 'cambiar_rol' && $target_id > 0) {
        $nuevo_rol = $_POST['nuevo_rol'] ?? '';
        $roles_validos = ['ADMINISTRADOR', 'SOLICITANTE'];

        if (in_array($nuevo_rol, $roles_validos)) {
            $stmt = $pdo->prepare("UPDATE profesores SET rol = ? WHERE profesor_id = ?");
            $stmt->execute([$nuevo_rol, $target_id]);
            flash('Rol actualizado correctamente.');
        }
    }

    if ($accion === 'eliminar' && $target_id > 0) {
        // Verificar que no sea el último admin
        $total_admins = $pdo->query("SELECT COUNT(*) FROM profesores WHERE rol='ADMINISTRADOR'")->fetchColumn();
        $es_admin = $pdo->prepare("SELECT rol FROM profesores WHERE profesor_id=?");
        $es_admin->execute([$target_id]);
        $rol_target = $es_admin->fetchColumn();

        if ($rol_target === 'ADMINISTRADOR' && $total_admins <= 1) {
            flash('No puedes eliminar el único administrador del sistema.');
        } else {
            $stmt = $pdo->prepare("DELETE FROM profesores WHERE profesor_id = ?");
            $stmt->execute([$target_id]);
            flash('Usuario eliminado correctamente.');
        }
    }

    header('Location: admin_usuarios.php');
    exit;
}

// ── Obtener usuarios ──────────────────────────────────────────────────────────
$stmt = $pdo->query("
    SELECT p.profesor_id,
           p.primer_nombre, p.segundo_nombre, p.primer_apellido, p.segundo_apellido,
           CONCAT(p.primer_nombre, ' ', IFNULL(p.segundo_nombre,''), ' ', p.primer_apellido, ' ', IFNULL(p.segundo_apellido,'')) as nombre,
           p.email, p.rol, p.fecha_creacion, p.foto,
           COUNT(s.solicitud_id) as total_solicitudes
    FROM profesores p
    LEFT JOIN solicitudes s ON s.profesor_solicitante_id = p.profesor_id
    GROUP BY p.profesor_id
    ORDER BY p.fecha_creacion DESC
");
$usuarios = $stmt->fetchAll();

// Array de roles disponibles
$roles = ['ADMINISTRADOR', 'SOLICITANTE'];

include 'header.php';
?>

<div class="header-row">
    <div class="header-title">Gestión de Usuarios</div>
    <div>
        <span class="small">Total: <span class="badge"><?= count($usuarios) ?></span></span>
        <button class="btn btn-primary" style="margin-left:12px" onclick="document.getElementById('modalCrear').style.display='flex'">+ Crear usuario</button>
    </div>
</div>

<?php if ($flash): ?>
    <div class="alert alert-info"><?= h($flash) ?></div>
<?php endif; ?>

<!-- Modal crear usuario -->
<div id="modalCrear" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:1000;align-items:center;justify-content:center">
  <div class="card" style="width:100%;max-width:520px;max-height:90vh;overflow-y:auto;position:relative">
    <button onclick="document.getElementById('modalCrear').style.display='none'" style="position:absolute;top:14px;right:16px;background:none;border:none;font-size:20px;cursor:pointer;color:#888">&times;</button>
    <h4 style="margin-bottom:18px">Crear nuevo usuario</h4>
    <form method="post" id="formCrear">
      <?= csrf_field() ?>
      <input type="hidden" name="accion" value="crear_usuario">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px">
        <div><label>Primer nombre *</label><input class="input" name="primer_nombre" placeholder="Ej: Juan" required></div>
        <div><label>Segundo nombre</label><input class="input" name="segundo_nombre" placeholder="Opcional"></div>
        <div><label>Primer apellido *</label><input class="input" name="primer_apellido" placeholder="Ej: Pérez" required></div>
        <div><label>Segundo apellido</label><input class="input" name="segundo_apellido" placeholder="Opcional"></div>
      </div>
      <div style="margin-bottom:12px"><label>Correo institucional *</label><input class="input" type="email" name="email" placeholder="usuario@uni.edu" required></div>
      <div style="margin-bottom:12px"><label>Rol *</label>
        <select class="input" name="rol">
          <option value="SOLICITANTE">Solicitante (Docente)</option>
          <option value="ADMINISTRADOR">Administrador</option>
        </select>
      </div>
      <div style="margin-bottom:6px"><label>Contraseña *</label><input class="input" type="password" name="password" id="passNew" placeholder="Mín. 8 caracteres" required oninput="chkP(this.value)"></div>
      <div style="background:#f8f7ff;border-radius:10px;border:1px solid #e8e5ff;padding:10px 14px;margin-bottom:12px;font-size:12px">
        <div id="rLen"  class="prule">Mínimo 8 caracteres</div>
        <div id="rUp"   class="prule">Una letra mayúscula</div>
        <div id="rLow"  class="prule">Una letra minúscula</div>
        <div id="rNum"  class="prule">Un número</div>
        <div id="rSpec" class="prule">Un carácter especial (!@#$...)</div>
      </div>
      <div style="margin-bottom:16px"><label>Confirmar contraseña *</label><input class="input" type="password" name="password2" placeholder="Repite la contraseña" required></div>
      <button class="btn btn-primary" type="submit" style="width:100%">Crear usuario</button>
    </form>
  </div>
</div>

<div class="card">
    <h4>Usuarios Registrados</h4>
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Email</th>
                <th>Rol actual</th>
                <th>Registro</th>
                <th>Perfil</th>
                <th>Cambiar rol</th>
                <th>Eliminar</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($usuarios as $u): ?>
            <?php $es_yo = ($u['profesor_id'] == $admin_id); ?>
            <tr>
                <td><?= $u['profesor_id'] ?></td>
                <td><?= h(trim($u['nombre'])) ?></td>
                <td><?= h($u['email']) ?></td>
                <td>
                    <?php if ($u['rol'] === 'ADMINISTRADOR'): ?>
                        <span class="rol-badge admin">Administrador</span>
                    <?php else: ?>
                        <span class="rol-badge solicitante">Solicitante</span>
                    <?php endif; ?>
                </td>
                <td><?= date('d/m/Y', strtotime($u['fecha_creacion'])) ?></td>

                <!-- Ver perfil -->
                <td>
                    <button class="btn btn-sm" style="background:#f0ebff;color:#5A3DBA;border:none;cursor:pointer;font-family:inherit;font-weight:600"
                        onclick="verPerfil(<?= htmlspecialchars(json_encode($u), ENT_QUOTES, 'UTF-8') ?>)">Ver</button>
                </td>

                <!-- Cambiar rol -->
                <td>
                    <?php if ($es_yo): ?>
                        <span style="color:var(--muted); font-size:13px;">—</span>
                    <?php else: ?>
                        <form method="post" style="display:flex; gap:6px; align-items:center;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="accion" value="cambiar_rol">
                            <input type="hidden" name="profesor_id" value="<?= $u['profesor_id'] ?>">
                            <select name="nuevo_rol" class="input-sm">
                                <?php foreach ($roles as $r): ?>
                                    <option value="<?= $r ?>" <?= $u['rol'] === $r ? 'selected' : '' ?>>
                                        <?= $r === 'ADMINISTRADOR' ? 'Administrador' : 'Solicitante' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-sm btn-primary" type="submit">Guardar</button>
                        </form>
                    <?php endif; ?>
                </td>

                <!-- Eliminar -->
                <td>
                    <?php if ($es_yo): ?>
                        <span style="color:var(--muted); font-size:13px;">—</span>
                    <?php else: ?>
                        <form method="post" onsubmit="return confirm('¿Eliminar a <?= h(addslashes(trim($u['nombre']))) ?>? Esta acción no se puede deshacer.')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="accion" value="eliminar">
                            <input type="hidden" name="profesor_id" value="<?= $u['profesor_id'] ?>">
                            <button class="btn btn-sm btn-danger" type="submit">Eliminar</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Modal perfil usuario -->
<div id="modalPerfil" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:1000;align-items:center;justify-content:center">
  <div class="card" style="width:100%;max-width:480px;max-height:90vh;overflow-y:auto;position:relative">
    <button onclick="document.getElementById('modalPerfil').style.display='none'" style="position:absolute;top:14px;right:16px;background:none;border:none;font-size:20px;cursor:pointer;color:#888">&times;</button>

    <div style="display:flex;align-items:center;gap:16px;margin-bottom:20px">
      <div id="pAvatar" style="width:64px;height:64px;border-radius:50%;background:linear-gradient(135deg,#5A3DBA,#E84E9F);color:white;font-size:22px;font-weight:800;display:flex;align-items:center;justify-content:center;flex-shrink:0"></div>
      <div>
        <div id="pNombre" style="font-size:17px;font-weight:700;color:#1F2347"></div>
        <div id="pEmail"  style="font-size:13px;color:#6F6F6F;margin:3px 0"></div>
        <div id="pRol"></div>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:20px;font-size:13px">
      <div style="background:#f8f9fc;border-radius:10px;padding:12px">
        <div style="color:#aaa;font-size:11px;margin-bottom:4px">Miembro desde</div>
        <div id="pFecha" style="font-weight:600;color:#1F2347"></div>
      </div>
      <div style="background:#f8f9fc;border-radius:10px;padding:12px">
        <div style="color:#aaa;font-size:11px;margin-bottom:4px">Solicitudes</div>
        <div id="pSolicitudes" style="font-weight:600;color:#1F2347"></div>
      </div>
    </div>

    <hr style="border:none;border-top:1px solid #eee;margin-bottom:18px">

    <div style="font-size:13px;font-weight:600;color:#1F2347;margin-bottom:10px">Resetear contraseña</div>
    <form method="post" id="formReset">
      <?= csrf_field() ?>
      <input type="hidden" name="accion" value="reset_password">
      <input type="hidden" name="profesor_id" id="pId">
      <div style="margin-bottom:8px"><input class="input" type="password" name="nueva_pass" id="passReset" placeholder="Nueva contraseña" required oninput="chkR(this.value)"></div>
      <div style="background:#f8f7ff;border-radius:10px;border:1px solid #e8e5ff;padding:10px 14px;margin-bottom:10px;font-size:12px">
        <div id="rrLen"  class="prule">Mínimo 8 caracteres</div>
        <div id="rrUp"   class="prule">Una mayúscula</div>
        <div id="rrLow"  class="prule">Una minúscula</div>
        <div id="rrNum"  class="prule">Un número</div>
        <div id="rrSpec" class="prule">Un carácter especial</div>
      </div>
      <div style="margin-bottom:14px"><input class="input" type="password" name="conf_pass" placeholder="Confirmar contraseña" required></div>
      <button class="btn btn-primary" type="submit" style="width:100%">Guardar nueva contraseña</button>
    </form>
  </div>
</div>

<style>
.rol-badge {
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}
.rol-badge.admin      { background: #f0ebff; color: #5A3DBA; }
.rol-badge.solicitante { background: #fce7f3; color: #E84E9F; }

.input-sm {
    padding: 6px 10px;
    font-size: 13px;
    border-radius: 8px;
    border: 1.5px solid #E2E4EF;
    background: #F8F9FC;
    font-family: inherit;
    outline: none;
    width: auto;
}

.btn-sm {
    padding: 6px 12px;
    font-size: 13px;
    border-radius: 8px;
}

.btn-danger {
    background: #EF4444;
    color: white;
    border: none;
    cursor: pointer;
    font-family: inherit;
    font-weight: 600;
    transition: all .15s ease;
}

.btn-danger:hover {
    background: #dc2626;
    transform: translateY(-1px);
}

.prule { color:#aaa; margin-bottom:3px; }
.prule::before { content:"· "; font-weight:700; }
.prule.ok { color:#10B981; }
.prule.ok::before { content:"✓ "; font-weight:700; }
</style>

<script>
function chkP(v) {
    document.getElementById('rLen').className  = 'prule' + (v.length >= 8       ? ' ok' : '');
    document.getElementById('rUp').className   = 'prule' + (/[A-Z]/.test(v)     ? ' ok' : '');
    document.getElementById('rLow').className  = 'prule' + (/[a-z]/.test(v)     ? ' ok' : '');
    document.getElementById('rNum').className  = 'prule' + (/[0-9]/.test(v)     ? ' ok' : '');
    document.getElementById('rSpec').className = 'prule' + (/[\W_]/.test(v)     ? ' ok' : '');
}
function chkR(v) {
    document.getElementById('rrLen').className  = 'prule' + (v.length >= 8      ? ' ok' : '');
    document.getElementById('rrUp').className   = 'prule' + (/[A-Z]/.test(v)    ? ' ok' : '');
    document.getElementById('rrLow').className  = 'prule' + (/[a-z]/.test(v)    ? ' ok' : '');
    document.getElementById('rrNum').className  = 'prule' + (/[0-9]/.test(v)    ? ' ok' : '');
    document.getElementById('rrSpec').className = 'prule' + (/[\W_]/.test(v)    ? ' ok' : '');
}
function verPerfil(u) {
    var nombre = (u.primer_nombre + ' ' + (u.segundo_nombre||'') + ' ' + u.primer_apellido + ' ' + (u.segundo_apellido||'')).replace(/\s+/,' ').trim();
    var iniciales = (u.primer_nombre.charAt(0) + u.primer_apellido.charAt(0)).toUpperCase();
    document.getElementById('pAvatar').textContent = iniciales;
    document.getElementById('pNombre').textContent = nombre;
    document.getElementById('pEmail').textContent  = u.email;
    document.getElementById('pRol').innerHTML = u.rol === 'ADMINISTRADOR'
        ? '<span class="rol-badge admin">Administrador</span>'
        : '<span class="rol-badge solicitante">Solicitante</span>';
    var d = new Date(u.fecha_creacion);
    document.getElementById('pFecha').textContent = d.toLocaleDateString('es-CO');
    document.getElementById('pSolicitudes').textContent = u.total_solicitudes;
    document.getElementById('pId').value = u.profesor_id;
    document.getElementById('passReset').value = '';
    document.getElementById('modalPerfil').style.display = 'flex';
}
</script>

<?php include 'footer.php'; ?>
