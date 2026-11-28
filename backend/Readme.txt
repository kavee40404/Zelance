## Local PHP & SQL Server Setup

To connect the PHP backend to Microsoft SQL Server (`ZelanceDB`) using PDO ODBC:

1. **Enable the `pdo_odbc` extension in PHP:**
   - Open `C:\xampp\php\php.ini` in a text editor.
   - Search for `pdo_odbc` (`Ctrl + F`).
   - Uncomment the line by removing the leading semicolon (`;`):
     ```ini
     extension=pdo_odbc
     ```
   - Save the file (`Ctrl + S`).

2. **Verify the Database Connection (`backend/db_connect.php`):**
   - Ensure SQL Server (`.\SQLEXPRESS`) is running with `ZelanceDB` created.
   - Update the server name in `backend/db_connect.php` if your local SQL Server instance differs from `.\SQLEXPRESS`.

3. **Run the Application Locally:**
   - Open a terminal in the project root folder and start PHP's built-in server:
     ```powershell
     C:\xampp\php\php.exe -S localhost:8000
     ```
   - Open `http://localhost:8000/frondend/01_Home_Landing.html` in your browser.