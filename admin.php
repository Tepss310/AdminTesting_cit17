<?php
declare(strict_types=1);

require_once __DIR__ . '/admin-auth.php';
admin_session_start();
header('Cache-Control: no-store');

$csrfToken = $_SESSION['pasccah_csrf_token'];
$loginError = '';
$adminUsername = getenv('PASCCAH_ADMIN_USERNAME');
$adminPassword = getenv('PASCCAH_ADMIN_PASSWORD');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
  $submittedToken = $_POST['_csrf'] ?? '';
  if (!is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
    http_response_code(403);
    $loginError = 'Your session expired. Reload the page and try again.';
  } elseif (($_POST['action'] ?? '') === 'logout') {
    $_SESSION = [];
    session_destroy();
    header('Location: admin.php', true, 303);
    exit;
  } elseif (($_POST['action'] ?? '') === 'login') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    if (is_string($adminUsername) && $adminUsername !== ''
      && is_string($adminPassword) && $adminPassword !== ''
      && is_string($username) && hash_equals($adminUsername, $username)
      && is_string($password) && hash_equals($adminPassword, $password)) {
      session_regenerate_id(true);
      $_SESSION['pasccah_admin_authenticated'] = true;
      $_SESSION['pasccah_csrf_token'] = bin2hex(random_bytes(32));
      header('Location: admin.php', true, 303);
      exit;
    }
    $loginError = is_string($adminUsername) && $adminUsername !== ''
      && is_string($adminPassword) && $adminPassword !== ''
      ? 'The username or password was not accepted.'
      : 'Admin login is not configured on this server.';
  }
}

