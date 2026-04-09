<?php
require_once __DIR__.'/../src/auth.php';
require_once __DIR__.'/../src/helpers.php';
requireLogin();
$user = currentUser($pdo);
require_once __DIR__.'/../src/solicitudes.php';

$estudiantes = $pdo->query('SELECT e.*, CONCAT(e.primer_nombre, " ", e.primer_apellido) as nombre_completo, c.nombre as carrera_nombre FROM estudiantes e LEFT JOIN carreras c ON c.carrera_id = e.carrera_id ORDER BY e.primer_apellido, e.primer_nombre')->fetchAll();
$asignaturas = $pdo->query('SELECT * FROM asignaturas ORDER BY nombre')->fetchAll();

// Indexar estudiantes por id para autocompletar
$est_map = [];
foreach ($estudiantes as $e) $est_map[$e['estudiante_id']] = $e;

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Token de seguridad inválido';
    } else {
        $estudiante_id = intval($_POST['estudiante_id'] ?? 0);
        $asignatura_id = intval($_POST['asignatura_id'] ?? 0);

        $data = [
            'estudiante_documento'      => trim($_POST['estudiante_documento'] ?? ''),
            'estudiante_semestre'       => trim($_POST['estudiante_semestre'] ?? ''),
            'periodo_academico'         => trim($_POST['periodo_academico'] ?? ''),
            'tipo_solicitud'            => $_POST['tipo_solicitud'] ?? 'CORRECCION',
            'corte'                     => $_POST['corte'] ?? '',
            'motivo'                    => trim($_POST['motivo'] ?? ''),
            'nota_inicial_formativa'    => $_POST['nota_inicial_formativa'] !== '' ? floatval($_POST['nota_inicial_formativa']) : null,
            'nota_inicial_aplicativa'   => $_POST['nota_inicial_aplicativa'] !== '' ? floatval($_POST['nota_inicial_aplicativa']) : null,
            'nota_inicial_cognitiva'    => $_POST['nota_inicial_cognitiva'] !== '' ? floatval($_POST['nota_inicial_cognitiva']) : null,
            'nota_inicial_letras'       => trim($_POST['nota_inicial_letras'] ?? ''),
            'nota_corregida_formativa'  => $_POST['nota_corregida_formativa'] !== '' ? floatval($_POST['nota_corregida_formativa']) : null,
            'nota_corregida_aplicativa' => $_POST['nota_corregida_aplicativa'] !== '' ? floatval($_POST['nota_corregida_aplicativa']) : null,
            'nota_corregida_cognitiva'  => $_POST['nota_corregida_cognitiva'] !== '' ? floatval($_POST['nota_corregida_cognitiva']) : null,
            'nota_corregida_letras'     => trim($_POST['nota_corregida_letras'] ?? ''),
        ];

        $tipos_validos = ['CORRECCION','REPORTE','VALIDACION','SUFICIENCIA','HABILITACION','SUPLETORIOS'];
        $cortes_validos = ['PRIMERO','SEGUNDO','TERCERO'];

        if ($estudiante_id <= 0)                          $errors[] = 'Seleccione un estudiante.';
        if ($asignatura_id <= 0)                          $errors[] = 'Seleccione una asignatura.';
        if (empty($data['periodo_academico']))             $errors[] = 'El período académico es obligatorio.';
        if (!in_array($data['tipo_solicitud'], $tipos_validos)) $errors[] = 'Tipo de solicitud inválido.';
        if (!in_array($data['corte'], $cortes_validos))   $errors[] = 'Seleccione el corte académico.';

        if (empty($errors)) {
            try {
                $solicitud_id = crearSolicitud($pdo, $user['profesor_id'], $estudiante_id, $asignatura_id, $data);

                // Subir evidencias
                $uploadDir = __DIR__.'/uploads/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                $allowedExt  = ['pdf','jpg','jpeg','png'];
                $allowedMime = ['application/pdf','image/jpeg','image/png'];

                if (!empty($_FILES['evidencias']['name'][0])) {
                    for ($i = 0; $i < count($_FILES['evidencias']['name']); $i++) {
                        if (empty($_FILES['evidencias']['name'][$i])) continue;
                        $orig = $_FILES['evidencias']['name'][$i];
                        $tmp  = $_FILES['evidencias']['tmp_name'][$i];
                        $size = $_FILES['evidencias']['size'][$i];
                        $mime = mime_content_type($tmp);
                        $ext  = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
                        if (!in_array($ext, $allowedExt))   { $errors[] = 'Extensión no permitida: '.$orig; continue; }
                        if (!in_array($mime, $allowedMime)) { $errors[] = 'Tipo no permitido: '.$orig; continue; }
                        if ($size > 8*1024*1024)            { $errors[] = 'Archivo demasiado grande: '.$orig; continue; }
                        $stored = uniqid('evid_').'.'.$ext;
                        if (move_uploaded_file($tmp, $uploadDir.$stored)) {
                            $pdo->prepare('INSERT INTO evidencias (solicitud_id,filename_original,filename_stored,mime_type,tamano_bytes) VALUES (?,?,?,?,?)')->execute([$solicitud_id,$orig,$stored,$mime,$size]);
                        }
                    }
                }

                // Notificar admins
                $admins = $pdo->query("SELECT profesor_id FROM profesores WHERE rol='ADMINISTRADOR'")->fetchAll();
                foreach ($admins as $admin) {
                    crearNotificacion($pdo, $admin['profesor_id'],
                        "Nueva solicitud #{$solicitud_id} de {$user['nombre']} pendiente de revisión.",
                        "solicitud_detalle.php?id={$solicitud_id}"
                    );
                }
                header('Location: solicitud_detalle.php?id='.$solicitud_id);
                exit;
            } catch (\Exception $e) {
                $errors[] = 'Error al guardar: '.$e->getMessage();
            }
        }
    }
}

