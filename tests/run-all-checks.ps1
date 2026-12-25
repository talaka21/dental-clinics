$ErrorActionPreference = 'Stop'
$base1 = "http://clinic1.localhost:" + "8000/api"
$base2 = "http://clinic2.localhost:" + "8000/api"
$root  = "http://localhost:" + "8000/api"

# ---- password shared with setup_autotest.php via environment variable ----
$tempPass = "AutoRun_" + [guid]::NewGuid().ToString("N").Substring(0, 12) + "Aa1"
$env:AUTOTEST_PASS = $tempPass

$ctxJson = (php tests/setup_autotest.php | Select-Object -Last 1).Trim()
$ctx = $ctxJson | ConvertFrom-Json

# use the password the setup script reports, otherwise the one we generated
$pass = if ($ctx.password) { $ctx.password } else { $tempPass }

$passed = 0; $failed = 0
function Assert-Http($name, $method, $url, $expected, $tok = $null, $body = $null) {
    $headers = @{ Accept = "application/json" }
    if ($tok) { $headers["Authorization"] = "Bearer $tok" }
    $actual = 0; $content = ""
    try {
        $p = @{ Uri = $url; Method = $method; Headers = $headers; UseBasicParsing = $true }
        if ($body -ne $null) { $p.ContentType = "application/json"; $p.Body = $body }
        $r = Invoke-WebRequest @p
        $actual = [int]$r.StatusCode
        $content = $r.Content
    } catch {
        $actual = if ($_.Exception.Response) { [int]$_.Exception.Response.StatusCode } else { 0 }
        try { $content = (New-Object IO.StreamReader($_.Exception.Response.GetResponseStream())).ReadToEnd() } catch {}
    }
    if ($actual -eq $expected) {
        $script:passed++
        Write-Host "[PASS] $name -> $actual" -ForegroundColor Green
    } else {
        $script:failed++
        Write-Host "[FAIL] $name -> Expected $expected, got $actual | $content" -ForegroundColor Red
    }
}

