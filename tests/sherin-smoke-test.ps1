<#
.SYNOPSIS
  Uji cepat API modul Sherin (Kategori Paket, Paket, Pengguna, Laporan) + fallback WebSocket.

.DESCRIPTION
  Membuat data uji bertanda "SMOKE", memakainya untuk CRUD, lalu MENGHAPUS-nya lagi.
  Tidak mengubah data asli (kecuali id yang dibuat skrip ini sendiri).
  Jalankan dua kali: sekali saat realtime server hidup, sekali saat dimatikan (Ctrl+C).
  Hasil CRUD harus sama-sama lulus; waktu respons saat WS mati harus tetap < 1 detik.

.EXAMPLE
  powershell -ExecutionPolicy Bypass -File .\tests\sherin-smoke-test.ps1
  powershell -ExecutionPolicy Bypass -File .\tests\sherin-smoke-test.ps1 -BaseUrl "http://localhost/ikes-catering-application-php/public" -WsPort 3000
#>
param(
    [string]$BaseUrl = "http://localhost/ikes-catering-application-php/public",
    [int]$WsPort = 3000
)

$script:Pass = 0
$script:Fail = 0
$BaseUrl = $BaseUrl.TrimEnd('/')

function Invoke-Api {
    param([string]$Method, [string]$Path, $Body = $null)
    $params = @{ Uri = "$BaseUrl/$Path"; Method = $Method; UseBasicParsing = $true; ErrorAction = 'Stop' }
    if ($null -ne $Body) {
        $json = $Body | ConvertTo-Json -Depth 5 -Compress
        $params.Body = [System.Text.Encoding]::UTF8.GetBytes($json)
        $params.ContentType = 'application/json; charset=utf-8'
    }
    $sw = [System.Diagnostics.Stopwatch]::StartNew()
    $status = 0
    $text = ''
    try {
        $r = Invoke-WebRequest @params
        $status = [int]$r.StatusCode
        $text = $r.Content
    } catch {
        $resp = $_.Exception.Response
        if ($null -eq $resp) {
            $text = $_.Exception.Message
        } else {
            $status = [int]$resp.StatusCode
            if ($_.ErrorDetails -and $_.ErrorDetails.Message) {
                $text = $_.ErrorDetails.Message
            } else {
                $reader = New-Object System.IO.StreamReader($resp.GetResponseStream())
                $text = $reader.ReadToEnd()
            }
        }
    }
    $sw.Stop()
    $obj = $null
    try { $obj = $text | ConvertFrom-Json } catch { }
    return [pscustomobject]@{ Status = $status; Json = $obj; Raw = $text; Ms = $sw.ElapsedMilliseconds }
}

function Assert-That {
    param([string]$Name, [bool]$Condition, [string]$Detail = '')
    if ($Condition) {
        $script:Pass++
        Write-Host ("  [PASS] " + $Name) -ForegroundColor Green
    } else {
        $script:Fail++
        Write-Host ("  [FAIL] " + $Name + " " + $Detail) -ForegroundColor Red
    }
}

function Test-Port {
    param([int]$Port)
    $client = New-Object System.Net.Sockets.TcpClient
    try {
        $iar = $client.BeginConnect('127.0.0.1', $Port, $null, $null)
        $ok = $iar.AsyncWaitHandle.WaitOne(500)
        if ($ok -and $client.Connected) { return $true }
        return $false
    } catch { return $false } finally { $client.Close() }
}

Write-Host "== 0. Koneksi ke API: $BaseUrl" -ForegroundColor Cyan
$wsUp = Test-Port -Port $WsPort
if ($wsUp) { Write-Host "   Realtime server di port $WsPort : HIDUP" } else { Write-Host "   Realtime server di port $WsPort : MATI (uji fallback)" -ForegroundColor Yellow }
$r = Invoke-Api GET 'kategori-paket'
Assert-That 'GET /kategori-paket -> 200 dan success=true' ($r.Status -eq 200 -and $r.Json.success -eq $true) ("status=" + $r.Status + " body=" + $r.Raw)
if ($r.Status -ne 200) {
    Write-Host "API tidak dapat diakses. Cek: Apache+MySQL XAMPP hidup, folder di htdocs, RewriteBase di public/.htaccess, nama DB di Config.php." -ForegroundColor Red
    exit 1
}

