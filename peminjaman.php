<?php
require 'includes/init.php';
$pageTitle = 'Data Peminjaman';

/* ---------- Proses POST ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? 'simpan';

    if ($aksi === 'hapus') {
        try {
            $pdo->prepare("DELETE FROM peminjaman WHERE id_peminjaman=?")->execute([(int)($_POST['id'] ?? 0)]);
            flash('Data peminjaman berhasil dihapus.');
        } catch (PDOException $e) { flash('Data peminjaman gagal dihapus.', 'danger'); }
        redirect('peminjaman.php');
    }

    if ($aksi === 'kembali') {
        $id = (int)($_POST['id'] ?? 0);
        $q = $pdo->prepare("SELECT tanggal_pinjam FROM peminjaman WHERE id_peminjaman=? AND status='Dipinjam'");
        $q->execute([$id]); $pjm = $q->fetchColumn();
        if ($pjm) {
            $tgl = max(date('Y-m-d'), $pjm);
            $pdo->prepare("UPDATE peminjaman SET status='Dikembalikan', tanggal_kembali=? WHERE id_peminjaman=?")->execute([$tgl, $id]);
            flash('Perangkat ditandai sudah dikembalikan. Stok otomatis bertambah.');
        } else { flash('Data peminjaman tidak ditemukan atau sudah dikembalikan.', 'warning'); }
        redirect('peminjaman.php');
    }

    // ---- simpan (tambah / edit) ----
    $id = (int)($_POST['id_peminjaman'] ?? 0);
    $nama = trim($_POST['nama_peminjam'] ?? '');
    $keperluan = trim($_POST['keperluan'] ?? '');
    $tgl = $_POST['tanggal_pinjam'] ?? '';
    $tempo = ($_POST['tanggal_jatuh_tempo'] ?? '') !== '' ? $_POST['tanggal_jatuh_tempo'] : null;
    $kembali = ($_POST['tanggal_kembali'] ?? '') !== '' ? $_POST['tanggal_kembali'] : null;
    $status = $_POST['status'] ?? 'Dipinjam';

    // Gabungkan item (perangkat yang sama dijumlahkan)
    $items = [];
    foreach ((array)($_POST['item_perangkat'] ?? []) as $i => $pid) {
        $pid = (int)$pid; $qty = (int)(($_POST['item_jumlah'][$i] ?? 0));
        if ($pid > 0 && $qty > 0) $items[$pid] = ($items[$pid] ?? 0) + $qty;
    }

    if ($nama === '' || $tgl === '' || !$items || !in_array($status, ['Dipinjam', 'Dikembalikan'], true)) {
        flash('Mohon lengkapi data peminjaman dan minimal satu perangkat.', 'warning');
    } elseif ($tempo && $tempo < $tgl) {
        flash('Tanggal jatuh tempo tidak boleh sebelum tanggal pinjam.', 'warning');
    } elseif ($kembali && $kembali < $tgl) {
        flash('Tanggal kembali tidak boleh sebelum tanggal pinjam.', 'warning');
    } else {
        if ($status === 'Dikembalikan' && !$kembali) $kembali = max(date('Y-m-d'), $tgl);
        if ($status === 'Dipinjam') $kembali = null;
        try {
            $pdo->beginTransaction();
            ksort($items); // urutan konsisten agar tidak deadlock
            foreach ($items as $pid => $qty) {
                $cek = $pdo->prepare("SELECT nama_perangkat,jumlah,kondisi FROM perangkat WHERE id_perangkat=? FOR UPDATE");
                $cek->execute([$pid]); $unit = $cek->fetch();
                if (!$unit) throw new Exception('Perangkat tidak ditemukan.');
                if ($status === 'Dipinjam') {
                    if ($unit['kondisi'] !== 'Baik') throw new Exception($unit['nama_perangkat'] . ' berkondisi ' . $unit['kondisi'] . ' dan tidak dapat dipinjam.');
                    $sql = "SELECT COALESCE(SUM(dp.jumlah),0) FROM detail_peminjaman dp JOIN peminjaman pm ON pm.id_peminjaman=dp.id_peminjaman WHERE dp.id_perangkat=? AND pm.status='Dipinjam'";
                    $args = [$pid];
                    if ($id > 0) { $sql .= " AND pm.id_peminjaman<>?"; $args[] = $id; }
                    $q = $pdo->prepare($sql); $q->execute($args);
                    $sisa = (int)$unit['jumlah'] - (int)$q->fetchColumn();
                    if ($qty > $sisa) throw new Exception('Stok ' . $unit['nama_perangkat'] . ' tidak cukup (tersedia ' . max(0, $sisa) . ' unit).');
                }
            }
            if ($id > 0) {
                $pdo->prepare("UPDATE peminjaman SET nama_peminjam=?,keperluan=?,tanggal_pinjam=?,tanggal_jatuh_tempo=?,tanggal_kembali=?,status=? WHERE id_peminjaman=?")
                    ->execute([$nama, $keperluan ?: null, $tgl, $tempo, $kembali, $status, $id]);
                $pdo->prepare("DELETE FROM detail_peminjaman WHERE id_peminjaman=?")->execute([$id]);
                $pesanOk = 'Data peminjaman berhasil diperbarui.';
            } else {
                $pdo->prepare("INSERT INTO peminjaman (nama_peminjam,keperluan,tanggal_pinjam,tanggal_jatuh_tempo,tanggal_kembali,status) VALUES (?,?,?,?,?,?)")
                    ->execute([$nama, $keperluan ?: null, $tgl, $tempo, $kembali, $status]);
                $id = (int)$pdo->lastInsertId();
                $pesanOk = 'Peminjaman berhasil dicatat.';
            }
            $ins = $pdo->prepare("INSERT INTO detail_peminjaman (id_peminjaman,id_perangkat,jumlah) VALUES (?,?,?)");
            foreach ($items as $pid => $qty) $ins->execute([$id, $pid, $qty]);
            $pdo->commit();
            flash($pesanOk);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash($e->getMessage() ?: 'Gagal menyimpan peminjaman.', 'danger');
        }
    }
    redirect('peminjaman.php');
}

/* ---------- Data tampilan ---------- */
$perangkat = $pdo->query("SELECT p.id_perangkat,p.nama_perangkat,p.kondisi,p.jumlah, GREATEST(p.jumlah-" . SQL_DIPINJAM . ",0) AS tersedia FROM perangkat p ORDER BY p.nama_perangkat")->fetchAll();
$rows = $pdo->query("SELECT *, DATEDIFF(CURDATE(), tanggal_jatuh_tempo) AS telat FROM peminjaman ORDER BY id_peminjaman DESC")->fetchAll();
$detail = [];
foreach ($pdo->query("SELECT dp.id_peminjaman,dp.id_perangkat,dp.jumlah,p.nama_perangkat FROM detail_peminjaman dp JOIN perangkat p ON p.id_perangkat=dp.id_perangkat ORDER BY p.nama_perangkat") as $r)
    $detail[$r['id_peminjaman']][] = $r;

