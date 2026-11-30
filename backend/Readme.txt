Quick Setup Guide (PHP + SQL Server)

If you're running Zelance on your PC for the first time, do these 3 quick steps:

1. Turn on pdo_odbc in XAMPP PHP
   - Open C:\xampp\php\php.ini in Notepad or VS Code.
   - Press Ctrl + F and search for pdo_odbc.
   - Delete the ";" in front of that line so it looks like:
     extension=pdo_odbc
   - Save the file (Ctrl + S).

2. Make sure SQL Server & ZelanceDB are ready
   - Run database/ZelanceDB.sql in SSMS so ZelanceDB is created.
   - If your SQL Server name isn't .\SQLEXPRESS, change the server name inside backend/db_connect.php.

3. Start the site
   - Open a terminal in the main Zelance folder and run:
     C:\xampp\php\php.exe -S localhost:8000
   - Then open http://localhost:8000/frondend/01_Home_Landing.html in your browser.

(Note for emails: if you don't set up backend/mail_config.php using mail_config.example.php, any verification or reset codes will just save to backend/sent_emails.log so you can still test without Gmail.)
