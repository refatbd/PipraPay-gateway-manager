# 💳 Gateway Order Manager for PipraPay

**Plugin Name:** Gateway Order Manager  
**Description:** Manage the display order of payment gateways using drag and drop.  
**Version:** 1.3.2  
**Author:** [Refat Rahman](https://github.com/refatbd)  
**License:** [GPL-2.0+](https://www.gnu.org/licenses/gpl-2.0.html)  
**Requires at least PipraPay version:** 1.0.0  
**Tested up to:** 1.0.0  
**Donate link:** [Donate](https://refat.ovh/donate)

---

## 📌 Key Features

-   **Drag & Drop Interface**: Easily reorder payment gateways by dragging and dropping them in the desired sequence.
-   **AJAX Powered Saving**: The order is saved instantly in the background without needing a page refresh.
-   **Instant Frontend Sorting**: The plugin uses an optimized script to apply the saved order instantly on the public checkout page, eliminating any "flickering".
-   **Seamless Integration**: Integrates directly into the PipraPay admin dashboard.
-   **Lightweight**: Minimal code and no unnecessary features to slow down your site.
-   **Easy to Use**: No complex configuration is required. Just activate, and you're ready to organize your gateways.

---

## 🎯 Why Use This Plugin?

-   **Control Checkout Flow**: Prioritize and arrange payment gateways to guide customers towards your preferred payment methods.
-   **Improved User Experience**: Present payment options in a logical and organized manner on the checkout page without any visual delay.
-   **Effortless Management**: Save time with a simple and intuitive drag-and-drop interface for managing gateway order.
-   **Instant Updates**: Changes are reflected immediately on the frontend.

---

## 📥 Installation

1.  **Download** the plugin from the repository.
2.  **Upload** the `gateway-manager` folder to your PipraPay `Plugin` section (`/pp-content/plugins/modules/`).
3.  **Activate** the plugin from PipraPay's module settings.
4.  Go to **Admin Dashboard → Module → Gateway Order Manager**.
5.  Drag and drop the gateways into your preferred order and click "Save Order".

---

## 📜 Changelog

### [1.3.2] - 2026-12-30
- **Security:** Enforced admin session, 2FA, and CSRF verification on `ajax-handler.php` with `pp_skip_model_dispatch` endpoint isolation.
- **Security:** Hardened ZipSlip & TLS verification in the updater, validated gateway order inputs, and escaped outputs against XSS.

### [1.3.1] - 2026-12-26
- **Security:** Replaced weak `isset($_COOKIE['pp_admin'])` check in `ajax-handler.php` with DB-backed PipraPay admin session validation (`pp-model.php` / `$global_user_login === true`), `POST`-only enforcement, and same-origin CSRF checks.
- **Security:** Switched gateway order updates and activation inserts to prepared statements with strict integer and slug regex validation.
- **Security:** Replaced raw `$_SERVER['HTTP_HOST']` usage with validated `pp_get_site_url()`, hardened embedded JSON flags, escaped dynamic DOM output in the admin UI (`gmEscapeHTML`), and enabled strict TLS verification and download URL allowlisting in the GitHub update checker.

### [1.3]
- Replaced frontend AJAX call with a server-side data injection.
- Implemented `MutationObserver` for instant, flicker-free reordering of gateways.

### [1.0]
- Initial release.