$aktif = $terlambat = 0;
foreach ($rows as $r) if ($r['status'] === 'Dipinjam') { $aktif++; if ($r['tanggal_jatuh_tempo'] && $r['telat'] > 0) $terlambat++; }
require 'includes/header.php';
?>
<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3 fade-in d1"><div class="stat g-indigo"><div class="ico"><i class="bi bi-receipt"></i></div><div class="num" data-count="<?= count($rows) ?>">0</div><div class="lbl">Total Transaksi</div></div></div>
  <div class="col-6 col-xl-3 fade-in d2"><div class="stat g-amber"><div class="ico"><i class="bi bi-hourglass-split"></i></div><div class="num" data-count="<?= $aktif ?>">0</div><div class="lbl">Sedang Dipinjam</div></div></div>
  <div class="col-6 col-xl-3 fade-in d3"><div class="stat g-red"><div class="ico"><i class="bi bi-alarm"></i></div><div class="num" data-count="<?= $terlambat ?>">0</div><div class="lbl">Terlambat</div></div></div>
  <div class="col-6 col-xl-3 fade-in d4"><div class="stat g-green"><div class="ico"><i class="bi bi-check2-all"></i></div><div class="num" data-count="<?= count($rows) - $aktif ?>">0</div><div class="lbl">Sudah Dikembalikan</div></div></div>
