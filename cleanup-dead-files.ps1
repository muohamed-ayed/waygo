$files = @(
 'resources\views\admin\dashboard.blade.php.bak',
 'resources\views\admin\dashboard.blade.php.backup-20261121-202705',
 'resources\views\admin\dashboard.blade.php.backup-zoneData-20261121-210133',
 'resources\views\admin\dashboard.blade.php.before-fix-20261121-202810',
 'resources\views\admin\dashboard.blade.php.before-zone-fix-20261121-203904',
 'resources\views\pages\terms.blade.php',
 'app\Http\Controllers\RideController.php.bak',
 'resources\views\pages\privacy.blade.php',
 'public\images\demo\captain-1.svg',
 'public\images\demo\passenger-1.svg',
 'public\images\vehicles\sedan-online.svg',
 'public\img\discover\bir-sitta.jpg','public\img\discover\bir-sitta.svg','public\img\discover\black-desert.jpg','public\img\discover\qasr-dakhla.jpg','public\img\discover\white-desert.jpg','public\img\discover\bagawat.jpg'
)
foreach ($f in $files) {
  if (Test-Path $f) { Remove-Item $f -Force; Write-Host "removed $f" } else { Write-Host "missing $f" }
}
