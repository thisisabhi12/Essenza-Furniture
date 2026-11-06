@echo off
echo ========================================================
echo Pushing Essenza Furniture changes to GitHub...
echo Repository: https://github.com/thisisabhi12/Essenza-Furniture.git
echo Branch: main
echo ========================================================

cd /d "%~dp0"

echo Adding modified files...
git add .

echo Creating commit...
git commit -m "feat: complete luxury storefront, split fulfillment, stripe gateway, and my-account UI overhaul"

echo Pushing to GitHub...
git push -u origin main

echo ========================================================
echo All changes successfully pushed to GitHub!
echo https://github.com/thisisabhi12/Essenza-Furniture
echo ========================================================
pause