Write-Host "== 1. Kategori Paket (CRUD)" -ForegroundColor Cyan
$r = Invoke-Api POST 'kategori-paket' @{ kode_kategori = 'SMK'; nama_kategori = 'SMOKE Kategori'; deskripsi = 'uji'; aktif = $true }
Assert-That 'POST -> 201 + data.id' ($r.Status -eq 201 -and $r.Json.data.id -gt 0) $r.Raw
Assert-That "POST waktu respons < 1000 ms (WS hidup/mati) : $($r.Ms) ms" ($r.Ms -lt 1000)
$katId = $r.Json.data.id
$r = Invoke-Api POST 'kategori-paket' @{ nama_kategori = 'smoke kategori' }
Assert-That 'POST nama duplikat -> 409' ($r.Status -eq 409) $r.Raw
$r = Invoke-Api POST 'kategori-paket' @{ deskripsi = 'tanpa nama' }
Assert-That 'POST tanpa nama -> 422' ($r.Status -eq 422) $r.Raw
$r = Invoke-Api PUT "kategori-paket/$katId" @{ nama_kategori = 'SMOKE Kategori 2'; deskripsi = 'edit' }
Assert-That 'PUT -> 200' ($r.Status -eq 200 -and $r.Json.success -eq $true) $r.Raw
$r = Invoke-Api GET "kategori-paket/$katId"
Assert-That 'GET /{id} -> nama sudah berubah' ($r.Status -eq 200 -and $r.Json.data.nama_kategori -eq 'SMOKE Kategori 2') $r.Raw
$r = Invoke-Api PUT 'kategori-paket/99999999' @{ nama_kategori = 'x' }
Assert-That 'PUT id tidak ada -> 404' ($r.Status -eq 404) $r.Raw

Write-Host "== 2. Paket (CRUD, relasi kategori_id)" -ForegroundColor Cyan
$r = Invoke-Api POST 'paket' @{ kategori_id = $katId; kode_paket = 'SMOKE-01'; nama_paket = 'Paket SMOKE'; harga = 41000; tersedia = $true }
Assert-That 'POST -> 201, nama_kategori ikut (JOIN)' ($r.Status -eq 201 -and $r.Json.data.nama_kategori -eq 'SMOKE Kategori 2') $r.Raw
$pktId = $r.Json.data.id
$r = Invoke-Api POST 'paket' @{ kategori_id = $katId; kode_paket = 'SMOKE-01'; nama_paket = 'dup'; harga = 1000 }
Assert-That 'POST kode_paket duplikat -> 409' ($r.Status -eq 409) $r.Raw
$r = Invoke-Api POST 'paket' @{ kategori_id = 99999999; kode_paket = 'SMOKE-02'; nama_paket = 'x'; harga = 1000 }
Assert-That 'POST kategori_id tidak ada -> 422' ($r.Status -eq 422) $r.Raw
$r = Invoke-Api POST 'paket' @{ kategori_id = $katId; kode_paket = 'SMOKE-02'; nama_paket = 'x'; harga = -1 }
Assert-That 'POST harga negatif -> 422' ($r.Status -eq 422) $r.Raw
$r = Invoke-Api PUT "paket/$pktId" @{ kategori_id = $katId; kode_paket = 'SMOKE-01'; nama_paket = 'Paket SMOKE Edit'; harga = 42500; tersedia = $false }
Assert-That 'PUT -> 200' ($r.Status -eq 200) $r.Raw
$r = Invoke-Api GET "paket/$pktId"
Assert-That 'GET /{id} -> harga 42500 dan tersedia=false' ($r.Status -eq 200 -and $r.Json.data.harga -eq 42500 -and $r.Json.data.tersedia -eq $false) $r.Raw
$r = Invoke-Api DELETE 'paket/1'
Assert-That 'DELETE paket yang dipakai pesanan -> 409 (bukan 500)' ($r.Status -eq 409) $r.Raw
$r = Invoke-Api DELETE "paket/$pktId"
Assert-That 'DELETE paket uji -> 200' ($r.Status -eq 200) $r.Raw
$r = Invoke-Api DELETE "kategori-paket/$katId"
Assert-That 'DELETE kategori uji -> 200' ($r.Status -eq 200) $r.Raw
$r = Invoke-Api GET "kategori-paket/$katId"
Assert-That 'GET kategori yang sudah dihapus -> 404' ($r.Status -eq 404) $r.Raw

