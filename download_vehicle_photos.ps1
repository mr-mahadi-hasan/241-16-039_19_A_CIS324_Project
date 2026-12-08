# Optional: run from the project directory in PowerShell to save the reference photos locally.
$ErrorActionPreference = 'Stop'
$folder = Join-Path (Get-Location) 'assets/images'
if (!(Test-Path $folder)) { throw 'Open PowerShell in the vehicle_rental_system folder first.' }
$photos = Get-Content (Join-Path $folder 'photo-sources.json') -Raw | ConvertFrom-Json
foreach ($photo in $photos.PSObject.Properties.Value) {
    $destination = Join-Path $folder $photo.file
    Invoke-WebRequest -Uri $photo.url -OutFile $destination -UserAgent 'RentRide educational demo image downloader'
    Write-Host "Saved $($photo.file)"
}
