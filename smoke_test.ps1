# $ErrorActionPreference = 'Continue'
# $base = 'http://clinic1.localhost:8000/api'
# $base2 = 'http://clinic2.localhost:8000/api'
# $h = @{ Accept = 'application/json' }

# function Call($name, $method, $url, $headers, $body) {
#     try {
#         $params = @{ Uri = $url; Method = $method; Headers = $headers; ContentType = 'application/json' }
#         if ($body) { $params.Body = ($body | ConvertTo-Json -Depth 6) }
#         $r = Invoke-WebRequest @params -UseBasicParsing
#         Write-Host "[$($r.StatusCode)] $name" -ForegroundColor Green
#         return ($r.Content | ConvertFrom-Json)
#     } catch {
#         $code = $_.Exception.Response.StatusCode.value__
#         $msg = $_.ErrorDetails.Message
#         Write-Host "[$code] $name $msg" -ForegroundColor Yellow
#         return $null
#     }
# }

# function Login($host_, $email, $pass) {
#     $r = Call "login $email" 'Post' "$host_/tenant/login" $h @{ email = $email; password = $pass }
#     return $r.token
# }

# function Auth($t) { return @{ Accept = 'application/json'; Authorization = "Bearer $t" } }

# $adminTok = Login $base 'admin@clinic1.test' 'Admin-Pass-2026'
# $secTok   = Login $base 'secretary@clinic1.test' 'Test-Pass-123'

# Write-Host "`n== A. Branches ==" -ForegroundColor Cyan
# Call 'A1 GET branches (admin)' 'Get' "$base/clinic/branches" (Auth $adminTok)
# Call 'A2 GET branches (secretary, expect 403)' 'Get' "$base/clinic/branches" (Auth $secTok)
# Call 'A3 GET branches no token (expect 401)' 'Get' "$base/clinic/branches" $h
# Call 'A4 admin token on clinic2 (expect 401)' 'Get' "$base2/clinic/branches" (Auth $adminTok)

# Write-Host "`n== B. Me / permissions ==" -ForegroundColor Cyan
# Call 'B1 GET me (admin)' 'Get' "$base/clinic/me" (Auth $adminTok)
# Call 'B2 GET me (secretary)' 'Get' "$base/clinic/me" (Auth $secTok)
# Call 'B3 GET permissions (admin)' 'Get' "$base/clinic/permissions" (Auth $adminTok)
# Call 'B4 GET permissions (secretary, expect 403)' 'Get' "$base/clinic/permissions" (Auth $secTok)

# Write-Host "`n== C. Dashboard / features / subscription / audit ==" -ForegroundColor Cyan
# Call 'C1 dashboard stats' 'Get' "$base/clinic/dashboard/stats" (Auth $adminTok)
# Call 'C2 features' 'Get' "$base/clinic/features" (Auth $adminTok)
# Call 'C3 subscription (admin, expect 403)' 'Get' "$base/clinic/subscription" (Auth $adminTok)
# Call 'C4 audit logs' 'Get' "$base/clinic/audit-logs" (Auth $adminTok)

# Write-Host "`n== D. Isolation ==" -ForegroundColor Cyan
# Call 'D1 secretary POST role (expect 403)' 'Post' "$base/clinic/roles" (Auth $secTok) @{ name = 'X' }

# Write-Host "`n== E. Roles & branches write ==" -ForegroundColor Cyan
# $brCode = 'BR' + (Get-Date -Format 'HHmmss')
# $permList = (Call 'E0 list perms' 'Get' "$base/clinic/permissions" (Auth $adminTok)).data | Select-Object -First 2
# $ids = @($permList.id)
# $roleName = 'Reception ' + (Get-Date -Format 'HHmmss')
# Call 'E1 POST role (admin)' 'Post' "$base/clinic/roles" (Auth $adminTok) @{ name = $roleName; permission_ids = $ids }
# Call 'E2 POST branch (admin)' 'Post' "$base/clinic/branches" (Auth $adminTok) @{ code = $brCode; name = 'Test Branch' }
# Call 'E3 POST branch duplicate (expect 422)' 'Post' "$base/clinic/branches" (Auth $adminTok) @{ code = $brCode; name = 'Dup' }

