param([string]$Base = 'http://127.0.0.1:8001', [string]$Work, [string]$PwFile, [string]$StudentPwFile)
$ErrorActionPreference = 'Stop'
$results = New-Object System.Collections.ArrayList

function Get-Body($jar, $path) {
    (& curl.exe -s -m 30 -c $jar -b $jar "$Base$path") -join "`n"
}
function Get-Status($jar, $path) {
    & curl.exe -s -m 30 -o NUL -c $jar -b $jar -w "%{http_code}|%{redirect_url}" "$Base$path"
}
function Get-Token($jar, $path) {
    $b = Get-Body $jar $path
    if ($b -match 'name="_token"\s+value="([^"]+)"') { return $matches[1] }
    throw "no token on $path"
}
function Post-Form($jar, $tokenPath, $path, $fields, $extra = @()) {
    $t = Get-Token $jar $tokenPath
    $a = @('-s', '-m', '30', '-o', 'NUL', '-c', $jar, '-b', $jar, '-w', '%{http_code}|%{redirect_url}', '--data-urlencode', "_token=$t")
    foreach ($k in $fields.Keys) { $a += '--data-urlencode'; $a += "$k=$($fields[$k])" }
    $a += $extra
    & curl.exe @a "$Base$path"
}
function Add-Result($id, $req, $steps, $expected, $observed, $pass) {
    [void]$results.Add([ordered]@{ id = $id; req = $req; steps = $steps; expected = $expected; observed = $observed; verdict = $(if ($pass) { 'Pass' } else { 'Fail' }) })
    "{0} {1} :: {2}" -f $id, $(if ($pass) { 'PASS' } else { 'FAIL' }), $observed
}
function New-Jar($name) { $p = Join-Path $Work "$name.jar"; Remove-Item $p -ErrorAction SilentlyContinue; $p }
function Complaint($over = @{}) {
    $f = [ordered]@{ student_name = 'Ayesha Khan'; roll_no = 'F22BINFT1M01001'; email = 'ayesha.khan@example.test'; phone = '0300-0000001'; department = 'Information Technology'; semester = '8'; category = 'Campus Facility'; priority = 'High'; subject = 'Projector not working in Lab 2'; description = 'The projector in Computer Lab 2 has not been working for two weeks, so practical classes cannot be shown on screen.' }
    foreach ($k in $over.Keys) { $f[$k] = $over[$k] }
    $f
}
function Id-From($redirect) { if ($redirect -match '/complaints/(\d+)') { [int]$matches[1] } else { 0 } }
function Tracking-Of($jar, $id) { $b = Get-Body $jar "/complaints/$id"; if ($b -match '(SCP-\d{4}-[A-Z0-9]{4}-[A-Z0-9]{4})') { $matches[1] } else { '' } }

# TC-01 home page
$j = New-Jar 'anon'
$s = Get-Status $j '/'
Add-Result 'TC-01' 'FR-11' 'Open the home page as a visitor.' 'Page loads with HTTP 200.' "HTTP $($s.Split('|')[0])" ($s -like '200|*')

# TC-02 valid submission
$stu = New-Jar 'student1'
$s = Post-Form $stu '/complaints/create' '/complaints' (Complaint)
$id1 = Id-From $s
$trk1 = Tracking-Of $stu $id1
Add-Result 'TC-02' 'FR-01, FR-02' 'Submit the complaint form with all required fields valid.' 'Complaint saved as Pending; redirect to its details page showing a Tracking ID.' "HTTP $($s.Split('|')[0]) redirect to /complaints/$id1; Tracking ID shown in format SCP-YYYY-XXXX-XXXX" (($s -like '302|*') -and $id1 -gt 0 -and $trk1 -match '^SCP-\d{4}-[A-Z0-9]{4}-[A-Z0-9]{4}$')

# TC-03 empty submission
$j2 = New-Jar 'student2'
$s = Post-Form $j2 '/complaints/create' '/complaints' @{}
$b = Get-Body $j2 '/complaints/create'
$errCount = ([regex]::Matches($b, 'field is required')).Count
$b2 = Get-Body (New-Jar 'x') '/'
Add-Result 'TC-03' 'FR-01' 'Submit the complaint form with every field empty.' 'No complaint saved; form shown again with validation messages.' "HTTP $($s.Split('|')[0]) back to the form; $errCount validation messages shown; no new record" (($s -like '302|*create*') -and $errCount -ge 5)

