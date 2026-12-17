$ErrorActionPreference = 'Continue'
$base = 'http://clinic1.localhost:8000/api'
$base2 = 'http://clinic2.localhost:8000/api'
$h = @{ Accept = 'application/json' }

function Call($name, $method, $url, $headers, $body) {
    try {
        $params = @{ Uri = $url; Method = $method; Headers = $headers; ContentType = 'application/json' }
        if ($body) { $params.Body = ($body | ConvertTo-Json -Depth 6) }
        $r = Invoke-WebRequest @params -UseBasicParsing
        Write-Host "[$($r.StatusCode)] $name" -ForegroundColor Green
        return ($r.Content | ConvertFrom-Json)
    } catch {
        $code = $_.Exception.Response.StatusCode.value__
        $msg = $_.ErrorDetails.Message
        Write-Host "[$code] $name $msg" -ForegroundColor Yellow
        return $null
    }
}

function Login($host_, $email, $pass) {
    $r = Call "login $email" 'Post' "$host_/tenant/login" $h @{ email = $email; password = $pass }
    return $r.token
}

function Auth($t) { return @{ Accept = 'application/json'; Authorization = "Bearer $t" } }

$adminTok = Login $base 'admin@clinic1.test' 'Admin-Pass-2026'
$secTok   = Login $base 'secretary@clinic1.test' 'Test-Pass-123'

Write-Host "`n== A. Branches ==" -ForegroundColor Cyan
Call 'A1 GET branches (admin)' 'Get' "$base/clinic/branches" (Auth $adminTok)
Call 'A2 GET branches (secretary, expect 403)' 'Get' "$base/clinic/branches" (Auth $secTok)
Call 'A3 GET branches no token (expect 401)' 'Get' "$base/clinic/branches" $h
Call 'A4 admin token on clinic2 (expect 401)' 'Get' "$base2/clinic/branches" (Auth $adminTok)

Write-Host "`n== B. Me / permissions ==" -ForegroundColor Cyan
Call 'B1 GET me (admin)' 'Get' "$base/clinic/me" (Auth $adminTok)
Call 'B2 GET me (secretary)' 'Get' "$base/clinic/me" (Auth $secTok)
Call 'B3 GET permissions (admin)' 'Get' "$base/clinic/permissions" (Auth $adminTok)
Call 'B4 GET permissions (secretary, expect 403)' 'Get' "$base/clinic/permissions" (Auth $secTok)

Write-Host "`n== C. Dashboard / features / subscription / audit ==" -ForegroundColor Cyan
Call 'C1 dashboard stats' 'Get' "$base/clinic/dashboard/stats" (Auth $adminTok)
Call 'C2 features' 'Get' "$base/clinic/features" (Auth $adminTok)
Call 'C3 subscription (admin, expect 403)' 'Get' "$base/clinic/subscription" (Auth $adminTok)
Call 'C4 audit logs' 'Get' "$base/clinic/audit-logs" (Auth $adminTok)

Write-Host "`n== D. Isolation ==" -ForegroundColor Cyan
Call 'D1 secretary POST role (expect 403)' 'Post' "$base/clinic/roles" (Auth $secTok) @{ name = 'X' }

Write-Host "`n== E. Roles & branches write ==" -ForegroundColor Cyan
$brCode = 'BR' + (Get-Date -Format 'HHmmss')
$permList = (Call 'E0 list perms' 'Get' "$base/clinic/permissions" (Auth $adminTok)).data | Select-Object -First 2
$ids = @($permList.id)
$roleName = 'Reception ' + (Get-Date -Format 'HHmmss')
Call 'E1 POST role (admin)' 'Post' "$base/clinic/roles" (Auth $adminTok) @{ name = $roleName; permission_ids = $ids }
Call 'E2 POST branch (admin)' 'Post' "$base/clinic/branches" (Auth $adminTok) @{ code = $brCode; name = 'Test Branch' }
Call 'E3 POST branch duplicate (expect 422)' 'Post' "$base/clinic/branches" (Auth $adminTok) @{ code = $brCode; name = 'Dup' }

Write-Host "`n== F. Branch update / deactivate ==" -ForegroundColor Cyan
$br = (Call 'F0 list branches' 'Get' "$base/clinic/branches" (Auth $adminTok)).data | Where-Object { $_.code -eq $brCode } | Select-Object -First 1
if ($br) {
    Call 'F1 PATCH branch' 'Patch' "$base/clinic/branches/$($br.id)" (Auth $adminTok) @{ name = 'Test Branch renamed' }
    Call 'F2 deactivate branch' 'Patch' "$base/clinic/branches/$($br.id)/deactivate" (Auth $adminTok) @{}
} else { Write-Host "F skipped: branch $brCode not found" -ForegroundColor Yellow }

Write-Host "`n== G. Feature toggle (linked features only) ==" -ForegroundColor Cyan
$feat = (Call 'G0 list features' 'Get' "$base/clinic/features" (Auth $adminTok)).data |
    Where-Object { $_.limit_value -ne $null -or $_.valid_until -ne $null } | Select-Object -First 1
if (-not $feat) { $feat = (Call 'G0b list features (fallback)' 'Get' "$base/clinic/features" (Auth $adminTok)).data | Select-Object -First 1 }
if ($feat) {
    Call 'G1 toggle feature (admin)' 'Patch' "$base/clinic/features/$($feat.id)/toggle" (Auth $adminTok) @{ enabled = $true }
} else { Write-Host "G skipped: no features" -ForegroundColor Yellow }

Write-Host "`nDone." -ForegroundColor Cyan