if (!admin_is_authenticated()) {
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="description" content="Sign in to manage PASCCAH archive records." />
  <title>Admin Sign In | PASCCAH</title>
  <link rel="stylesheet" href="admin.css" />
</head>
<body>
  <main class="login-panel">
    <p class="eyebrow">PASCCAH ADMINISTRATION</p>
    <h1>Admin sign in</h1>
    <p>Sign in to manage archive items, models, and viewer content.</p>
    <?php if ($loginError !== ''): ?>
      <p class="login-error" role="alert"><?= htmlspecialchars($loginError, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <form method="post" action="admin.php">
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>" />
      <input type="hidden" name="action" value="login" />
      <label for="username">Admin username</label>
      <input id="username" name="username" type="text" autocomplete="username" required />
      <label for="password">Admin password</label>
      <input id="password" name="password" type="password" autocomplete="current-password" required />
      <button class="button primary" type="submit">Sign in</button>
    </form>
    <a class="login-home" href="index.html">Return to public site</a>
  </main>
</body>
</html>
<?php
  exit;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="description" content="Manage PASCCAH artifact and cultural value archive records." />
  <title>Archive Manager | PASCCAH</title>
  <script>window.PASCCAH_CSRF_TOKEN = <?= json_encode($csrfToken, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
  <link rel="stylesheet" href="admin.css" />
</head>
<body>
  <header class="admin-header">
    <a class="brand" href="index.html">PASCCAH <span>Archive Manager</span></a>
    <nav aria-label="Main navigation">
      <a href="index.html">Home</a>
      <a href="Map/map.html">Map</a>
      <a href="Archives/abra-archive.html">Archives</a>
      <form method="post" action="admin.php">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>" />
        <input type="hidden" name="action" value="logout" />
        <button type="submit">Sign out</button>
      </form>
    </nav>
  </header>
  <main class="dashboard">
    <section class="intro">
      <p class="eyebrow">CONTENT ADMINISTRATION</p>
      <h1>Archive dashboard</h1>
      <p>Create, update, and remove artifact and cultural value records, upload 3D models, and add interactive model hotspots. Changes appear in the matching province archive and its viewer page.</p>
      <p class="storage-notice"><strong>Shared storage:</strong> edits are saved by the PHP server and appear in other browsers using this same server. For mobile testing, connect your phone to the same Wi-Fi and open the site using this computer’s local network address.</p>
    </section>
    <div class="feedback-row">
      <p id="feedback" class="feedback" role="status" aria-live="polite"></p>
      <button class="button secondary" type="button" id="undo-button" hidden>Undo delete</button>
    </div>
    <div class="dashboard-grid">
      <section class="panel editor" aria-labelledby="form-title">
        <div class="panel-heading">
          <div>
            <p class="eyebrow">RECORD DETAILS</p>
            <h2 id="form-title">Add archive item</h2>
          </div>
        </div>
        <form id="record-form">
          <input id="record-id" name="id" type="hidden" />
          <label for="name">Name</label>
          <input id="name" name="name" maxlength="120" required />
          <label for="subtitle">Short description</label>
          <input id="subtitle" name="subtitle" maxlength="180" required />
          <div class="form-row">
            <div>
              <label for="province">Province</label>
              <select id="province" name="province" required>
                <option value="">Choose province</option>
                <option>Abra</option>
                <option>Apayao</option>
                <option>Benguet</option>
                <option>Ifugao</option>
                <option>Kalinga</option>
                <option>Mountain Province</option>
              </select>
            </div>
            <div>
              <label for="category">Category</label>
              <select id="category" name="category" required>
                <option value="Artifact">Artifact</option>
                <option value="Value">Cultural value</option>
              </select>
            </div>
          </div>
          <label for="description">Archive description</label>
          <textarea id="description" name="description" rows="4" maxlength="2000" required></textarea>
          <label for="viewer-description">Viewer introduction <span>(optional)</span></label>
          <textarea id="viewer-description" name="viewerDescription" rows="4" maxlength="4000" placeholder="Add or update the explanatory text shown beside the 3D model."></textarea>
          <fieldset class="viewer-content-editor">
            <legend>Viewer content sections</legend>
            <p class="upload-help">Add, edit, or remove headings and information shown on this item's viewer page.</p>
            <div id="viewer-sections-list" class="viewer-sections-list"></div>
            <button class="button secondary" type="button" id="add-viewer-section-button">Add viewer section</button>
          </fieldset>
          <input id="model-path" name="modelPath" type="hidden" />
          <label for="model-file">Upload or replace the 3D model <span>(GLB 2.0, up to 100 MB)</span></label>
          <div class="model-upload">
            <input id="model-file" type="file" accept=".glb,model/gltf-binary" />
            <button class="button secondary" type="button" id="upload-model-button">Upload model</button>
          </div>
          <p id="model-path-status" class="upload-help">No 3D model uploaded for this item.</p>
          <fieldset class="hotspot-editor">
            <legend>3D model hotspots</legend>
            <p class="upload-help">After uploading a model, add up to 20 hotspots, enter each one's details, select it, choose <strong>Place on model</strong>, then click the desired surface point. New dashboard hotspots are added alongside hotspots already built into older viewer pages.</p>
            <ol id="hotspot-list" class="hotspot-list"></ol>
            <div class="hotspot-actions">
              <button class="button secondary" type="button" id="add-hotspot-button" disabled>Add hotspot</button>
              <button class="button secondary" type="button" id="place-hotspot-button" disabled>Place on model</button>
              <button class="button secondary" type="button" id="remove-hotspot-button" disabled>Remove hotspot</button>
            </div>
            <label for="hotspot-title">Hotspot title</label>
            <input id="hotspot-title" maxlength="120" disabled />
            <label for="hotspot-description">Hotspot information</label>
            <textarea id="hotspot-description" rows="3" maxlength="2000" disabled></textarea>
            <p id="hotspot-position" class="upload-help">No hotspot selected.</p>
            <model-viewer
              id="hotspot-preview"
              camera-controls
              touch-action="pan-y"
              shadow-intensity="1"
              exposure="1"
              interaction-prompt="auto"
              loading="eager"
              hidden>
            </model-viewer>
            <p id="hotspot-status" class="upload-help" role="status">Upload a 3D model to add hotspots.</p>
          </fieldset>
          <p class="upload-help">Upload the model before placing hotspots. Save the item to publish model and viewer changes.</p>
          <div class="form-actions">
            <button class="button primary" type="submit" id="save-button">Add item</button>
            <button class="button secondary" type="button" id="cancel-button" hidden>Cancel edit</button>
          </div>
        </form>
      </section>

      <section class="panel records" aria-labelledby="records-title">
        <div class="panel-heading records-heading">
          <div>
            <p class="eyebrow">CURRENT COLLECTION</p>
            <h2 id="records-title">Archive items <span id="record-count"></span></h2>
          </div>
          <div class="filters">
            <label class="visually-hidden" for="search">Search archive items</label>
            <input id="search" type="search" placeholder="Search items" />
            <label class="visually-hidden" for="province-filter">Filter by province</label>
            <select id="province-filter">
              <option value="">All provinces</option>
              <option>Abra</option>
              <option>Apayao</option>
              <option>Benguet</option>
              <option>Ifugao</option>
              <option>Kalinga</option>
              <option>Mountain Province</option>
            </select>
          </div>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr><th>Name</th><th>Province</th><th>Type</th><th>Actions</th></tr>
            </thead>
            <tbody id="records-body"></tbody>
          </table>
        </div>
        <p id="empty-state" class="empty-state" hidden>No matching archive items.</p>
      </section>
    </div>
  </main>
  <script src="content-store.js"></script>
  <script>
    self.ModelViewerElement = self.ModelViewerElement || {};
    self.ModelViewerElement.meshoptDecoderLocation =
      'https://cdn.jsdelivr.net/npm/meshoptimizer@0.22.0/meshopt_decoder.js';
  </script>
  <script type="module" src="https://ajax.googleapis.com/ajax/libs/model-viewer/4.1.0/model-viewer.min.js"></script>
  <script src="admin.js"></script>
</body>
</html>