</div>

<div class="card fade-in d5">
  <div class="card-head">
    <h5><i class="bi bi-arrow-left-right"></i> Daftar Peminjaman</h5>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalForm"><i class="bi bi-plus-lg me-1"></i> Catat Peminjaman</button>
  </div>
  <div class="dt-toolbar" data-for="tblPinjam">
    <div class="input-icon"><i class="bi bi-search"></i><input class="form-control" data-search placeholder="Cari peminjam, perangkat, keperluan..."></div>
    <select class="form-select" data-col="7"><option value="">Semua Status</option><option>Dipinjam</option><option>Terlambat</option><option>Dikembalikan</option></select>
    <button class="btn btn-light" data-reset title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></button>
    <select class="form-select ms-auto" data-pagesize><option>10</option><option>25</option><option>50</option></select>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle" id="tblPinjam" data-table>
      <thead><tr><th class="sortable">ID</th><th class="sortable">Peminjam</th><th>Perangkat</th><th class="sortable">Unit</th><th class="sortable">Tgl Pinjam</th><th class="sortable">Jatuh Tempo</th><th class="sortable">Kembali</th><th class="sortable">Status</th><th class="text-end">Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r):
        $items = $detail[$r['id_peminjaman']] ?? [];
        $totalUnit = array_sum(array_column($items, 'jumlah'));
        $late = $r['status'] === 'Dipinjam' && $r['tanggal_jatuh_tempo'] && $r['telat'] > 0;
        $stData = $r['status'] === 'Dikembalikan' ? 'Dikembalikan' : ($late ? 'Terlambat' : 'Dipinjam');
        $rowJs = ['id_peminjaman' => $r['id_peminjaman'], 'nama_peminjam' => $r['nama_peminjam'], 'keperluan' => $r['keperluan'], 'tanggal_pinjam' => $r['tanggal_pinjam'],
                  'tanggal_jatuh_tempo' => $r['tanggal_jatuh_tempo'], 'tanggal_kembali' => $r['tanggal_kembali'], 'status' => $r['status'],
                  'items' => array_map(fn($i) => ['id' => (int)$i['id_perangkat'], 'jumlah' => (int)$i['jumlah']], $items)];
      ?>
        <tr class="<?= $late ? 'row-late' : '' ?>">
          <td><?= (int)$r['id_peminjaman'] ?></td>
          <td><strong><?= e($r['nama_peminjam']) ?></strong><?php if ($r['keperluan']): ?><br><small class="text-muted"><?= e($r['keperluan']) ?></small><?php endif; ?></td>
          <td><?php foreach ($items as $i): ?><span class="item-chip"><?= e($i['nama_perangkat']) ?> <b>×<?= (int)$i['jumlah'] ?></b></span><?php endforeach; ?></td>
          <td><?= (int)$totalUnit ?></td>
          <td data-v="<?= e($r['tanggal_pinjam']) ?>"><small><?= tgl($r['tanggal_pinjam']) ?></small></td>
          <td data-v="<?= e($r['tanggal_jatuh_tempo'] ?? '') ?>"><small><?= tgl($r['tanggal_jatuh_tempo']) ?></small></td>
          <td data-v="<?= e($r['tanggal_kembali'] ?? '') ?>"><small><?= tgl($r['tanggal_kembali']) ?></small></td>
          <td data-v="<?= $stData ?>">
            <?php if ($r['status'] === 'Dikembalikan'): ?><span class="chip chip-success"><i class="bi bi-check-circle-fill"></i> Dikembalikan</span>
            <?php elseif ($late): ?><span class="chip chip-danger"><i class="bi bi-alarm-fill"></i> Terlambat <?= (int)$r['telat'] ?> hari</span>
            <?php else: ?><span class="chip chip-warning"><i class="bi bi-hourglass-split"></i> Dipinjam</span><?php endif; ?>
          </td>
          <td class="text-end text-nowrap">
            <?php if ($r['status'] === 'Dipinjam'): ?>
              <button class="btn btn-soft ok" title="Tandai dikembalikan" data-bs-toggle="modal" data-bs-target="#modalKembali" data-id="<?= (int)$r['id_peminjaman'] ?>" data-nama="<?= e($r['nama_peminjam']) ?>"><i class="bi bi-box-arrow-in-down"></i></button>
            <?php endif; ?>
            <button class="btn btn-soft edit" title="Edit" data-bs-toggle="modal" data-bs-target="#modalForm" data-row='<?= e(json_encode($rowJs)) ?>'><i class="bi bi-pencil-fill"></i></button>
            <button class="btn btn-soft del" title="Hapus" data-bs-toggle="modal" data-bs-target="#modalHapus" data-id="<?= (int)$r['id_peminjaman'] ?>" data-nama="Peminjaman #<?= (int)$r['id_peminjaman'] ?> — <?= e($r['nama_peminjam']) ?>"><i class="bi bi-trash3-fill"></i></button>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="dt-foot"><span id="tblPinjam-info"></span><div class="pager" id="tblPinjam-pager"></div></div>