# Write-Host "`n== F. Branch update / deactivate ==" -ForegroundColor Cyan
# $br = (Call 'F0 list branches' 'Get' "$base/clinic/branches" (Auth $adminTok)).data | Where-Object { $_.code -eq $brCode } | Select-Object -First 1
# if ($br) {
#     Call 'F1 PATCH branch' 'Patch' "$base/clinic/branches/$($br.id)" (Auth $adminTok) @{ name = 'Test Branch renamed' }
#     Call 'F2 deactivate branch' 'Patch' "$base/clinic/branches/$($br.id)/deactivate" (Auth $adminTok) @{}
# } else { Write-Host "F skipped: branch $brCode not found" -ForegroundColor Yellow }

# Write-Host "`n== G. Feature toggle (linked features only) ==" -ForegroundColor Cyan
# $feat = (Call 'G0 list features' 'Get' "$base/clinic/features" (Auth $adminTok)).data |
#     Where-Object { $_.limit_value -ne $null -or $_.valid_until -ne $null } | Select-Object -First 1
# if (-not $feat) { $feat = (Call 'G0b list features (fallback)' 'Get' "$base/clinic/features" (Auth $adminTok)).data | Select-Object -First 1 }
# if ($feat) {
#     Call 'G1 toggle feature (admin)' 'Patch' "$base/clinic/features/$($feat.id)/toggle" (Auth $adminTok) @{ enabled = $true }
# } else { Write-Host "G skipped: no features" -ForegroundColor Yellow }

# Write-Host "`nDone." -ForegroundColor Cyan
$ErrorActionPreference = 'Continue'
$base = 'http://clinic1.localhost:8000/api'
$h = @{ Accept = 'application/json' }
$stamp = Get-Date -Format 'HHmmss'
$pass = $env:ADMIN_PASS
if (-not $pass) { $pass = Read-Host 'Admin password' -AsSecureString | ForEach-Object { [Runtime.InteropServices.Marshal]::PtrToStringAuto([Runtime.InteropServices.Marshal]::SecureStringToBSTR($_)) } }

function Auth($t) { @{ Accept = 'application/json'; Authorization = "Bearer $t" } }

function Call($name, $method, $url, $headers, $body) {
    try {
        $p = @{ Uri = $url; Method = $method; Headers = $headers; ContentType = 'application/json' }
        if ($body) { $p.Body = ($body | ConvertTo-Json -Depth 6) }
        $r = Invoke-WebRequest @p -UseBasicParsing
        Write-Host "[$($r.StatusCode)] $name" -ForegroundColor Green
        return ($r.Content | ConvertFrom-Json)
    } catch {
        $code = $_.Exception.Response.StatusCode.value__
        Write-Host "[$code] $name" -ForegroundColor Yellow
        return $null
    }
}

$login = Call 'LOGIN admin' 'Post' "$base/tenant/login" $h @{ email = 'admin@clinic1.test'; password = $pass }
$tok = $login.token
if (-not $tok) { Write-Host 'Login failed, stop.' -ForegroundColor Red; return }
$A = Auth $tok

Write-Host "`n== Branches ==" -ForegroundColor Cyan
$bcode = "BR$stamp"
Call 'branches list' 'Get' "$base/clinic/branches" $A
$b = Call 'branch create (201)' 'Post' "$base/clinic/branches" $A @{ code = $bcode; name = 'T' }
Call 'branch duplicate (422)' 'Post' "$base/clinic/branches" $A @{ code = $bcode; name = 'D' }
if ($b) {
    Call 'branch patch' 'Patch' "$base/clinic/branches/$($b.data.id)" $A @{ name = 'T2' }
    Call 'branch deactivate' 'Patch' "$base/clinic/branches/$($b.data.id)/deactivate" $A @{}
}

Write-Host "`n== Me / permissions / features / dashboard ==" -ForegroundColor Cyan
Call 'me' 'Get' "$base/clinic/me" $A
Call 'permissions' 'Get' "$base/clinic/permissions" $A
Call 'features' 'Get' "$base/clinic/features" $A
Call 'dashboard' 'Get' "$base/clinic/dashboard/stats" $A
Call 'subscription (403)' 'Get' "$base/clinic/subscription" $A
Call 'audit logs' 'Get' "$base/clinic/audit-logs" $A

$roles = (Call 'roles for id' 'Get' "$base/clinic/roles" $A).data
$secRole = ($roles | Where-Object { $_.name -eq 'Secretary' }).id
$brIds = @($b.data.id)