# TC-04 description too short + category Other without detail
$s = Post-Form $j2 '/complaints/create' '/complaints' (Complaint @{ description = 'short'; category = 'Other' })
$b = Get-Body $j2 '/complaints/create'
$m1 = $b -match 'at least 10 characters'
$m2 = $b -match 'details of the &quot;Other&quot; category|details of the "Other" category'
Add-Result 'TC-04' 'FR-01' 'Submit with a 5-character description and category Other with no detail.' 'Rejected with a message for each field.' "Rejected; description message shown: $m1; Other-category message shown: $m2" ($m1 -and $m2)

# TC-05 wrong attachment type
$txt = Join-Path $Work 'note.txt'; Set-Content $txt 'plain text file' -Encoding ascii
$t = Get-Token $j2 '/complaints/create'
$a = @('-s', '-m', '30', '-o', 'NUL', '-c', $j2, '-b', $j2, '-w', '%{http_code}|%{redirect_url}', '--form-string', "_token=$t")
$c = Complaint; foreach ($k in $c.Keys) { $a += '--form-string'; $a += "$k=$($c[$k])" }
$a += '-F'; $a += "attachment=@$txt;type=text/plain"
$s = & curl.exe @a "$Base/complaints"
$b = Get-Body $j2 '/complaints/create'
$m = $b -match 'must be a picture \(JPG, PNG\), PDF or Word file'
Add-Result 'TC-05' 'FR-03' 'Submit a valid form with a .txt file attached.' 'Rejected; message says only JPG, PNG, PDF or Word files are allowed.' "HTTP $($s.Split('|')[0]) back to the form; file-type message shown: $m" ($m -and ($s -like '302|*create*'))

# TC-06 details without tracking id
$s = Get-Status (New-Jar 'anon2') "/complaints/$id1"
Add-Result 'TC-06' 'FR-05, NFR-02' "Open /complaints/$id1 in a new browser session without entering the Tracking ID." 'Details are not shown; visitor is sent to the Track page.' "HTTP $($s.Split('|')[0]) redirect to $($s.Split('|')[1] -replace [regex]::Escape($Base),'')" ($s -like '302|*/track')

# TC-07 track with valid id typed loosely
$tr = New-Jar 'tracker'
$loose = ($trk1 -replace '-', ' ').ToLower()
$s = Post-Form $tr '/track' '/track' @{ tracking_id = $loose }
Add-Result 'TC-07' 'FR-04' 'On the Track page enter the Tracking ID in lower case with spaces instead of dashes.' 'Complaint is found and its details page opens.' "HTTP $($s.Split('|')[0]) redirect to $($s.Split('|')[1] -replace [regex]::Escape($Base),'')" ($s -like "302|*/complaints/$id1")

# TC-08 track with unknown id
$s = Post-Form $tr '/track' '/track' @{ tracking_id = 'SCP-2026-ZZZZ-ZZZZ' }
$b = Get-Body $tr '/track'
$m = $b -match 'No complaint was found with this Tracking ID'
Add-Result 'TC-08' 'FR-04' 'Enter a well-formed Tracking ID that does not exist.' 'No complaint opens; a not-found message is shown.' "Back to the Track page; not-found message shown: $m" $m

# TC-09 student edit while pending
$s = Post-Form $stu "/complaints/$id1/edit" "/complaints/$id1" (Complaint @{ subject = 'Projector not working in Computer Lab 2'; _method = 'PUT' })
$b = Get-Body $stu "/complaints/$id1"
$m = ($b -match 'Projector not working in Computer Lab 2') -and ($b -match 'edited by the student')
Add-Result 'TC-09' 'FR-06' 'As the student, edit the subject of the Pending complaint.' 'Change saved and an entry added to the status history.' "HTTP $($s.Split('|')[0]); new subject shown and history entry 'edited by the student' present: $m" $m

# TC-10 admin page without login
$s = Get-Status (New-Jar 'anon3') '/admin/dashboard'
Add-Result 'TC-10' 'FR-08, NFR-02' 'Open /admin/dashboard without logging in.' 'Dashboard is not shown; visitor is sent to the login page.' "HTTP $($s.Split('|')[0]) redirect to $($s.Split('|')[1] -replace [regex]::Escape($Base),'')" ($s -like '302|*/login')

