STUDENT COMPLAINT PORTAL

Needs: 64-bit Windows 10 or 11. PHP is included, nothing to install.
Internet is needed for the page styling (Bootstrap loads from a CDN).

START
1. Extract the zip to a normal folder, for example C:\Student-Complaint-Portal
   (do not run it from inside the zip).
2. Double-click start-portal.bat
3. The first time, type the admin email and password you want to use.
4. The portal opens at http://127.0.0.1:8000
   Admin login: http://127.0.0.1:8000/admin/login

Keep the black window open while using the portal. Close it to stop.

FORGOT THE ADMIN PASSWORD
Run change-admin-password.bat and enter the same email with a new password.

TRACKING ID
Every complaint gets a Tracking ID such as SCP-2026-7KQ4-M9XB. Students use it on the
Track Complaint page. Whoever has the ID can open the complaint, and can edit or delete it
while it is Pending. If a student loses the ID, the admin can read it on the dashboard.

CHANGE THE DEPARTMENT LIST
Open config\complaints.php in Notepad and edit the names under 'departments'.

BACKUP
Complaints are in database\database.sqlite and attached files are in
storage\app\private\complaint-attachments. Copy both to back them up.

OPEN IT FROM OTHER DEVICES ON THE SAME NETWORK
In start-portal.bat change 127.0.0.1 in the PORTAL_HOST line to 0.0.0.0, allow it in
Windows Firewall, then open http://<this PC's IP address>:8000
This starter is meant for one PC or a small network. For a public website use
Apache, Nginx or IIS with the web root set to the "public" folder.
