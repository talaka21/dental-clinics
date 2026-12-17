# tests/full-api-test.ps1
# Usage:
#   $env:ADMIN_PASS = '...'; $env:DENTIST_PASS = '...'; $env:SEC_PASS = '...'
#   powershell -ExecutionPolicy Bypass -File .\tests\full-api-test.ps1
$ErrorActionPreference = 'Continue'
$base  = 'http://clinic1.localhost:8000/api'
$base2 = 'http://clinic2.localhost:8000/api'
$stamp = Get-Date -Format 'HHmmss'

function Need($v) { if (-not (Get-Item "env:$v" -ErrorAction SilentlyContinue)) { throw "Set env:$v first" } }
Need 'ADMIN_PASS'; Need 'SEC_PASS'

function Show($name, $r) { Write-Host "$name -> $r" -ForegroundColor Cyan }

function Call($name, $method, $url, $headers, $body, [switch]$Raw) {
    try {
        $p = @{ Uri = $url; Method = $method; Headers = $headers; ContentType = 'application/json'; UseBasicParsing = $true }
        if ($body) { $p.Body = ($body | ConvertTo-Json -Depth 6) }
        $r = Invoke-WebRequest @p
        Write-Host "[$($r.StatusCode)] $name" -ForegroundColor Green
        if ($Raw) { return $r.Content }
        return ($r.Content | ConvertFrom-Json)
    } catch {
        $resp = $_.Exception.Response
        $code = [int]$resp.StatusCode
        $txt = ''
        try { $txt = (New-Object IO.StreamReader($resp.GetResponseStream())).ReadToEnd() } catch {}
        Write-Host "[$code] $name $($txt.Substring(0,[Math]::Min(200,$txt.Length)))" -ForegroundColor Yellow
        return $null
    }
}

function Login($host_, $email, $pass) {
    $r = Call "login $email" 'Post' "$host_/tenant/login" @{ Accept='application/json' } @{ email=$email; password=$pass }
    return $r.token
}
function Auth($t) { @{ Accept='application/json'; Authorization="Bearer $t" } }
$H = @{ Accept = 'application/json' }

# ---------- Admin ----------
$adminTok = Login $base 'admin@clinic1.test' $env:ADMIN_PASS
if (-not $adminTok) { throw 'Admin login failed' }
$A = Auth $adminTok

Write-Host "`n== Admin: branches / me / features ==" -ForegroundColor Cyan
$b = Call 'branch create (201)' 'Post' "$base/clinic/branches" $A @{ code = "BR$stamp"; name = 'T' }
Call 'branch duplicate (422)' 'Post' "$base/clinic/branches" $A @{ code = "BR$stamp"; name = 'D' }
Call 'me (200)' 'Get' "$base/clinic/me" $A
Call 'features (200)' 'Get' "$base/clinic/features" $A
Call 'subscription (403)' 'Get' "$base/clinic/subscription" $A

$brIds = @($b.data.id)
$roles = (Call 'roles' 'Get' "$base/clinic/roles" $A).data
$secRole = ($roles | Where-Object { $_.name -eq 'Secretary' }).id

Write-Host "`n== Admin: staff / providers / schedules ==" -ForegroundColor Cyan
$semail = "staff$stamp@clinic1.test"
Call 'staff create (201)' 'Post' "$base/clinic/staff" $A @{ email=$semail; password=$env:SEC_PASS; first_name='S'; last_name='T'; role_id=$secRole; branch_ids=$brIds }
Call 'staff duplicate (422)' 'Post' "$base/clinic/staff" $A @{ email=$semail; password=$env:SEC_PASS; first_name='S'; last_name='T'; role_id=$secRole; branch_ids=$brIds }
$prov = (Call 'providers list' 'Get' "$base/clinic/providers" $A).data | Select-Object -First 1
$mainBr = ((Call 'branches' 'Get' "$base/clinic/branches" $A).data | Where-Object { $_.is_active -eq 1 } | Select-Object -First 1).id
Call 'schedule create (201)' 'Post' "$base/clinic/provider-schedules" $A @{ provider_id=$prov.id; branch_id=$mainBr; weekday=1; start_time='09:00'; end_time='13:00'; slot_minutes=30; valid_from='2026-01-01' }
Call 'schedule overlap (422)' 'Post' "$base/clinic/provider-schedules" $A @{ provider_id=$prov.id; branch_id=$mainBr; weekday=1; start_time='10:00'; end_time='11:00'; slot_minutes=30; valid_from='2026-01-01' }
Call 'schedule bad time (422)' 'Post' "$base/clinic/provider-schedules" $A @{ provider_id=$prov.id; branch_id=$mainBr; weekday=2; start_time='13:00'; end_time='09:00'; slot_minutes=30; valid_from='2026-01-01' }

