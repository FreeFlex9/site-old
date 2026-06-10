# Script PowerShell simplificado para criar mipmaps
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
    Write-Host "Erro: Logo não encontrado" -ForegroundColor Red
    exit 1
}

# Carregar imagem original
$original = [System.Drawing.Image]::FromFile($logoPath)
$width = $original.Width
$height = $original.Height
$minSize = [Math]::Min($width, $height)

# Criar versão quadrada centralizada
$bitmapSquare = New-Object System.Drawing.Bitmap($minSize, $minSize)
$graphicsSquare = [System.Drawing.Graphics]::FromImage($bitmapSquare)
$graphicsSquare.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
$graphicsSquare.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
$graphicsSquare.PixelOffsetMode = [System.Drawing.Drawing2D.PixelOffsetMode]::HighQuality

$offsetX = [int](($width - $minSize) / 2)
$offsetY = [int](($height - $minSize) / 2)

# Desenhar região central
$graphicsSquare.DrawImage($original, 
    [System.Drawing.Rectangle]::new(0, 0, $minSize, $minSize),
    [System.Drawing.Rectangle]::new($offsetX, $offsetY, $minSize, $minSize),
    [System.Drawing.GraphicsUnit]::Pixel)
$graphicsSquare.Dispose()

# Criar versão round
$bitmapRound = New-Object System.Drawing.Bitmap($minSize, $minSize)
$graphicsRound = [System.Drawing.Graphics]::FromImage($bitmapRound)
$graphicsRound.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias
$graphicsRound.Clear([System.Drawing.Color]::Transparent)

$path = New-Object System.Drawing.Drawing2D.GraphicsPath
$path.AddEllipse(0, 0, $minSize, $minSize)
$graphicsRound.SetClip($path)
$graphicsRound.DrawImage($bitmapSquare, 0, 0, $minSize, $minSize)
$graphicsRound.Dispose()

# Criar mipmaps
foreach ($density in $sizes.Keys) {
    $targetSize = $sizes[$density]
    $mipmapDir = Join-Path $resDir "mipmap-$density"
    
    if (-not (Test-Path $mipmapDir)) {
        New-Item -ItemType Directory -Path $mipmapDir | Out-Null
    }
    
    # Redimensionar quadrado
    $resizedSquare = New-Object System.Drawing.Bitmap($targetSize, $targetSize)
    $gSquare = [System.Drawing.Graphics]::FromImage($resizedSquare)
    $gSquare.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
    $gSquare.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
    $gSquare.DrawImage($bitmapSquare, 0, 0, $targetSize, $targetSize)
    $gSquare.Dispose()
    $resizedSquare.Save((Join-Path $mipmapDir "ic_launcher.png"), [System.Drawing.Imaging.ImageFormat]::Png)
    $resizedSquare.Dispose()
    
    # Redimensionar round
    $resizedRound = New-Object System.Drawing.Bitmap($targetSize, $targetSize)
    $gRound = [System.Drawing.Graphics]::FromImage($resizedRound)
    $gRound.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
    $gRound.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
    $gRound.DrawImage($bitmapRound, 0, 0, $targetSize, $targetSize)
    $gRound.Dispose()
    $resizedRound.Save((Join-Path $mipmapDir "ic_launcher_round.png"), [System.Drawing.Imaging.ImageFormat]::Png)
    $resizedRound.Dispose()
    
    Write-Host "OK mipmap-$density : ${targetSize}x${targetSize}" -ForegroundColor Green
}

# Limpar
$bitmapSquare.Dispose()
$bitmapRound.Dispose()
$original.Dispose()

Write-Host ""
Write-Host "Mipmaps criados com sucesso!" -ForegroundColor Green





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
    Write-Host "Erro: Logo não encontrado" -ForegroundColor Red
    exit 1
}

# Carregar imagem original
$original = [System.Drawing.Image]::FromFile($logoPath)
$width = $original.Width
$height = $original.Height
$minSize = [Math]::Min($width, $height)

# Criar versão quadrada centralizada
$bitmapSquare = New-Object System.Drawing.Bitmap($minSize, $minSize)
$graphicsSquare = [System.Drawing.Graphics]::FromImage($bitmapSquare)
$graphicsSquare.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
$graphicsSquare.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
$graphicsSquare.PixelOffsetMode = [System.Drawing.Drawing2D.PixelOffsetMode]::HighQuality

$offsetX = [int](($width - $minSize) / 2)
$offsetY = [int](($height - $minSize) / 2)

# Desenhar região central
$graphicsSquare.DrawImage($original, 
    [System.Drawing.Rectangle]::new(0, 0, $minSize, $minSize),
    [System.Drawing.Rectangle]::new($offsetX, $offsetY, $minSize, $minSize),
    [System.Drawing.GraphicsUnit]::Pixel)
$graphicsSquare.Dispose()

# Criar versão round
$bitmapRound = New-Object System.Drawing.Bitmap($minSize, $minSize)
$graphicsRound = [System.Drawing.Graphics]::FromImage($bitmapRound)
$graphicsRound.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias
$graphicsRound.Clear([System.Drawing.Color]::Transparent)

$path = New-Object System.Drawing.Drawing2D.GraphicsPath
$path.AddEllipse(0, 0, $minSize, $minSize)
$graphicsRound.SetClip($path)
$graphicsRound.DrawImage($bitmapSquare, 0, 0, $minSize, $minSize)
$graphicsRound.Dispose()

# Criar mipmaps
foreach ($density in $sizes.Keys) {
    $targetSize = $sizes[$density]
    $mipmapDir = Join-Path $resDir "mipmap-$density"
    
    if (-not (Test-Path $mipmapDir)) {
        New-Item -ItemType Directory -Path $mipmapDir | Out-Null
    }
    
    # Redimensionar quadrado
    $resizedSquare = New-Object System.Drawing.Bitmap($targetSize, $targetSize)
    $gSquare = [System.Drawing.Graphics]::FromImage($resizedSquare)
    $gSquare.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
    $gSquare.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
    $gSquare.DrawImage($bitmapSquare, 0, 0, $targetSize, $targetSize)
    $gSquare.Dispose()
    $resizedSquare.Save((Join-Path $mipmapDir "ic_launcher.png"), [System.Drawing.Imaging.ImageFormat]::Png)
    $resizedSquare.Dispose()
    
    # Redimensionar round
    $resizedRound = New-Object System.Drawing.Bitmap($targetSize, $targetSize)
    $gRound = [System.Drawing.Graphics]::FromImage($resizedRound)
    $gRound.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
    $gRound.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
    $gRound.DrawImage($bitmapRound, 0, 0, $targetSize, $targetSize)
    $gRound.Dispose()
    $resizedRound.Save((Join-Path $mipmapDir "ic_launcher_round.png"), [System.Drawing.Imaging.ImageFormat]::Png)
    $resizedRound.Dispose()
    
    Write-Host "OK mipmap-$density : ${targetSize}x${targetSize}" -ForegroundColor Green
}

# Limpar
$bitmapSquare.Dispose()
$bitmapRound.Dispose()
$original.Dispose()

Write-Host ""
Write-Host "Mipmaps criados com sucesso!" -ForegroundColor Green