Write-Host "== 3. Pengguna (CRUD, password tidak bocor)" -ForegroundColor Cyan
$r = Invoke-Api POST 'pengguna' @{ username = 'smoke.user'; nama_lengkap = 'Smoke User'; id_role = 2; aktif = $true; password = 'rahasia123' }
Assert-That 'POST -> 201' ($r.Status -eq 201 -and $r.Json.data.id -gt 0) $r.Raw
Assert-That 'Respons TIDAK memuat password / password_hash' (($r.Raw -notmatch 'password') -and ($r.Raw -notmatch 'rahasia123'))
$usrId = $r.Json.data.id
$r = Invoke-Api GET 'pengguna'
Assert-That 'GET list tidak memuat kata "password"' ($r.Status -eq 200 -and $r.Raw -notmatch 'password')
$r = Invoke-Api POST 'pengguna' @{ username = 'smoke.user'; nama_lengkap = 'dup'; id_role = 2; password = 'abcdef' }
Assert-That 'POST username duplikat -> 409' ($r.Status -eq 409) $r.Raw
$r = Invoke-Api POST 'pengguna' @{ username = 'smoke.x'; nama_lengkap = 'pendek'; id_role = 2; password = 'abc' }
Assert-That 'POST password < 6 karakter -> 422' ($r.Status -eq 422) $r.Raw
$r = Invoke-Api PUT "pengguna/$usrId" @{ username = 'smoke.user'; nama_lengkap = 'Smoke Edit'; id_role = 1; aktif = $true }
Assert-That 'PUT tanpa password -> 200' ($r.Status -eq 200) $r.Raw
$r = Invoke-Api GET "pengguna/$usrId"
Assert-That 'GET /{id} -> role ADMIN, id_role 1' ($r.Json.data.role -eq 'ADMIN' -and $r.Json.data.id_role -eq 1) $r.Raw
$r = Invoke-Api DELETE 'pengguna/1'
Assert-That 'DELETE pengguna yang sudah punya pesanan -> 409' ($r.Status -eq 409) $r.Raw
$r = Invoke-Api DELETE "pengguna/$usrId"
Assert-That 'DELETE pengguna uji -> 200' ($r.Status -eq 200) $r.Raw

Write-Host "== 4. Laporan" -ForegroundColor Cyan
foreach ($jenis in @('Harian', 'Periode', 'Per+Paket')) {
    $r = Invoke-Api GET "laporan?jenis=$jenis&dari=2026-12-01&sampai=2026-12-06"
    $n = 0
    if ($r.Json -and $r.Json.data) { $n = @($r.Json.data).Count }
    Assert-That "GET laporan jenis=$jenis -> 200, $n baris, $($r.Ms) ms" ($r.Status -eq 200 -and $n -gt 0) $r.Raw
    if ($n -gt 0) {
        $f = @($r.Json.data)[0]
        Assert-That "  baris pertama punya label, jumlah_pesanan, total_porsi, total_pendapatan" (($null -ne $f.label) -and ($null -ne $f.jumlah_pesanan) -and ($null -ne $f.total_porsi) -and ($null -ne $f.total_pendapatan))
    }
}
$r = Invoke-Api GET 'laporan?jenis=Harian&dari=2026-12-10&sampai=2026-12-01'
Assert-That 'Rentang terbalik -> 422' ($r.Status -eq 422) $r.Raw
$r = Invoke-Api GET 'laporan?jenis=Mingguan&dari=2026-12-01&sampai=2026-12-06'
Assert-That 'Jenis tidak dikenal -> 422' ($r.Status -eq 422) $r.Raw

Write-Host ""
Write-Host ("HASIL: {0} lulus, {1} gagal (realtime server saat uji: {2})" -f $script:Pass, $script:Fail, $(if ($wsUp) { 'HIDUP' } else { 'MATI' }))
if ($script:Fail -gt 0) { exit 1 } else { exit 0 }
