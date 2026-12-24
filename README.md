# QUOLYWHEELS

Car sales and rental website (plain PHP + MySQL) with an admin dashboard.

## Where things live

| Path | What it is |
| --- | --- |
| `*.php` (root) | Public pages and small endpoints. The file name is the URL, so don't move these. |
| `config.php` | Database connection, session and login helpers for the public site |
| `config.local.php` | Your database login. Not in Git: copy `config.local.example.php` and fill it in |
| `includes/` | Page sections shared by the public pages: `head.php`, header, page banner, footer, loading screen, contact popup, cart panel, `scripts.php` |
| `css/site.css` | The shared design: colours, header, footer, cards, buttons, forms. Loaded last on every public page |
| `css/`, `js/` | Styles and scripts shared across public pages |
| `css/pages/`, `js/pages/` | Styles and scripts for one page, named after it |
| `js/components/` | Small scripts used by several pages |
| `css/vendor/`, `js/vendor/` | Third-party libraries (Bootstrap, jQuery, ...). Don't edit. |
| `fonts/`, `img/`, `uploads/` | Fonts, images, user uploads |
| `uploads/licenses/` | Driver's licenses. Private: its `.htaccess` blocks all web access, so keep that file |
| `sass/` | Original theme source |
| `Source/` | Original library downloads (not used by the site) |
| `sql/` | Database structure (no accounts; create an admin user yourself) |

The dashboard in `car-dashboard/` follows the same idea: pages at its root, PHP helpers in
`includes/`, and `assets/css` and `assets/js` split into `pages/` and `components/`.
Its shared parts are `includes/head.php`, `sidebar.php`, `topnav.php` and `scripts.php`, and its
shared design is `car-dashboard/assets/css/theme.css`. Menu items are listed at the top of `sidebar.php`.
It uses the same database login as the website, from `config.local.php` in the project root.

## Conventions

- Put page-specific CSS and JS in the `pages/` folders, not inside the PHP file.
- Scripts that need values from PHP stay inline in the page.
- To change the look everywhere, edit `css/site.css` (website) or `theme.css` (dashboard).

## Adding a page

Copy a short existing page and change its content: `report.php` for the website,
`car-dashboard/view-sale.php` for the dashboard. Set `$page_title` (and `$page_css` if the page has its
own stylesheet) before including `includes/head.php`. The website header loads the logged-in user itself.