</div>

<!-- Modal form peminjaman -->
<div class="modal fade" id="modalForm" tabindex="-1" data-form-modal data-title-add="Catat Peminjaman" data-title-edit="Edit Peminjaman">
  <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable"><form method="post" class="modal-content">
    <div class="modal-header"><h5 class="modal-title"><i class="bi bi-arrow-left-right"></i><span></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id_peminjaman" value="0">
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Nama Peminjam <span class="text-danger">*</span></label><input class="form-control" name="nama_peminjam" required maxlength="120" placeholder="Nama siswa / guru"></div>
        <div class="col-md-6"><label class="form-label">Keperluan / Kelas</label><input class="form-control" name="keperluan" maxlength="150" placeholder="Contoh: Kelas XI RPL 1 - praktik"></div>
        <div class="col-md-4"><label class="form-label">Tanggal Pinjam <span class="text-danger">*</span></label><input type="date" class="form-control" name="tanggal_pinjam" required></div>
        <div class="col-md-4"><label class="form-label">Batas Kembali</label><input type="date" class="form-control" name="tanggal_jatuh_tempo"></div>
        <div class="col-md-4"><label class="form-label">Status</label><select class="form-select" name="status" id="fStatus"><option>Dipinjam</option><option>Dikembalikan</option></select></div>
        <div class="col-md-4" id="boxKembali" style="display:none"><label class="form-label">Tanggal Kembali</label><input type="date" class="form-control" name="tanggal_kembali"></div>
        <div class="col-12">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <label class="form-label mb-0">Perangkat yang Dipinjam <span class="text-danger">*</span></label>
            <button type="button" class="btn btn-sm btn-light" id="addItem"><i class="bi bi-plus-circle me-1"></i> Tambah perangkat</button>
          </div>
          <div id="itemRows"></div>
        </div>
      </div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i> Simpan</button></div>
  </form></div>
</div>

<!-- Modal konfirmasi pengembalian -->
<div class="modal fade" id="modalKembali" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-sm"><form method="post" class="modal-content text-center p-3">
    <?= csrf_field() ?><input type="hidden" name="aksi" value="kembali"><input type="hidden" name="id" id="kembaliId">
    <div class="del-ico" style="background:#15803d;box-shadow:none"><i class="bi bi-box-arrow-in-down"></i></div>
    <h5 class="mt-3 mb-1">Perangkat sudah kembali?</h5>
    <p class="text-muted mb-3"><strong id="kembaliNama">-</strong><br><small>Tanggal kembali dicatat hari ini dan stok otomatis bertambah.</small></p>
    <div class="d-flex gap-2 justify-content-center"><button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Batal</button><button class="btn btn-success px-4">Ya, Kembali</button></div>
  </form></div>