Write-Host "`n== Staff ==" -ForegroundColor Cyan
Call 'staff list' 'Get' "$base/clinic/staff" $A
$semail = "staff$stamp@clinic1.test"
$st = Call 'staff create (201)' 'Post' "$base/clinic/staff" $A @{ email = $semail; password = 'Staff-Pass-2026'; first_name = 'S'; last_name = 'T'; role_id = $secRole; branch_ids = $brIds }
Call 'staff create duplicate (422)' 'Post' "$base/clinic/staff" $A @{ email = $semail; password = 'Staff-Pass-2026'; first_name = 'S'; last_name = 'T'; role_id = $secRole; branch_ids = $brIds }

Write-Host "`n== Providers ==" -ForegroundColor Cyan
Call 'providers list' 'Get' "$base/clinic/providers" $A
Call 'provider create (201)' 'Post' "$base/clinic/providers" $A @{ provider_type = 'dentist'; specialty = 'General'; license_number = "LIC$stamp" }
Call 'provider schedules list' 'Get' "$base/clinic/provider-schedules" $A

Write-Host "`n== Patients ==" -ForegroundColor Cyan
Call 'patients list' 'Get' "$base/clinic/patients" $A
$pt = Call 'patient create (201)' 'Post' "$base/clinic/patients" $A @{ first_name = 'Test'; last_name = "P$stamp"; phone = "09$stamp"; date_of_birth = '1990-01-01' }
Call 'patient create same (409 expected)' 'Post' "$base/clinic/patients" $A @{ first_name = 'Test'; last_name = "P$stamp"; phone = "09$stamp"; date_of_birth = '1990-01-01' }
if ($pt) {
    Call 'patient show' 'Get' "$base/clinic/patients/$($pt.data.id)" $A
    Call 'patient archive' 'Patch' "$base/clinic/patients/$($pt.data.id)/archive" $A @{}
    Call 'patient unarchive' 'Patch' "$base/clinic/patients/$($pt.data.id)/unarchive" $A @{}
}

Write-Host "`n== Settings / Roles ==" -ForegroundColor Cyan
Call 'settings get' 'Get' "$base/clinic/settings" $A
Call 'settings patch' 'Patch' "$base/clinic/settings" $A @{ name = 'Clinic One' }
Call 'roles list' 'Get' "$base/clinic/roles" $A

Write-Host "`n== Finance / Lab / Inventory (expect 403 for Admin) ==" -ForegroundColor Cyan
Call 'invoices list (403)' 'Get' "$base/clinic/invoices" $A
Call 'labs list (403)' 'Get' "$base/clinic/labs" $A
Call 'lab orders list (403)' 'Get' "$base/clinic/lab-orders" $A
Call 'suppliers list (403)' 'Get' "$base/clinic/suppliers" $A
Call 'inventory items' 'Get' "$base/clinic/inventory/items" $A
Call 'reports history' 'Get' "$base/clinic/reports/history" $A
Call 'notifications' 'Get' "$base/clinic/notifications" $A

Write-Host "`n== Isolation / auth ==" -ForegroundColor Cyan
Call 'no token (401)' 'Get' "$base/clinic/branches" $h
Call 'clinic2 with clinic1 token (401)' 'Get' "http://clinic2.localhost:8000/api/clinic/branches" $A

Write-Host "`nDone." -ForegroundColor Cyan
Write-Host "`n== Provider schedules ==" -ForegroundColor Cyan
$prov = (Call 'providers for schedule' 'Get' "$base/clinic/providers" $A).data | Select-Object -First 1
$brSch = @($b.data.id)[0]
$sch = Call 'schedule create (201)' 'Post' "$base/clinic/provider-schedules" $A @{ provider_id = $prov.id; branch_id = $brSch; weekday = 1; start_time = '09:00'; end_time = '13:00'; slot_minutes = 30; valid_from = '2026-01-01' }
Call 'schedule overlap (422)' 'Post' "$base/clinic/provider-schedules" $A @{ provider_id = $prov.id; branch_id = $brSch; weekday = 1; start_time = '10:00'; end_time = '11:00'; slot_minutes = 30; valid_from = '2026-01-01' }
Call 'schedule bad time (422)' 'Post' "$base/clinic/provider-schedules" $A @{ provider_id = $prov.id; branch_id = $brSch; weekday = 2; start_time = '13:00'; end_time = '09:00'; slot_minutes = 30; valid_from = '2026-01-01' }
if ($sch) { Call 'schedule deactivate' 'Patch' "$base/clinic/provider-schedules/$($sch.data.id)/deactivate" $A @{} }