Write-Host "`n== Admin: patients / settings ==" -ForegroundColor Cyan
$pt = Call 'patient create (201)' 'Post' "$base/clinic/patients" $A @{ first_name='Test'; last_name="P$stamp"; phone="09$stamp"; date_of_birth='1990-01-01' }
Call 'patient same (409)' 'Post' "$base/clinic/patients" $A @{ first_name='Test'; last_name="P$stamp"; phone="09$stamp"; date_of_birth='1990-01-01' }
if ($pt) { Call 'patient patch (200)' 'Patch' "$base/clinic/patients/$($pt.data.id)" $A @{ phone="08$stamp" } }
$st = (Call 'settings get (200)' 'Get' "$base/clinic/settings" $A).data
Show 'settings tenant name/timezone' "$($st.tenant.name) / $($st.tenant.timezone)"
Call 'settings patch (200)' 'Patch' "$base/clinic/settings" $A @{ name='Clinic One' }

Write-Host "`n== Admin: appointments ==" -ForegroundColor Cyan
if ($pt -and $prov -and $mainBr) {
    $ap = @{ patient_id=$pt.data.id; provider_id=$prov.id; branch_id=$mainBr; starts_at='2026-12-21 09:00:00'; ends_at='2026-12-21 09:30:00'; appointment_type='checkup' }
    Call 'appointment create (201 or 422 if slot taken)' 'Post' "$base/clinic/appointments" $A $ap
    Call 'appointment same slot (422)' 'Post' "$base/clinic/appointments" $A $ap
}

Write-Host "`n== Admin: clinical / finance (expect 403) ==" -ForegroundColor Cyan
if ($pt) {
    Call 'clinical note (403)' 'Post' "$base/clinic/clinical-notes" $A @{ patient_id=$pt.data.id; note_type='soap'; subjective='x' }
    Call 'clinical history (403)' 'Get' "$base/clinic/patients/$($pt.data.id)/clinical-history" $A
    Call 'allergy (403)' 'Post' "$base/clinic/patients/$($pt.data.id)/allergies" $A @{ allergen='Penicillin'; reaction='rash'; severity='moderate' }
}
Call 'invoices (403)' 'Get' "$base/clinic/invoices" $A
Call 'labs (403)' 'Get' "$base/clinic/labs" $A
Call 'suppliers (403)' 'Get' "$base/clinic/suppliers" $A

# ---------- Dentist ----------
Write-Host "`n== Dentist (set env:DENTIST_PASS to run) ==" -ForegroundColor Cyan
if ($env:DENTIST_PASS) {
    $dTok = Login $base 'dentist1@clinic1.test' $env:DENTIST_PASS
    if ($dTok) {
        $D = Auth $dTok
        if ($pt) {
            Call 'dentist clinical note (201)' 'Post' "$base/clinic/clinical-notes" $D @{ patient_id=$pt.data.id; note_type='soap'; subjective='x' }
            Call 'dentist allergy (201)' 'Post' "$base/clinic/patients/$($pt.data.id)/allergies" $D @{ allergen='Latex'; reaction='rash'; severity='mild' }
            Call 'dentist clinical history (200)' 'Get' "$base/clinic/patients/$($pt.data.id)/clinical-history" $D
        }
        Call 'dentist finance (403)' 'Get' "$base/clinic/invoices" $D
    }
} else { Write-Host 'skipped: set $env:DENTIST_PASS' -ForegroundColor Yellow }

Write-Host "`n== Uploads ==" -ForegroundColor Cyan
if ($pt) {
    # رفع مستند مسموح (المتوقع 201)
    $curl = curl.exe -s -o NUL -w "%{http_code}" -X POST "$base/clinic/patients/$($pt.data.id)/documents" `
        -H "Authorization: Bearer $adminTok" -H "Accept: application/json" `
        -F "file=@tests\sample.pdf" -F "document_type=consent"
    Write-Host "[$curl] document upload pdf (expect 201)"

    # رفع نوع غير مسموح (المتوقع 422)
    $curl = curl.exe -s -o NUL -w "%{http_code}" -X POST "$base/clinic/patients/$($pt.data.id)/documents" `
        -H "Authorization: Bearer $adminTok" -H "Accept: application/json" `
        -F "file=@tests\sample.exe" -F "document_type=other"
    Write-Host "[$curl] document upload exe (expect 422)"
}

# الدكتور: رفع ملاحظة صوتية (201) ثم تأكيدها من الأدمن (403)
if ($dTok -and $pt) {
    $vn = curl.exe -s -w "`n%{http_code}" -X POST "$base/clinic/voice-notes" `
        -H "Authorization: Bearer $dTok" -H "Accept: application/json" `
        -F "file=@tests\sample.mp3" -F "patient_id=$($pt.data.id)"
    Write-Host "dentist voice note upload -> $vn"
}

# ---------- Isolation / auth ----------
Write-Host "`n== Isolation / auth ==" -ForegroundColor Cyan
Call 'no token (401)' 'Get' "$base/clinic/branches" $H
Call 'clinic2 with clinic1 token (401)' 'Get' "$base2/clinic/branches" $A

Write-Host "`nDone." -ForegroundColor Cyan
