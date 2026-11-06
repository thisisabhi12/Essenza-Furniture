Write-Host "========================================================" -ForegroundColor Cyan
Write-Host "Pushing Essenza Furniture changes to GitHub..." -ForegroundColor Cyan
Write-Host "Repository: https://github.com/thisisabhi12/Essenza-Furniture.git" -ForegroundColor Yellow
Write-Host "Branch: main" -ForegroundColor Yellow
Write-Host "========================================================" -ForegroundColor Cyan

Set-Location -Path $PSScriptRoot

Write-Host "1. Adding modified files..." -ForegroundColor Green
git add .

Write-Host "2. Creating commit..." -ForegroundColor Green
git commit -m "feat: complete luxury storefront, split fulfillment, stripe gateway, and my-account UI overhaul"

Write-Host "3. Pushing to GitHub (origin main)..." -ForegroundColor Green
git push -u origin main

Write-Host "========================================================" -ForegroundColor Cyan
Write-Host "All changes successfully pushed to GitHub!" -ForegroundColor Green
Write-Host "https://github.com/thisisabhi12/Essenza-Furniture" -ForegroundColor Yellow
Write-Host "========================================================" -ForegroundColor Cyan

