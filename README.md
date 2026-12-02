# PASCCAH archive content management

The connected manager is [`../admin.php`](../admin.php). It supports CRUD for artifacts and cultural values and shares updates across archive and viewer pages through [`../api.php`](../api.php). Records are stored on the PHP server in `storage/archive-records.json`; the first API request seeds the data from `content-seed.json`. The storage file is ignored by Git so normal code updates do not overwrite collection edits. Public pages can read archive data, but editing records and uploading models require an authenticated admin session.

Admins upload GLB 2.0 model files directly from the item form; there is no separate model selector. The uploaded model is automatically assigned to that item when the form is saved. Uploads are stored in `uploads/models/` and ignored by Git. Each upload is limited to 100 MB. After uploading, admins can add up to 20 hotspots per item, choose a number, letter, or symbol for each marker, enter its title and information, and place it by clicking the model preview. Viewer content can also be added as up to 20 editable heading-and-text sections. Existing hotspots embedded in older viewer pages remain alongside dashboard-managed hotspots.

## Run on your computer

For XAMPP, place or keep the project at `C:\xampp\htdocs\AdminTesting_cit17`, then start Apache from the XAMPP Control Panel. Open:

- `http://localhost/AdminTesting_cit17/`
- `http://localhost/AdminTesting_cit17/admin.php`

The included `.htaccess` enables 100 MB uploads and provides the local development sign-in `Admin` / `PASCCAH_ADMIN`. Change the credentials in `.htaccess` before sharing the computer or website with others.

From the project root, set the admin username and password in PowerShell, then start the server in that same window:

```powershell
$env:PASCCAH_ADMIN_USERNAME = "Admin"
$env:PASCCAH_ADMIN_PASSWORD = "PASCCAH_ADMIN"
php -d upload_max_filesize=100M -d post_max_size=105M -S 0.0.0.0:8765

# IF LINE 3 DOES NOT WORK, FOLLOW LINE BELOW
php -d upload_max_filesize=100M -d post_max_size=105M -S 0.0.0.0:8765 -t "C:\Users\[FOLDER W/ AdminTesting_cit17]\AdminTesting_cit17"
```

Replace `your-strong-password` with a password you choose. Open `http://127.0.0.1:8765/admin.php` on the computer and sign in with the configured username and password. Keep this server running while using the site. Dashboard deletions can be undone with the **Undo delete** button, and archive/viewer pages refresh from the shared API every few seconds.

## View the public site

The public pages use the same PHP server and API as the dashboard; do not open them with VS Code Live Server.

- Open the public Abra archive at `http://127.0.0.1:8765/Archives/abra-archive.html` (replace `abra` with `apayao`, `benguet`, `ifugao`, `kalinga`, or `mountain-province` for another province).
- To browse all provinces, open `http://127.0.0.1:8765/Map/map.html`.
- Choose the **Artifacts** or **Values** tab, then select an item to open its viewer page. The viewer shows its 3D model, hotspots, and any admin-managed viewer content.

On a phone, use the computer's IP address in place of `127.0.0.1`, for example `http://<computer-ip>:8765/Archives/abra-archive.html`, then tap an item to view it. Touch-based model controls should work; augmented-reality features depend on the phone, browser, and security context.

## Test on a phone

Connect the phone to the same Wi-Fi network as the computer, find the computer's local IPv4 address with `ipconfig`, then open `http://<computer-ip>:8765/admin.php` on the phone to manage content. Use the same address for the public archive or map links above. If Windows Firewall prompts, allow PHP on the **private network**. Do not use `localhost` on the phone; that points to the phone itself.

This PHP installation has no PDO SQL drivers, so this local test uses a locked server-side JSON file rather than MySQL. Use HTTPS and a production-ready PHP web server before exposing the site beyond a trusted network. The earlier PHP/MySQL CRUD files remain a standalone prototype and are not used by this dashboard.
