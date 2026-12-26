CALCUTTA EDUCATION SOCIETY - COMPLETE WEBSITE (HOSTING READY)
==============================================================

WHAT IS IN THIS ZIP
  index.html            the website page
  style.css             styling (includes the new animated Biology tile)
  config.js             contact details, social links (Facebook is added)
  courses.js            programmes and subject tiles (Biology added;
                        Chemistry and Accountancy removed everywhere)
  teacher-login.css     styling of the Teacher Login popup
  teacher-login.js      behaviour of the Teacher Login popup
  teacher/              the teacher login system (PHP + private data folder)
  images-if-missing/    logo, icons, social-share image, sitemap, robots.txt

UPLOAD (Hostinger)
  1. hPanel > Websites > Manage > Files > File Manager > public_html
  2. Upload this zip, right-click it > Extract, so that index.html sits
     directly inside public_html (not in a sub-folder). Then delete the zip.
  3. Folder "images-if-missing": your site already uses logo.png, favicon-16.png,
     favicon-32.png, favicon.svg, apple-touch-icon.png, site.webmanifest,
     sitemap.xml and og-image.png. If you already have these, IGNORE the folder
     (do not copy them over your own). If any are missing, copy those files into
     public_html next to index.html. robots.txt goes there too if you have none.
     (If you copy robots.txt over an existing one, keep the line
     "Disallow: /teacher/".)

TEACHER LOGIN - FIRST-TIME SETUP (5 minutes)
  1. Open teacher/config.php (File Manager > right-click > Edit).
     Change   'setup_key' => ''   to a long private phrase, e.g.
              'setup_key' => 'MyOwnLongPhrase-2026-Kolkata',
     and save.
  2. Open  https://calcuttaedu.com/teacher/setup.php  once.
     Enter the setup key, then choose your admin login ID, name and password.
     The setup file deletes itself afterwards (if it is still there, delete it).
  3. On the website click "Teacher Login", sign in, open "Manage teachers" and
     create an ID for each teacher. A temporary password is shown once; give it
     privately. Teachers choose their own password at first sign-in.

IF THE POPUP SAYS "LOGIN SERVICE NOT AVAILABLE"
  - Make sure the "teacher" folder is inside public_html.
  - hPanel > Advanced > PHP Configuration: PHP 7.4 or newer, and "pdo_sqlite"
    ticked.
  - The folder teacher/data must be writable (permission 755).

BACKUPS
  All teacher accounts are in one file in teacher/data (ces_portal_xxxx.sqlite).
  Download it from File Manager now and then.

EXTRA SAFETY (OPTIONAL BUT GOOD)
  - Turn on the free SSL for calcuttaedu.com so the padlock shows. Use the login
    only over https.
  - Move the database above public_html: create /home/uXXXXXXXXX/ces_private and
    set 'db_path' in teacher/config.php to
    '/home/uXXXXXXXXX/ces_private/ces.sqlite'

HOW IT PROTECTS ACCOUNTS
  Passwords are stored scrambled (hashed), never as plain text. After 5 wrong
  attempts a login ID is locked for 15 minutes. Sessions end after 60 minutes of
  inactivity. Disabled teachers are signed out immediately.

CHANGING CONTENT LATER
  Phone, email, Facebook and other social links ...... config.js
  Programmes and subject tiles ....................... courses.js