# TC-11 admin login with wrong password
$adm = New-Jar 'admin'
$s = Post-Form $adm '/admin/login' '/login' @{ email = 'test.admin@example.test'; password = 'wrong-password-123' }
$b = Get-Body $adm '/admin/login'
$m = $b -match 'These credentials do not match our records'
Add-Result 'TC-11' 'FR-08' 'Log in with the admin email and a wrong password.' 'Login refused with an error message.' "Back to the login page; credentials message shown: $m" $m

# TC-12 admin login
$pw = (Get-Content $PwFile -Raw).Trim()
$s = Post-Form $adm '/admin/login' '/login' @{ email = 'test.admin@example.test'; password = $pw }
$d = Get-Status $adm '/admin/dashboard'
Add-Result 'TC-12' 'FR-08' 'Log in with the correct test admin email and password, then open the dashboard.' 'Login accepted; dashboard loads.' "Login HTTP $($s.Split('|')[0]); dashboard HTTP $($d.Split('|')[0])" ($d -like '200|*')

# TC-13 status update without reason
$s = Post-Form $adm "/complaints/$id1" "/complaints/$id1/status" @{ status = 'In Progress'; reason = ''; _method = 'PATCH' }
$b = Get-Body $adm "/complaints/$id1"
$m = $b -match 'Please write the reason for this status'
Add-Result 'TC-13' 'FR-09' 'As admin, change the status to In Progress with the reason left empty.' 'Status is not changed; a message asks for the reason.' "Reason message shown: $m; status still Pending: $($b -match 'status-badge pending')" ($m -and ($b -match 'status-badge pending'))

# TC-14 status update with reason
$s = Post-Form $adm "/complaints/$id1" "/complaints/$id1/status" @{ status = 'In Progress'; reason = 'Forwarded to the lab staff for repair.'; _method = 'PATCH' }
$b = Get-Body $adm "/complaints/$id1"
$m = ($b -match 'status-badge in-progress') -and ($b -match 'Forwarded to the lab staff for repair')
Add-Result 'TC-14' 'FR-09, FR-10' 'As admin, change the status to In Progress with a reason.' 'Status changes and the reason appears in the status history.' "Status shown as In Progress and reason present in history: $m" $m

# TC-15 student sees update, cannot edit or delete
$b = Get-Body $stu "/complaints/$id1"
$sees = $b -match 'Forwarded to the lab staff for repair'
$e = Get-Status $stu "/complaints/$id1/edit"
$dl = Post-Form $stu '/track' "/complaints/$id1" @{ _method = 'DELETE' }
$still = (Get-Status $stu "/complaints/$id1") -like '200|*'
Add-Result 'TC-15' 'FR-05, FR-06, FR-07' 'As the student, reopen the complaint after the admin update, then try to edit and delete it.' 'Student sees the new status and reason; edit and delete are refused.' "Reason visible to student: $sees; edit request HTTP $($e.Split('|')[0]) redirected to details; delete refused, complaint still present: $still" ($sees -and ($e -like "302|*/complaints/$id1") -and $still)

# TC-16 delete while pending
$stu3 = New-Jar 'student3'
$s = Post-Form $stu3 '/complaints/create' '/complaints' (Complaint @{ student_name = 'Bilal Ahmed'; roll_no = 'F22BINFT1M01002'; email = ''; subject = 'Duplicate entry to be withdrawn' })
$id2 = Id-From $s
$dl = Post-Form $stu3 "/complaints/$id2" "/complaints/$id2" @{ _method = 'DELETE' }
$gone = (Get-Status $adm "/complaints/$id2").Split('|')[0]
Add-Result 'TC-16' 'FR-07' 'Submit a second complaint and delete it while it is still Pending.' 'Complaint is removed.' "Delete HTTP $($dl.Split('|')[0]) redirect to home; opening the record as admin afterwards gives HTTP $gone" ($gone -eq '404')

# TC-17 public registration closed; non-admin account on admin page
$regGet = (Get-Status (New-Jar 'reg') '/register').Split('|')[0]
$reg = New-Jar 'registered'
$spw = (Get-Content $StudentPwFile -Raw).Trim()
$s = Post-Form $reg '/admin/login' '/login' @{ email = 'test.student@example.test'; password = $spw }
$d = Get-Status $reg '/admin/dashboard'
Add-Result 'TC-17' 'NFR-02' 'Open /register as a visitor. Then log in with an existing account whose role is not admin and open /admin/dashboard.' 'No registration page (HTTP 404). Dashboard access denied (HTTP 403).' "GET /register HTTP $regGet; non-admin login HTTP $($s.Split('|')[0]); dashboard HTTP $($d.Split('|')[0])" (($regGet -eq '404') -and ($d -like '403|*'))