function Invoke-Api($uri, $method, $body, $headers = @{}) {
    try {
        return Invoke-RestMethod -Uri $uri -Method $method -Headers ($headers + @{ Accept = 'application/json' }) `
            -ContentType 'application/json' -Body ($body | ConvertTo-Json -Compress)
    } catch {
        $msg = ""
        try { $msg = (New-Object System.IO.StreamReader($_.Exception.Response.GetResponseStream())).ReadToEnd() } catch {}
        Write-Host "HTTP ERROR on $uri : $msg" -ForegroundColor Red
        throw
    }
}

function Get-Token($email) {
    $r = Invoke-Api "$base1/tenant/login" 'Post' @{ email = $email; password = $pass }
    return $r.token
}

$tokAdmin = Get-Token "autotest@clinic1.test"
$tokSec   = Get-Token "autotest_sec@clinic1.test"
$tokFin   = Get-Token "autotest_fin@clinic1.test"
$tokDen   = Get-Token "autotest_den@clinic1.test"

Write-Host "`n=== 1. Isolation & Auth ===" -ForegroundColor Cyan
Assert-Http "No token -> 401" "Get" "$base1/clinic/branches" 401
Assert-Http "Clinic1 token on Clinic2 -> 401" "Get" "$base2/clinic/branches" 401 $tokAdmin

Write-Host "`n=== 2. Admin Endpoints ===" -ForegroundColor Cyan
Assert-Http "GET /clinic/me -> 200" "Get" "$base1/clinic/me" 200 $tokAdmin
Assert-Http "GET /clinic/branches -> 200" "Get" "$base1/clinic/branches" 200 $tokAdmin
Assert-Http "GET /clinic/roles -> 200" "Get" "$base1/clinic/roles" 200 $tokAdmin
Assert-Http "GET /clinic/permissions -> 200" "Get" "$base1/clinic/permissions" 200 $tokAdmin
Assert-Http "GET /clinic/features -> 200" "Get" "$base1/clinic/features" 200 $tokAdmin
Assert-Http "GET /clinic/dashboard/stats -> 200" "Get" "$base1/clinic/dashboard/stats" 200 $tokAdmin
Assert-Http "GET /clinic/settings -> 200" "Get" "$base1/clinic/settings" 200 $tokAdmin
Assert-Http "GET /clinic/audit-logs -> 200" "Get" "$base1/clinic/audit-logs" 200 $tokAdmin

Write-Host "`n=== 3. Secretary Role & 403 Checks ===" -ForegroundColor Cyan
Assert-Http "Secretary GET /clinic/patients -> 200" "Get" "$base1/clinic/patients" 200 $tokSec
Assert-Http "Secretary POST /clinic/clinical-notes -> 403" "Post" "$base1/clinic/clinical-notes" 403 $tokSec (@{ patient_id = $ctx.patient_id; note_type = "soap"; subjective = "x" } | ConvertTo-Json)
Assert-Http "Secretary POST /clinic/reports/run -> 403" "Post" "$base1/clinic/reports/run" 403 $tokSec '{"report_type":"financial_summary"}'

Write-Host "`n=== 4. Financial Manager Role & 403 Checks ===" -ForegroundColor Cyan
Assert-Http "Finance GET /clinic/features -> 200" "Get" "$base1/clinic/features" 200 $tokFin
Assert-Http "Finance GET /clinic/subscription -> 200" "Get" "$base1/clinic/subscription" 200 $tokFin
Assert-Http "Finance POST /clinic/clinical-notes -> 403" "Post" "$base1/clinic/clinical-notes" 403 $tokFin (@{ patient_id = $ctx.patient_id; note_type = "soap"; subjective = "x" } | ConvertTo-Json)

Write-Host "`n=== 5. Dentist Clinical & Voice Transcribe Checks ===" -ForegroundColor Cyan
if ($ctx.patient_id) {
    Assert-Http "Dentist POST /clinic/clinical-notes -> 201" "Post" "$base1/clinic/clinical-notes" 201 $tokDen (@{ patient_id = $ctx.patient_id; note_type = "soap"; subjective = "Checkup" } | ConvertTo-Json)
    Assert-Http "Admin POST /clinic/clinical-notes -> 403" "Post" "$base1/clinic/clinical-notes" 403 $tokAdmin (@{ patient_id = $ctx.patient_id; note_type = "soap"; subjective = "x" } | ConvertTo-Json)
}
$pdfTmp = Join-Path $env:TEMP "check.pdf"
[System.IO.File]::WriteAllText($pdfTmp, "%PDF-1.4 test")
$secVoiceCode = [int](curl.exe -s -o NUL -w "%{http_code}" -X POST "$base1/clinic/voice-notes/transcribe" -H "Accept: application/json" -H "Authorization: Bearer $tokSec" -F "file=@$pdfTmp;type=application/pdf")
if ($secVoiceCode -eq 403) { $passed++; Write-Host "[PASS] Secretary voice transcribe -> 403" -ForegroundColor Green } else { $failed++; Write-Host "[FAIL] Secretary voice transcribe -> Expected 403, got $secVoiceCode" -ForegroundColor Red }
$denPdfCode = [int](curl.exe -s -o NUL -w "%{http_code}" -X POST "$base1/clinic/voice-notes/transcribe" -H "Accept: application/json" -H "Authorization: Bearer $tokDen" -F "file=@$pdfTmp;type=application/pdf")
if ($denPdfCode -eq 422) { $passed++; Write-Host "[PASS] Dentist PDF on voice transcribe -> 422" -ForegroundColor Green } else { $failed++; Write-Host "[FAIL] Dentist PDF on voice transcribe -> Expected 422, got $denPdfCode" -ForegroundColor Red }
Remove-Item $pdfTmp -ErrorAction SilentlyContinue

Write-Host "`n=== 6. Stripe Webhook Signature & Idempotency ===" -ForegroundColor Cyan
$evtId = "evt_suite_" + [guid]::NewGuid().ToString("N").Substring(0, 14)
$evtBody = (@{ id = $evtId; object = "event"; type = "checkout.session.completed"; data = @{ object = @{ id = "cs_suite"; customer = "cus_VsIgQWAlurpEBK"; client_reference_id = $ctx.tenant_id; amount_total = 4900; currency = "eur"; metadata = @{ tenant_id = $ctx.tenant_id } } } } | ConvertTo-Json -Depth 6 -Compress)
$evtTmp = Join-Path $env:TEMP "suite_evt.json"
$utf8 = New-Object System.Text.UTF8Encoding($false)
[System.IO.File]::WriteAllText($evtTmp, $evtBody, $utf8)
$ts = [DateTimeOffset]::UtcNow.ToUnixTimeSeconds()
$hmac = New-Object System.Security.Cryptography.HMACSHA256
$hmac.Key = $utf8.GetBytes($ctx.wh_secret)
$hex = ($hmac.ComputeHash($utf8.GetBytes("$ts.$evtBody")) | ForEach-Object { $_.ToString("x2") }) -join ""
$sig = "t=$ts,v1=$hex"

$badWh = [int](curl.exe -s -o NUL -w "%{http_code}" -X POST "$root/webhooks/stripe" -H "Accept: application/json" -H "Content-Type: application/json" -H "Stripe-Signature: t=1,v1=invalid" --data-binary "@$evtTmp")
if ($badWh -eq 400) { $passed++; Write-Host "[PASS] Webhook invalid signature -> 400" -ForegroundColor Green } else { $failed++; Write-Host "[FAIL] Webhook invalid signature -> $badWh" -ForegroundColor Red }

$okWh1 = curl.exe -s -X POST "$root/webhooks/stripe" -H "Accept: application/json" -H "Content-Type: application/json" -H "Stripe-Signature: $sig" --data-binary "@$evtTmp"
if ($okWh1 -match '"processed"') { $passed++; Write-Host "[PASS] Webhook valid delivery -> 200 processed" -ForegroundColor Green } else { $failed++; Write-Host "[FAIL] Webhook valid delivery -> $okWh1" -ForegroundColor Red }

$okWh2 = curl.exe -s -X POST "$root/webhooks/stripe" -H "Accept: application/json" -H "Content-Type: application/json" -H "Stripe-Signature: $sig" --data-binary "@$evtTmp"
if ($okWh2 -match '"already_processed"') { $passed++; Write-Host "[PASS] Webhook idempotency replay -> 200 already_processed" -ForegroundColor Green } else { $failed++; Write-Host "[FAIL] Webhook idempotency replay -> $okWh2" -ForegroundColor Red }
Remove-Item $evtTmp -ErrorAction SilentlyContinue

Write-Host "`n=== 7. Scheduler Commands ===" -ForegroundColor Cyan
php artisan dentalos:run-scheduled-tasks
php artisan appointments:send-reminders

Remove-Item Env:\AUTOTEST_PASS -ErrorAction SilentlyContinue

Write-Host "`n===============================" -ForegroundColor Cyan
Write-Host "SUMMARY: PASSED = $passed | FAILED = $failed" -ForegroundColor $(if ($failed -eq 0) { 'Green' } else { 'Red' })