include 'header.php';
?>

<?php foreach ($errors as $e) echo '<div class="alert alert-error">'.h($e).'</div>'; ?>

<div class="card">
  <h3>Nueva Solicitud de Corrección de Notas</h3>
  <form method="post" enctype="multipart/form-data" id="solForm">
    <?= csrf_field() ?>

    <!-- SECCIÓN 1: DATOS PERSONALES DEL ESTUDIANTE -->
    <div class="form-section-title">Datos personales del estudiante</div>
    <div class="form-row">
      <div class="col">
        <label>Nombre del estudiante *</label>
        <select name="estudiante_id" class="input" required id="selectEst" onchange="autoFill(this.value)">
          <option value="">-- Seleccione --</option>
          <?php foreach ($estudiantes as $est): ?>
            <option value="<?= $est['estudiante_id'] ?>"
              data-doc="<?= h($est['documento_identidad'] ?? '') ?>"
              data-sem="<?= h($est['semestre'] ?? '') ?>"
              data-carrera="<?= h($est['carrera_nombre'] ?? '') ?>">
              <?= h($est['nombre_completo']) ?> (<?= h($est['codigo']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col">
        <label>Documento de identidad</label>
        <input class="input" name="estudiante_documento" id="estDoc" placeholder="Número de documento">
      </div>
    </div>
    <div class="form-row" style="margin-top:10px">
      <div class="col">
        <label>Programa</label>
        <input class="input" id="estCarrera" placeholder="Se completa automáticamente" disabled>
      </div>
      <div class="col">
        <label>Semestre</label>
        <input class="input" name="estudiante_semestre" id="estSem" placeholder="Ej: 4">
      </div>
    </div>

    <!-- SECCIÓN 2: DATOS ACADÉMICOS -->
    <div class="form-section-title" style="margin-top:20px">Datos académicos</div>
    <div class="form-row">
      <div class="col">
        <label>Período académico *</label>
        <input class="input" name="periodo_academico" placeholder="Ej: 2024-1" required>
      </div>
      <div class="col">
        <label>Nombre de la asignatura *</label>
        <select name="asignatura_id" class="input" required id="selectAsig" onchange="fillCodigo(this)">
          <option value="">-- Seleccione --</option>
          <?php foreach ($asignaturas as $a): ?>
            <option value="<?= $a['asignatura_id'] ?>" data-codigo="<?= h($a['codigo']) ?>">
              <?= h($a['nombre']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="form-row" style="margin-top:10px">
      <div class="col">
        <label>Código de la asignatura</label>
        <input class="input" id="asigCodigo" placeholder="Se completa automáticamente" disabled>
      </div>
      <div class="col">
        <label>Profesor</label>
        <input class="input" value="<?= h($user['nombre']) ?>" disabled>
      </div>
    </div>

    <!-- SECCIÓN 3: CORTE ACADÉMICO -->
    <div class="form-section-title" style="margin-top:20px">Corte académico a corregir o reportar</div>
    <div class="form-row">
      <div class="col">
        <label>Tipo *</label>
        <select name="tipo_solicitud" class="input" required>
          <option value="CORRECCION">Corrección</option>
          <option value="REPORTE">Reporte</option>
          <option value="VALIDACION">Validación</option>
          <option value="SUFICIENCIA">Suficiencia</option>
          <option value="HABILITACION">Habilitación</option>
          <option value="SUPLETORIOS">Supletorios</option>
        </select>
      </div>
      <div class="col">
        <label>Corte *</label>
        <select name="corte" class="input" required>
          <option value="">-- Seleccione --</option>
          <option value="PRIMERO">Primer corte (30%)</option>
          <option value="SEGUNDO">Segundo corte (30%)</option>
          <option value="TERCERO">Tercer corte (40%)</option>
        </select>
      </div>
    </div>
    <div style="margin-top:10px">
      <label>Motivo</label>
      <textarea class="input" name="motivo" rows="3" placeholder="Describa el motivo de la solicitud..."></textarea>
    </div>

    <!-- SECCIÓN 4: CORRECCIÓN DE NOTA -->
    <div class="form-section-title" style="margin-top:20px">Corrección de nota</div>
    <div class="nota-table-wrap">
      <table class="nota-table">
        <thead>
          <tr>
            <th rowspan="2"></th>
            <th colspan="3">Nota</th>
            <th rowspan="2">En letras</th>
          </tr>
          <tr>
            <th>Formativa</th>
            <th>Aplicativa</th>
            <th>Cognitiva</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td class="nota-label">Nota inicialmente reportada</td>
            <td><input class="input input-nota" type="number" step="0.01" min="0" max="5" name="nota_inicial_formativa" placeholder="0.00"></td>
            <td><input class="input input-nota" type="number" step="0.01" min="0" max="5" name="nota_inicial_aplicativa" placeholder="0.00"></td>
            <td><input class="input input-nota" type="number" step="0.01" min="0" max="5" name="nota_inicial_cognitiva" placeholder="0.00"></td>
            <td><input class="input" name="nota_inicial_letras" placeholder="Ej: Tres punto cinco"></td>
          </tr>
          <tr>
            <td class="nota-label">Nota corregida</td>
            <td><input class="input input-nota" type="number" step="0.01" min="0" max="5" name="nota_corregida_formativa" placeholder="0.00"></td>
            <td><input class="input input-nota" type="number" step="0.01" min="0" max="5" name="nota_corregida_aplicativa" placeholder="0.00"></td>
            <td><input class="input input-nota" type="number" step="0.01" min="0" max="5" name="nota_corregida_cognitiva" placeholder="0.00"></td>
            <td><input class="input" name="nota_corregida_letras" placeholder="Ej: Cuatro punto cero"></td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- EVIDENCIAS -->
    <div class="form-section-title" style="margin-top:20px">Evidencias</div>
    <label style="font-size:13px;color:#6F6F6F">Archivos adjuntos (PDF/JPG/PNG) — máximo 8 MB por archivo</label>
    <input type="file" name="evidencias[]" multiple style="margin-top:6px">

    <div style="margin-top:20px">
      <button class="btn btn-primary" type="submit">Enviar solicitud</button>
      <a href="dashboard_profesor.php" class="btn btn-secondary" style="margin-left:8px">Cancelar</a>
    </div>
  </form>
</div>

<style>
.form-section-title {
  font-size: 13px;
  font-weight: 700;
  color: #fff;
  background: #1F2347;
  padding: 7px 14px;
  border-radius: 8px;
  margin-bottom: 12px;
  letter-spacing: .4px;
  text-transform: uppercase;
}
.nota-table-wrap { overflow-x: auto; }
.nota-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
}
.nota-table th, .nota-table td {
  border: 1px solid #E2E4EF;
  padding: 8px 10px;
  text-align: center;
}
.nota-table th { background: #f0ebff; color: #1F2347; font-weight: 600; }
.nota-label { text-align: left; font-weight: 500; color: #1F2347; white-space: nowrap; }
.input-nota { width: 80px; text-align: center; }
</style>

<script>
const estData = <?= json_encode(array_values($est_map)) ?>;
function autoFill(id) {
  const opt = document.querySelector('#selectEst option[value="'+id+'"]');
  if (!opt) return;
  document.getElementById('estDoc').value    = opt.dataset.doc || '';
  document.getElementById('estSem').value    = opt.dataset.sem || '';
  document.getElementById('estCarrera').value = opt.dataset.carrera || '';
}
function fillCodigo(sel) {
  const opt = sel.options[sel.selectedIndex];
  document.getElementById('asigCodigo').value = opt ? (opt.dataset.codigo || '') : '';
}
</script>

<?php include 'footer.php'; ?>
