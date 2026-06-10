# Script PowerShell final para criar mipmaps
Add-Type -AssemblyName System.Drawing

$baseDir = "C:\Users\Ribus Marlon\Documents\Freeflex3"
$logoPath = Join-Path $baseDir "freeflex_logo.png"
$resDir = Join-Path $baseDir "android_apps\FreeflexNative\app\src\main\res"

$sizes = @{
    'mdpi' = 48
    'hdpi' = 72
    'xhdpi' = 96
    'xxhdpi' = 144
    'xxxhdpi' = 192
}

if (-not (Test-Path $logoPath)) {
    Write-Host "Erro: Logo nao encontrado" -ForegroundColor Red
    exit 1
}

# Carregar imagem original
$original = [System.Drawing.Image]::FromFile($logoPath)
Write-Host "Imagem original: $($original.Width)x$($original.Height)" -ForegroundColor Cyan

# Criar mipmaps diretamente
foreach ($density in $sizes.Keys) {
    $targetSize = $sizes[$density]
    $mipmapDir = Join-Path $resDir "mipmap-$density"
    
    if (-not (Test-Path $mipmapDir)) {
        New-Item -ItemType Directory -Path $mipmapDir | Out-Null
    }
    
    # Redimensionar para quadrado
    $resizedSquare = New-Object System.Drawing.Bitmap($targetSize, $targetSize)
    $gSquare = [System.Drawing.Graphics]::FromImage($resizedSquare)
    $gSquare.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
    $gSquare.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
    $gSquare.CompositingQuality = [System.Drawing.Drawing2D.CompositingQuality]::HighQuality
    $gSquare.DrawImage($original, 0, 0, $targetSize, $targetSize)
    $gSquare.Dispose()
    $resizedSquare.Save((Join-Path $mipmapDir "ic_launcher.png"), [System.Drawing.Imaging.ImageFormat]::Png)
    $fileSize = (Get-Item (Join-Path $mipmapDir "ic_launcher.png")).Length
    $resizedSquare.Dispose()
    
    # Criar versão round
    $resizedRound = New-Object System.Drawing.Bitmap($targetSize, $targetSize)
    $gRound = [System.Drawing.Graphics]::FromImage($resizedRound)
    $gRound.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias
    $gRound.Clear([System.Drawing.Color]::Transparent)
    
    $path = New-Object System.Drawing.Drawing2D.GraphicsPath
    $path.AddEllipse(0, 0, $targetSize, $targetSize)
    $gRound.SetClip($path)
    $gRound.DrawImage($original, 0, 0, $targetSize, $targetSize)
    $gRound.Dispose()
    $resizedRound.Save((Join-Path $mipmapDir "ic_launcher_round.png"), [System.Drawing.Imaging.ImageFormat]::Png)
    $resizedRound.Dispose()
    
    Write-Host "OK mipmap-$density : ${targetSize}x${targetSize} (${fileSize} bytes)" -ForegroundColor Green
}

# Criar foreground e background para adaptive icons
foreach ($density in $sizes.Keys) {
    $mipmapDir = Join-Path $resDir "mipmap-$density"
    $launcherPath = Join-Path $mipmapDir "ic_launcher.png"
    
    if (Test-Path $launcherPath) {
        Copy-Item $launcherPath (Join-Path $mipmapDir "ic_launcher_foreground.png") -Force
        Copy-Item $launcherPath (Join-Path $mipmapDir "ic_launcher_background.png") -Force
    }
}

$original.Dispose()
Write-Host ""
Write-Host "Mipmaps criados com sucesso!" -ForegroundColor Green


Add-Type -AssemblyName System.Drawing

$baseDir = "C:\Users\Ribus Marlon\Documents\Freeflex3"
$logoPath = Join-Path $baseDir "freeflex_logo.png"
$resDir = Join-Path $baseDir "android_apps\FreeflexNative\app\src\main\res"

$sizes = @{
    'mdpi' = 48
    'hdpi' = 72
    'xhdpi' = 96
    'xxhdpi' = 144
    'xxxhdpi' = 192
}

if (-not (Test-Path $logoPath)) {
    Write-Host "Erro: Logo nao encontrado" -ForegroundColor Red
    exit 1
}

# Carregar imagem original
$original = [System.Drawing.Image]::FromFile($logoPath)
Write-Host "Imagem original: $($original.Width)x$($original.Height)" -ForegroundColor Cyan

# Criar mipmaps diretamente
foreach ($density in $sizes.Keys) {
    $targetSize = $sizes[$density]
    $mipmapDir = Join-Path $resDir "mipmap-$density"
    
    if (-not (Test-Path $mipmapDir)) {
        New-Item -ItemType Directory -Path $mipmapDir | Out-Null
    }
    
    # Redimensionar para quadrado
    $resizedSquare = New-Object System.Drawing.Bitmap($targetSize, $targetSize)
    $gSquare = [System.Drawing.Graphics]::FromImage($resizedSquare)
    $gSquare.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
    $gSquare.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
    $gSquare.CompositingQuality = [System.Drawing.Drawing2D.CompositingQuality]::HighQuality
    $gSquare.DrawImage($original, 0, 0, $targetSize, $targetSize)
    $gSquare.Dispose()
    $resizedSquare.Save((Join-Path $mipmapDir "ic_launcher.png"), [System.Drawing.Imaging.ImageFormat]::Png)
    $fileSize = (Get-Item (Join-Path $mipmapDir "ic_launcher.png")).Length
    $resizedSquare.Dispose()
    
    # Criar versão round
    $resizedRound = New-Object System.Drawing.Bitmap($targetSize, $targetSize)
    $gRound = [System.Drawing.Graphics]::FromImage($resizedRound)
    $gRound.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias
    $gRound.Clear([System.Drawing.Color]::Transparent)
    
    $path = New-Object System.Drawing.Drawing2D.GraphicsPath
    $path.AddEllipse(0, 0, $targetSize, $targetSize)
    $gRound.SetClip($path)
    $gRound.DrawImage($original, 0, 0, $targetSize, $targetSize)
    $gRound.Dispose()
    $resizedRound.Save((Join-Path $mipmapDir "ic_launcher_round.png"), [System.Drawing.Imaging.ImageFormat]::Png)
    $resizedRound.Dispose()
    
    Write-Host "OK mipmap-$density : ${targetSize}x${targetSize} (${fileSize} bytes)" -ForegroundColor Green
}

# Criar foreground e background para adaptive icons
foreach ($density in $sizes.Keys) {
    $mipmapDir = Join-Path $resDir "mipmap-$density"
    $launcherPath = Join-Path $mipmapDir "ic_launcher.png"
    
    if (Test-Path $launcherPath) {
        Copy-Item $launcherPath (Join-Path $mipmapDir "ic_launcher_foreground.png") -Force
        Copy-Item $launcherPath (Join-Path $mipmapDir "ic_launcher_background.png") -Force
    }
}

$original.Dispose()
Write-Host ""
Write-Host "Mipmaps criados com sucesso!" -ForegroundColor Green