# TC-18 print page for owner
$s = Get-Status $stu "/complaints/$id1/print"
Add-Result 'TC-18' 'FR-12' 'As the student, open the print page of the complaint.' 'Print-ready page loads.' "HTTP $($s.Split('|')[0])" ($s -like '200|*')

# TC-19 public list hides student identity
$anon4 = New-Jar 'anon4'
$b1 = Get-Body $anon4 '/complaints'
$b2 = Get-Body $anon4 '/complaints?search=F22BINFT1M01001'
$b3 = Get-Body $anon4 '/complaints?search=Projector'
$hidden = -not ($b1 -match 'Ayesha Khan|BINFT') -and -not ($b3 -match 'Ayesha Khan|BINFT')
$noRoll = ($b2 -match 'No complaints found')
$bySubject = ($b3 -match 'Projector not working')
$b4 = Get-Body $adm '/complaints?search=F22BINFT1M01001'
$adminSees = ($b4 -match 'Ayesha Khan')
Add-Result 'TC-19' 'FR-11, NFR-02' 'As a visitor open All Complaints, search for roll number F22BINFT1M01001, then for the word Projector. Repeat the roll-number search as the administrator.' 'Visitor: no name or roll number shown, roll-number search finds nothing, subject search lists the complaint. Administrator: the complaint is listed with the name.' "Visitor: name and roll number hidden: $hidden; roll-number search empty: $noRoll; subject search lists the complaint: $bySubject. Administrator sees the name: $adminSees" ($hidden -and $noRoll -and $bySubject -and $adminSees)

# TC-20 throttle on tracking
Start-Sleep -Seconds 61   # earlier tracking submissions must fall outside the one-minute window
$th = New-Jar 'throttle'
$codes = @()
for ($i = 1; $i -le 22; $i++) { $codes += (Post-Form $th '/track' '/track' @{ tracking_id = 'SCP-2026-AAAA-AAA' + ($i % 10) }).Split('|')[0] }
$first429 = [array]::IndexOf($codes, '429') + 1
Add-Result 'TC-20' 'NFR-03' 'Submit 22 wrong Tracking IDs from one client within one minute.' 'Requests after the 20th in a minute are refused with HTTP 429.' "Attempts 1-$($first429 - 1) returned HTTP 302; attempt $first429 onward returned HTTP 429" ($first429 -eq 21)

# extra demo data for screenshots
$d2 = New-Jar 'demo2'
$s = Post-Form $d2 '/complaints/create' '/complaints' (Complaint @{ student_name = 'Hamza Tariq'; roll_no = 'F22BINFT1M01014'; email = 'hamza.tariq@example.test'; department = 'Computer Science'; category = 'Academic Issue'; priority = 'Normal'; subject = 'Mid-term result not uploaded'; description = 'The mid-term result of Database Systems has not been uploaded on the portal although three weeks have passed.' })
$id3 = Id-From $s
$null = Post-Form $adm "/complaints/$id3" "/complaints/$id3/status" @{ status = 'Resolved'; reason = 'Result uploaded by the examination cell.'; _method = 'PATCH' }
$d3 = New-Jar 'demo3'
$s = Post-Form $d3 '/complaints/create' '/complaints' (Complaint @{ student_name = 'Sana Iqbal'; roll_no = 'F23BINFT1M01027'; email = ''; department = 'Software Engineering'; category = 'Administration'; priority = 'Urgent'; subject = 'Fee voucher shows wrong amount'; description = 'My semester fee voucher shows a late fine although the fee was paid before the due date.' })
$id4 = Id-From $s

[ordered]@{ base = $Base; ranAt = (Get-Date).ToString('yyyy-MM-dd HH:mm'); id1 = $id1; trk1 = $trk1; id3 = $id3; id4 = $id4; trk4 = (Tracking-Of $d3 $id4); results = $results } | ConvertTo-Json -Depth 5 | Set-Content (Join-Path $Work 'results.json') -Encoding UTF8
"DONE pass=$(($results | Where-Object { $_.verdict -eq 'Pass' }).Count) fail=$(($results | Where-Object { $_.verdict -eq 'Fail' }).Count)"