</div>
<?php
$extraScript = '<script>
(function(){
  var P = ' . json_encode($perangkat, JSON_HEX_TAG) . ', TODAY = ' . json_encode(date('Y-m-d')) . ', PLUS7 = ' . json_encode(date('Y-m-d', strtotime('+7 day'))) . ';
  var modal = document.getElementById("modalForm"), form = modal.querySelector("form"), wrap = document.getElementById("itemRows"), editing = null;
  var fs = document.getElementById("fStatus"), bk = document.getElementById("boxKembali");
  function toggleKembali(){ bk.style.display = fs.value === "Dikembalikan" ? "" : "none"; }
  fs.addEventListener("change", function(){ toggleKembali(); refreshHints(); });
  function avail(p){
    var n = p.tersedia;
    if (editing && editing.status === "Dipinjam") (editing.items || []).forEach(function(i){ if (i.id === p.id_perangkat) n += i.jumlah; });
    return Math.min(n, p.jumlah);
  }
  function addRow(pid, qty){
    var d = document.createElement("div"); d.className = "row g-2 align-items-start mb-2 item-row";
    var opts = "<option value=\"\">Pilih perangkat</option>";
    P.forEach(function(p){
      var lab = p.nama_perangkat + " — tersedia: " + avail(p) + (p.kondisi !== "Baik" ? " (" + p.kondisi + ")" : "");
      opts += "<option value=\"" + p.id_perangkat + "\"" + (String(p.id_perangkat) === String(pid) ? " selected" : "") + ">" + lab.replace(/&/g,"&amp;").replace(/</g,"&lt;") + "</option>";
    });
    d.innerHTML = "<div class=\"col-7 col-md-8\"><select class=\"form-select\" name=\"item_perangkat[]\">" + opts + "</select><small class=\"hint text-danger\"></small></div>" +
      "<div class=\"col-3 col-md-2\"><input type=\"number\" min=\"1\" class=\"form-control\" name=\"item_jumlah[]\" value=\"" + (qty || 1) + "\"></div>" +
      "<div class=\"col-2\"><button type=\"button\" class=\"btn btn-soft del\" title=\"Hapus baris\"><i class=\"bi bi-x-lg\"></i></button></div>";
    d.querySelector("button").addEventListener("click", function(){ if (wrap.children.length > 1) { d.remove(); } else { d.querySelector("select").value = ""; d.querySelector("input").value = 1; refreshHints(); } });
    d.addEventListener("input", refreshHints); d.addEventListener("change", refreshHints);
    wrap.appendChild(d); refreshHints();
  }
  function refreshHints(){
    var dipinjam = fs.value === "Dipinjam";
    [].forEach.call(wrap.querySelectorAll(".item-row"), function(r){
      var pid = r.querySelector("select").value, qty = parseInt(r.querySelector("input").value, 10) || 0, hint = r.querySelector(".hint"), msg = "";
      var p = P.filter(function(x){ return String(x.id_perangkat) === pid; })[0];
      if (p && dipinjam) {
        if (p.kondisi !== "Baik") msg = "Perangkat ini " + p.kondisi.toLowerCase() + " dan tidak bisa dipinjam.";
        else if (qty > avail(p)) msg = "Melebihi stok tersedia (" + avail(p) + " unit).";
      }
      hint.textContent = msg;
    });
  }
  document.getElementById("addItem").addEventListener("click", function(){ addRow("", 1); });
  modal.addEventListener("formfill", function(e){
    editing = e.detail; wrap.innerHTML = "";
    if (editing) { (editing.items || []).forEach(function(i){ addRow(i.id, i.jumlah); }); if (!wrap.children.length) addRow("", 1); }
    else { form.elements.tanggal_pinjam.value = TODAY; form.elements.tanggal_jatuh_tempo.value = PLUS7; addRow("", 1); }
    toggleKembali();
  });
  var mk = document.getElementById("modalKembali");
  mk.addEventListener("show.bs.modal", function(e){ var b = e.relatedTarget; document.getElementById("kembaliId").value = b.getAttribute("data-id"); document.getElementById("kembaliNama").textContent = "Peminjam: " + b.getAttribute("data-nama"); });
})();
</script>';
require 'includes/footer.php'; ?>
