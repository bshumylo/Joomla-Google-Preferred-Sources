# Builds the installable extension zip into dist\ (Windows).
$ErrorActionPreference = 'Stop'
Set-Location (Join-Path $PSScriptRoot '..')

[xml]$manifest = Get-Content 'preferredsources.xml'
$version = $manifest.extension.version
$out = "dist\plg_content_preferredsources-$version.zip"

New-Item -ItemType Directory -Force -Path dist | Out-Null
if (Test-Path $out) { Remove-Item $out }

Compress-Archive -Path preferredsources.xml, services, src, tmpl, language, media, LICENSE -DestinationPath $out

Write-Host "Built $out"
